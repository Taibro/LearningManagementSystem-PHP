import axios from 'axios';
import { API_BASE_URL, getPortalRequestConfig } from '../config/apiConfig';

const cfg = () => getPortalRequestConfig('admin');

function mapDepartment(d) {
  return {
    ...d,
    numericId: d.id,
    id: d.departments_id || d.id,
    isActive: d.isActive ?? d.is_active ?? true,
  };
}

function mapBranch(b) {
  return {
    ...b,
    numericId: b.id,
    id: b.school_branches_id || b.id,
    isActive: b.isActive ?? b.is_active ?? true,
  };
}

function mapRoom(r) {
  return {
    ...r,
    numericId: r.id,
    id: r.rooms_id || r.id,
    branchId: r.branch_id ?? r.branchId ?? null,
    schoolBranchId: r.branch_id ?? r.schoolBranchId ?? '',
    roomNumber: r.code || r.roomNumber || '',
    roomType: r.room_type || r.roomType || 'LECTURE',
    isActive: r.isActive ?? r.is_active ?? true,
  };
}

function mapAcademicYear(ay) {
  return {
    ...ay,
    numericId: ay.id,
    id: ay.academic_years_id || ay.id,
    startDate: ay.startDate || (ay.start_date ? String(ay.start_date).slice(0, 10) : ''),
    endDate: ay.endDate || (ay.end_date ? String(ay.end_date).slice(0, 10) : ''),
    isCurrent: ay.isCurrent ?? ay.is_current ?? false,
    isActive: ay.isActive ?? ay.is_current ?? ay.is_active ?? true,
  };
}

function mapSemester(s) {
  return {
    ...s,
    numericId: s.numericId ?? s.id,
    id: s.semesters_id || s.id,
    academicYearId: s.academicYearId ?? s.academic_year_id,
    startDate: s.startDate || (s.start_date ? String(s.start_date).slice(0, 10) : ''),
    endDate: s.endDate || (s.end_date ? String(s.end_date).slice(0, 10) : ''),
    isCurrent: s.isCurrent ?? s.is_current ?? false,
    isActive: s.isActive ?? s.is_current ?? s.is_active ?? true,
  };
}

function mapCourse(c) {
  return {
    ...c,
    numericId: c.numericId ?? c.id,
    id: c.courses_id || c.id,
    departmentId: c.departmentId ?? c.department_id ?? '',
    totalPeriods: c.totalPeriods ?? c.total_periods ?? 45,
    theoryPeriods: c.theoryPeriods ?? c.theory_periods ?? 30,
    practicePeriods: c.practicePeriods ?? c.practice_periods ?? 15,
    theorySessions: c.theoryPeriods ?? c.theory_periods ?? 30,
    practicalSessions: c.practicePeriods ?? c.practice_periods ?? 15,
    totalSessions: c.totalPeriods ?? c.total_periods ?? 45,
    isActive: c.isActive ?? c.is_active ?? true,
  };
}

export const getDashboardStats = () =>
  axios.get(`${API_BASE_URL}/school-admin/dashboard/stats`, cfg()).then((res) => res.data);

// Departments
export const getDepartments = () =>
  axios
    .get(`${API_BASE_URL}/school-admin/departments`, cfg())
    .then((res) => (res.data?.items ?? []).map(mapDepartment));
export const createDepartment = (payload) =>
  axios.post(`${API_BASE_URL}/school-admin/departments`, payload, cfg()).then((res) => res.data);
export const updateDepartment = (id, payload) =>
  axios.put(`${API_BASE_URL}/school-admin/departments/${encodeURIComponent(id)}`, payload, cfg()).then((res) => res.data);
export const deleteDepartment = (id) =>
  axios.delete(`${API_BASE_URL}/school-admin/departments/${encodeURIComponent(id)}`, cfg()).then((res) => res.data);

// School Branches
export const getBranches = () =>
  axios
    .get(`${API_BASE_URL}/school-admin/school-branches`, cfg())
    .then((res) => (res.data?.items ?? []).map(mapBranch));
export const createBranch = (payload) =>
  axios.post(`${API_BASE_URL}/school-admin/school-branches`, payload, cfg()).then((res) => res.data);
export const updateBranch = (id, payload) =>
  axios.put(`${API_BASE_URL}/school-admin/school-branches/${encodeURIComponent(id)}`, payload, cfg()).then((res) => res.data);
export const deleteBranch = (id) =>
  axios.delete(`${API_BASE_URL}/school-admin/school-branches/${encodeURIComponent(id)}`, cfg()).then((res) => res.data);

