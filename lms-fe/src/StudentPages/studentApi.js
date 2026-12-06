import axios from 'axios';
import { API_BASE_URL, getPortalRequestConfig } from '../config/apiConfig';

const BASE_URL = `${API_BASE_URL}/student`;

const getHeaders = () => getPortalRequestConfig('student');

function mapBackendSessionType(sessionType) {
  const normalized = String(sessionType || '').toUpperCase();
  if (normalized === 'PRACTICE' || normalized === 'LAB') return 'LAB';
  if (normalized === 'THEORY' || normalized === 'REGULAR') return 'REGULAR';
  return normalized || 'OTHER';
}

function mapBackendDayOfWeekToLegacy(dayOfWeek) {
  // Backend: 2=Monday..7=Saturday, 8=Sunday. Legacy WeeklySchedule.jsx uses 1=Sunday, 2..7=Mon..Sat.
  const n = Number(dayOfWeek);
  return n === 8 ? 1 : n;
}

// ── PROFILE & OVERVIEW ───────────────────────────────────────────────────────
export const getProfile = () =>
  axios.get(`${BASE_URL}/profile`, getHeaders()).then((res) => res.data);

export const updateProfile = (payload) =>
  axios.put(`${BASE_URL}/profile`, payload, getHeaders()).then((res) => res.data);

export const uploadStudentAvatar = async (file) => {
  if (!file) throw new Error('Vui lòng chọn tệp ảnh.');
  const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
  if (!allowedTypes.includes(file.type)) {
    throw new Error('Chỉ hỗ trợ ảnh định dạng JPG, PNG hoặc WEBP.');
  }
  if (file.size > 5 * 1024 * 1024) {
    throw new Error('Dung lượng ảnh tối đa 5 MB.');
  }

  const config = getHeaders();
  const presignRes = await axios.post(
    `${BASE_URL}/profile/avatar/upload-url`,
    {
      contentType: file.type,
      fileSize: file.size,
      fileName: file.name,
    },
    config
  );

  const { id, presignedUrl, method, requiredHeaders } = presignRes.data;
  const putRes = await fetch(presignedUrl, {
    method: method || 'PUT',
    headers: {
      'Content-Type': file.type,
      ...(requiredHeaders || {}),
    },
    body: file,
  });

  if (!putRes.ok) {
    throw new Error(`Không thể tải ảnh lên Cloudflare R2 (HTTP ${putRes.status}).`);
  }

  await axios.post(`${API_BASE_URL}/uploads/${id}/confirm`, {}, config);
  const dlRes = await axios.get(`${BASE_URL}/profile/avatar/download-url`, {
    ...config,
    params: { disposition: 'inline' },
  });
  return dlRes.data?.downloadUrl || null;
};

export const getOverview = () =>
  axios.get(`${BASE_URL}/overview`, getHeaders()).then((res) => res.data);

// ── WEEKLY SCHEDULE ──────────────────────────────────────────────────────────
export const getWeeklySchedule = (date) => {
  const params = { view: 'STUDENT', ...(date ? { date } : {}) };
  return axios
    .get(`${API_BASE_URL}/schedules/weekly`, { ...getHeaders(), params })
    .then((res) => {
      const sessions = res.data?.sessions ?? [];
      return sessions.map((s) => ({
        scheduleId: s.scheduleId,
        classId: s.classId,
        classCode: s.classCode,
        className: s.className,
        courseCode: s.course?.code || '',
        courseName: s.course?.name || '',
        credits: s.course?.credits ?? 0,
        teacherName: s.teacher?.fullName || '',
        roomName: s.roomCode ? `${s.roomCode}${s.roomName ? ` - ${s.roomName}` : ''}` : s.roomName || '',
        roomCode: s.roomCode || '',
        date: s.date,
        dayOfWeek: mapBackendDayOfWeekToLegacy(s.dayOfWeek),
        startPeriod: s.startPeriod,
        endPeriod: s.endPeriod,
        startTime: s.startTime,
        endTime: s.endTime,
        sessionType: mapBackendSessionType(s.sessionType),
        status: s.status,
        isSubstitute: Boolean(s.isSubstitute),
        exceptionDate: s.exceptionId ? s.date : null,
        exceptionType: s.exceptionType || null,
        substituteTeacherName: s.isSubstitute ? s.teacher?.fullName : null,
      }));
    });
};

