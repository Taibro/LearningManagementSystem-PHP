import hmac
import json
import os
import time
from typing import Any

import httpx
import modal
from fastapi import FastAPI, Header, HTTPException

from solver import SolveRequest, run_cpsat_solver, sign_payload

app = modal.App("lms-ortools-solver")

solver_image = (
    modal.Image.debian_slim(python_version="3.11")
    .pip_install(
        "ortools>=9.11",
        "fastapi>=0.115.0",
        "pydantic>=2.9.0",
        "httpx>=0.27.0",
    )
    .add_local_file("solver.py", remote_path="/root/solver.py")
)

solver_secret = modal.Secret.from_name("lms-solver-secret")


@app.function(
    image=solver_image,
    secrets=[solver_secret],
    cpu=4.0,
    memory=4096,
    timeout=180,
    scaledown_window=60,
)
def solve_and_callback(payload_dict: dict[str, Any]) -> dict[str, Any]:
    """Run CP-SAT solver in background and deliver signed webhook callback."""
    req = SolveRequest(**payload_dict)
    result = run_cpsat_solver(req)

    body_bytes = json.dumps(result, separators=(",", ":")).encode("utf-8")
    webhook_secret = os.environ.get("SOLVER_WEBHOOK_SECRET", "")
    signature = sign_payload(body_bytes, webhook_secret)

    headers = {
        "Content-Type": "application/json",
        "X-Solver-Signature": f"sha256={signature}",
    }

    last_status: int | None = None
    last_error: str | None = None
    backoff_seconds = (1, 2)

    with httpx.Client(timeout=30.0) as client:
        for attempt in range(3):
            try:
                response = client.post(req.callback_url, content=body_bytes, headers=headers)
                last_status = response.status_code
                if response.status_code < 500:
                    break
                last_error = f"HTTP {response.status_code}: {response.text[:200]}"
            except httpx.RequestError as exc:
                last_error = str(exc)

            if attempt < len(backoff_seconds):
                time.sleep(backoff_seconds[attempt])

    return {
        "job_id": req.job_id,
        "status": result["status"],
        "callback_status": last_status,
        "callback_error": last_error if (last_status is None or last_status >= 500) else None,
    }


@app.function(
    image=solver_image,
    secrets=[solver_secret],
    cpu=0.5,
    memory=512,
    scaledown_window=60,
)
@modal.asgi_app(label="lms-solver")
def fastapi_app() -> FastAPI:
    """ASGI gateway exposing /health and /solve endpoints."""
    web_app = FastAPI(title="LMS OR-Tools Timetable Solver", version="0.1.0")

    @web_app.get("/health")
    def health() -> dict[str, str]:
        return {"status": "ok", "service": "lms-ortools-solver"}

    @web_app.post("/solve", status_code=202)
    def trigger_solve(
        payload: SolveRequest,
        x_api_key: str | None = Header(default=None, alias="X-API-Key"),
    ) -> dict[str, Any]:
        expected_key = os.environ.get("SOLVER_API_KEY", "")
        if not expected_key:
            raise HTTPException(status_code=500, detail="SOLVER_API_KEY is not configured")

        if not x_api_key or not hmac.compare_digest(x_api_key, expected_key):
            raise HTTPException(status_code=401, detail="Invalid API Key")

        call = solve_and_callback.spawn(payload.model_dump())
        return {
            "accepted": True,
            "job_id": payload.job_id,
            "modal_call_id": call.object_id,
        }

    return web_app