// Rooms
export const getRooms = () =>
  axios
    .get(`${API_BASE_URL}/school-admin/rooms`, cfg())
    .then((res) => (res.data?.items ?? []).map(mapRoom));
export const getCatalogRooms = () =>
  axios.get(`${API_BASE_URL}/rooms`, cfg()).then((res) => res.data?.items ?? []);
export const createRoom = (payload) =>
  axios.post(`${API_BASE_URL}/school-admin/rooms`, payload, cfg()).then((res) => res.data);
export const updateRoom = (id, payload) =>
  axios.put(`${API_BASE_URL}/school-admin/rooms/${encodeURIComponent(id)}`, payload, cfg()).then((res) => res.data);
export const deleteRoom = (id) =>
  axios.delete(`${API_BASE_URL}/school-admin/rooms/${encodeURIComponent(id)}`, cfg()).then((res) => res.data);

// Academic Years
export const getAcademicYears = () =>
  axios
    .get(`${API_BASE_URL}/school-admin/academic-years`, cfg())
    .then((res) => (res.data?.items ?? []).map(mapAcademicYear));
export const createAcademicYear = (payload) =>
  axios.post(`${API_BASE_URL}/school-admin/academic-years`, payload, cfg()).then((res) => res.data);
export const updateAcademicYear = (id, payload) =>
  axios.put(`${API_BASE_URL}/school-admin/academic-years/${encodeURIComponent(id)}`, payload, cfg()).then((res) => res.data);
export const deleteAcademicYear = (id) =>
  axios.delete(`${API_BASE_URL}/school-admin/academic-years/${encodeURIComponent(id)}`, cfg()).then((res) => res.data);

// Semesters
export const getSemesters = () =>
  axios
    .get(`${API_BASE_URL}/school-admin/semesters`, cfg())
    .then((res) => (res.data?.items ?? []).map(mapSemester));
export const getCatalogSemesters = () =>
  axios.get(`${API_BASE_URL}/semesters`, cfg()).then((res) => res.data?.items ?? []);
export const createSemester = (payload) =>
  axios.post(`${API_BASE_URL}/school-admin/semesters`, payload, cfg()).then((res) => res.data);
export const updateSemester = (id, payload) =>
  axios.put(`${API_BASE_URL}/school-admin/semesters/${encodeURIComponent(id)}`, payload, cfg()).then((res) => res.data);
export const deleteSemester = (id) =>
  axios.delete(`${API_BASE_URL}/school-admin/semesters/${encodeURIComponent(id)}`, cfg()).then((res) => res.data);

// Courses
export const getCourses = () =>
  axios
    .get(`${API_BASE_URL}/school-admin/courses`, cfg())
    .then((res) => (res.data?.items ?? []).map(mapCourse));
export const getCatalogCourses = () =>
  axios.get(`${API_BASE_URL}/courses`, cfg()).then((res) => res.data?.items ?? []);
export const createCourse = (payload) =>
  axios.post(`${API_BASE_URL}/school-admin/courses`, payload, cfg()).then((res) => res.data);
export const updateCourse = (id, payload) =>
  axios.put(`${API_BASE_URL}/school-admin/courses/${encodeURIComponent(id)}`, payload, cfg()).then((res) => res.data);
export const deleteCourse = (id) =>
  axios.delete(`${API_BASE_URL}/school-admin/courses/${encodeURIComponent(id)}`, cfg()).then((res) => res.data);

// Classes & Catalog Teachers
export const getCatalogTeachers = () =>
  axios.get(`${API_BASE_URL}/teachers`, cfg()).then((res) => res.data?.items ?? []);
export const getClasses = (params = {}) =>
  axios.get(`${API_BASE_URL}/classes`, { ...cfg(), params }).then((res) => res.data?.items ?? []);
export const createClass = (payload) =>
  axios.post(`${API_BASE_URL}/classes`, payload, cfg()).then((res) => res.data);
export const updateClass = (id, payload) =>
  axios.put(`${API_BASE_URL}/school-admin/classes/${encodeURIComponent(id)}`, payload, cfg()).then((res) => res.data);
export const deleteClass = (id) =>
  axios.delete(`${API_BASE_URL}/school-admin/classes/${encodeURIComponent(id)}`, cfg()).then((res) => res.data);
export const cancelClass = (classId) =>
  axios.post(`${API_BASE_URL}/classes/${encodeURIComponent(classId)}/cancel`, {}, cfg()).then((res) => res.data);