// ── PROGRESS SCHEDULE & NEXT CLASS ───────────────────────────────────────────
export const getProgressSchedule = (semesterId) => {
  const params = semesterId && String(semesterId) !== '0' ? { semesterId } : {};
  return axios
    .get(`${API_BASE_URL}/schedules/progress`, { ...getHeaders(), params })
    .then((res) => {
      const items = res.data?.items ?? [];
      return items.map((item) => ({
        scheduleId: item.scheduleId,
        classId: item.classId,
        classCode: item.classCode,
        className: item.className,
        courseCode: item.classCode,
        courseName: item.courseName,
        credits: item.credits ?? '—',
        dayOfWeek: item.dayOfWeek,
        startPeriod: item.startPeriod,
        endPeriod: item.endPeriod,
        startTime: item.startTime,
        endTime: item.endTime,
        sessionType: mapBackendSessionType(item.sessionType),
        roomName: item.roomCode || '—',
        startDate: item.effectiveFrom,
        endDate: item.effectiveTo,
        teacherName: item.teacherName || '—',
      }));
    });
};

export const getNextClass = () =>
  axios
    .get(`${API_BASE_URL}/schedules/next-class`, getHeaders())
    .then((res) => res.data?.nextClass ?? null);

// ── GRADES ───────────────────────────────────────────────────────────────────
export const getGrades = (semesterId) => {
  const params = semesterId ? { semesterId } : {};
  return axios
    .get(`${API_BASE_URL}/academic/grades`, { ...getHeaders(), params })
    .then((res) => {
      const items = res.data?.items ?? [];
      const summariesByCode = new Map(
        (res.data?.summaries ?? []).map((sum) => [sum.semesterCode, sum])
      );
      return items.map((item) => {
        const summary = summariesByCode.get(item.semesterCode);
        return {
          ...item,
          semesterName: summary?.semesterName || item.semesterCode || 'Học kỳ hiện tại',
          gradeAttendance: item.attendanceScore,
          gradeMidterm: item.midtermScore,
          gradeFinal: item.finalScore,
          gradeTotal: item.totalScore != null ? Number(item.totalScore) : null,
          gradeLetter: item.gradeLetter,
        };
      });
    });
};

// ── ATTENDANCE ───────────────────────────────────────────────────────────────
export const getAttendance = (semesterId) => {
  const params = semesterId ? { semesterId } : {};
  return axios
    .get(`${API_BASE_URL}/attendance/summary`, { ...getHeaders(), params })
    .then((res) => {
      const items = res.data?.items ?? [];
      return items.map((item) => ({
        ...item,
        semesterName: item.semesterName || 'Thống kê điểm danh học kỳ',
        credits: item.credits ?? '—',
        absentWithPermission: item.excused ?? 0,
        absentWithoutPermission: item.absent ?? 0,
      }));
    });
};

export const checkInAttendance = ({ qrToken, deviceFingerprint, latitude, longitude }) =>
  axios
    .post(
      `${API_BASE_URL}/attendance/check-in`,
      {
        qrToken,
        deviceFingerprint,
        ...(latitude != null && longitude != null ? { latitude, longitude } : {}),
      },
      getHeaders()
    )
    .then((res) => res.data);

