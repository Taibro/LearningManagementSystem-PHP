import http from 'node:http';
import { spawn } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const LISTEN_HOST = '127.0.0.1';
const LISTEN_PORT = Number(process.env.PORT || 8000);
const WORKER_COUNT = Number(process.env.PHP_WORKERS || 6);
const BASE_WORKER_PORT = Number(process.env.BASE_WORKER_PORT || 8011);

const PHP_BIN = process.env.PHP_BIN || 'php';
const ROUTER_SCRIPT = path.join(
  __dirname,
  'vendor',
  'laravel',
  'framework',
  'src',
  'Illuminate',
  'Foundation',
  'resources',
  'server.php'
);

const workers = [];
let nextIdx = 0;
let shuttingDown = false;

function spawnWorker(index) {
  const port = BASE_WORKER_PORT + index;
  const proc = spawn(
    PHP_BIN,
    [
      '-d',
      'opcache.enable=1',
      '-d',
      'opcache.enable_cli=1',
      '-d',
      'variables_order=EGPCS',
      '-S',
      `${LISTEN_HOST}:${port}`,
      '-t',
      path.join(__dirname, 'public'),
      ROUTER_SCRIPT,
    ],
    {
      cwd: path.join(__dirname, 'public'),
      stdio: ['ignore', 'ignore', 'pipe'],
      windowsHide: true,
    }
  );

  const worker = { index, port, proc, busy: 0 };
  proc.stderr.on('data', (chunk) => {
    const line = chunk.toString();
    if (line.includes('Fatal error') || line.includes('Parse error')) {
      process.stderr.write(`[worker:${port}] ${line}`);
    }
  });

  proc.on('exit', () => {
    if (!shuttingDown) {
      setTimeout(() => {
        const replacement = spawnWorker(index);
        workers[index] = replacement;
      }, 300);
    }
  });

  return worker;
}

for (let i = 0; i < WORKER_COUNT; i += 1) {
  workers.push(spawnWorker(i));
}

function pickWorker() {
  let best = workers[nextIdx % workers.length];
  for (let i = 0; i < workers.length; i += 1) {
    const candidate = workers[(nextIdx + i) % workers.length];
    if (candidate && candidate.busy < best.busy) {
      best = candidate;
    }
  }
  nextIdx = (nextIdx + 1) % workers.length;
  return best;
}

const server = http.createServer((req, res) => {
  const worker = pickWorker();
  worker.busy += 1;
  let released = false;
  const release = () => {
    if (!released) {
      released = true;
      worker.busy = Math.max(0, worker.busy - 1);
    }
  };

  const proxyHeaders = { ...req.headers, connection: 'close' };
  const proxyReq = http.request(
    {
      hostname: LISTEN_HOST,
      port: worker.port,
      method: req.method,
      path: req.url,
      headers: proxyHeaders,
      agent: false,
    },
    (proxyRes) => {
      res.writeHead(proxyRes.statusCode || 502, proxyRes.headers);
      proxyRes.pipe(res);
      proxyRes.on('end', release);
      proxyRes.on('close', release);
    }
  );

  proxyReq.on('error', (err) => {
    release();
    if (!res.headersSent) {
      res.writeHead(502, { 'Content-Type': 'application/json' });
      res.end(JSON.stringify({ message: 'Backend worker unavailable', detail: err.message }));
    } else {
      res.end();
    }
  });

  req.on('aborted', () => {
    proxyReq.destroy();
    release();
  });

  req.pipe(proxyReq);
});

function cleanup() {
  shuttingDown = true;
  for (const w of workers) {
    try {
      w?.proc?.kill();
    } catch {
      /* ignore */
    }
  }
}

process.on('SIGINT', () => {
  cleanup();
  process.exit(0);
});
process.on('SIGTERM', () => {
  cleanup();
  process.exit(0);
});
process.on('exit', cleanup);

setTimeout(() => {
  server.listen(LISTEN_PORT, LISTEN_HOST, () => {
    console.log(
      `[lms-be-cluster] Listening on http://${LISTEN_HOST}:${LISTEN_PORT} with ${WORKER_COUNT} PHP workers (${BASE_WORKER_PORT}-${BASE_WORKER_PORT + WORKER_COUNT - 1})`
    );
  });
}, 400);
