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
  SemesterOption,
  NotificationsResponse,
  AvailableCourseRegistrationsPayload,
  EnrolledClassItem,
  ClassMaterialItem,
  AttendanceCheckInResult,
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
  departmentName?: string | null;
  enrollmentYear?: number | string | null;
  schoolName?: string | null;
}

interface BackendOverviewDto {
  studentCode: string;
  gpa10?: number | null;
  gpa4?: number | null;
  totalCreditsEarned?: number;
  activeEnrolledClasses?: number;
  conductScore?: number | null;
  conductRank?: string | null;
  academicRank?: string | null;
}

interface BackendWeeklySessionDto {
  scheduleId: string;
  classCode: string;
  course?: { code?: string; name?: string };
  teacher?: { fullName?: string | null };
  roomCode?: string;
  roomName?: string;
  date: string;
  startPeriod: number;
  endPeriod: number;
  sessionType?: string;
}

interface BackendNextClassDto {
  scheduleId: string;
  date: string;
  startPeriod: number;
  endPeriod: number;
  classCode: string;
  courseName: string;
  roomCode: string;
  teacherName?: string | null;
}

interface BackendGradeItemDto {
  courseCode: string;
  courseName: string;
  credits: number;
  semesterCode: string;
  midtermScore?: number | null;
  finalScore?: number | null;
  totalScore?: number | null;
  gradeLetter?: string | null;
}