// ── CONDUCT / SCHOLARSHIPS / ACHIEVEMENTS / CURRICULUM ───────────────────────
export const getConduct = () =>
  Promise.all([
    axios.get(`${API_BASE_URL}/academic/conduct`, getHeaders()),
    axios.get(`${API_BASE_URL}/academic/grades`, getHeaders()).catch(() => ({ data: { summaries: [] } })),
  ]).then(([conductRes, gradesRes]) => {
    const summariesByCode = new Map(
      (gradesRes.data?.summaries ?? []).map((s) => [s.semesterCode, s])
    );
    return (conductRes.data?.items ?? []).map((item) => {
      const sum = summariesByCode.get(item.semesterCode);
      return {
        ...item,
        semesterName: item.semesterName || item.semesterCode,
        gpa: sum?.gpa4 ?? sum?.gpa10 ?? null,
        creditsEarned: sum?.creditsEarned ?? null,
        conductGrade: item.conductRank,
      };
    });
  });

export const getScholarships = () =>
  Promise.all([
    axios.get(`${API_BASE_URL}/academic/scholarships`, getHeaders()),
    axios.get(`${API_BASE_URL}/academic/grades`, getHeaders()).catch(() => ({ data: { summaries: [] } })),
  ]).then(([schRes, gradesRes]) => {
    const summariesByCode = new Map(
      (gradesRes.data?.summaries ?? []).map((s) => [s.semesterCode, s])
    );
    return (schRes.data?.items ?? []).map((item) => {
      const sum = summariesByCode.get(item.semesterCode);
      return {
        ...item,
        semesterName: item.semesterName || item.semesterCode,
        gpa: item.gpa4 ?? sum?.gpa4 ?? null,
        totalCredits: sum?.creditsEarned ?? null,
      };
    });
  });

export const getAchievements = () =>
  axios
    .get(`${API_BASE_URL}/academic/achievements`, getHeaders())
    .then((res) => res.data?.items ?? []);

export const getCurriculum = () =>
  axios
    .get(`${API_BASE_URL}/academic/curriculum`, getHeaders())
    .then((res) => res.data?.items ?? []);

// ── SEMESTERS ────────────────────────────────────────────────────────────────
export const getSemesters = () =>
  axios.get(`${API_BASE_URL}/semesters`, getHeaders()).then((res) => res.data?.items ?? []);

// ── NOTIFICATIONS ────────────────────────────────────────────────────────────
export const getNotifications = () =>
  axios.get(`${API_BASE_URL}/notifications`, getHeaders()).then((res) =>
    (res.data?.items ?? []).map((n) => ({
      ...n,
      body: n.body ?? n.message,
    }))
  );

export const markNotificationRead = (notificationId) =>
  axios
    .patch(`${API_BASE_URL}/notifications/${notificationId}/read`, {}, getHeaders())
    .then((res) => res.data);

export const markAllNotificationsRead = () =>
  axios
    .patch(`${API_BASE_URL}/notifications/read-all`, {}, getHeaders())
    .then((res) => res.data);

// ── EVALUATIONS / SURVEYS ────────────────────────────────────────────────────
export const getSurveys = () =>
  axios.get(`${API_BASE_URL}/evaluations`, getHeaders()).then((res) =>
    (res.data?.items ?? []).map((item) => ({
      ...item,
      courseCode: item.classCode,
      semesterName: 'Học kỳ hiện tại',
      isCompleted: Boolean(item.hasEvaluated),
    }))
  );

export const submitSurvey = (payload) => {
  const clamp = (val) => Math.min(5, Math.max(1, Math.round(Number(val ?? 5))));
  return axios
    .post(
      `${API_BASE_URL}/evaluations`,
      {
        classId: payload.classId,
        criteria1: clamp(payload.criteria1 ?? payload.scoreKnowledge),
        criteria2: clamp(payload.criteria2 ?? payload.scoreMethod),
        criteria3: clamp(payload.criteria3 ?? payload.scoreInteraction),
        criteria4: clamp(payload.criteria4 ?? payload.scoreMaterials),
        criteria5: clamp(payload.criteria5 ?? payload.scorePunctuality),
        comments: payload.comments ?? payload.comment ?? '',
      },
      getHeaders()
    )
    .then((res) => res.data);
};