// Users & Roles
export const getRoles = () =>
  axios.get(`${API_BASE_URL}/school-admin/roles`, cfg()).then((res) => res.data?.items ?? []);
export const getUsers = () =>
  axios.get(`${API_BASE_URL}/school-admin/users`, cfg()).then((res) => res.data?.items ?? []);
export const createUser = (payload) =>
  axios.post(`${API_BASE_URL}/school-admin/users`, payload, cfg()).then((res) => res.data);
export const updateUser = (id, payload) =>
  axios.put(`${API_BASE_URL}/school-admin/users/${encodeURIComponent(id)}`, payload, cfg()).then((res) => res.data);
export const resetUserPassword = (id, newPassword) =>
  axios
    .post(`${API_BASE_URL}/school-admin/users/${encodeURIComponent(id)}/reset-password`, newPassword ? { newPassword } : {}, cfg())
    .then((res) => res.data);
export const updateUserStatus = (id, isActive) =>
  axios
    .patch(`${API_BASE_URL}/school-admin/users/${encodeURIComponent(id)}/status`, { isActive }, cfg())
    .then((res) => res.data);
export const deleteUser = (id) =>
  axios.delete(`${API_BASE_URL}/school-admin/users/${encodeURIComponent(id)}`, cfg()).then((res) => res.data);

// Students
export const getStudents = () =>
  axios.get(`${API_BASE_URL}/school-admin/students`, cfg()).then((res) => res.data?.items ?? []);
export const getStudentDetail = (id) =>
  axios.get(`${API_BASE_URL}/school-admin/students/${encodeURIComponent(id)}/detail`, cfg()).then((res) => res.data);
export const createStudent = (payload) =>
  axios.post(`${API_BASE_URL}/school-admin/students`, payload, cfg()).then((res) => res.data);
export const updateStudent = (id, payload) =>
  axios.put(`${API_BASE_URL}/school-admin/students/${encodeURIComponent(id)}`, payload, cfg()).then((res) => res.data);
export const resetStudentPassword = (id, newPassword) =>
  axios
    .post(`${API_BASE_URL}/school-admin/students/${encodeURIComponent(id)}/reset-password`, newPassword ? { newPassword } : {}, cfg())
    .then((res) => res.data);
export const deleteStudent = (id) =>
  axios.delete(`${API_BASE_URL}/school-admin/students/${encodeURIComponent(id)}`, cfg()).then((res) => res.data);

// Teachers
export const getTeachers = () =>
  axios.get(`${API_BASE_URL}/school-admin/teachers`, cfg()).then((res) => res.data?.items ?? []);
export const createTeacher = (payload) =>
  axios.post(`${API_BASE_URL}/school-admin/teachers`, payload, cfg()).then((res) => res.data);
export const updateTeacher = (id, payload) =>
  axios.put(`${API_BASE_URL}/school-admin/teachers/${encodeURIComponent(id)}`, payload, cfg()).then((res) => res.data);
export const deleteTeacher = (id) =>
  axios.delete(`${API_BASE_URL}/school-admin/teachers/${encodeURIComponent(id)}`, cfg()).then((res) => res.data);

// Schedules
export const getAdminSchedules = (params = {}) =>
  axios.get(`${API_BASE_URL}/school-admin/schedules`, { ...cfg(), params }).then((res) => res.data?.items ?? []);
export const createSchedule = (payload) =>
  axios.post(`${API_BASE_URL}/school-admin/schedules`, payload, cfg()).then((res) => res.data);
export const updateSchedule = (id, payload) =>
  axios.put(`${API_BASE_URL}/school-admin/schedules/${encodeURIComponent(id)}`, payload, cfg()).then((res) => res.data);
export const deleteSchedule = (id) =>
  axios.delete(`${API_BASE_URL}/school-admin/schedules/${encodeURIComponent(id)}`, cfg()).then((res) => res.data);

// Enrollments
export const getEnrollments = () =>
  axios.get(`${API_BASE_URL}/school-admin/enrollments`, cfg()).then((res) => res.data?.items ?? []);
export const createEnrollment = (payload) =>
  axios.post(`${API_BASE_URL}/school-admin/enrollments`, payload, cfg()).then((res) => res.data);
export const updateEnrollment = (id, payload) =>
  axios.put(`${API_BASE_URL}/school-admin/enrollments/${encodeURIComponent(id)}`, payload, cfg()).then((res) => res.data);
