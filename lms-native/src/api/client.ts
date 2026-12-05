import { ENV } from '../config/env';
import { API_ENDPOINTS } from '../constants/apiEndpoints';
import { storageService } from '../services/storage';
import { RefreshTokenResponse } from '../types/student.types';

export type UnauthorizedCallback = () => void;

const AUTH_SKIP_REFRESH_PATHS = [
  API_ENDPOINTS.AUTH.LOGIN,
  API_ENDPOINTS.AUTH.REGISTER,
  API_ENDPOINTS.AUTH.REFRESH_TOKEN,
  API_ENDPOINTS.AUTH.LOGOUT,
];

class ApiClient {
  private baseUrl: string;
  private token: string | null = null;
  private refreshToken: string | null = null;
  private refreshPromise: Promise<string | null> | null = null;
  private unauthorizedListeners: UnauthorizedCallback[] = [];

  constructor(baseUrl: string) {
    this.baseUrl = baseUrl;
  }

  setToken(token: string | null) {
    this.token = token;
    if (token) {
      storageService.setToken(token).catch(() => { });
    } else {
      storageService.removeToken().catch(() => { });
    }
  }

  setTokens(accessToken: string | null, refreshToken: string | null) {
    this.setToken(accessToken);
    this.refreshToken = refreshToken;
    if (refreshToken) {
      storageService.setRefreshToken(refreshToken).catch(() => { });
    } else {
      storageService.removeRefreshToken().catch(() => { });
    }
  }

  getToken(): string | null {
    return this.token;
  }

  getRefreshToken(): string | null {
    return this.refreshToken;
  }

  /**
   * Đăng ký callback khi nhận lỗi 401 Unauthorized (và không thể refresh)
   */
  onUnauthorized(callback: UnauthorizedCallback): () => void {
    this.unauthorizedListeners.push(callback);
    return () => {
      this.unauthorizedListeners = this.unauthorizedListeners.filter((cb) => cb !== callback);
    };
  }

  private handleUnauthorized() {
    this.token = null;
    this.refreshToken = null;
    storageService.removeToken().catch(() => { });
    storageService.removeRefreshToken().catch(() => { });
    this.unauthorizedListeners.forEach((cb) => {
      try {
        cb();
      } catch (err) {
        console.warn('[ApiClient] Error in unauthorized listener:', err);
      }
    });
  }

  private async tryRefreshAccessToken(): Promise<string | null> {
    if (this.refreshPromise) {
      return this.refreshPromise;
    }

    this.refreshPromise = (async () => {
      try {
        const storedRefresh = this.refreshToken || (await storageService.getRefreshToken());
        if (!storedRefresh || ENV.USE_MOCK_DATA) {
          return null;
        }

        const refreshUrl = `${this.baseUrl}${API_ENDPOINTS.AUTH.REFRESH_TOKEN}`;
        const response = await fetch(refreshUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
          },
          body: JSON.stringify({ refreshToken: storedRefresh }),
        });

        if (!response.ok) {
          return null;
        }

        const data = (await response.json()) as RefreshTokenResponse;
        const nextAccess = data?.accessToken || data?.token;
        const nextRefresh = data?.refreshToken || storedRefresh;

        if (!nextAccess) {
          return null;
        }

        this.setTokens(nextAccess, nextRefresh);
        return nextAccess;
      } catch {
        return null;
      } finally {
        this.refreshPromise = null;
      }
    })();

    return this.refreshPromise;
  }

  async request<T>(endpoint: string, options: RequestInit = {}, allowRetry: boolean = true): Promise<T> {
    const normalizedEndpoint = endpoint.startsWith('/') ? endpoint : `/${endpoint}`;
    const url = `${this.baseUrl}${normalizedEndpoint}`;

    // Khôi phục token từ storage nếu RAM chưa có
    if (!this.token) {
      const savedToken = await storageService.getToken();
      if (savedToken) {
        this.token = savedToken;
      }
    }
    if (!this.refreshToken) {
      const savedRefresh = await storageService.getRefreshToken();
      if (savedRefresh) {
        this.refreshToken = savedRefresh;
      }
    }

    const headers: Record<string, string> = {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      ...(options.headers as Record<string, string>),
    };

    if (this.token) {
      headers['Authorization'] = `Bearer ${this.token}`;
    }

    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 15000);

    try {
      const response = await fetch(url, {
        ...options,
        headers,
        signal: controller.signal,
      });

      clearTimeout(timeoutId);

      if (response.status === 401) {
        const shouldSkipRefresh = AUTH_SKIP_REFRESH_PATHS.some((path) => normalizedEndpoint.startsWith(path));
        if (allowRetry && !shouldSkipRefresh) {
          const refreshedToken = await this.tryRefreshAccessToken();
          if (refreshedToken) {
            return await this.request<T>(endpoint, options, false);
          }
        }

        if (!shouldSkipRefresh) {
          console.warn(`[ApiClient] 401 Unauthorized on ${endpoint}. Triggering logout interceptor.`);
          this.handleUnauthorized();
          throw new Error('Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.');
        }

        let authErrorMessage = 'Thông tin đăng nhập không chính xác.';
        try {
          const errorData = await response.json();
          if (errorData?.message) {
            authErrorMessage = errorData.message;
          }
        } catch {
          // Ignore non-JSON 401 error body
        }
        throw new Error(authErrorMessage);
      }

      if (!response.ok) {
        let errorMessage = `HTTP Error ${response.status}: ${response.statusText}`;
        try {
          const errorData = await response.json();
          if (errorData?.errors && typeof errorData.errors === 'object') {
            const firstFieldErrors = Object.values(errorData.errors)[0];
            if (Array.isArray(firstFieldErrors) && typeof firstFieldErrors[0] === 'string') {
              errorMessage = firstFieldErrors[0];
            } else if (errorData?.message) {
              errorMessage = errorData.message;
            }
          } else if (errorData?.message) {
            errorMessage = errorData.message;
          } else if (errorData?.error) {
            errorMessage = errorData.error;
          }
        } catch {
          // Response body was not JSON
        }
        throw new Error(errorMessage);
      }

      if (response.status === 204) {
        return {} as T;
      }

      return await response.json();
    } catch (error: any) {
      clearTimeout(timeoutId);
      if (error?.name === 'AbortError') {
        throw new Error('Yêu cầu hết thời gian chờ (Timeout 15s). Vui lòng thử lại.');
      }
      console.warn(`[ApiClient] Request to ${endpoint} failed:`, error?.message);
      throw error;
    }
  }

  get<T>(endpoint: string) {
    return this.request<T>(endpoint, { method: 'GET' });
  }

  post<T>(endpoint: string, body?: any) {
    return this.request<T>(endpoint, {
      method: 'POST',
      body: body ? JSON.stringify(body) : undefined,
    });
  }

  put<T>(endpoint: string, body?: any) {
    return this.request<T>(endpoint, {
      method: 'PUT',
      body: body ? JSON.stringify(body) : undefined,
    });
  }

  patch<T>(endpoint: string, body?: any) {
    return this.request<T>(endpoint, {
      method: 'PATCH',
      body: body !== undefined ? JSON.stringify(body) : undefined,
    });
  }

  delete<T>(endpoint: string) {
    return this.request<T>(endpoint, { method: 'DELETE' });
  }
}

export const apiClient = new ApiClient(ENV.API_BASE_URL);
