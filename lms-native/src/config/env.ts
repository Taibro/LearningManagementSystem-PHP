function normalizeApiBaseUrl(rawUrl?: string): string {
  const trimmed = (rawUrl || 'http://localhost:8000/api/v1').trim().replace(/\/+$/, '');
  if (/\/v\d+$/i.test(trimmed)) {
    return trimmed;
  }
  return `${trimmed}/v1`;
}

export const ENV = {
  API_BASE_URL: normalizeApiBaseUrl(process.env.EXPO_PUBLIC_API_BASE_URL),
  USE_MOCK_DATA: process.env.EXPO_PUBLIC_USE_MOCK_DATA !== 'false',
  SCHOOL_NAME: 'ĐẠI HỌC CÔNG THƯƠNG TP.HCM',
  SCHOOL_CODE: 'HUIT',
};