interface BackendGradeSummaryDto {
  semesterCode: string;
  semesterName?: string | null;
  gpa4?: number | null;
  academicRank?: string | null;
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
    const res = await apiClient.post<{ message?: string }>(API_ENDPOINTS.AUTH.CHANGE_PASSWORD, {
      currentPassword: payload.currentPassword,
      newPassword: payload.newPassword,
      newPassword_confirmation: payload.confirmPassword,
    });
    return { success: true, message: res?.message || 'Đổi mật khẩu thành công!' };
  },

  getProfile: async (): Promise<StudentProfile> => {
    if (ENV.USE_MOCK_DATA) return mockStudentProfile;
    const raw = await apiClient.get<BackendStudentProfileDto>(API_ENDPOINTS.STUDENT.PROFILE);
    return mapBackendStudentProfile(raw);
  },

  getOverview: async (): Promise<StudentOverview> => {
    if (ENV.USE_MOCK_DATA) return mockStudentOverview;
    const raw = await apiClient.get<BackendOverviewDto>(API_ENDPOINTS.STUDENT.OVERVIEW);
    const creditsAccumulated = Number(raw.totalCreditsEarned ?? 0);
    return {
      fullName: '',
      yearLevel: 1,
      academicYear: '',
      trainingDuration: 4,
      gpa4: Number(raw.gpa4 ?? 0),
      gpa10: Number(raw.gpa10 ?? 0),
      classification: raw.academicRank || 'Đang cập nhật',
      creditsRegistered: Number(raw.activeEnrolledClasses ?? 0) * 3,
      creditsAccumulated,
      creditsDebt: 0,
      percentDebt: 0,
      creditsRequired: 150,
    };
  },

  getNextClass: async (): Promise<ScheduleItem | null> => {
    if (ENV.USE_MOCK_DATA) return mockNextClass;
    const res = await apiClient.get<{ nextClass: BackendNextClassDto | null }>(
      API_ENDPOINTS.SCHEDULE.NEXT_CLASS
    );
    const nxt = res?.nextClass;
    if (!nxt) return null;
    return {
      id: nxt.scheduleId,
      subjectName: nxt.courseName,
      classCode: nxt.classCode,
      period: `Tiết ${nxt.startPeriod} - ${nxt.endPeriod}`,
      room: nxt.roomCode,
      lecturer: nxt.teacherName || 'Đang cập nhật',
      date: nxt.date,
      type: 'theory',
    };
  },

  getSchedule: async (date?: string): Promise<ScheduleItem[]> => {
    if (ENV.USE_MOCK_DATA) return mockWeeklySchedule;
    const query = date
      ? `${API_ENDPOINTS.SCHEDULE.WEEKLY}?date=${encodeURIComponent(date)}&view=STUDENT`
      : `${API_ENDPOINTS.SCHEDULE.WEEKLY}?view=STUDENT`;
    const res = await apiClient.get<{ sessions: BackendWeeklySessionDto[] }>(query);
    return (res?.sessions ?? []).map((s) => ({
      id: s.scheduleId,
      subjectName: s.course?.name || s.classCode,
      classCode: s.classCode,
      period: `Tiết ${s.startPeriod} - ${s.endPeriod}`,
      room: s.roomCode ? `${s.roomCode}${s.roomName ? ` - ${s.roomName}` : ''}` : s.roomName || '',
      lecturer: s.teacher?.fullName || 'Đang cập nhật',
      date: s.date,
      type: s.sessionType === 'PRACTICE' || s.sessionType === 'LAB' ? 'practice' : 'theory',
    }));
  },

  getAttendanceCourses: async (): Promise<AttendanceCourseStat[]> => {
    if (ENV.USE_MOCK_DATA) return mockAttendanceCourses;
    const res = await apiClient.get<{ items: {
      classCode: string;
      courseName: string;
      present: number;
      late: number;
      excused: number;
      absent: number;
      totalRecorded: number;
    }[] }>(API_ENDPOINTS.SCHEDULE.ATTENDANCE_STATS);

    return (res?.items ?? []).map((item) => {
      const attended = Number(item.present ?? 0) + Number(item.late ?? 0);
      const total = Number(item.totalRecorded ?? 0);
      return {
        code: item.classCode,
        name: item.courseName,
        total,
        attended,
        excused: Number(item.excused ?? 0),
        absent: Number(item.absent ?? 0),
        percent: total > 0 ? Math.round((attended / total) * 100) : 100,
      };
    });
  },

  checkInAttendance: async (payload: {
    qrToken: string;
    deviceFingerprint: string;
    latitude?: number;
    longitude?: number;
  }): Promise<AttendanceCheckInResult> => {
    if (ENV.USE_MOCK_DATA) {
      return { status: 'PRESENT', message: 'Điểm danh mẫu thành công!' };
    }
    return await apiClient.post<AttendanceCheckInResult>(API_ENDPOINTS.SCHEDULE.CHECK_IN, payload);
  },

  getGrades: async (): Promise<SemesterSummary[]> => {
    if (ENV.USE_MOCK_DATA) return mockSemesterSummaries;
    const res = await apiClient.get<{
      items: BackendGradeItemDto[];
      summaries: BackendGradeSummaryDto[];
    }>(API_ENDPOINTS.ACADEMIC.GRADES);

    const summaryByCode = new Map<string, BackendGradeSummaryDto>();
    (res?.summaries ?? []).forEach((s) => summaryByCode.set(s.semesterCode, s));

    const grouped = new Map<string, SemesterSummary>();
    (res?.items ?? []).forEach((item) => {
      const code = item.semesterCode || 'Học kỳ hiện tại';
      if (!grouped.has(code)) {
        const sum = summaryByCode.get(code);
        grouped.set(code, {
          semesterLabel: sum?.semesterName || code,
          gpa: Number(sum?.gpa4 ?? 0),
          conductScore: 0,
          classification: sum?.academicRank || 'Đang cập nhật',
          status: 'Đang tổng hợp',
          subjects: [],
        });
      }
      grouped.get(code)!.subjects.push({
        subjectCode: item.courseCode,
        subjectName: item.courseName,
        credits: Number(item.credits ?? 0),
        midterm: item.midtermScore != null ? Number(item.midtermScore) : undefined,
        final: item.finalScore != null ? Number(item.finalScore) : undefined,
        average: item.totalScore != null ? Number(item.totalScore) : undefined,
        letterGrade: item.gradeLetter || undefined,
      });
    });

    return Array.from(grouped.values());
  },

  getConductScores: async (): Promise<ConductScore[]> => {
    if (ENV.USE_MOCK_DATA) return mockConductScores;
    const res = await apiClient.get<{
      items: {
        semesterName?: string | null;
        semesterCode?: string | null;
        conductScore?: number | null;
        conductRank?: string | null;
      }[];
    }>(API_ENDPOINTS.ACADEMIC.CONDUCT);

    return (res?.items ?? []).map((item) => ({
      semester: item.semesterName || item.semesterCode || 'Học kỳ',
      totalScore: Number(item.conductScore ?? 0),
      classification: item.conductRank || 'Chưa xếp loại',
      details: [],
    }));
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
    const res = await apiClient.get<NotificationsResponse>(API_ENDPOINTS.NOTIFICATIONS.LIST);
    return (res?.items ?? []).slice(0, 6).map((n) => ({
      id: n.id,
      title: n.title,
      date: n.createdAt ? new Date(n.createdAt).toLocaleDateString('vi-VN') : '',
      category: n.type || 'THÔNG BÁO',
      imageUrl: 'https://placehold.co/300x200/1E40AF/FFFFFF?text=LMS',
      summary: n.message,
      content: n.message,
    }));
  },

  getSurveys: async (): Promise<SurveyItem[]> => {
    if (ENV.USE_MOCK_DATA) return mockSurveys;
    const res = await apiClient.get<{
      items: {
        classId: string;
        classCode: string;
        courseName: string;
        teacherName?: string | null;
        hasEvaluated: boolean;
      }[];
    }>(API_ENDPOINTS.EVALUATIONS.LIST);

    return (res?.items ?? []).map((item) => ({
      id: item.classId,
      classId: item.classId,
      classCode: item.classCode,
      courseName: item.courseName,
      teacherName: item.teacherName,
      title: `Đánh giá học phần ${item.courseName} (${item.classCode})`,
      deadline: 'Cuối học kỳ',
      isCompleted: Boolean(item.hasEvaluated),
    }));
  },

  submitEvaluation: async (payload: {
    classId: string;
    criteria1: number;
    criteria2: number;
    criteria3: number;
    criteria4: number;
    criteria5: number;
    comments?: string;
  }): Promise<{ id: string; averageRating: number }> => {
    return await apiClient.post<{ id: string; averageRating: number }>(
      API_ENDPOINTS.EVALUATIONS.SUBMIT,
      payload
    );
  },

  getCurriculum: async (): Promise<CurriculumSemester[]> => {
    if (ENV.USE_MOCK_DATA) return mockCurriculumSemesters;
    const res = await apiClient.get<{
      items: {
        semesterNumber: number;
        isMandatory: boolean;
        completionStatus: string;
        course: { code: string; name: string; credits: number };
      }[];
    }>(API_ENDPOINTS.ACADEMIC.CURRICULUM);

    const bySemester = new Map<number, CurriculumSemester>();
    (res?.items ?? []).forEach((cc) => {
      const semNum = Number(cc.semesterNumber || 1);
      if (!bySemester.has(semNum)) {
        bySemester.set(semNum, { semester: semNum, totalCredits: 0, subjects: [] });
      }
      const bucket = bySemester.get(semNum)!;
      const credits = Number(cc.course?.credits ?? 0);
      bucket.totalCredits += credits;
      bucket.subjects.push({
        code: cc.course?.code || '',
        name: cc.course?.name || '',
        credits,
        type: cc.isMandatory ? 'Bắt buộc' : 'Tự chọn',
        isCompleted: cc.completionStatus === 'PASSED',
      });
    });

    return Array.from(bySemester.values()).sort((a, b) => a.semester - b.semester);
  },

  getAchievements: async (): Promise<AchievementItem[]> => {
    if (ENV.USE_MOCK_DATA) return mockAchievements;
    const res = await apiClient.get<{
      items: {
        id: string;
        semesterCode?: string | null;
        semesterName?: string | null;
        academicRank?: string | null;
        conductRank?: string | null;
        gpa4?: number | null;
        isEligibleScholarship?: boolean;
        scholarshipType?: string | null;
      }[];
    }>(API_ENDPOINTS.ACADEMIC.ACHIEVEMENTS);

    return (res?.items ?? []).map((item) => ({
      id: item.id,
      title: item.isEligibleScholarship
        ? `Học bổng ${item.scholarshipType || 'Khuyến khích học tập'}`
        : `Học lực ${item.academicRank || '—'} • RL ${item.conductRank || '—'}`,
      semester: item.semesterName || item.semesterCode || 'Học kỳ',
      decision: `GPA ${item.gpa4 != null ? Number(item.gpa4).toFixed(2) : '—'}`,
      amount: item.isEligibleScholarship ? 'Đủ điều kiện xét' : 'Thành tích học tập',
      icon: item.isEligibleScholarship ? 'trophy' : 'ribbon',
      color: item.isEligibleScholarship ? '#D97706' : '#2563EB',
      bg: item.isEligibleScholarship ? '#FFFBEB' : '#EFF6FF',
    }));
  },

  getNotifications: async (): Promise<NotificationsResponse> => {
    if (ENV.USE_MOCK_DATA) {
      return { unreadCount: 0, items: [] };
    }
    return await apiClient.get<NotificationsResponse>(API_ENDPOINTS.NOTIFICATIONS.LIST);
  },

  markNotificationRead: async (notificationId: string): Promise<void> => {
    if (ENV.USE_MOCK_DATA) return;
    await apiClient.patch(API_ENDPOINTS.NOTIFICATIONS.MARK_READ(notificationId), {});
  },

  markAllNotificationsRead: async (): Promise<void> => {
    if (ENV.USE_MOCK_DATA) return;
    await apiClient.patch(API_ENDPOINTS.NOTIFICATIONS.MARK_ALL_READ, {});
  },

  getSemesters: async (): Promise<SemesterOption[]> => {
    if (ENV.USE_MOCK_DATA) return [];
    const res = await apiClient.get<{ items: SemesterOption[] }>(API_ENDPOINTS.CATALOG.SEMESTERS);
    return res?.items ?? [];
  },

  getAvailableCourseRegistrations: async (
    semesterId: string,
    type: string = 'NORMAL'
  ): Promise<AvailableCourseRegistrationsPayload> => {
    return await apiClient.get<AvailableCourseRegistrationsPayload>(
      `${API_ENDPOINTS.COURSE_REG.LIST}?semesterId=${encodeURIComponent(semesterId)}&type=${encodeURIComponent(type)}`
    );
  },

  getEnrolledCourses: async (semesterId?: string): Promise<EnrolledClassItem[]> => {
    if (ENV.USE_MOCK_DATA) return [];
    const url = semesterId
      ? `${API_ENDPOINTS.COURSE_REG.ENROLLED}?semesterId=${encodeURIComponent(semesterId)}`
      : API_ENDPOINTS.COURSE_REG.ENROLLED;
    const res = await apiClient.get<{ items: EnrolledClassItem[] }>(url);
    return res?.items ?? [];
  },

  enrollCourse: async (classId: string, enrollmentType: string = 'NORMAL') => {
    return await apiClient.post(API_ENDPOINTS.COURSE_REG.LIST, { classId, enrollmentType });
  },

  dropCourse: async (classId: string) => {
    return await apiClient.delete(API_ENDPOINTS.COURSE_REG.DROP(classId));
  },

  joinWaitlist: async (classId: string) => {
    return await apiClient.post(API_ENDPOINTS.COURSE_REG.WAITLIST_JOIN, { classId });
  },

  leaveWaitlist: async (classId: string) => {
    return await apiClient.delete(API_ENDPOINTS.COURSE_REG.WAITLIST_LEAVE(classId));
  },

  getClassMaterials: async (classId: string): Promise<ClassMaterialItem[]> => {
    const res = await apiClient.get<{ items: ClassMaterialItem[] }>(
      API_ENDPOINTS.MATERIALS.BY_CLASS(classId)
    );
    return res?.items ?? [];
  },
};
