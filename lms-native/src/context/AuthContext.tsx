import React, { createContext, useContext, useState, useEffect, ReactNode, useCallback } from 'react';
import { AuthTokenResponse, StudentProfile } from '../types/student.types';
import { storageService } from '../services/storage';
import { apiClient } from '../api/client';
import { studentApi } from '../api/studentApi';
import { ENV } from '../config/env';
import {
  registerDevicePushToken,
  unregisterDevicePushToken,
} from '../services/notifications/pushNotificationService';

export interface AuthContextType {
  user: StudentProfile | null;
  token: string | null;
  isAuthenticated: boolean;
  isLoading: boolean;
  savedStudentCode: string;
  savedSchoolCode: string;
  rememberMe: boolean;
  login: (
    studentCode: string,
    password: string,
    rememberMe?: boolean,
    schoolCode?: string
  ) => Promise<boolean>;
  logout: () => Promise<void>;
  updateProfile: (profile: Partial<StudentProfile>) => void;
}

const AuthContext = createContext<AuthContextType | undefined>(undefined);

function mapAuthToFallbackProfile(authData: AuthTokenResponse, loginCode: string): StudentProfile {
  return {
    studentCode: authData.studentCode || authData.userCode || loginCode,
    fullName: authData.fullName || '',
    email: authData.email || '',
    phone: authData.phone || '',
    gender: 'MALE',
    birthDate: '',
    idCard: '',
    birthPlace: '',
    className: '',
    majorName: '',
    facultyName: '',
    enrollmentYear: '',
    trainingDuration: 4,
    yearLevel: 1,
    avatarUrl: authData.avatarUrl ?? null,
    schoolCode: authData.schoolCode ?? null,
    schoolName: authData.schoolName ?? null,
    role: authData.role,
  };
}

