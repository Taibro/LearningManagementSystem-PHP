import React, { useEffect, useState, useCallback, useMemo } from 'react';
import {
  BookOpen,
  Calendar,
  CheckCircle2,
  AlertTriangle,
  Clock,
  MapPin,
  User,
  Eye,
  Trash2,
  Sparkles,
  Hourglass,
} from 'lucide-react';
import {
  getCourseRegMeta,
  registerCourse,
  getSemesters,
  getEnrolledClasses,
  cancelCourseReg,
  joinWaitlist,
  leaveWaitlist,
  getProfile,
} from '../../studentApi';

const DAY_NAMES = ['', 'Chủ nhật', 'Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7', 'Chủ nhật'];

const TYPE_OPTIONS = [
  { value: 'NORMAL', label: 'Học mới' },
  { value: 'RETAKE', label: 'Học lại' },
  { value: 'IMPROVE', label: 'Học cải thiện' },
];

export default function CourseRegistration() {
  const [profile, setProfile] = useState(null);

  const [semesters, setSemesters] = useState([]);
  const [semId, setSemId] = useState('');
  const [type, setType] = useState('NORMAL');

  const [flatClasses, setFlatClasses] = useState([]);
  const [creditInfo, setCreditInfo] = useState({ currentCredits: 0, maxCredits: 24 });
  const [enrolled, setEnrolled] = useState([]);
  const [waitlistedIds, setWaitlistedIds] = useState([]);
  const [loading, setLoading] = useState(false);
  const [busy, setBusy] = useState(false);
  const [toast, setToast] = useState(null);

  const [selectedCourseId, setSelectedCourseId] = useState(null);
  const [selectedClassId, setSelectedClassId] = useState(null);
  const [hideConflict, setHideConflict] = useState(false);

  const [teacherModal, setTeacherModal] = useState(null);
  const [conflictModal, setConflictModal] = useState(null);
  const [cancelModal, setCancelModal] = useState(null);
  const [viewModal, setViewModal] = useState(null);

  useEffect(() => {
    getProfile().then((res) => setProfile(res)).catch(() => {});
    getSemesters()
      .then((data) => {
        const list = Array.isArray(data) ? data : [];
        setSemesters(list);
        if (list.length > 0) {
          const current = list.find((s) => s.isCurrent) || list[0];
          setSemId(String(current.id));
        }
      })
      .catch(() => {});
  }, []);

  const loadData = useCallback(() => {
    if (!semId) return;
    setLoading(true);

    Promise.all([
      getCourseRegMeta(semId, type).then((meta) => {
        setCreditInfo({
          currentCredits: meta?.currentCredits ?? 0,
          maxCredits: meta?.maxCredits ?? 24,
        });
        const classes = meta?.classes ?? [];
        return classes.map((c) => {
          const nonExamSchedules = (c.schedules || []).filter(
            (s) => String(s.sessionType || '').toUpperCase() !== 'EXAM'
          );
          const firstSchedule = nonExamSchedules[0] || c.schedules?.[0] || {};
          return {
            ...c,
            classId: c.id,
            classCode: c.code,
            courseId: c.course?.id,
            courseCode: c.course?.code,
            courseName: c.course?.name,
            credits: c.course?.credits ?? 0,
            teacher: c.teacher || null,
            teacherName: c.teacher?.fullName || 'Chưa phân công',
            alreadyEnrolled: c.isEnrolled ? 1 : 0,
            schedules: nonExamSchedules.length > 0 ? nonExamSchedules : c.schedules || [],
            dayOfWeek: firstSchedule.dayOfWeek ?? null,
            startPeriod: firstSchedule.startPeriod ?? null,
            endPeriod: firstSchedule.endPeriod ?? null,
            roomNumber: firstSchedule.roomCode || '—',
            building: firstSchedule.roomName || 'Cơ sở chính',
          };
        });
      }),
      getEnrolledClasses(semId),
    ])
      .then(([classesRes, enrolledRes]) => {
        setFlatClasses(classesRes || []);
        setEnrolled(enrolledRes || []);
      })
      .catch(() => {
        setFlatClasses([]);
      })
      .finally(() => setLoading(false));
  }, [semId, type]);

  useEffect(() => {
    loadData();
    setSelectedCourseId(null);
    setSelectedClassId(null);
  }, [loadData]);

  const showToast = (t, msg) => {
    setToast({ type: t, msg });
    setTimeout(() => setToast(null), 3500);
  };

  const courses = useMemo(() => {
    const map = new Map();
    flatClasses.forEach((c) => {
      if (!map.has(c.courseId)) {
        map.set(c.courseId, {
          courseId: c.courseId,
          courseCode: c.courseCode,
          courseName: c.courseName,
          credits: c.credits,
          classes: [],
        });
      }
      if (c.classId) {
        map.get(c.courseId).classes.push(c);
      }
    });
    return Array.from(map.values());
  }, [flatClasses]);

  const selectedCourseClasses = useMemo(() => {
    if (!selectedCourseId) return [];
    const crs = courses.find((c) => c.courseId === selectedCourseId);
    let clsList = crs ? crs.classes : [];

    if (hideConflict) {
      clsList = clsList.filter((cls) => {
        const isConflict = enrolled.some((e) => {
          if (e.dayOfWeek && cls.dayOfWeek && e.dayOfWeek === cls.dayOfWeek) {
            if (cls.startPeriod <= e.endPeriod && cls.endPeriod >= e.startPeriod) {
              return true;
            }
          }
          return false;
        });
        return !isConflict;
      });
    }
    return clsList;
  }, [selectedCourseId, courses, hideConflict, enrolled]);

  const selectedClass = useMemo(
    () => selectedCourseClasses.find((c) => c.classId === selectedClassId),
    [selectedClassId, selectedCourseClasses]
  );

  const selectedSemesterLabel = useMemo(() => {
    const found = semesters.find((s) => String(s.id) === String(semId));
    return found ? found.name : '—';
  }, [semesters, semId]);

  const handleRegister = async (cls) => {
    setBusy(true);
    try {
      await registerCourse(cls.classId, type);
      showToast('success', 'Đăng ký môn học thành công!');
      loadData();
    } catch (err) {
      const msg = err?.response?.data?.message || 'Đăng ký thất bại.';
      showToast('error', msg);
    } finally {
      setBusy(false);
    }
  };

  const handleJoinWaitlist = async (cls) => {
    setBusy(true);
    try {
      const res = await joinWaitlist(cls.classId);
      setWaitlistedIds((prev) => (prev.includes(cls.classId) ? prev : [...prev, cls.classId]));
      showToast('success', res?.message || 'Đã ghi danh vào hàng chờ (Waitlist)!');
    } catch (err) {
      showToast('error', err?.response?.data?.message || 'Không thể vào hàng chờ.');
    } finally {
      setBusy(false);
    }
  };

  const handleLeaveWaitlist = async (cls) => {
    setBusy(true);
    try {
      const res = await leaveWaitlist(cls.classId);
      setWaitlistedIds((prev) => prev.filter((id) => id !== cls.classId));
      showToast('success', res?.message || 'Đã rời khỏi hàng chờ.');
    } catch (err) {
      showToast('error', err?.response?.data?.message || 'Không thể rời hàng chờ.');
    } finally {
      setBusy(false);
    }
  };

  const handleCancel = async (cls) => {
    setBusy(true);
    try {
      await cancelCourseReg(cls.classId);
      showToast('success', 'Hủy đăng ký học phần thành công!');
      setCancelModal(null);
      loadData();
    } catch (err) {
      const msg = err?.response?.data?.message || 'Hủy đăng ký thất bại.';
      showToast('error', msg);
      setCancelModal(null);
    } finally {
      setBusy(false);
    }
  };

  const checkConflict = (cls) => {
    const conflicts = enrolled.filter((e) => {
      if (e.dayOfWeek && cls.dayOfWeek && e.dayOfWeek === cls.dayOfWeek) {
        if (cls.startPeriod <= e.endPeriod && cls.endPeriod >= e.startPeriod) {
          return true;
        }
      }
      return false;
    });
    setConflictModal(conflicts);
  };

  const openTeacherDetails = (cls) => {
    const baseTeacher = cls?.teacher || {};
    const clsSchedules = Array.isArray(cls?.schedules) && cls.schedules.length > 0 ? cls.schedules : [cls];
    setTeacherModal({
      ...baseTeacher,
      teacherCode: baseTeacher.teacherCode || cls?.teacherCode || '—',
      fullName: baseTeacher.fullName || cls?.teacherName || 'Chưa phân công',
      departmentName: baseTeacher.departmentName || baseTeacher.department?.name || cls?.course?.departmentName || '—',
      qualification: baseTeacher.qualification || '—',
      specialization: baseTeacher.specialization || '—',
      email: baseTeacher.email || '—',
      phone: baseTeacher.phone || '—',
      classCode: cls?.classCode || cls?.code,
      courseName: cls?.courseName || cls?.course?.name || cls?.name,
      credits: cls?.credits ?? cls?.course?.credits ?? 0,
      schedules: clsSchedules,
    });
  };

  const initials = profile?.fullName
    ? profile.fullName.trim().split(/\s+/).slice(-2).map((w) => w[0]).join('').toUpperCase()
    : 'SV';

  const totalRegisteredCredits = useMemo(
    () => enrolled.reduce((s, item) => s + Number(item.credits || 0), 0),
    [enrolled]
  );

  return (
    <div className="page active" style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
      {toast && (
        <div
          style={{
            position: 'fixed',
            top: 20,
            right: 20,
            zIndex: 9999,
            background: toast.type === 'success' ? '#16a34a' : '#dc2626',
            color: 'white',
            padding: '12px 20px',
            borderRadius: '10px',
            fontWeight: 600,
            fontSize: '13.5px',
            boxShadow: '0 8px 24px rgba(15, 23, 42, 0.2)',
          }}
        >
          {toast.msg}
        </div>
      )}

      {/* Header + Student Quick Strip */}
      <div className="stu-dash-card" style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: '16px' }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
          {profile?.avatarUrl ? (
            <img
              src={profile.avatarUrl}
              alt={profile.fullName || 'Avatar'}
              style={{ width: '54px', height: '54px', borderRadius: '50%', objectFit: 'cover', border: '2px solid #bfdbfe' }}
            />
          ) : (
            <div
              style={{
                width: '54px',
                height: '54px',
                borderRadius: '50%',
                background: 'linear-gradient(135deg, #1a6fb5 0%, #60a5fa 100%)',
                color: 'white',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                fontWeight: 800,
                fontSize: '18px',
                border: '2px solid #dbeafe',
                flexShrink: 0,
              }}
            >
              {initials}
            </div>
          )}
          <div>
            <div style={{ fontSize: '18px', fontWeight: 800, color: '#0f172a' }}>Đăng ký học phần trực tuyến</div>
            <div style={{ fontSize: '13px', color: '#64748b', marginTop: '2px' }}>
              Sinh viên: <strong style={{ color: '#0f172a' }}>{profile?.fullName || '—'}</strong> · MSSV: <strong>{profile?.studentCode || '—'}</strong>
              {profile?.className ? ` · Lớp ${profile.className}` : ''}
            </div>
          </div>
        </div>

        <div style={{ display: 'flex', gap: '12px', alignItems: 'center', flexWrap: 'wrap' }}>
          <div style={{ background: '#eff6ff', border: '1px solid #bfdbfe', borderRadius: '12px', padding: '8px 14px', textAlign: 'center' }}>
            <div style={{ fontSize: '11px', color: '#1d4ed8', fontWeight: 600 }}>TÍN CHỈ ĐÃ ĐK</div>
            <div style={{ fontSize: '17px', fontWeight: 800, color: '#1e3a8a' }}>
              {creditInfo.currentCredits ?? totalRegisteredCredits} / {creditInfo.maxCredits ?? 24} TC
            </div>
          </div>
          <div style={{ background: '#ecfdf5', border: '1px solid #bbf7d0', borderRadius: '12px', padding: '8px 14px', textAlign: 'center' }}>
            <div style={{ fontSize: '11px', color: '#15803d', fontWeight: 600 }}>LỚP ĐÃ ĐĂNG KÝ</div>
            <div style={{ fontSize: '17px', fontWeight: 800, color: '#166534' }}>
              {enrolled.length} lớp
            </div>
          </div>
        </div>
      </div>

      {/* Filter Bar */}
      <div className="stu-dash-card" style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', gap: '14px', padding: '16px 22px' }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: '10px', flexWrap: 'wrap' }}>
          <Calendar size={18} color="#1a6fb5" />
          <span style={{ fontWeight: 700, fontSize: '13.5px', color: '#0f172a' }}>Đợt đăng ký:</span>
          <select
            className="form-ctrl"
            style={{ width: '280px', borderRadius: '10px', fontWeight: 600 }}
            value={semId}
            onChange={(e) => setSemId(e.target.value)}
          >
            {semesters.length === 0 && <option value="">Đang tải học kỳ...</option>}
            {semesters.map((s) => (
              <option key={s.id} value={s.id}>
                {s.name}
              </option>
            ))}
          </select>
        </div>

        <div style={{ display: 'flex', gap: '6px', background: '#f1f5f9', padding: '4px', borderRadius: '999px' }}>
          {TYPE_OPTIONS.map((opt) => {
            const active = type === opt.value;
            return (
              <button
                key={opt.value}
                type="button"
                onClick={() => setType(opt.value)}
                style={{
                  border: 'none',
                  cursor: 'pointer',
                  padding: '6px 14px',
                  borderRadius: '999px',
                  fontSize: '12.5px',
                  fontWeight: 600,
                  transition: 'all 0.15s',
                  background: active ? '#1a6fb5' : 'transparent',
                  color: active ? 'white' : '#475569',
                  boxShadow: active ? '0 2px 6px rgba(26,111,181,0.25)' : 'none',
                }}
              >
                {opt.label}
              </button>
            );
          })}
        </div>
      </div>

      {/* Section 1: Courses awaiting registration */}
      <div className="stu-dash-card" style={{ padding: 0, overflow: 'hidden' }}>
        <div
          style={{
            padding: '14px 18px',
            borderBottom: '1px solid #e2e8f0',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'space-between',
            flexWrap: 'wrap',
            gap: '8px',
          }}
        >
          <div style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '14.5px', fontWeight: 700, color: '#0f172a' }}>
            <BookOpen size={16} color="#1a6fb5" />
            Môn học phần đang mở đăng ký
            <span style={{ background: '#eff6ff', color: '#1a6fb5', fontSize: '12px', fontWeight: 700, padding: '2px 9px', borderRadius: '999px' }}>
              {courses.length} môn
            </span>
          </div>
          <span style={{ fontSize: '12px', color: '#64748b' }}>
            Chọn một môn để xem danh sách lớp học phần mở trong đợt
          </span>
        </div>

        <div style={{ overflowX: 'auto' }}>
          <table className="tbl" style={{ width: '100%', fontSize: '13px', minWidth: '620px' }}>
            <thead>
              <tr style={{ background: '#f8fafc' }}>
                <th style={{ width: '70px', textAlign: 'center', color: '#475569' }}>Chọn</th>
                <th style={{ width: '140px', color: '#475569' }}>Mã HP</th>
                <th style={{ color: '#475569' }}>Tên môn học</th>
                <th style={{ width: '80px', textAlign: 'center', color: '#475569' }}>TC</th>
                <th style={{ width: '120px', textAlign: 'center', color: '#475569' }}>Số lớp mở</th>
                <th style={{ width: '160px', textAlign: 'center', color: '#475569' }}>Học kỳ</th>
              </tr>
            </thead>
            <tbody>
              {loading && (
                <tr>
                  <td colSpan="6" style={{ padding: '28px', textAlign: 'center', color: '#64748b' }}>
                    Đang tải danh sách học phần...
                  </td>
                </tr>
              )}
              {!loading &&
                courses.map((c, idx) => {
                  const isSelected = String(selectedCourseId) === String(c.courseId);
                  return (
                    <tr
                      key={c.courseId}
                      onClick={() => {
                        setSelectedCourseId(c.courseId);
                        setSelectedClassId(null);
                      }}
                      style={{
                        cursor: 'pointer',
                        background: isSelected ? '#eff6ff' : 'white',
                        boxShadow: isSelected ? 'inset 3px 0 0 #1a6fb5' : 'none',
                      }}
                    >
                      <td style={{ textAlign: 'center' }}>
                        <div style={{ display: 'inline-flex', alignItems: 'center', gap: '6px' }}>
                          <input type="radio" checked={isSelected} readOnly style={{ accentColor: '#1a6fb5', width: '15px', height: '15px' }} />
                          <span style={{ color: '#64748b', fontSize: '12px' }}>{idx + 1}</span>
                        </div>
                      </td>
                      <td style={{ color: '#1a6fb5', fontWeight: 700, whiteSpace: 'nowrap' }}>{c.courseCode}</td>
                      <td style={{ fontWeight: 600, color: '#0f172a' }}>{c.courseName}</td>
                      <td style={{ textAlign: 'center', fontWeight: 600 }}>{c.credits}</td>
                      <td style={{ textAlign: 'center' }}>
                        <span style={{ background: '#f1f5f9', color: '#334155', fontSize: '12px', fontWeight: 600, padding: '2px 9px', borderRadius: '999px' }}>
                          {c.classes.length} lớp
                        </span>
                      </td>
                      <td style={{ textAlign: 'center', color: '#475569' }}>{selectedSemesterLabel}</td>
                    </tr>
                  );
                })}
              {!loading && courses.length === 0 && (
                <tr>
                  <td colSpan="6" style={{ padding: '32px', textAlign: 'center', color: '#94a3b8' }}>
                    Không có môn học nào khả dụng cho đợt đăng ký này
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>

      {/* Section 2: Classes of selected course */}
      {selectedCourseId && (
        <div className="stu-dash-card" style={{ padding: 0, overflow: 'hidden', borderColor: '#bfdbfe' }}>
          <div
            style={{
              padding: '14px 18px',
              background: '#f8fbff',
              borderBottom: '1px solid #dbeafe',
              display: 'flex',
              justifyContent: 'space-between',
              alignItems: 'center',
              flexWrap: 'wrap',
              gap: '10px',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '14.5px', fontWeight: 700, color: '#0f172a' }}>
              <Sparkles size={16} color="#1a6fb5" />
              Lớp học phần chờ đăng ký
            </div>
            <label
              style={{
                fontSize: '13px',
                cursor: 'pointer',
                color: '#1e293b',
                display: 'inline-flex',
                alignItems: 'center',
                gap: '7px',
                fontWeight: 500,
                background: 'white',
                padding: '5px 11px',
                borderRadius: '8px',
                border: '1px solid #cbd5e1',
              }}
            >
              <input
                type="checkbox"
                checked={hideConflict}
                onChange={(e) => setHideConflict(e.target.checked)}
                style={{ width: '15px', height: '15px', accentColor: '#1a6fb5' }}
              />
              Hiển thị lớp không trùng lịch
            </label>
          </div>

          <div style={{ overflowX: 'auto' }}>
            <table className="tbl" style={{ width: '100%', fontSize: '13px', minWidth: '640px' }}>
              <thead>
                <tr style={{ background: '#f8fafc' }}>
                  <th style={{ width: '70px', textAlign: 'center', color: '#475569' }}>Chọn</th>
                  <th style={{ width: '140px', color: '#475569' }}>Mã LHP</th>
                  <th style={{ color: '#475569' }}>Tên lớp học phần</th>
                  <th style={{ width: '110px', textAlign: 'center', color: '#475569' }}>Sĩ số tối đa</th>
                  <th style={{ width: '100px', textAlign: 'center', color: '#475569' }}>Còn trống</th>
                  <th style={{ width: '210px', textAlign: 'center', color: '#475569' }}>Trạng thái</th>
                </tr>
              </thead>
              <tbody>
                {selectedCourseClasses.map((cls, idx) => {
                  const remainingSlots = cls.availableSlots ?? Math.max(0, (cls.maxStudents || 0) - (cls.enrolledCount || 0));
                  const isSelCls = String(selectedClassId) === String(cls.classId);
                  return (
                    <tr
                      key={cls.classId}
                      onClick={() => setSelectedClassId(cls.classId)}
                      style={{
                        cursor: 'pointer',
                        background: isSelCls ? '#eff6ff' : 'white',
                        boxShadow: isSelCls ? 'inset 3px 0 0 #1a6fb5' : 'none',
                      }}
                    >
                      <td style={{ textAlign: 'center' }}>
                        <div style={{ display: 'inline-flex', alignItems: 'center', gap: '6px' }}>
                          <input type="radio" checked={isSelCls} readOnly style={{ accentColor: '#1a6fb5', width: '15px', height: '15px' }} />
                          <span style={{ color: '#64748b', fontSize: '12px' }}>{idx + 1}</span>
                        </div>
                      </td>
                      <td style={{ color: '#1a6fb5', fontWeight: 700, whiteSpace: 'nowrap' }}>{cls.classCode}</td>
                      <td style={{ fontWeight: 600, color: '#0f172a' }}>{cls.name || cls.courseName}</td>
                      <td style={{ textAlign: 'center' }}>{cls.maxStudents}</td>
                      <td style={{ textAlign: 'center', color: remainingSlots === 0 ? '#dc2626' : '#16a34a', fontWeight: 700 }}>
                        {remainingSlots}
                      </td>
                      <td style={{ textAlign: 'center' }}>
                        {cls.alreadyEnrolled === 1 ? (
                          <span style={{ background: '#dcfce7', color: '#15803d', fontSize: '12px', fontWeight: 700, padding: '3px 10px', borderRadius: '999px' }}>
                            Đã đăng ký
                          </span>
                        ) : cls.canEnroll === false ? (
                          <span style={{ color: '#dc2626', fontSize: '12px', fontWeight: 500 }}>
                            {cls.ineligibleReason || 'Không đủ điều kiện'}
                          </span>
                        ) : (
                          <span style={{ background: '#f1f5f9', color: '#475569', fontSize: '12px', fontWeight: 600, padding: '3px 10px', borderRadius: '999px' }}>
                            Chờ đăng ký
                          </span>
                        )}
                      </td>
                    </tr>
                  );
                })}
                {selectedCourseClasses.length === 0 && (
                  <tr>
                    <td colSpan="6" style={{ padding: '28px', textAlign: 'center', color: '#94a3b8' }}>
                      Không tìm thấy lớp học phần phù hợp
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>

          {selectedClassId && selectedClass && (
            <div style={{ padding: '18px', background: '#f8fafc', borderTop: '1px solid #e2e8f0' }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px', flexWrap: 'wrap', gap: '8px' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#0f172a', fontWeight: 700, fontSize: '13.5px' }}>
                  <Clock size={15} color="#1a6fb5" />
                  Chi tiết lịch học dự kiến · {selectedClass.classCode}
                </div>
                <button
                  type="button"
                  className="btn btn-outline btn-sm"
                  style={{ borderRadius: '8px', padding: '5px 12px' }}
                  onClick={() => checkConflict(selectedClass)}
                >
                  Kiểm tra trùng lịch
                </button>
              </div>

              <div style={{ overflowX: 'auto', borderRadius: '10px', border: '1px solid #e2e8f0', background: 'white', marginBottom: '16px' }}>
                <table className="tbl" style={{ width: '100%', fontSize: '13px', minWidth: '640px' }}>
                  <thead>
                    <tr style={{ background: '#f8fafc' }}>
                      <th style={{ width: '55px', textAlign: 'center', color: '#475569' }}>STT</th>
                      <th style={{ color: '#475569' }}>Lịch học</th>
                      <th style={{ color: '#475569' }}>Phòng</th>
                      <th style={{ color: '#475569' }}>Dãy nhà / Tên phòng</th>
                      <th style={{ color: '#475569' }}>Giảng viên</th>
                      <th style={{ width: '110px', textAlign: 'center', color: '#475569' }}>Thông tin</th>
                    </tr>
                  </thead>
                  <tbody>
                    {(selectedClass.schedules.length > 0 ? selectedClass.schedules : [selectedClass]).map((sch, idx) => (
                      <tr key={sch.id || idx}>
                        <td style={{ textAlign: 'center' }}>{idx + 1}</td>
                        <td style={{ fontWeight: 600 }}>
                          {sch.dayOfWeek
                            ? `${DAY_NAMES[sch.dayOfWeek] || '—'} (T${sch.startPeriod} - T${sch.endPeriod})`
                            : 'Chưa có lịch'}
                        </td>
                        <td>
                          <span style={{ display: 'inline-flex', alignItems: 'center', gap: '4px' }}>
                            <MapPin size={13} color="#64748b" /> {sch.roomCode || selectedClass.roomNumber || '—'}
                          </span>
                        </td>
                        <td>{sch.roomName || selectedClass.building || 'Cơ sở chính'}</td>
                        <td style={{ fontWeight: 600, color: '#0f172a' }}>{selectedClass.teacherName}</td>
                        <td style={{ textAlign: 'center' }}>
                          <button
                            type="button"
                            className="btn btn-outline btn-sm"
                            style={{ borderRadius: '7px', padding: '4px 10px' }}
                            onClick={() => openTeacherDetails(selectedClass)}
                          >
                            <User size={13} /> Xem GV
                          </button>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>

              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: '12px', flexWrap: 'wrap' }}>
                <span style={{ fontSize: '12px', color: '#64748b' }}>
                  Lịch thi cuối kỳ sẽ được nhà trường công bố theo đợt vào cuối học kỳ tại mục Lịch theo tuần.
                </span>

                <div style={{ display: 'flex', gap: '10px', flexWrap: 'wrap' }}>
                  {selectedClass.availableSlots <= 0 && selectedClass.alreadyEnrolled !== 1 ? (
                    waitlistedIds.includes(selectedClass.classId) ? (
                      <button
                        type="button"
                        disabled={busy}
                        className="btn btn-outline"
                        style={{ borderRadius: '10px', padding: '10px 22px', fontWeight: 700 }}
                        onClick={() => handleLeaveWaitlist(selectedClass)}
                      >
                        <Hourglass size={16} />
                        {busy ? 'Đang xử lý...' : 'Rời hàng chờ (Waitlist)'}
                      </button>
                    ) : (
                      <button
                        type="button"
                        disabled={busy}
                        className="btn"
                        style={{ background: '#f59e0b', color: 'white', borderRadius: '10px', padding: '10px 22px', fontWeight: 700 }}
                        onClick={() => handleJoinWaitlist(selectedClass)}
                      >
                        <Hourglass size={16} />
                        {busy ? 'Đang xử lý...' : 'Đăng ký vào hàng chờ (Waitlist)'}
                      </button>
                    )
                  ) : (
                    <button
                      type="button"
                      className="btn btn-blue"
                      style={{ padding: '10px 26px', borderRadius: '10px', fontSize: '14px', fontWeight: 700 }}
                      onClick={() => handleRegister(selectedClass)}
                      disabled={selectedClass.alreadyEnrolled === 1 || selectedClass.canEnroll === false || busy}
                    >
                      <CheckCircle2 size={16} />
                      {selectedClass.alreadyEnrolled === 1
                        ? 'Đã đăng ký'
                        : selectedClass.canEnroll === false
                          ? selectedClass.ineligibleReason || 'Không thể đăng ký'
                          : busy
                            ? 'Đang xử lý...'
                            : 'Đăng ký môn học'}
                    </button>
                  )}
                </div>
              </div>
            </div>
          )}
        </div>
      )}

      {/* Section 3: Enrolled Classes */}
      <div className="stu-dash-card" style={{ padding: 0, overflow: 'hidden' }}>
        <div
          style={{
            padding: '14px 18px',
            borderBottom: '1px solid #e2e8f0',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'space-between',
            flexWrap: 'wrap',
            gap: '8px',
          }}
        >
          <div style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '14.5px', fontWeight: 700, color: '#0f172a' }}>
            <CheckCircle2 size={16} color="#16a34a" />
            Lớp học phần đã đăng ký trong học kỳ này
            <span
              style={{
                background: '#dcfce7',
                color: '#15803d',
                fontSize: '12px',
                fontWeight: 700,
                padding: '2px 9px',
                borderRadius: '999px',
              }}
            >
              {enrolled.length} lớp · {totalRegisteredCredits} TC
            </span>
          </div>
        </div>

        <div style={{ overflowX: 'auto' }}>
          <table className="tbl" style={{ width: '100%', minWidth: '720px', fontSize: '13px' }}>
            <thead>
              <tr style={{ background: '#f8fafc' }}>
                <th style={{ width: '55px', textAlign: 'center', color: '#475569' }}>STT</th>
                <th style={{ width: '130px', color: '#475569' }}>Mã LHP</th>
                <th style={{ color: '#475569' }}>Tên môn học</th>
                <th style={{ width: '65px', textAlign: 'center', color: '#475569' }}>TC</th>
                <th style={{ color: '#475569' }}>Giảng viên</th>
                <th style={{ width: '210px', textAlign: 'right', color: '#475569' }}>Thao tác</th>
              </tr>
            </thead>
            <tbody>
              {enrolled.map((e, idx) => (
                <tr key={e.classId}>
                  <td style={{ textAlign: 'center' }}>{idx + 1}</td>
                  <td style={{ color: '#1a6fb5', fontWeight: 700, whiteSpace: 'nowrap' }}>{e.classCode}</td>
                  <td style={{ fontWeight: 600, color: '#0f172a' }}>{e.courseName}</td>
                  <td style={{ textAlign: 'center', fontWeight: 600 }}>{e.credits}</td>
                  <td>{e.teacher?.fullName || e.teacherName || '—'}</td>
                  <td style={{ textAlign: 'right', whiteSpace: 'nowrap' }}>
                    <div style={{ display: 'inline-flex', gap: '6px', alignItems: 'center' }}>
                      <button
                        type="button"
                        className="btn btn-outline btn-sm"
                        style={{ borderRadius: '7px', padding: '4px 9px' }}
                        onClick={() => setViewModal(e)}
                      >
                        <Eye size={13} /> Xem lịch
                      </button>
                      <button
                        type="button"
                        className="btn btn-outline btn-sm"
                        style={{ borderRadius: '7px', padding: '4px 9px' }}
                        onClick={() => openTeacherDetails(e)}
                      >
                        <User size={13} /> Xem GV
                      </button>
                      <button
                        type="button"
                        className="btn btn-sm"
                        style={{ borderRadius: '7px', padding: '4px 9px', background: '#fef2f2', color: '#dc2626', border: '1px solid #fecaca', fontWeight: 600 }}
                        onClick={() => setCancelModal(e)}
                      >
                        <Trash2 size={13} /> Hủy
                      </button>
                    </div>
                  </td>
                </tr>
              ))}
              {enrolled.length === 0 && (
                <tr>
                  <td colSpan="6" style={{ padding: '32px', textAlign: 'center', color: '#94a3b8' }}>
                    Chưa đăng ký môn học nào trong học kỳ này
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>

      {/* Full Teacher Information Modal */}
      {teacherModal && (
        <div style={{ position: 'fixed', top: 0, left: 0, width: '100vw', height: '100vh', background: 'rgba(15, 23, 42, 0.5)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 10000 }}>
          <div style={{ background: 'white', padding: '24px', borderRadius: '14px', width: '540px', maxWidth: '92vw', boxShadow: '0 20px 40px rgba(15, 23, 42, 0.2)' }}>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', borderBottom: '1px solid #e2e8f0', paddingBottom: '12px', marginBottom: '16px' }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                <div style={{ width: '40px', height: '40px', borderRadius: '10px', background: '#eff6ff', color: '#1a6fb5', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
                  <User size={20} />
                </div>
                <div>
                  <h3 style={{ margin: 0, color: '#0f172a', fontSize: '16px', fontWeight: 700 }}>
                    Thông tin giảng viên
                  </h3>
                  <div style={{ fontSize: '12px', color: '#64748b' }}>
                    Lớp {teacherModal.classCode || '—'} · {teacherModal.courseName || '—'}
                  </div>
                </div>
              </div>
              <button
                type="button"
                onClick={() => setTeacherModal(null)}
                style={{ width: '30px', height: '30px', borderRadius: '8px', border: 'none', background: '#f1f5f9', cursor: 'pointer', fontSize: '16px', color: '#64748b' }}
              >
                ×
              </button>
            </div>

            <div style={{ display: 'grid', gridTemplateColumns: '150px 1fr', gap: '10px 12px', fontSize: '13.5px', lineHeight: 1.5, background: '#f8fafc', padding: '14px 16px', borderRadius: '10px', border: '1px solid #e2e8f0' }}>
              <span style={{ color: '#64748b' }}>Mã giảng viên:</span>
              <strong style={{ color: '#0f172a' }}>{teacherModal.teacherCode || '—'}</strong>
              <span style={{ color: '#64748b' }}>Họ và tên:</span>
              <strong style={{ color: '#1a6fb5' }}>{teacherModal.fullName || '—'}</strong>
              <span style={{ color: '#64748b' }}>Khoa / Bộ môn:</span>
              <span>{teacherModal.departmentName || '—'}</span>
              <span style={{ color: '#64748b' }}>Học vị:</span>
              <span>{teacherModal.qualification || '—'}</span>
              <span style={{ color: '#64748b' }}>Chuyên ngành:</span>
              <span>{teacherModal.specialization || '—'}</span>
              <span style={{ color: '#64748b' }}>Email liên hệ:</span>
              <span>{teacherModal.email || '—'}</span>
              <span style={{ color: '#64748b' }}>Số điện thoại:</span>
              <span>{teacherModal.phone || '—'}</span>
              <span style={{ color: '#64748b' }}>Môn phụ trách:</span>
              <span>{teacherModal.courseName || '—'} ({teacherModal.credits ?? 0} TC)</span>
            </div>

            {Array.isArray(teacherModal.schedules) && teacherModal.schedules.length > 0 && (
              <div style={{ marginTop: '14px' }}>
                <div style={{ fontSize: '12px', fontWeight: 700, color: '#475569', textTransform: 'uppercase', marginBottom: '6px' }}>
                  Lịch giảng dạy lớp học phần
                </div>
                <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                  {teacherModal.schedules.map((sch, i) => (
                    <div key={sch.id || i} style={{ fontSize: '12.5px', color: '#334155', background: '#eff6ff', padding: '7px 10px', borderRadius: '8px', display: 'flex', justifyContent: 'space-between', flexWrap: 'wrap', gap: '8px' }}>
                      <strong>
                        {sch.dayOfWeek ? `${DAY_NAMES[sch.dayOfWeek] || '—'} (Tiết ${sch.startPeriod}–${sch.endPeriod})` : 'Chưa xếp lịch'}
                      </strong>
                      <span>Phòng: {sch.roomCode || sch.roomNumber || '—'}</span>
                    </div>
                  ))}
                </div>
              </div>
            )}

            <div style={{ textAlign: 'right', marginTop: '20px' }}>
              <button
                type="button"
                className="btn btn-blue"
                style={{ borderRadius: '8px' }}
                onClick={() => setTeacherModal(null)}
              >
                Đóng
              </button>
            </div>
          </div>
        </div>
      )}

      {conflictModal && (
        <div style={{ position: 'fixed', top: 0, left: 0, width: '100vw', height: '100vh', background: 'rgba(15, 23, 42, 0.5)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 10000 }}>
          <div style={{ background: 'white', padding: '22px', borderRadius: '14px', width: '740px', maxWidth: '94vw', boxShadow: '0 20px 40px rgba(15, 23, 42, 0.2)' }}>
            <h3 style={{ margin: '0 0 16px 0', fontSize: '16px', fontWeight: 700, color: '#0f172a' }}>Kiểm tra trùng lịch học</h3>
            <div style={{ overflowX: 'auto', border: '1px solid #e2e8f0', borderRadius: '10px', marginBottom: '18px' }}>
              <table className="tbl" style={{ width: '100%', fontSize: '13px', minWidth: '480px' }}>
                <thead>
                  <tr style={{ background: '#f8fafc' }}>
                    <th>Mã LHP</th>
                    <th>Tên môn học</th>
                    <th style={{ textAlign: 'center' }}>Thứ</th>
                    <th style={{ textAlign: 'center' }}>Tiết</th>
                  </tr>
                </thead>
                <tbody>
                  {conflictModal.length === 0 ? (
                    <tr>
                      <td colSpan="4" style={{ padding: '24px', textAlign: 'center', color: '#16a34a', fontWeight: 600 }}>
                        Không bị trùng lịch với bất kỳ lớp nào bạn đã đăng ký
                      </td>
                    </tr>
                  ) : (
                    conflictModal.map((c) => (
                      <tr key={c.classId}>
                        <td style={{ fontWeight: 700, color: '#dc2626' }}>{c.classCode}</td>
                        <td>{c.courseName}</td>
                        <td style={{ textAlign: 'center' }}>{DAY_NAMES[c.dayOfWeek] || '—'}</td>
                        <td style={{ textAlign: 'center' }}>T{c.startPeriod} - T{c.endPeriod}</td>
                      </tr>
                    ))
                  )}
                </tbody>
              </table>
            </div>
            <div style={{ textAlign: 'right' }}>
              <button type="button" className="btn btn-outline" style={{ borderRadius: '8px' }} onClick={() => setConflictModal(null)}>
                Đóng
              </button>
            </div>
          </div>
        </div>
      )}

      {cancelModal && (
        <div style={{ position: 'fixed', top: 0, left: 0, width: '100vw', height: '100vh', background: 'rgba(15, 23, 42, 0.5)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 10000 }}>
          <div style={{ background: 'white', padding: '28px', borderRadius: '14px', width: '440px', maxWidth: '92vw', textAlign: 'center', boxShadow: '0 20px 40px rgba(15, 23, 42, 0.2)' }}>
            <div style={{ width: 54, height: 54, borderRadius: '50%', background: '#fef2f2', color: '#dc2626', display: 'flex', alignItems: 'center', justifyContent: 'center', margin: '0 auto 14px auto' }}>
              <AlertTriangle size={26} />
            </div>
            <h3 style={{ margin: '0 0 8px 0', fontSize: '17px', fontWeight: 700, color: '#0f172a' }}>Xác nhận hủy đăng ký</h3>
            <p style={{ color: '#475569', fontSize: '13.5px', marginBottom: '22px' }}>
              Bạn chắc chắn muốn hủy đăng ký lớp học phần <strong>{cancelModal.courseName}</strong> ({cancelModal.classCode})?
            </p>
            <div style={{ display: 'flex', justifyContent: 'center', gap: '10px' }}>
              <button
                type="button"
                className="btn btn-outline"
                style={{ borderRadius: '8px' }}
                onClick={() => setCancelModal(null)}
              >
                Quay lại
              </button>
              <button
                type="button"
                disabled={busy}
                className="btn"
                onClick={() => handleCancel(cancelModal)}
                style={{ background: '#dc2626', color: 'white', borderRadius: '8px', fontWeight: 600 }}
              >
                {busy ? 'Đang xử lý...' : 'Xác nhận hủy'}
              </button>
            </div>
          </div>
        </div>
      )}

      {viewModal && (
        <div style={{ position: 'fixed', top: 0, left: 0, width: '100vw', height: '100vh', background: 'rgba(15, 23, 42, 0.5)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 10000 }}>
          <div style={{ background: 'white', padding: '22px', borderRadius: '14px', width: '820px', maxWidth: '94vw', boxShadow: '0 20px 40px rgba(15, 23, 42, 0.2)' }}>
            <h3 style={{ margin: '0 0 16px 0', fontSize: '16px', fontWeight: 700, color: '#0f172a' }}>
              Lịch học chi tiết · {viewModal.courseName} ({viewModal.classCode})
            </h3>
            <div style={{ overflowX: 'auto', border: '1px solid #e2e8f0', borderRadius: '10px', marginBottom: '18px' }}>
              <table className="tbl" style={{ width: '100%', fontSize: '13px', minWidth: '580px' }}>
                <thead>
                  <tr style={{ background: '#f8fafc' }}>
                    <th style={{ textAlign: 'center' }}>STT</th>
                    <th>Lịch học</th>
                    <th>Phòng</th>
                    <th>Cơ sở</th>
                    <th>Giảng viên</th>
                  </tr>
                </thead>
                <tbody>
                  {(viewModal.schedules && viewModal.schedules.length > 0 ? viewModal.schedules : [viewModal]).map((sch, idx) => (
                    <tr key={sch.id || idx}>
                      <td style={{ textAlign: 'center' }}>{idx + 1}</td>
                      <td style={{ fontWeight: 600 }}>
                        {sch.dayOfWeek ? `${DAY_NAMES[sch.dayOfWeek] || ''} (T${sch.startPeriod} - T${sch.endPeriod})` : 'Chưa có lịch'}
                      </td>
                      <td>{sch.roomCode || sch.roomNumber || '—'}</td>
                      <td>{sch.roomName || viewModal.building || 'Cơ sở chính'}</td>
                      <td>{viewModal.teacher?.fullName || viewModal.teacherName || '—'}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
            <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '10px' }}>
              <button
                type="button"
                className="btn btn-outline"
                style={{ borderRadius: '8px' }}
                onClick={() => setViewModal(null)}
              >
                Đóng
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
