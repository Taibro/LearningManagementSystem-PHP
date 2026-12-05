/**
 * Centralized API Endpoints cho hệ thống LMS Mobile
 */
export const API_ENDPOINTS = {
  AUTH: {
    SCHOOLS_ACTIVE: '/schools/active',
    LOGIN: '/auth/login',
    REGISTER: '/auth/register',
    LOGOUT: '/auth/logout',
    REFRESH_TOKEN: '/auth/refresh',
    ME: '/auth/me',
    CHANGE_PASSWORD: '/auth/change-password',
  },
  CATALOG: {
    SEMESTERS: '/semesters',
    COURSES: '/courses',
    BRANCHES: '/branches',
    ROOMS: '/rooms',
    CLASSES: '/classes',
  },
  STUDENT: {
    PROFILE: '/student/profile',
    OVERVIEW: '/student/overview',
    INFO: '/student/info',
  },
  SCHEDULE: {
    WEEKLY: '/schedules/weekly',
    PROGRESS: '/schedules/progress',
    NEXT_CLASS: '/schedules/next-class',
    ATTENDANCE_STATS: '/attendance/summary',
    CHECK_IN: '/attendance/check-in',
  },
  ACADEMIC: {
    GRADES: '/academic/grades',
    CONDUCT: '/academic/conduct',
    SCHOLARSHIPS: '/academic/scholarships',
    CURRICULUM: '/academic/curriculum',
    ACHIEVEMENTS: '/academic/achievements',
  },
  COURSE_REG: {
    LIST: '/course-registrations',
    ENROLLED: '/course-registrations/enrolled',
    DROP: (classId: string) => `/course-registrations/${encodeURIComponent(classId)}`,
    WAITLIST_JOIN: '/course-registrations/waitlist',
    WAITLIST_LEAVE: (classId: string) =>
      `/course-registrations/waitlist/${encodeURIComponent(classId)}`,
  },
  MATERIALS: {
    BY_CLASS: (classId: string) => `/classes/${encodeURIComponent(classId)}/materials`,
  },
  EVALUATIONS: {
    LIST: '/evaluations',
    SUBMIT: '/evaluations',
  },
  FINANCE: {
    RECEIPTS: '/student/receipts',
    TRANSACTIONS: '/student/transactions',
    DEBT_DETAIL: '/student/debt-detail',
    PAYMENT_INIT: '/student/payment/init',
  },
  UTILITIES: {
    NOTIFICATIONS: '/notifications',
    NEWS: '/student/news',
    SURVEYS: '/evaluations',
    CHATBOT: '/student/chatbot',
  },
  CHAT: {
    CONVERSATIONS: '/chat/conversations',
    MESSAGES: (conversationId: number | string) =>
      `/chat/conversations/${encodeURIComponent(String(conversationId))}/messages`,
    READ: (conversationId: number | string) =>
      `/chat/conversations/${encodeURIComponent(String(conversationId))}/read`,
    MUTE: (conversationId: number | string) =>
      `/chat/conversations/${encodeURIComponent(String(conversationId))}/mute`,
    ATTACHMENT_DOWNLOAD: (conversationId: number | string, uploadId: number) =>
      `/chat/conversations/${encodeURIComponent(String(conversationId))}/attachments/${uploadId}/download-url`,
    DELETE_MESSAGE: (messageId: number) => `/chat/messages/${messageId}`,
  },
  DEVICES: {
    REGISTER: '/devices/register',
    UNREGISTER: (deviceId: string) => `/devices/${encodeURIComponent(deviceId)}`,
  },
  NOTIFICATIONS: {
    LIST: '/notifications',
    MARK_READ: (notificationId: string) => `/notifications/${encodeURIComponent(notificationId)}/read`,
    MARK_ALL_READ: '/notifications/read-all',
  },
} as const;
