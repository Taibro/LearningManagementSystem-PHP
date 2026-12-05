import React, { useState, useEffect, useMemo, useCallback } from 'react';
import { Calendar, RefreshCw, CheckCircle2, AlertTriangle, Save } from 'lucide-react';
import { useLecturerContext } from '../../context/LecturerContext';
import { getAttendanceRecords, saveAttendanceRecords } from '../../lecturerApi';

const DAY_LABELS = {
  2: 'Thứ 2',
  3: 'Thứ 3',
  4: 'Thứ 4',
  5: 'Thứ 5',
  6: 'Thứ 6',
  7: 'Thứ 7',
  8: 'CN',
};

const StudentAttendance = () => {
  const today = new Date().toISOString().split('T')[0];
  const [date, setDate] = useState(today);
  const { classes, activeClass } = useLecturerContext();

  const [selectedClassId, setSelectedClassId] = useState('');
  const [selectedScheduleId, setSelectedScheduleId] = useState('');
  const [students, setStudents] = useState([]);
  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [toast, setToast] = useState({ show: false, msg: '', type: 'success' });

  const showToast = (msg, type = 'success') => {
    setToast({ show: true, msg, type });
    setTimeout(() => setToast({ show: false, msg: '', type: 'success' }), 3000);
  };

  useEffect(() => {
    if (!selectedClassId && (activeClass?.classId || classes.length > 0)) {
      setSelectedClassId(activeClass?.classId || classes[0].classId || classes[0].id);
    }
  }, [activeClass, classes, selectedClassId]);

  const currentClass = useMemo(
    () => classes.find((c) => (c.classId ?? c.id) === selectedClassId) || null,
    [classes, selectedClassId]
  );

  const schedules = useMemo(() => currentClass?.schedules || [], [currentClass]);

  useEffect(() => {
    if (schedules.length > 0 && !schedules.some((s) => s.id === selectedScheduleId)) {
      setSelectedScheduleId(schedules[0].id);
    } else if (schedules.length === 0) {
      setSelectedScheduleId('');
      setStudents([]);
    }
  }, [schedules, selectedScheduleId]);

  const fetchAttendance = useCallback(async () => {
    if (!selectedScheduleId) return;
    setLoading(true);
    try {
      const res = await getAttendanceRecords(selectedScheduleId, date);
      setStudents(res?.items || []);
    } catch (err) {
      console.error('Lỗi lấy danh sách điểm danh:', err);
      setStudents([]);
    } finally {
      setLoading(false);
    }
  }, [selectedScheduleId, date]);

  useEffect(() => {
    if (selectedScheduleId) {
      fetchAttendance();
    }
  }, [selectedScheduleId, fetchAttendance]);

  const handleStatusChange = (studentId, newStatus) => {
    setStudents((prev) =>
      prev.map((st) => (st.studentId === studentId ? { ...st, status: newStatus } : st))
    );
  };

  const handleNoteChange = (studentId, note) => {
    setStudents((prev) =>
      prev.map((st) => (st.studentId === studentId ? { ...st, note } : st))
    );
  };

  const handleSave = async () => {
    if (!selectedScheduleId || students.length === 0) return;
    setSaving(true);
    try {
      await saveAttendanceRecords(selectedScheduleId, {
        attendanceDate: date,
        records: students.map((st) => ({
          studentId: st.studentId,
          status: st.status === 'UNRECORDED' || !st.status ? 'PRESENT' : st.status,
          note: st.note || null,
        })),
      });
      showToast('Đã lưu điểm danh thành công!');
      fetchAttendance();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Có lỗi xảy ra khi lưu điểm danh!', 'error');
    } finally {
      setSaving(false);
    }
  };

  const totalPresent = students.filter((s) => s.status === 'PRESENT').length;
  const totalLate = students.filter((s) => s.status === 'LATE').length;
  const totalAbsent = students.filter((s) => s.status === 'ABSENT').length;
  const presentPercentage =
    students.length > 0 ? Math.round(((totalPresent + totalLate) / students.length) * 100) : 0;

  return (
    <div className="animate-fadeIn relative">
      {toast.show && (
        <div
          style={{
            position: 'fixed',
            top: 24,
            right: 24,
            zIndex: 10000,
            background: toast.type === 'success' ? '#10b981' : '#ef4444',
            color: 'white',
            padding: '14px 24px',
            borderRadius: 8,
            boxShadow: '0 10px 25px rgba(0,0,0,0.2)',
            fontWeight: 600,
            fontSize: 14,
          }}
        >
          {toast.type === 'success' ? (
            <CheckCircle2 className="w-4 h-4 inline-block mr-2" />
          ) : (
            <AlertTriangle className="w-4 h-4 inline-block mr-2" />
          )}
          {toast.msg}
        </div>
      )}

      <div className="mb-6 flex flex-wrap justify-between items-end gap-3">
        <div>
          <h1 className="text-2xl font-bold text-gray-800">Điểm danh sinh viên</h1>
          <p className="text-gray-400 text-sm mt-1">Ghi nhận chuyên cần theo ca học và ngày học</p>
        </div>

        <div className="flex flex-wrap gap-3 items-center">
          <select
            className="input-field text-xs font-bold bg-white min-w-[200px]"
            value={selectedClassId}
            onChange={(e) => setSelectedClassId(e.target.value)}
          >
            {classes.map((cls) => {
              const id = cls.classId ?? cls.id;
              return (
                <option key={id} value={id}>
                  {cls.classCode || cls.code} - {cls.courseName || cls.course?.name}
                </option>
              );
            })}
          </select>

          <select
            className="input-field text-xs font-bold bg-white min-w-[180px]"
            value={selectedScheduleId}
            onChange={(e) => setSelectedScheduleId(e.target.value)}
          >
            {schedules.length === 0 ? (
              <option value="">-- Chưa có ca học --</option>
            ) : (
              schedules.map((sch) => (
                <option key={sch.id} value={sch.id}>
                  {DAY_LABELS[sch.dayOfWeek] || `Thứ ${sch.dayOfWeek}`} (T{sch.startPeriod}–{sch.endPeriod})
                </option>
              ))
            )}
          </select>

          <div className="bg-white border-[1.5px] border-[#6B4FA0] px-3 py-1.5 rounded-xl shadow-sm flex items-center gap-2">
            <Calendar className="w-4 h-4 text-[#6B4FA0]" />
            <input
              type="date"
              value={date}
              onChange={(e) => setDate(e.target.value)}
              className="text-[#6B4FA0] font-bold text-xs outline-none bg-transparent"
            />
          </div>
        </div>
      </div>

      <div className="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div className="card p-5 border-l-4 border-[#6B4FA0] flex flex-col items-center shadow-sm">
          <div className="text-gray-400 text-[10px] font-black uppercase">Sĩ số</div>
          <div className="text-3xl font-black text-gray-800 mt-1">{students.length}</div>
        </div>
        <div className="card p-5 border-l-4 border-[#4CAF50] flex flex-col items-center shadow-sm">
          <div className="text-[#4CAF50] text-[10px] font-black uppercase">Có mặt</div>
          <div className="text-3xl font-black text-[#2E7D32] mt-1">{totalPresent}</div>
        </div>
        <div className="card p-5 border-l-4 border-[#E85D75] flex flex-col items-center shadow-sm">
          <div className="text-[#E85D75] text-[10px] font-black uppercase">Vắng KP</div>
          <div className="text-3xl font-black text-[#C62828] mt-1">{totalAbsent}</div>
        </div>
        <div className="card p-5 border-l-4 border-[#F5A623] flex flex-col items-center shadow-sm">
          <div className="text-[#F5A623] text-[10px] font-black uppercase">Tỷ lệ đi học</div>
          <div className="text-3xl font-black text-[#F5A623] mt-1">{presentPercentage}%</div>
        </div>
      </div>

      <div className="card overflow-hidden shadow-sm border border-gray-100">
        <div className="p-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/30">
          <h3 className="font-bold text-gray-700 uppercase text-[10px] tracking-widest ml-2">
            Danh sách điểm danh {loading && '(Đang tải...)'}
          </h3>
          <button
            onClick={fetchAttendance}
            disabled={!selectedScheduleId}
            className="bg-[#6B4FA0] text-white rounded-lg text-[11px] py-1.5 px-4 font-bold hover:opacity-90 flex items-center gap-1.5"
          >
            <RefreshCw className="w-3.5 h-3.5" /> Tải lại
          </button>
        </div>

        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="bg-gray-50 text-gray-500 border-b">
                <th className="px-4 py-4 text-left font-bold uppercase text-[10px]">STT</th>
                <th className="px-4 py-4 text-left font-bold uppercase text-[10px]">Sinh viên</th>
                <th className="px-4 py-4 text-center font-bold uppercase text-[10px] text-[#4CAF50]">Có mặt</th>
                <th className="px-4 py-4 text-center font-bold uppercase text-[10px] text-orange-500">Đi trễ</th>
                <th className="px-4 py-4 text-center font-bold uppercase text-[10px] text-[#F5A623]">Có phép</th>
                <th className="px-4 py-4 text-center font-bold uppercase text-[10px] text-[#E85D75]">Không phép</th>
                <th className="px-4 py-4 text-left font-bold uppercase text-[10px]">Ghi chú</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-50">
              {students.length > 0 ? (
                students.map((st, idx) => {
                  const status = st.status === 'UNRECORDED' || !st.status ? 'PRESENT' : st.status;
                  return (
                    <tr key={st.studentId} className="hover:bg-[#F9F7FF] transition-all">
                      <td className="px-4 py-3 text-gray-400 font-bold">{idx + 1}</td>
                      <td className="px-4 py-3">
                        <div className="font-bold text-gray-700">{st.fullName}</div>
                        <div className="text-[10px] font-bold text-gray-400 uppercase">MSSV: {st.studentCode}</div>
                      </td>
                      <td className="px-4 py-3 text-center">
                        <input
                          type="radio"
                          name={`at-${st.studentId}`}
                          className="w-4 h-4 accent-[#4CAF50] cursor-pointer"
                          checked={status === 'PRESENT'}
                          onChange={() => handleStatusChange(st.studentId, 'PRESENT')}
                        />
                      </td>
                      <td className="px-4 py-3 text-center">
                        <input
                          type="radio"
                          name={`at-${st.studentId}`}
                          className="w-4 h-4 accent-orange-500 cursor-pointer"
                          checked={status === 'LATE'}
                          onChange={() => handleStatusChange(st.studentId, 'LATE')}
                        />
                      </td>
                      <td className="px-4 py-3 text-center">
                        <input
                          type="radio"
                          name={`at-${st.studentId}`}
                          className="w-4 h-4 accent-[#F5A623] cursor-pointer"
                          checked={status === 'EXCUSED'}
                          onChange={() => handleStatusChange(st.studentId, 'EXCUSED')}
                        />
                      </td>
                      <td className="px-4 py-3 text-center">
                        <input
                          type="radio"
                          name={`at-${st.studentId}`}
                          className="w-4 h-4 accent-[#E85D75] cursor-pointer"
                          checked={status === 'ABSENT'}
                          onChange={() => handleStatusChange(st.studentId, 'ABSENT')}
                        />
                      </td>
                      <td className="px-4 py-3">
                        <input
                          type="text"
                          className="border border-gray-200 rounded px-2.5 py-1 text-xs w-full"
                          placeholder="Ghi chú..."
                          value={st.note || ''}
                          onChange={(e) => handleNoteChange(st.studentId, e.target.value)}
                        />
                      </td>
                    </tr>
                  );
                })
              ) : (
                <tr>
                  <td colSpan="7" className="px-6 py-10 text-center text-gray-400 italic font-medium">
                    {loading
                      ? 'Đang tải danh sách sinh viên...'
                      : 'Chưa có sinh viên ghi danh hoặc lớp chưa chọn ca lịch học.'}
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
        <div className="p-5 bg-gray-50/50 border-t border-gray-100 flex justify-end">
          <button
            onClick={handleSave}
            disabled={saving || students.length === 0 || !selectedScheduleId}
            className={`px-8 py-3 font-bold uppercase text-xs tracking-widest shadow-xl rounded-lg text-white flex items-center gap-2 ${
              saving || students.length === 0
                ? 'bg-gray-400 cursor-not-allowed'
                : 'bg-gradient-to-r from-[#6B4FA0] to-[#8B6BBF] hover:opacity-90'
            }`}
          >
            <Save className="w-4 h-4" />
            {saving ? 'Đang lưu...' : 'Lưu điểm danh'}
          </button>
        </div>
      </div>
    </div>
  );
};

export default StudentAttendance;
