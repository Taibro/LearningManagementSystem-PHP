import axios from 'axios';
import { API_BASE_URL, getPortalRequestConfig } from '../config/apiConfig';

/**
 * Format file byte count into human-readable string.
 * @param {number} bytes
 * @returns {string}
 */
export function formatFileSize(bytes) {
  if (!bytes || bytes <= 0) return '0 B';
  const units = ['B', 'KB', 'MB', 'GB'];
  const idx = Math.min(units.length - 1, Math.floor(Math.log(bytes) / Math.log(1024)));
  return `${parseFloat((bytes / Math.pow(1024, idx)).toFixed(2))} ${units[idx]}`;
}

/**
 * Three-step Cloudflare R2 direct upload:
 * 1) POST /uploads/presign
 * 2) PUT file directly to R2 uploadUrl (cross-origin, without credentials/Authorization)
 * 3) POST /uploads/{id}/confirm
 *
 * @param {File} file
 * @param {{ portal: 'student'|'lecturer'|'admin', category?: string, visibility?: string }} options
 */
export async function uploadFileToR2(
  file,
  { portal, category = 'CLASS_MATERIAL', visibility = 'PRIVATE' }
) {
  if (!file) {
    throw new Error('Vui lòng chọn tệp để tải lên.');
  }

  const config = getPortalRequestConfig(portal);
  const mimeType = file.type || 'application/octet-stream';

  const presignRes = await axios.post(
    `${API_BASE_URL}/uploads/presign`,
    {
      category,
      fileName: file.name,
      mimeType,
      fileSize: file.size,
      visibility,
    },
    config
  );

  const presign = presignRes.data;
  const uploadRes = await fetch(presign.uploadUrl, {
    method: presign.method || 'PUT',
    headers: presign.headers || { 'Content-Type': mimeType },
    body: file,
  });

  if (!uploadRes.ok) {
    throw new Error(`Tải tệp lên Cloudflare R2 thất bại (HTTP ${uploadRes.status}).`);
  }

  const confirmRes = await axios.post(
    `${API_BASE_URL}/uploads/${presign.id}/confirm`,
    {},
    config
  );

  return confirmRes.data;
}
