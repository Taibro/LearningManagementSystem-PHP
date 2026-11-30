import { ENV } from '../config/env';
import { apiClient } from './client';
import { API_ENDPOINTS } from '../constants';
import {
  mockStudentProfile,
  mockStudentOverview,
  mockNextClass,
  mockWeeklySchedule,
  mockSemesterSummaries,
  mockConductScores,
  mockTransactions,
  mockReceipts,
  mockNewsList,
  mockSurveys,
  mockCurriculumSemesters,
  mockAttendanceCourses,
  mockAchievements,
} from '../data/mockData';
import {
  AuthTokenResponse,
  AuthUserProfileResponse,
  RefreshTokenResponse,
  SchoolOption,
  StudentProfile,
  StudentOverview,
  ScheduleItem,
  SemesterSummary,
  ConductScore,
  Transaction,
  Receipt,
  NewsItem,
  SurveyItem,
  CurriculumSemester,
  AttendanceCourseStat,
  AchievementItem,
} from '../types/student.types';

const DEFAULT_SCHOOL_OPTIONS: SchoolOption[] = [
  {
    id: 1,
    value: ENV.SCHOOL_CODE,
    code: ENV.SCHOOL_CODE,
    label: 'Trường ĐH Công Thương TP.HCM (HUIT)',
    name: 'Trường ĐH Công Thương TP.HCM',
  },
];

interface BackendStudentProfileDto {
  id: number;
  studentCode: string;
  fullName: string;
  gender?: string | null;
  dateOfBirth?: string | null;
  citizenIdNumber?: string | null;
  email: string;
  phone?: string | null;
  address?: string | null;
  avatarUrl?: string | null;
  className?: string | null;
  major?: string | null;
  degreeLevel?: string | null;
  trainingType?: string | null;
  departmentId?: number | null;
  departmentName?: string | null;
  enrollmentYear?: number | string | null;
  enrollmentStatus?: string | null;
  schoolName?: string | null;
}

function mapBackendStudentProfile(raw: BackendStudentProfileDto): StudentProfile {
  const enrollmentYearNum = raw.enrollmentYear ? Number(raw.enrollmentYear) : NaN;
  const currentYear = new Date().getFullYear();
  const yearLevel = Number.isFinite(enrollmentYearNum)
    ? Math.max(1, currentYear - enrollmentYearNum + 1)
    : 1;

  return {
    studentCode: raw.studentCode || '',
    fullName: raw.fullName || '',
    email: raw.email || '',
    phone: raw.phone || '',
    gender: raw.gender === 'FEMALE' ? 'FEMALE' : 'MALE',
    birthDate: raw.dateOfBirth || '',
    idCard: raw.citizenIdNumber || '',
    birthPlace: raw.address || '',
    className: raw.className || '',
    majorName: raw.major || '',
    facultyName: raw.departmentName || '',
    enrollmentYear: raw.enrollmentYear ? String(raw.enrollmentYear) : '',
    trainingDuration: 4,
    yearLevel,
    avatarUrl: raw.avatarUrl ?? null,
    schoolName: raw.schoolName ?? null,
    role: 'STUDENT',
  };
}

