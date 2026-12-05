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
    CHANGE_PASSWORD: '/student/change-password',
  },
  STUDENT: {
    PROFILE: '/student/profile',
    OVERVIEW: '/student/overview',
    INFO: '/student/info',
  },
  SCHEDULE: {
    WEEKLY: '/student/weekly-schedule',
    PROGRESS: '/student/progress-schedule',
    NEXT_CLASS: '/student/next-class',
    ATTENDANCE: '/student/attendance',
    ATTENDANCE_STATS: '/student/attendance-stats',
  },
  ACADEMIC: {
    GRADES: '/student/grades',
    CURRICULUM: '/student/curriculum',
    ACHIEVEMENTS: '/student/achievements',
    COURSE_REG: '/student/course-reg',
  },
  FINANCE: {
    RECEIPTS: '/student/receipts',
    TRANSACTIONS: '/student/transactions',
    DEBT_DETAIL: '/student/debt-detail',
    PAYMENT_INIT: '/student/payment/init',
  },
  UTILITIES: {
    NOTIFICATIONS: '/student/notifications',
    NEWS: '/student/news',
    SURVEYS: '/student/surveys',
    CHATBOT: '/student/chatbot',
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