export const AuthProvider: React.FC<{ children: ReactNode }> = ({ children }) => {
  const [user, setUser] = useState<StudentProfile | null>(null);
  const [token, setToken] = useState<string | null>(null);
  const [isAuthenticated, setIsAuthenticated] = useState<boolean>(false);
  const [isLoading, setIsLoading] = useState<boolean>(true);
  const [savedStudentCode, setSavedStudentCode] = useState<string>('');
  const [savedSchoolCode, setSavedSchoolCode] = useState<string>(ENV.SCHOOL_CODE);
  const [rememberMe, setRememberMe] = useState<boolean>(false);

  const clearLocalSession = useCallback(async () => {
    setToken(null);
    setUser(null);
    setIsAuthenticated(false);
    apiClient.setTokens(null, null);
    await Promise.all([
      storageService.removeToken(),
      storageService.removeRefreshToken(),
      storageService.removeUser(),
    ]);
  }, []);

  const logout = useCallback(async () => {
    const refreshToken = apiClient.getRefreshToken() || (await storageService.getRefreshToken());
    try {
      await unregisterDevicePushToken();
    } catch {
      // Best-effort device push token revocation
    }
    try {
      await studentApi.logout(refreshToken);
    } catch {
      // Best-effort server session revocation; always clear local session
    } finally {
      await clearLocalSession();
    }
  }, [clearLocalSession]);

  const updateProfile = useCallback((updates: Partial<StudentProfile>) => {
    setUser((prev) => {
      if (!prev) return null;
      const updated = { ...prev, ...updates };
      storageService.setUser(updated).catch(() => {});
      return updated;
    });
  }, []);

  useEffect(() => {
    let isMounted = true;

    const restoreSession = async () => {
      try {
        const [savedCreds, savedToken, savedRefreshToken, savedUser] = await Promise.all([
          storageService.getSavedStudentCode(),
          storageService.getToken(),
          storageService.getRefreshToken(),
          storageService.getUser<StudentProfile>(),
        ]);

        if (!isMounted) return;

        if (savedCreds.rememberMe && savedCreds.studentCode) {
          setSavedStudentCode(savedCreds.studentCode);
          setRememberMe(true);
        }
        if (savedCreds.schoolCode) {
          setSavedSchoolCode(savedCreds.schoolCode);
        }

        if (savedToken && savedUser) {
          apiClient.setTokens(savedToken, savedRefreshToken);

          if (!ENV.USE_MOCK_DATA) {
            try {
              const me = await studentApi.getMe();
              if (!isMounted) return;
              const syncedUser: StudentProfile = {
                ...savedUser,
                studentCode: me.studentCode || savedUser.studentCode,
                fullName: me.fullName || savedUser.fullName,
                email: me.email || savedUser.email,
                phone: me.phone || savedUser.phone,
                avatarUrl: me.avatarUrl ?? savedUser.avatarUrl ?? null,
                schoolCode: me.schoolCode ?? savedUser.schoolCode ?? null,
                schoolName: me.schoolName ?? savedUser.schoolName ?? null,
                role: me.role,
              };
              const latestToken = apiClient.getToken() || savedToken;
              setToken(latestToken);
              setUser(syncedUser);
              setIsAuthenticated(true);
              await storageService.setUser(syncedUser);
              registerDevicePushToken().catch(() => {});
            } catch {
              if (!isMounted) return;
              await clearLocalSession();
            }
          } else {
            setToken(savedToken);
            setUser(savedUser);
            setIsAuthenticated(true);
          }
        } else {
          setToken(null);
          setUser(null);
          setIsAuthenticated(false);
        }
      } catch (err) {
        console.warn('[AuthProvider] Restore session error:', err);
        if (isMounted) {
          setIsAuthenticated(false);
        }
      } finally {
        if (isMounted) setIsLoading(false);
      }
    };

    restoreSession();

    const unsubscribe = apiClient.onUnauthorized(() => {
      clearLocalSession();
    });

    return () => {
      isMounted = false;
      unsubscribe();
    };
  }, [clearLocalSession]);

  const login = useCallback(
    async (
      studentCode: string,
      password: string,
      remember: boolean = true,
      schoolCode: string = ENV.SCHOOL_CODE
    ): Promise<boolean> => {
      setIsLoading(true);
      try {
        const authData = await studentApi.login(studentCode, password, schoolCode);
        const authToken = authData?.accessToken || authData?.token;
        if (!authToken) {
          return false;
        }

        const refreshToken = authData.refreshToken ?? null;
        apiClient.setTokens(authToken, refreshToken);

        let profile = mapAuthToFallbackProfile(authData, studentCode);
        if (!ENV.USE_MOCK_DATA) {
          try {
            const fullProfile = await studentApi.getProfile();
            profile = {
              ...fullProfile,
              schoolCode: authData.schoolCode ?? fullProfile.schoolCode ?? schoolCode,
              schoolName: authData.schoolName || fullProfile.schoolName,
              avatarUrl: fullProfile.avatarUrl ?? authData.avatarUrl ?? null,
              role: authData.role,
            };
          } catch {
            // Keep auth fallback profile if /student/profile fails
          }
        }

        setToken(authToken);
        setUser(profile);
        setIsAuthenticated(true);

        await Promise.all([
          storageService.setToken(authToken),
          refreshToken ? storageService.setRefreshToken(refreshToken) : storageService.removeRefreshToken(),
          storageService.setUser(profile),
          storageService.saveStudentCode(studentCode, remember, schoolCode),
        ]);

        setSavedStudentCode(remember ? studentCode : '');
        setSavedSchoolCode(remember ? schoolCode : ENV.SCHOOL_CODE);
        setRememberMe(remember);
        registerDevicePushToken().catch(() => {});
        return true;
      } catch (err) {
        console.warn('[AuthProvider] Login failed:', err);
        throw err;
      } finally {
        setIsLoading(false);
      }
    },
    []
  );

  return (
    <AuthContext.Provider
      value={{
        user,
        token,
        isAuthenticated,
        isLoading,
        savedStudentCode,
        savedSchoolCode,
        rememberMe,
        login,
        logout,
        updateProfile,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
};

export const useAuth = (): AuthContextType => {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error('useAuth must be used within an AuthProvider');
  }
  return context;
};
