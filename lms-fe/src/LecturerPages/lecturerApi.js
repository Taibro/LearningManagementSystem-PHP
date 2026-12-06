import axios from 'axios';
import { API_BASE_URL, getPortalRequestConfig } from '../config/apiConfig';

const cfg = () => getPortalRequestConfig('lecturer');

export const getDashboardStats = () =>
  axios.get(`${API_BASE_URL}/lecturer/dashboard/stats`, cfg()).then((res) => res.data);

export const getProfile = () =>
  axios.get(`${API_BASE_URL}/lecturer/profile`, cfg()).then((res) => res.data);

export const updateProfile = (payload) =>
  axios.put(`${API_BASE_URL}/lecturer/profile`, payload, cfg()).then((res) => res.data);

export const getSemesters = () =>
  axios.get(`${API_BASE_URL}/semesters`, cfg()).then((res) => res.data?.items ?? []);

export const getClasses = (params = {}) =>
  axios
    .get(`${API_BASE_URL}/classes`, { ...cfg(), params: { mine: 1, ...params } })
    .then((res) => res.data?.items ?? []);

export const getWeeklySchedule = (date) => {
  const params = { view: 'LECTURER', ...(date ? { date } : {}) };
  return axios
    .get(`${API_BASE_URL}/schedules/weekly`, { ...cfg(), params })
    .then((res) => res.data);
};

export const getProgressSchedule = (semesterId) => {
  const params = semesterId ? { semesterId } : {};
  return axios
    .get(`${API_BASE_URL}/schedules/progress`, { ...cfg(), params })
    .then((res) => res.data?.items ?? []);
};

export const openQrSession = (scheduleId, payload = {}) =>
  axios
    .post(`${API_BASE_URL}/attendance/schedules/${encodeURIComponent(scheduleId)}/qr-session`, payload, cfg())
    .then((res) => res.data);

export const getQrToken = (scheduleId, date) =>
  axios
    .get(`${API_BASE_URL}/attendance/schedules/${encodeURIComponent(scheduleId)}/qr-token`, {
      ...cfg(),
      params: date ? { date } : {},
    })
    .then((res) => res.data);

export const getAttendanceRecords = (scheduleId, date) =>
  axios
    .get(`${API_BASE_URL}/attendance/schedules/${encodeURIComponent(scheduleId)}/records`, {
      ...cfg(),
      params: date ? { date } : {},
    })
    .then((res) => res.data);

export const saveAttendanceRecords = (scheduleId, payload) =>
  axios
    .put(`${API_BASE_URL}/attendance/schedules/${encodeURIComponent(scheduleId)}/records/bulk`, payload, cfg())
    .then((res) => res.data);

export const getAttendanceSummary = (semesterId) =>
  axios
    .get(`${API_BASE_URL}/attendance/summary`, {
      ...cfg(),
      params: semesterId ? { semesterId } : {},
    })
    .then((res) => res.data?.items ?? []);

export const getClassGrades = (classId) =>
  axios
    .get(`${API_BASE_URL}/classes/${encodeURIComponent(classId)}/grades`, cfg())
    .then((res) => res.data);

export const updateClassGrades = (classId, grades) =>
  axios
    .put(`${API_BASE_URL}/classes/${encodeURIComponent(classId)}/grades`, { grades }, cfg())
    .then((res) => res.data);

export const lockClassGrades = (classId) =>
  axios
    .post(`${API_BASE_URL}/classes/${encodeURIComponent(classId)}/grades/lock`, {}, cfg())
    .then((res) => res.data);

export const getClassMaterials = (classId) =>
  axios
    .get(`${API_BASE_URL}/classes/${encodeURIComponent(classId)}/materials`, cfg())
    .then((res) => res.data?.items ?? []);

export const createClassMaterial = (classId, payload) =>
  axios
    .post(`${API_BASE_URL}/classes/${encodeURIComponent(classId)}/materials`, payload, cfg())
    .then((res) => res.data);

export const deleteClassMaterial = (classId, materialId) =>
  axios
    .delete(`${API_BASE_URL}/classes/${encodeURIComponent(classId)}/materials/${encodeURIComponent(materialId)}`, cfg())
    .then((res) => res.data);

export const getDeclarations = () =>
  axios.get(`${API_BASE_URL}/lecturer/declarations`, cfg()).then((res) => res.data?.items ?? []);

export const createDeclaration = (payload) =>
  axios.post(`${API_BASE_URL}/lecturer/declarations`, payload, cfg()).then((res) => res.data);

export const getSalaries = ({ year, month } = {}) =>
  axios
    .get(`${API_BASE_URL}/lecturer/salaries`, {
      ...cfg(),
      params: { ...(year ? { year } : {}), ...(month ? { month } : {}) },
    })
    .then((res) => res.data?.items ?? []);

export const getEvaluationDashboard = () =>
  axios.get(`${API_BASE_URL}/lecturer/evaluations/dashboard`, cfg()).then((res) => res.data);

export const getNotifications = () =>
  axios.get(`${API_BASE_URL}/notifications`, cfg()).then((res) => res.data);
