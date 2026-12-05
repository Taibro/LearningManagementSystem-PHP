export interface SchoolOption {
  id: number;
  value: string;
  code: string;
  label: string;
  name: string;
}

export interface AuthTokenResponse {
  token: string | null;
  accessToken: string | null;
  refreshToken: string | null;
  expiresIn: number | null;
  id: number;
  userId: number;
  usersId: string | null;
  keycloakId: string | null;
  userCode: string;
  studentCode: string | null;
  teacherCode: string | null;
  fullName: string;
  email: string;
  phone: string | null;
  avatarUrl: string | null;
  role: string;
  roles: string[];
  schoolId: number;
  schoolCode: string | null;
  schoolName: string;
  require2fa: boolean;
  requireSetup: boolean;
}

export interface AuthUserProfileResponse {
  id: number;
  userId: number;
  usersId: string | null;
  keycloakId: string | null;
  fullName: string;
  email: string;
  phone: string | null;
  avatarUrl: string | null;
  role: string;
  roles: string[];
  schoolId: number;
  schoolCode: string | null;
  schoolName: string | null;
  studentCode: string | null;
  teacherCode: string | null;
}

export interface RefreshTokenResponse {
  token: string;
  accessToken: string;
  refreshToken: string;
  expiresIn: number;
}

export interface StudentProfile {
  studentCode: string;
  fullName: string;
  email: string;
  phone: string;
  gender: 'MALE' | 'FEMALE';
  birthDate: string;
  idCard: string;
  birthPlace: string;
  className: string;
  majorName: string;
  facultyName: string;
  enrollmentYear: string;
  trainingDuration: number;
  yearLevel: number;
  avatarUrl?: string | null;
  schoolCode?: string | null;
  schoolName?: string | null;
  role?: string;
}

export interface StudentOverview {
  fullName: string;
  yearLevel: number;
  academicYear: string;
  trainingDuration: number;
  gpa4: number;
  gpa10: number;
  classification: string;
  creditsRegistered: number;
  creditsAccumulated: number;
  creditsDebt: number;
  percentDebt: number;
  creditsRequired: number;
}

export interface ScheduleItem {
  id: string;
  subjectName: string;
  classCode: string;
  period: string;        // e.g. "Tiết 7 - 11"
  room: string;          // e.g. "A110 - Phòng máy tính"
  lecturer: string;      // e.g. "Đặng Đức Trung"
  date: string;          // YYYY-MM-DD
  type?: 'online' | 'practice' | 'theory';
}

export interface SubjectGrade {
  subjectCode: string;
  subjectName: string;
  credits: number;
  midterm?: number;
  final?: number;
  average?: number;
  letterGrade?: string;
}

export interface SemesterSummary {
  semesterLabel: string; // e.g. "HK2 (2025 - 2026)"
  gpa: number;
  conductScore: number;
  classification: string;
  status: string;
  subjects: SubjectGrade[];
}

export interface ConductDetail {
  title: string;
  maxScore: number;
  achievedScore: number;
}

export interface ConductScore {
  semester: string;
  totalScore: number;
  classification: string;
  details: ConductDetail[];
}

export interface AttendanceCourseStat {
  code: string;
  name: string;
  total: number;
  attended: number;
  excused: number;
  absent: number;
  percent: number;
}

export interface Transaction {
  id: string;
  type: string;
  dateTime: string;
  amount: number;
  status: 'SUCCESS' | 'CANCELLED';
}

export interface Receipt {
  receiptNumber: string;
  dateTime: string;
  collector: string;
  amount: number;
  hasInvoice: boolean;
}

export interface NewsItem {
  id: string;
  title: string;
  date: string;
  category: string;
  imageUrl: string;
  summary?: string;
  content?: string;
}

export interface SurveyItem {
  id: string;
  classId?: string;
  classCode?: string;
  courseName?: string;
  teacherName?: string | null;
  title: string;
  deadline: string;
  isCompleted: boolean;
}

export interface CurriculumSubject {
  code: string;
  name: string;
  credits: number;
  type: 'Bắt buộc' | 'Tự chọn';
  prerequisite?: string;
  isCompleted?: boolean;
}

export interface CurriculumSemester {
  semester: number;
  totalCredits: number;
  subjects: CurriculumSubject[];
}

export interface AchievementItem {
  id: string;
  title: string;
  semester: string;
  decision: string;
  amount: string;
  icon: string;
  color: string;
  bg: string;
}

export interface ChatMessage {
  id: string;
  text: string;
  sender: 'user' | 'bot';
  timestamp: string;
}

export interface SemesterOption {
  id: string;
  numericId: number;
  code: string;
  name: string;
  startDate: string;
  endDate: string;
  isCurrent: boolean;
}

export interface NotificationItem {
  id: string;
  title: string;
  message: string;
  type: string;
  referenceType?: string | null;
  referenceId?: number | null;
  isRead: boolean;
  readAt?: string | null;
  createdAt: string;
}

export interface NotificationsResponse {
  unreadCount: number;
  items: NotificationItem[];
}

export interface CourseScheduleSlot {
  id: string;
  dayOfWeek: number;
  startPeriod: number;
  endPeriod: number;
  roomCode: string;
  roomName?: string;
}

export interface AvailableClassItem {
  id: string;
  code: string;
  name?: string | null;
  status: string;
  maxStudents: number;
  enrolledCount: number;
  availableSlots: number;
  isEnrolled: boolean;
  canEnroll: boolean;
  ineligibleReason?: string | null;
  course: {
    id: string;
    code: string;
    name: string;
    credits: number;
  };
  teacher: {
    id: string;
    teacherCode: string;
    fullName?: string | null;
  };
  schedules: CourseScheduleSlot[];
}

export interface AvailableCourseRegistrationsPayload {
  semester: {
    id: string;
    code: string;
    name: string;
  };
  enrollmentType: string;
  currentCredits: number;
  maxCredits: number;
  classes: AvailableClassItem[];
}

export interface EnrolledClassItem {
  enrollmentId: string;
  enrollmentType: string;
  enrolledAt: string;
  classId: string;
  classCode: string;
  className?: string | null;
  course: {
    id: string;
    code: string;
    name: string;
    credits: number;
  };
  teacherName?: string | null;
  schedules: CourseScheduleSlot[];
}

export interface ClassMaterialItem {
  id: string;
  numericId: number;
  title: string;
  description?: string | null;
  fileType?: string | null;
  fileSize: number;
  downloadUrl?: string | null;
  createdAt: string;
}

export interface AttendanceCheckInResult {
  status?: string;
  message?: string;
  classCode?: string;
  attendanceDate?: string;
}

export interface ClassChatConversation {
  id: number;
  conversationUuid: string;
  classId: number | null;
  type: string;
  name: string;
  lastMessageId: number | null;
  lastMessagePreview: string | null;
  lastMessageAt: string | null;
  myRole: string;
  isMuted: boolean;
  unreadCount: number;
}

export interface ClassChatAttachment {
  uploadId: number;
  uploadUuid: string;
  originalName: string;
  mimeType: string;
  fileSize: number;
  downloadUrl: string | null;
}

export interface ClassChatMessage {
  id: number;
  conversationId: number;
  senderId: number;
  senderName: string;
  clientMessageId: string;
  replyToMessageId: number | null;
  messageType: string;
  content: string | null;
  attachments: ClassChatAttachment[];
  editedAt?: string | null;
  deletedAt?: string | null;
  createdAt: string;
}