export const studentApi = {
  getActiveSchools: async (): Promise<SchoolOption[]> => {
    if (ENV.USE_MOCK_DATA) {
      return DEFAULT_SCHOOL_OPTIONS;
    }
    return await apiClient.get<SchoolOption[]>(API_ENDPOINTS.AUTH.SCHOOLS_ACTIVE);
  },

  login: async (
    loginCode: string,
    password: string,
    schoolCode?: string
  ): Promise<AuthTokenResponse> => {
    if (ENV.USE_MOCK_DATA) {
      await new Promise((resolve) => setTimeout(resolve, 350));
      if (password === 'wrong') {
        throw new Error('Mật khẩu không chính xác.');
      }
      const resolvedSchool = schoolCode || ENV.SCHOOL_CODE;
      const mockToken = `mock_jwt_token_${loginCode}_${Date.now()}`;
      return {
        token: mockToken,
        accessToken: mockToken,
        refreshToken: `mock_refresh_${loginCode}_${Date.now()}`,
        expiresIn: 900,
        id: 1,
        userId: 1,
        usersId: null,
        keycloakId: null,
        userCode: loginCode,
        studentCode: loginCode,
        teacherCode: null,
        fullName: mockStudentProfile.fullName,
        email: mockStudentProfile.email,
        phone: mockStudentProfile.phone,
        avatarUrl: null,
        role: 'STUDENT',
        roles: ['STUDENT'],
        schoolId: 1,
        schoolCode: resolvedSchool,
        schoolName: ENV.SCHOOL_NAME,
        require2fa: false,
        requireSetup: false,
      };
    }

    return await apiClient.post<AuthTokenResponse>(API_ENDPOINTS.AUTH.LOGIN, {
      loginCode,
      password,
      userType: 'STUDENT',
      school: schoolCode || ENV.SCHOOL_CODE,
    });
  },

  refreshToken: async (refreshToken: string): Promise<RefreshTokenResponse> => {
    return await apiClient.post<RefreshTokenResponse>(API_ENDPOINTS.AUTH.REFRESH_TOKEN, {
      refreshToken,
    });
  },

  logout: async (refreshToken?: string | null): Promise<void> => {
    if (ENV.USE_MOCK_DATA) {
      return;
    }
    await apiClient.post(API_ENDPOINTS.AUTH.LOGOUT, {
      refreshToken: refreshToken || null,
    });
  },

  getMe: async (): Promise<AuthUserProfileResponse> => {
    if (ENV.USE_MOCK_DATA) {
      return {
        id: 1,
        userId: 1,
        usersId: null,
        keycloakId: null,
        fullName: mockStudentProfile.fullName,
        email: mockStudentProfile.email,
        phone: mockStudentProfile.phone,
        avatarUrl: null,
        role: 'STUDENT',
        roles: ['STUDENT'],
        schoolId: 1,
        schoolCode: ENV.SCHOOL_CODE,
        schoolName: ENV.SCHOOL_NAME,
        studentCode: mockStudentProfile.studentCode,
        teacherCode: null,
      };
    }
    return await apiClient.get<AuthUserProfileResponse>(API_ENDPOINTS.AUTH.ME);
  },

  changePassword: async (payload: {
    currentPassword: string;
    newPassword: string;
    confirmPassword: string;
  }): Promise<{ success: boolean; message: string }> => {
    if (ENV.USE_MOCK_DATA) {
      await new Promise((resolve) => setTimeout(resolve, 350));
      if (payload.currentPassword === 'wrong') {
        throw new Error('Mật khẩu hiện tại không chính xác.');
      }
      return { success: true, message: 'Đổi mật khẩu thành công!' };
    }
    return await apiClient.put<{ success: boolean; message: string }>(
      API_ENDPOINTS.AUTH.CHANGE_PASSWORD,
      payload
    );
  },

  getProfile: async (): Promise<StudentProfile> => {
    if (ENV.USE_MOCK_DATA) return mockStudentProfile;
    const raw = await apiClient.get<BackendStudentProfileDto>(API_ENDPOINTS.STUDENT.PROFILE);
    return mapBackendStudentProfile(raw);
  },

  getOverview: async (): Promise<StudentOverview> => {
    if (ENV.USE_MOCK_DATA) return mockStudentOverview;
    return await apiClient.get<StudentOverview>(API_ENDPOINTS.STUDENT.OVERVIEW);
  },

  getNextClass: async (): Promise<ScheduleItem | null> => {
    if (ENV.USE_MOCK_DATA) return mockNextClass;
    return await apiClient.get<ScheduleItem | null>(API_ENDPOINTS.SCHEDULE.NEXT_CLASS);
  },

  getSchedule: async (): Promise<ScheduleItem[]> => {
    if (ENV.USE_MOCK_DATA) return mockWeeklySchedule;
    return await apiClient.get<ScheduleItem[]>(API_ENDPOINTS.SCHEDULE.WEEKLY);
  },

  getAttendanceCourses: async (): Promise<AttendanceCourseStat[]> => {
    if (ENV.USE_MOCK_DATA) return mockAttendanceCourses;
    return await apiClient.get<AttendanceCourseStat[]>(API_ENDPOINTS.SCHEDULE.ATTENDANCE_STATS);
  },

  getGrades: async (): Promise<SemesterSummary[]> => {
    if (ENV.USE_MOCK_DATA) return mockSemesterSummaries;
    return await apiClient.get<SemesterSummary[]>(API_ENDPOINTS.ACADEMIC.GRADES);
  },

  getConductScores: async (): Promise<ConductScore[]> => {
    if (ENV.USE_MOCK_DATA) return mockConductScores;
    return await apiClient.get<ConductScore[]>('/student/conduct');
  },

  getTransactions: async (): Promise<Transaction[]> => {
    if (ENV.USE_MOCK_DATA) return mockTransactions;
    return await apiClient.get<Transaction[]>(API_ENDPOINTS.FINANCE.TRANSACTIONS);
  },

  getReceipts: async (): Promise<Receipt[]> => {
    if (ENV.USE_MOCK_DATA) return mockReceipts;
    return await apiClient.get<Receipt[]>(API_ENDPOINTS.FINANCE.RECEIPTS);
  },

  getNews: async (): Promise<NewsItem[]> => {
    if (ENV.USE_MOCK_DATA) return mockNewsList;
    return await apiClient.get<NewsItem[]>(API_ENDPOINTS.UTILITIES.NEWS);
  },

  getSurveys: async (): Promise<SurveyItem[]> => {
    if (ENV.USE_MOCK_DATA) return mockSurveys;
    return await apiClient.get<SurveyItem[]>(API_ENDPOINTS.UTILITIES.SURVEYS);
  },

  getCurriculum: async (): Promise<CurriculumSemester[]> => {
    if (ENV.USE_MOCK_DATA) return mockCurriculumSemesters;
    return await apiClient.get<CurriculumSemester[]>(API_ENDPOINTS.ACADEMIC.CURRICULUM);
  },

  getAchievements: async (): Promise<AchievementItem[]> => {
    if (ENV.USE_MOCK_DATA) return mockAchievements;
    return await apiClient.get<AchievementItem[]>(API_ENDPOINTS.ACADEMIC.ACHIEVEMENTS);
  },
};
