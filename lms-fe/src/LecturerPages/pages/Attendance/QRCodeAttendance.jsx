import React, { useState, useEffect, useRef, useMemo } from 'react';
import { CheckCircle2, AlertTriangle, Copy, StopCircle, RefreshCw } from 'lucide-react';
import { useLecturerContext } from '../../context/LecturerContext';
import { openQrSession, getQrToken } from '../../lecturerApi';

const DAY_LABELS = {
  2: 'Thứ 2',
  3: 'Thứ 3',
  4: 'Thứ 4',
  5: 'Thứ 5',
  6: 'Thứ 6',
  7: 'Thứ 7',
  8: 'CN',
};

const QRCodeAttendance = () => {
  const { classes, activeClass } = useLecturerContext();

  const [selectedClassId, setSelectedClassId] = useState('');
  const [selectedScheduleId, setSelectedScheduleId] = useState('');
  const [durationMinutes, setDurationMinutes] = useState(15);
  const [lateAfterMinutes, setLateAfterMinutes] = useState(15);
  const [enforceGeofence, setEnforceGeofence] = useState(false);

  const [sessionInfo, setSessionInfo] = useState(null);
  const [secondsToRotate, setSecondsToRotate] = useState(0);
  const [isActive, setIsActive] = useState(false);
  const [loading, setLoading] = useState(false);
  const [toast, setToast] = useState({ show: false, msg: '', type: '' });

  const pollIntervalRef = useRef(null);
  const countdownIntervalRef = useRef(null);

  const showToast = (msg, type = 'success') => {
    setToast({ show: true, msg, type });
    setTimeout(() => setToast({ show: false, msg: '', type: '' }), 3500);
  };

  const teachingClasses = useMemo(
    () => classes.filter((c) => c.status !== 'CANCELLED'),
    [classes]
  );

  useEffect(() => {
    if (!selectedClassId && (activeClass?.classId || teachingClasses.length > 0)) {
      const preferred =
        activeClass && activeClass.status !== 'CANCELLED'
          ? activeClass.classId
          : teachingClasses[0]?.classId || teachingClasses[0]?.id || '';
      if (preferred) setSelectedClassId(preferred);
    }
  }, [activeClass, teachingClasses, selectedClassId]);

  const currentClass = useMemo(
    () => teachingClasses.find((c) => (c.classId ?? c.id) === selectedClassId) || null,
    [teachingClasses, selectedClassId]
  );

  const schedules = useMemo(() => currentClass?.schedules || [], [currentClass]);

  useEffect(() => {
    if (schedules.length > 0 && !schedules.some((s) => s.id === selectedScheduleId)) {
      setSelectedScheduleId(schedules[0].id);
    } else if (schedules.length === 0) {
      setSelectedScheduleId('');
    }
  }, [schedules, selectedScheduleId]);

  const stopSessionTimers = () => {
    if (pollIntervalRef.current) {
      clearInterval(pollIntervalRef.current);
      pollIntervalRef.current = null;
    }
    if (countdownIntervalRef.current) {
      clearInterval(countdownIntervalRef.current);
      countdownIntervalRef.current = null;
    }
  };

  useEffect(() => {
    return () => stopSessionTimers();
  }, []);

  const refreshTokenOnce = async (schedId, attendanceDate) => {
    try {
      const nextData = await getQrToken(schedId, attendanceDate);
      setSessionInfo(nextData);
      setSecondsToRotate(nextData.expiresInSeconds ?? nextData.rotationSeconds ?? 15);
    } catch (err) {
      console.error('Lỗi làm mới QR token:', err);
      setIsActive(false);
      stopSessionTimers();
    }
  };

  const handleOpenQrSession = async () => {
    if (!selectedScheduleId) {
      showToast('Lớp học phần chưa có ca lịch học để mở điểm danh QR.', 'error');
      return;
    }

    stopSessionTimers();
    setLoading(true);
    try {
      const data = await openQrSession(selectedScheduleId, {
        sessionTtlMinutes: Number(durationMinutes),
        lateAfterMinutes: Number(lateAfterMinutes),
        enforceGeofence,
      });

      setSessionInfo(data);
      const rotateEverySec = Math.max(5, Number(data.rotationSeconds || 15) - 2);
      setSecondsToRotate(data.expiresInSeconds ?? data.rotationSeconds ?? 15);
      setIsActive(true);
      showToast('Đã mở phiên điểm danh QR động!');

      countdownIntervalRef.current = setInterval(() => {
        setSecondsToRotate((prev) => (prev > 0 ? prev - 1 : 0));
      }, 1000);

      pollIntervalRef.current = setInterval(() => {
        refreshTokenOnce(selectedScheduleId, data.attendanceDate);
      }, rotateEverySec * 1000);
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể mở phiên điểm danh QR.', 'error');
    } finally {
      setLoading(false);
    }
  };

  const handleStopDisplay = () => {
    stopSessionTimers();
    setIsActive(false);
  };

  const handleCopyToken = () => {
    if (!sessionInfo?.qrToken) return;
    navigator.clipboard?.writeText(sessionInfo.qrToken);
    showToast('Đã sao chép QR token!');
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

      <div className="mb-6">
        <h1 className="text-2xl font-bold text-gray-800">Điểm danh QR Code động</h1>
        <p className="text-gray-400 text-sm mt-1">
          Mã QR tự động xoay vòng HMAC mỗi {sessionInfo?.rotationSeconds || 15} giây để chống gian lận
        </p>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div className="card p-6 shadow-sm border border-gray-100 h-fit">
          <h3 className="font-bold text-gray-700 mb-5 uppercase text-[11px] tracking-widest border-b pb-2">
            Cấu hình phiên điểm danh
          </h3>
          <div className="space-y-4">
            <div>
              <label className="block text-xs font-bold text-gray-500 mb-1.5">Lớp học phần</label>
              <select
                className="input-field text-sm bg-gray-50"
                value={selectedClassId}
                onChange={(e) => {
                  setSelectedClassId(e.target.value);
                  handleStopDisplay();
                  setSessionInfo(null);
                }}
              >
                {teachingClasses.length === 0 ? (
                  <option value="">-- Chưa có lớp học phần --</option>
                ) : (
                  teachingClasses.map((cls) => {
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

            <div>
              <label className="block text-xs font-bold text-gray-500 mb-1.5">Ca lịch học</label>
              <select
                className="input-field text-sm bg-gray-50"
                value={selectedScheduleId}
                onChange={(e) => {
                  setSelectedScheduleId(e.target.value);
                  handleStopDisplay();
                  setSessionInfo(null);
                }}
              >
                {schedules.length === 0 ? (
                  <option value="">-- Lớp này chưa có lịch học --</option>
                ) : (
                  schedules.map((sch) => (
                    <option key={sch.id} value={sch.id}>
                      {DAY_LABELS[sch.dayOfWeek] || `Thứ ${sch.dayOfWeek}`} (Tiết {sch.startPeriod}–{sch.endPeriod}) • Phòng {sch.roomCode}
                    </option>
                  ))
                )}
              </select>
            </div>

            <div className="grid grid-cols-2 gap-3">
              <div>
                <label className="block text-xs font-bold text-gray-500 mb-1.5">Thời lượng phiên (phút)</label>
                <input
                  type="number"
                  className="input-field text-sm font-bold text-[#6B4FA0]"
                  value={durationMinutes}
                  onChange={(e) => setDurationMinutes(e.target.value)}
                  min="5"
                  max="180"
                />
              </div>
              <div>
                <label className="block text-xs font-bold text-gray-500 mb-1.5">Mốc đi trễ (phút)</label>
                <input
                  type="number"
                  className="input-field text-sm font-bold text-[#6B4FA0]"
                  value={lateAfterMinutes}
                  onChange={(e) => setLateAfterMinutes(e.target.value)}
                  min="1"
                  max="120"
                />
              </div>
            </div>

            <label className="flex items-center gap-2 text-xs font-semibold text-gray-600 cursor-pointer pt-1">
              <input
                type="checkbox"
                checked={enforceGeofence}
                onChange={(e) => setEnforceGeofence(e.target.checked)}
                className="w-4 h-4 accent-[#6B4FA0]"
              />
              Bắt buộc kiểm tra tọa độ GPS (Geofence)
            </label>

            <div className="flex gap-3 pt-2">
              <button
                className="btn-primary flex-1 font-bold py-3 flex items-center justify-center gap-2 shadow-lg shadow-purple-200"
                onClick={handleOpenQrSession}
                disabled={loading || !selectedScheduleId}
              >
                {loading ? 'Đang mở phiên...' : 'Mở phiên QR điểm danh'}
              </button>
              {isActive && (
                <button
                  type="button"
                  onClick={handleStopDisplay}
                  className="px-4 py-3 rounded-lg border border-red-200 bg-red-50 text-red-600 font-bold text-xs flex items-center gap-1"
                >
                  <StopCircle size={15} /> Dừng chiếu
                </button>
              )}
            </div>
          </div>
        </div>

        <div className="card p-6 flex flex-col items-center justify-center min-h-[430px] shadow-sm border border-gray-100">
          <div
            className={`w-64 h-64 border-[3px] border-dashed rounded-3xl flex items-center justify-center transition-all duration-300 mb-5 ${
              isActive && sessionInfo?.qrToken
                ? 'border-[#4CAF50] bg-green-50'
                : 'border-[#6B4FA0] bg-[#F9F7FF]'
            }`}
          >
            {isActive && sessionInfo?.qrToken ? (
              <div className="bg-white p-2 rounded-2xl shadow-md">
                <img
                  src={`https://api.qrserver.com/v1/create-qr-code/?size=240x240&margin=2&data=${encodeURIComponent(sessionInfo.qrToken)}`}
                  alt="QR Code Điểm danh"
                  className="w-56 h-56 rounded-lg"
                />
              </div>
            ) : (
              <div className="text-center text-gray-400 text-xs font-medium px-6">
                Chọn lớp học &amp; ca học rồi bấm <b>Mở phiên QR điểm danh</b> để chiếu mã lên màn hình lớp.
              </div>
            )}
          </div>

          {sessionInfo && (
            <div className="text-center w-full px-4 space-y-3">
              <div className="flex items-center justify-center gap-3">
                <span className="text-2xl font-black text-[#6B4FA0]">
                  Làm mới sau: {secondsToRotate}s
                </span>
                {isActive && (
                  <button
                    type="button"
                    onClick={() => refreshTokenOnce(selectedScheduleId, sessionInfo.attendanceDate)}
                    className="p-1.5 rounded-lg bg-purple-50 text-purple-700 hover:bg-purple-100"
                    title="Đổi mã ngay"
                  >
                    <RefreshCw size={15} />
                  </button>
                )}
              </div>

              <div className="bg-gray-50 border border-gray-200 rounded-lg p-2.5 flex items-center justify-between gap-2 text-left">
                <code className="text-[11px] text-gray-700 break-all line-clamp-2 flex-1">
                  {sessionInfo.qrToken}
                </code>
                <button
                  type="button"
                  onClick={handleCopyToken}
                  className="px-2.5 py-1.5 bg-white border border-gray-200 rounded text-xs font-bold text-gray-700 hover:bg-gray-100 flex items-center gap-1 shrink-0"
                >
                  <Copy size={13} /> Copy
                </button>
              </div>

              <div className="text-xs text-gray-500">
                Ngày điểm danh: <strong>{sessionInfo.attendanceDate}</strong> • Đóng phiên lúc:{' '}
                <strong>
                  {sessionInfo.sessionExpiresAt
                    ? new Date(sessionInfo.sessionExpiresAt).toLocaleTimeString('vi-VN')
                    : '—'}
                </strong>
              </div>
            </div>
          )}
        </div>
      </div>
    </div>
  );
};

export default QRCodeAttendance;