export const deleteEnrollment = (id) =>
  axios.delete(`${API_BASE_URL}/school-admin/enrollments/${encodeURIComponent(id)}`, cfg()).then((res) => res.data);

// Grades & Attendance
export const getClassGrades = (classId) =>
  axios.get(`${API_BASE_URL}/classes/${encodeURIComponent(classId)}/grades`, cfg()).then((res) => res.data);
export const getGradeSummaries = (params = {}) =>
  axios.get(`${API_BASE_URL}/school-admin/grades`, { ...cfg(), params }).then((res) => res.data?.items ?? []);
export const recalculateGrades = (semesterId) =>
  axios.post(`${API_BASE_URL}/school-admin/grades/recalculate`, { semesterId }, cfg()).then((res) => res.data);
export const updateGradeSummary = (id, payload) =>
  axios.put(`${API_BASE_URL}/school-admin/grades/${encodeURIComponent(id)}`, payload, cfg()).then((res) => res.data);

export const getAttendanceRecords = (scheduleId, date) =>
  axios
    .get(`${API_BASE_URL}/attendance/schedules/${encodeURIComponent(scheduleId)}/records`, {
      ...cfg(),
      params: date ? { date } : {},
    })
    .then((res) => res.data);
export const createAttendanceRecord = (payload) =>
  axios.post(`${API_BASE_URL}/school-admin/attendance`, payload, cfg()).then((res) => res.data);
export const updateAttendanceRecord = (id, payload) =>
  axios.put(`${API_BASE_URL}/school-admin/attendance/${encodeURIComponent(id)}`, payload, cfg()).then((res) => res.data);
export const deleteAttendanceRecord = (id) =>
  axios.delete(`${API_BASE_URL}/school-admin/attendance/${encodeURIComponent(id)}`, cfg()).then((res) => res.data);

// Notifications & Broadcast
export const getNotifications = () =>
  axios.get(`${API_BASE_URL}/notifications`, cfg()).then((res) => res.data?.items ?? []);
export const markNotificationRead = (notificationId) =>
  axios.patch(`${API_BASE_URL}/notifications/${encodeURIComponent(notificationId)}/read`, {}, cfg()).then((res) => res.data);
export const getAdminNotifications = (params = {}) =>
  axios.get(`${API_BASE_URL}/school-admin/notifications`, { ...cfg(), params }).then((res) => res.data?.items ?? []);
export const broadcastNotification = (payload) =>
  axios.post(`${API_BASE_URL}/school-admin/notifications/broadcast`, payload, cfg()).then((res) => res.data);
export const deleteAdminNotification = (id) =>
  axios.delete(`${API_BASE_URL}/school-admin/notifications/${encodeURIComponent(id)}`, cfg()).then((res) => res.data);

// School Settings
export const getSchoolSettings = () =>
  axios.get(`${API_BASE_URL}/school-admin/settings`, cfg()).then((res) => res.data);
export const updateSchoolSettings = (payload) =>
  axios.put(`${API_BASE_URL}/school-admin/settings`, payload, cfg()).then((res) => res.data);

// Batch Timetable Scheduling (Solver)
export const batchGenerateTimetable = (semesterId, payload) =>
  axios
    .post(`${API_BASE_URL}/school-admin/semesters/${encodeURIComponent(semesterId)}/batch-generate`, payload, cfg())
    .then((res) => res.data);
export const getTimetableJob = (jobId) =>
  axios.get(`${API_BASE_URL}/school-admin/timetable-jobs/${encodeURIComponent(jobId)}`, cfg()).then((res) => res.data);
export const getTimetableDrafts = (jobId, status = '') =>
  axios
    .get(`${API_BASE_URL}/school-admin/timetable-jobs/${encodeURIComponent(jobId)}/drafts`, {
      ...cfg(),
      params: status ? { status } : {},
    })
    .then((res) => res.data);
export const updateTimetableDraftItem = (jobId, itemId, payload) =>
  axios
    .put(`${API_BASE_URL}/school-admin/timetable-jobs/${encodeURIComponent(jobId)}/drafts/${itemId}`, payload, cfg())
    .then((res) => res.data);
export const publishTimetableJob = (jobId) =>
  axios
    .post(`${API_BASE_URL}/school-admin/timetable-jobs/${encodeURIComponent(jobId)}/publish`, {}, cfg())
    .then((res) => res.data);
export const discardTimetableJob = (jobId) =>
  axios
    .delete(`${API_BASE_URL}/school-admin/timetable-jobs/${encodeURIComponent(jobId)}`, cfg())
    .then((res) => res.data);
