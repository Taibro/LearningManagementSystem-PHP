/* eslint-disable @typescript-eslint/no-require-imports */
import { describe, it, expect, jest, beforeEach, afterEach } from '@jest/globals';

jest.mock('@react-native-async-storage/async-storage', () => {
  const store = new Map<string, string>();
  return {
    __esModule: true,
    default: {
      getItem: jest.fn(async (key: string) => store.get(key) ?? null),
      setItem: jest.fn(async (key: string, value: string) => {
        store.set(key, value);
      }),
      removeItem: jest.fn(async (key: string) => {
        store.delete(key);
      }),
      clear: jest.fn(async () => {
        store.clear();
      }),
    },
  };
});

describe('lms-native Auth API integration', () => {
  const originalEnv = process.env;
  const originalFetch = globalThis.fetch;

  beforeEach(() => {
    jest.resetModules();
    process.env = {
      ...originalEnv,
      EXPO_PUBLIC_API_BASE_URL: 'https://lms-dev-api.duckdns.org/api',
      EXPO_PUBLIC_USE_MOCK_DATA: 'false',
    };
  });

  afterEach(() => {
    process.env = originalEnv;
    globalThis.fetch = originalFetch;
    jest.clearAllMocks();
  });

  it('normalizes API_BASE_URL to /api/v1 and exposes versioned auth endpoints', () => {
    const { ENV } = require('../src/config/env') as typeof import('../src/config/env');
    const { API_ENDPOINTS } = require('../src/constants/apiEndpoints') as typeof import('../src/constants/apiEndpoints');

    expect(ENV.API_BASE_URL).toBe('https://lms-dev-api.duckdns.org/api/v1');
    expect(API_ENDPOINTS.AUTH.SCHOOLS_ACTIVE).toBe('/schools/active');
    expect(API_ENDPOINTS.AUTH.LOGIN).toBe('/auth/login');
    expect(API_ENDPOINTS.AUTH.REFRESH_TOKEN).toBe('/auth/refresh');
    expect(API_ENDPOINTS.AUTH.LOGOUT).toBe('/auth/logout');
    expect(API_ENDPOINTS.AUTH.ME).toBe('/auth/me');
  });

  it('sends loginCode, password, userType=STUDENT, and school to POST /api/v1/auth/login', async () => {
    const mockFetch = jest.fn(async () => ({
      ok: true,
      status: 200,
      json: async () => ({
        token: 'jwt-access-1',
        accessToken: 'jwt-access-1',
        refreshToken: 'jwt-refresh-1',
        expiresIn: 900,
        id: 5,
        userId: 5,
        userCode: '2001230773',
        studentCode: '2001230773',
        fullName: 'Nguyễn Thành Tài',
        email: 'ntai8448@gmail.com',
        role: 'STUDENT',
        roles: ['STUDENT'],
        schoolId: 1,
        schoolCode: 'HUIT',
        schoolName: 'Trường ĐH Công Thương TP.HCM',
        require2fa: false,
        requireSetup: false,
      }),
    }));
    globalThis.fetch = mockFetch as unknown as typeof fetch;

    const { studentApi } = require('../src/api/studentApi') as typeof import('../src/api/studentApi');
    const res = await studentApi.login('2001230773', 'Password@123', 'HUIT');

    expect(res.accessToken).toBe('jwt-access-1');
    expect(res.refreshToken).toBe('jwt-refresh-1');
    expect(mockFetch).toHaveBeenCalledTimes(1);
    const [calledUrl, calledInit] = mockFetch.mock.calls[0] as unknown as [string, RequestInit];
    expect(calledUrl).toBe('https://lms-dev-api.duckdns.org/api/v1/auth/login');
    expect(calledInit.method).toBe('POST');
    expect(calledInit.body).toBe(
      JSON.stringify({
        loginCode: '2001230773',
        password: 'Password@123',
        userType: 'STUDENT',
        school: 'HUIT',
      })
    );
  });

  it('automatically refreshes accessToken on 401 and retries the original request', async () => {
    let callCount = 0;
    const mockFetch = jest.fn(async (input: RequestInfo | URL) => {
      const url = typeof input === 'string' ? input : input.toString();
      callCount += 1;
      if (url.endsWith('/auth/me') && callCount === 1) {
        return {
          ok: false,
          status: 401,
          statusText: 'Unauthorized',
          json: async () => ({ message: 'Token expired' }),
        };
      }
      if (url.endsWith('/auth/refresh')) {
        return {
          ok: true,
          status: 200,
          json: async () => ({
            token: 'new-access-token',
            accessToken: 'new-access-token',
            refreshToken: 'new-refresh-token',
            expiresIn: 900,
          }),
        };
      }
      return {
        ok: true,
        status: 200,
        json: async () => ({
          id: 5,
          userId: 5,
          fullName: 'Nguyễn Thành Tài',
          email: 'ntai8448@gmail.com',
          role: 'STUDENT',
          roles: ['STUDENT'],
          schoolId: 1,
          schoolCode: 'HUIT',
          studentCode: '2001230773',
        }),
      };
    });
    globalThis.fetch = mockFetch as unknown as typeof fetch;

    const { apiClient } = require('../src/api/client') as typeof import('../src/api/client');
    const { studentApi } = require('../src/api/studentApi') as typeof import('../src/api/studentApi');

    apiClient.setTokens('expired-access-token', 'valid-refresh-token');
    const me = await studentApi.getMe();

    expect(me.studentCode).toBe('2001230773');
    expect(apiClient.getToken()).toBe('new-access-token');
    expect(apiClient.getRefreshToken()).toBe('new-refresh-token');
    expect(mockFetch).toHaveBeenCalledTimes(3);
  });
});
