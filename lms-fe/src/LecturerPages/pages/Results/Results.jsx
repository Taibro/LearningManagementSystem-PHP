import React, { useState, useEffect, useCallback, useMemo } from 'react';
import { CheckCircle2, Search, AlertTriangle, Lock, Save } from 'lucide-react';
import { useLecturerContext } from '../../context/LecturerContext';
import { getClassGrades, updateClassGrades, lockClassGrades } from '../../lecturerApi';

function parseScoreOrNull(val) {
  if (val === '' || val === null || val === undefined) return null;
  const num = Number(val);
  if (Number.isNaN(num)) return null;
  return Math.min(10, Math.max(0, num));
}

function previewTotal(st) {
  if (st.finalScore === null || st.finalScore === undefined || st.finalScore === '') {
    return st.totalScore != null ? Number(st.totalScore) : null;
  }
  const regs = [st.regularScore1, st.regularScore2, st.regularScore3]
    .map(parseScoreOrNull)
    .filter((v) => v !== null);
  const regAvg = regs.length > 0 ? regs.reduce((a, b) => a + b, 0) / regs.length : 0;
  const cc = parseScoreOrNull(st.attendanceScore) ?? 0;
  const gk = parseScoreOrNull(st.midtermScore) ?? 0;
  const ck = parseScoreOrNull(st.finalScore) ?? 0;
  return Math.round((0.1 * cc + 0.2 * regAvg + 0.2 * gk + 0.5 * ck) * 100) / 100;
}