// ── COURSE REGISTRATION & WAITLIST ───────────────────────────────────────────
export const getCourseRegMeta = (semesterId, type = 'NORMAL') => {
  if (!semesterId || String(semesterId) === '0') {
    return Promise.resolve({ classes: [], currentCredits: 0, maxCredits: 0 });
  }
  return axios
    .get(`${API_BASE_URL}/course-registrations`, {
      ...getHeaders(),
      params: { semesterId, type },
    })
    .then((res) => res.data);
};

export const getCourseRegList = (semesterId, type = 'NORMAL') =>
  getCourseRegMeta(semesterId, type).then((data) => {
    const classes = data?.classes ?? [];
    return classes.map((c) => {
      const firstSchedule = c.schedules?.[0] || {};
      return {
        ...c,
        classId: c.id,
        classCode: c.code,
        courseId: c.course?.id,
        courseCode: c.course?.code,
        courseName: c.course?.name,
        credits: c.course?.credits ?? 0,
        teacherName: c.teacher?.fullName || 'Chưa phân công',
        alreadyEnrolled: c.isEnrolled ? 1 : 0,
        dayOfWeek: firstSchedule.dayOfWeek ?? null,
        startPeriod: firstSchedule.startPeriod ?? null,
        endPeriod: firstSchedule.endPeriod ?? null,
        roomNumber: firstSchedule.roomCode || '—',
        building: firstSchedule.roomName || '—',
        currentCredits: data.currentCredits,
        maxCredits: data.maxCredits,
      };
    });
  });

export const registerCourse = (classId, enrollmentType = 'NORMAL') =>
  axios
    .post(`${API_BASE_URL}/course-registrations`, { classId, enrollmentType }, getHeaders())
    .then((res) => res.data);

export const getEnrolledClasses = (semesterId) => {
  const params = semesterId && String(semesterId) !== '0' ? { semesterId } : {};
  return axios
    .get(`${API_BASE_URL}/course-registrations/enrolled`, { ...getHeaders(), params })
    .then((res) => {
      const items = res.data?.items ?? [];
      return items.map((item) => {
        const firstSchedule = item.schedules?.[0] || {};
        return {
          ...item,
          courseCode: item.course?.code,
          courseName: item.course?.name,
          credits: item.course?.credits ?? 0,
          dayOfWeek: firstSchedule.dayOfWeek ?? null,
          startPeriod: firstSchedule.startPeriod ?? null,
          endPeriod: firstSchedule.endPeriod ?? null,
          roomNumber: firstSchedule.roomCode || '—',
          building: 'Cơ sở chính',
        };
      });
    });
};

export const cancelCourseReg = (classId) =>
  axios
    .delete(`${API_BASE_URL}/course-registrations/${encodeURIComponent(classId)}`, getHeaders())
    .then((res) => res.data);

export const joinWaitlist = (classId) =>
  axios
    .post(`${API_BASE_URL}/course-registrations/waitlist`, { classId }, getHeaders())
    .then((res) => res.data);

export const leaveWaitlist = (classId) =>
  axios
    .delete(`${API_BASE_URL}/course-registrations/waitlist/${encodeURIComponent(classId)}`, getHeaders())
    .then((res) => res.data);

// ── CLASS MATERIALS (R2) & AUTH CHANGE PASSWORD ──────────────────────────────
export const getClassMaterials = (classId) =>
  axios
    .get(`${API_BASE_URL}/classes/${encodeURIComponent(classId)}/materials`, getHeaders())
    .then((res) => res.data?.items ?? []);

export const changePassword = ({ currentPassword, newPassword, confirmPassword }) =>
  axios
    .post(
      `${API_BASE_URL}/auth/change-password`,
      {
        currentPassword,
        newPassword,
        newPassword_confirmation: confirmPassword,
      },
      getHeaders()
    )
    .then((res) => res.data);