const Results = () => {
  const { classes, activeClass } = useLecturerContext();
  const [selectedClassId, setSelectedClassId] = useState('');
  const [classStatus, setClassStatus] = useState('');
  const [students, setStudents] = useState([]);
  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [locking, setLocking] = useState(false);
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

  const fetchGrades = useCallback(async () => {
    if (!selectedClassId) return;
    setLoading(true);
    try {
      const res = await getClassGrades(selectedClassId);
      setClassStatus(res.classStatus || '');
      setStudents(res.items || []);
    } catch (err) {
      console.error(err);
      setStudents([]);
    } finally {
      setLoading(false);
    }
  }, [selectedClassId]);

  useEffect(() => {
    if (selectedClassId) {
      fetchGrades();
    }
  }, [selectedClassId, fetchGrades]);

  const isLocked = classStatus === 'COMPLETED';

  const summary = useMemo(() => {
    const totals = students
      .map((s) => previewTotal(s))
      .filter((t) => t !== null && !Number.isNaN(t));
    const avg = totals.length > 0 ? totals.reduce((a, b) => a + b, 0) / totals.length : 0;
    const passed = totals.filter((t) => t >= 4.0).length;
    const failed = totals.filter((t) => t < 4.0).length;
    const excellent = totals.filter((t) => t >= 8.5).length;
    return { avg, passed, failed, excellent };
  }, [students]);

  const handleGradeChange = (studentId, field, value) => {
    if (isLocked) return;
    setStudents((prev) =>
      prev.map((st) => {
        if (st.studentId !== studentId) return st;
        const next = { ...st, [field]: value };
        return { ...next, totalScore: previewTotal(next) };
      })
    );
  };

  const handleSave = async () => {
    if (!selectedClassId || isLocked || students.length === 0) return;
    setSaving(true);
    try {
      const grades = students.map((st) => ({
        studentId: st.studentId,
        attendanceScore: parseScoreOrNull(st.attendanceScore),
        regularScore1: parseScoreOrNull(st.regularScore1),
        regularScore2: parseScoreOrNull(st.regularScore2),
        regularScore3: parseScoreOrNull(st.regularScore3),
        midtermScore: parseScoreOrNull(st.midtermScore),
        finalScore: parseScoreOrNull(st.finalScore),
      }));
      await updateClassGrades(selectedClassId, grades);
      showToast('Lưu bảng điểm thành công!');
      fetchGrades();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Có lỗi khi lưu bảng điểm', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleLock = async () => {
    if (!selectedClassId || isLocked) return;
    if (!window.confirm('CẢNH BÁO: Sau khi khóa bảng điểm, bạn sẽ KHÔNG THỂ chỉnh sửa nữa. Bạn có chắc chắn?')) {
      return;
    }
    setLocking(true);
    try {
      await lockClassGrades(selectedClassId);
      showToast('Đã khóa sổ bảng điểm và gửi thông báo cho sinh viên!');
      fetchGrades();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể khóa sổ điểm', 'error');
    } finally {
      setLocking(false);
    }
  };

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

      <div className="mb-6 flex justify-between items-end flex-wrap gap-3">
        <div>
          <h1 className="text-2xl font-bold text-gray-800">Quản lý kết quả học tập</h1>
          <p className="text-gray-400 text-sm mt-1">Nhập điểm CC, TX, Giữa kỳ, Cuối kỳ và khóa sổ điểm lớp học phần</p>
        </div>
        {isLocked && (
          <div className="bg-red-50 text-red-600 border border-red-200 px-4 py-2 rounded-xl font-bold text-sm shadow-sm flex items-center gap-2">
            <Lock className="w-4 h-4" /> BẢNG ĐIỂM ĐÃ KHÓA SỔ
          </div>
        )}
      </div>

      <div className="card p-5 mb-5 shadow-sm border border-gray-100">
        <div className="flex flex-wrap items-end gap-4">
          <div className="flex-1 min-w-[260px]">
            <label className="block text-[11px] font-bold text-gray-500 uppercase tracking-widest mb-1.5">
              Lớp học phần
            </label>
            <select
              className="input-field font-bold text-[#6B4FA0] bg-gray-50"
              value={selectedClassId}
              onChange={(e) => setSelectedClassId(e.target.value)}
            >
              {classes.length === 0 ? (
                <option value="">-- Chưa có lớp học phần --</option>
              ) : (
                classes.map((cls) => {
                  const id = cls.classId ?? cls.id;
                  return (
                    <option key={id} value={id}>
                      {cls.classCode || cls.code} - {cls.courseName || cls.course?.name}
                    </option>
                  );
                })
              )}
            </select>
          </div>
          <button onClick={fetchGrades} disabled={!selectedClassId} className="btn-primary shadow-md shadow-purple-200 flex items-center gap-2">
            <Search className="w-4 h-4" /> Tải bảng điểm
          </button>
        </div>
      </div>

      <div className="grid grid-cols-2 md:grid-cols-4 gap-4 mb-5">
        <div className="card p-4 text-center shadow-sm border-b-4 border-purple-500">
          <div className="text-3xl font-black text-purple-700">{summary.avg.toFixed(2)}</div>
          <div className="text-[11px] font-bold text-gray-400 uppercase mt-1">Điểm TB lớp</div>
        </div>
        <div className="card p-4 text-center shadow-sm border-b-4 border-green-500">
          <div className="text-3xl font-black text-green-600">{summary.passed}</div>
          <div className="text-[11px] font-bold text-gray-400 uppercase mt-1">Đạt (≥4.0)</div>
        </div>
        <div className="card p-4 text-center shadow-sm border-b-4 border-red-500">
          <div className="text-3xl font-black text-red-500">{summary.failed}</div>
          <div className="text-[11px] font-bold text-gray-400 uppercase mt-1">Không đạt</div>
        </div>
        <div className="card p-4 text-center shadow-sm border-b-4 border-yellow-500">
          <div className="text-3xl font-black text-yellow-600">{summary.excellent}</div>
          <div className="text-[11px] font-bold text-gray-400 uppercase mt-1">Loại A (≥8.5)</div>
        </div>
      </div>

      <div className="card overflow-hidden shadow-sm border border-gray-100">
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="bg-gray-50 border-b border-gray-200 text-[11px] uppercase tracking-wider">
                <th className="px-3 py-4 text-center font-black text-gray-500">STT</th>
                <th className="px-3 py-4 text-left font-black text-gray-500">Sinh viên</th>
                <th className="px-2 py-4 text-center font-black text-[#6B4FA0]">CC (10%)</th>
                <th className="px-2 py-4 text-center font-black text-[#6B4FA0]">TX1</th>
                <th className="px-2 py-4 text-center font-black text-[#6B4FA0]">TX2</th>
                <th className="px-2 py-4 text-center font-black text-[#6B4FA0]">GK (20%)</th>
                <th className="px-2 py-4 text-center font-black text-[#6B4FA0]">CK (50%)</th>
                <th className="px-3 py-4 text-center font-black text-green-600">Tổng</th>
                <th className="px-3 py-4 text-center font-black text-gray-500">Điểm chữ</th>
              </tr>
            </thead>
            <tbody>
              {students.length > 0 ? (
                students.map((st, idx) => (
                  <tr key={st.studentId} className="hover:bg-purple-50/30 transition-colors border-b border-gray-50">
                    <td className="px-3 py-3 text-center font-bold text-gray-400">{idx + 1}</td>
                    <td className="px-3 py-3">
                      <div className="font-bold text-gray-800">{st.fullName}</div>
                      <div className="text-xs text-gray-400">{st.studentCode}</div>
                    </td>
                    {['attendanceScore', 'regularScore1', 'regularScore2', 'midtermScore', 'finalScore'].map((field) => (
                      <td key={field} className="px-2 py-3 text-center">
                        <input
                          type="number"
                          disabled={isLocked}
                          value={st[field] ?? ''}
                          onChange={(e) => handleGradeChange(st.studentId, field, e.target.value)}
                          className={`w-14 text-center border rounded-lg py-1.5 text-xs font-bold outline-none ${
                            isLocked ? 'bg-gray-100 border-gray-200 text-gray-500' : 'border-purple-200 focus:border-purple-500 text-purple-700 bg-white'
                          }`}
                          min="0"
                          max="10"
                          step="0.1"
                        />
                      </td>
                    ))}
                    <td className="px-3 py-3 text-center font-black text-green-600 text-base">
                      {st.totalScore != null ? Number(st.totalScore).toFixed(2) : '—'}
                    </td>
                    <td className="px-3 py-3 text-center font-bold text-gray-700">
                      {st.gradeLetter || '—'}
                    </td>
                  </tr>
                ))
              ) : (
                <tr>
                  <td colSpan="9" className="px-6 py-10 text-center text-gray-400 italic font-medium">
                    {loading ? 'Đang tải bảng điểm...' : 'Không có sinh viên ghi danh trong lớp này.'}
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
        <div className="p-5 bg-gray-50 border-t border-gray-100 flex justify-end gap-3">
          <button
            onClick={handleLock}
            disabled={students.length === 0 || isLocked || locking}
            className={`px-6 py-2.5 rounded-lg text-sm font-bold flex items-center gap-2 ${
              students.length === 0 || isLocked
                ? 'bg-gray-200 text-gray-400 cursor-not-allowed'
                : 'bg-white border-2 border-red-200 text-red-600 hover:bg-red-50'
            }`}
          >
            <Lock className="w-4 h-4" />
            {locking ? 'Đang khóa...' : 'Khóa sổ điểm'}
          </button>
          <button
            onClick={handleSave}
            disabled={students.length === 0 || isLocked || saving}
            className={`px-8 py-2.5 rounded-lg text-sm font-bold shadow-lg flex items-center gap-2 ${
              students.length === 0 || isLocked
                ? 'bg-gray-300 text-gray-500 cursor-not-allowed'
                : 'bg-gradient-to-r from-[#6B4FA0] to-[#8B6BBF] text-white hover:opacity-90'
            }`}
          >
            <Save className="w-4 h-4" />
            {saving ? 'Đang lưu...' : 'Lưu bảng điểm'}
          </button>
        </div>
      </div>
    </div>
  );
};

export default Results;
