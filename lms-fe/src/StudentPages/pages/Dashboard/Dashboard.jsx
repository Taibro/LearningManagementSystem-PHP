import React, { useEffect, useMemo, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  Bell,
  Calendar,
  FileText,
  TrendingUp,
  Layers,
  BookOpen,
  ClipboardCheck,
  Award,
  Briefcase,
  MessageSquare,
  Star,
} from 'lucide-react';
import {
  getProfile,
  getOverview,
  getNextClass,
  getWeeklySchedule,
  getNotifications,
  getSemesters,
  getGrades,
  getCurriculum,
  getEnrolledClasses,
} from '../../studentApi';

const SHORTCUTS = [
  { to: '/notifications', label: 'Nhắc nhở', Icon: Briefcase },
  { to: '/grades', label: 'Kết quả học tập', Icon: TrendingUp },
  { to: '/weekly-schedule', label: 'Lịch theo tuần', Icon: Calendar },
  { to: '/progress-schedule', label: 'Lịch theo tiến độ', Icon: FileText },
  { to: '/attendance', label: 'Điểm danh QR', Icon: ClipboardCheck },
  { to: '/materials', label: 'Học liệu lớp học', Icon: BookOpen },
  { to: '/chat', label: 'Nhóm chat lớp', Icon: MessageSquare },
  { to: '/surveys', label: 'Khảo sát GV', Icon: Star },
  { to: '/curriculum', label: 'Chương trình khung', Icon: Layers },
  { to: '/student/course-registration', label: 'Đăng ký học phần', Icon: Award },
];

function ScoreComboChart({ rows }) {
  const [hovered, setHovered] = useState(null);

  if (!rows || rows.length === 0) {
    return (
      <div
        style={{
          position: 'relative',
          height: '235px',
          borderRadius: '12px',
          background: 'linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%)',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          overflow: 'hidden',
          border: '1px dashed #cbd5e1',
        }}
      >
        <div
          style={{
            display: 'flex',
            alignItems: 'flex-end',
            gap: '18px',
            opacity: 0.25,
            filter: 'blur(3px)',
            pointerEvents: 'none',
          }}
        >
          {[60, 88, 72, 110, 92, 76].map((h, i) => (
            <div
              key={i}
              style={{
                width: '26px',
                height: `${h}px`,
                borderRadius: '6px 6px 0 0',
                background: '#ef4444',
              }}
            />
          ))}
        </div>
        <span
          style={{
            position: 'absolute',
            fontSize: '13.5px',
            fontWeight: 600,
            color: '#475569',
            background: 'rgba(255,255,255,0.85)',
            padding: '6px 14px',
            borderRadius: '999px',
          }}
        >
          Chưa có dữ liệu hiển thị
        </span>
      </div>
    );
  }

  const width = 560;
  const height = 240;
  const padL = 42;
  const padR = 42;
  const padT = 26;
  const padB = 34;
  const plotW = width - padL - padR;
  const plotH = height - padT - padB;
  const count = rows.length;
  const slotW = plotW / count;
  const barW = Math.min(34, Math.max(16, slotW * 0.42));

  const yPos = (score) => {
    const clamped = Math.max(0, Math.min(10, Number(score || 0)));
    return padT + plotH - (clamped / 10) * plotH;
  };

  const points = rows.map((r, i) => {
    const cx = padL + slotW * i + slotW / 2;
    const score = Number(r.totalScore ?? r.gradeTotal ?? 0);
    const avg = Number(r.classAvgScore ?? score);
    return {
      ...r,
      cx,
      barY: yPos(score),
      barH: Math.max(2, padT + plotH - yPos(score)),
      avgY: yPos(avg),
      score,
      avg,
      shortCode: String(r.courseCode || r.classCode || '').slice(-4),
    };
  });

  const polylineStr = points.map((p) => `${p.cx},${p.avgY}`).join(' ');

  return (
    <div style={{ position: 'relative', width: '100%' }}>
      <svg
        viewBox={`0 0 ${width} ${height}`}
        style={{ width: '100%', height: '240px', overflow: 'visible', display: 'block' }}
      >
        <defs>
          <linearGradient id="stuRedBarGrad" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stopColor="#ef4444" />
            <stop offset="100%" stopColor="#dc2626" />
          </linearGradient>
        </defs>

        {[0, 2, 4, 6, 8, 10].map((tick) => {
          const y = yPos(tick);
          return (
            <g key={tick}>
              <line
                x1={padL}
                y1={y}
                x2={width - padR}
                y2={y}
                stroke={tick === 0 ? '#94a3b8' : '#e2e8f0'}
                strokeWidth={tick === 0 ? 1.2 : 1}
                strokeDasharray={tick === 0 ? undefined : '3 3'}
              />
              <text x={padL - 8} y={y + 3.5} textAnchor="end" fontSize="10" fill="#64748b">
                {tick}
              </text>
              <text x={width - padR + 8} y={y + 3.5} textAnchor="start" fontSize="10" fill="#64748b">
                {tick}
              </text>
            </g>
          );
        })}

        <text
          x={12}
          y={padT + plotH / 2}
          transform={`rotate(-90 12 ${padT + plotH / 2})`}
          textAnchor="middle"
          fontSize="10"
          fill="#ca8a04"
          fontWeight="600"
        >
          Điểm TB lớp HP
        </text>
        <text
          x={width - 10}
          y={padT + plotH / 2}
          transform={`rotate(90 ${width - 10} ${padT + plotH / 2})`}
          textAnchor="middle"
          fontSize="10"
          fill="#dc2626"
          fontWeight="600"
        >
          Điểm của bạn
        </text>

        {points.map((p, idx) => (
          <g
            key={p.classId || p.classCode || idx}
            style={{ cursor: 'pointer' }}
            onMouseEnter={() => setHovered(p)}
            onMouseLeave={() => setHovered(null)}
          >
            <rect
              x={p.cx - barW / 2}
              y={p.barY}
              width={barW}
              height={p.barH}
              rx={5}
              ry={5}
              fill="url(#stuRedBarGrad)"
              opacity={hovered && hovered.classCode !== p.classCode ? 0.65 : 1}
            />
            <text
              x={p.cx}
              y={p.barY - 6}
              textAnchor="middle"
              fontSize="10.5"
              fontWeight="700"
              fill="#b91c1c"
            >
              {p.score}
            </text>
            <text
              x={p.cx}
              y={height - 10}
              textAnchor="middle"
              fontSize="10"
              fill="#64748b"
            >
              {p.shortCode}
            </text>
          </g>
        ))}

        {points.length > 1 && (
          <polyline
            fill="none"
            stroke="#facc15"
            strokeWidth="2.4"
            strokeLinejoin="round"
            strokeLinecap="round"
            points={polylineStr}
            style={{ pointerEvents: 'none' }}
          />
        )}
        {points.map((p, idx) => (
          <circle
            key={`avg-${p.classId || p.classCode || idx}`}
            cx={p.cx}
            cy={p.avgY}
            r={hovered && hovered.classCode === p.classCode ? 6 : 4.5}
            fill="#facc15"
            stroke="#ca8a04"
            strokeWidth="1.8"
            style={{ cursor: 'pointer' }}
            onMouseEnter={() => setHovered(p)}
            onMouseLeave={() => setHovered(null)}
          />
        ))}
      </svg>

      {hovered && (
        <div
          style={{
            position: 'absolute',
            top: 4,
            right: 48,
            background: 'rgba(15, 23, 42, 0.92)',
            color: 'white',
            padding: '8px 12px',
            borderRadius: '10px',
            fontSize: '11.5px',
            lineHeight: 1.5,
            boxShadow: '0 6px 16px rgba(0,0,0,0.2)',
            pointerEvents: 'none',
            zIndex: 10,
            maxWidth: '240px',
          }}
        >
          <div style={{ fontWeight: 700, marginBottom: '2px' }}>{hovered.courseName}</div>
          <div>Điểm của bạn: <strong style={{ color: '#fca5a5' }}>{hovered.score}</strong></div>
          <div>Điểm TB lớp: <strong style={{ color: '#fde047' }}>{hovered.avg}</strong></div>
        </div>
      )}

      <div
        style={{
          display: 'flex',
          justifyContent: 'center',
          alignItems: 'center',
          gap: '20px',
          fontSize: '12px',
          color: '#475569',
          marginTop: '6px',
        }}
      >
        <span style={{ display: 'inline-flex', alignItems: 'center', gap: '6px' }}>
          <span style={{ width: '11px', height: '11px', borderRadius: '3px', background: '#ef4444', display: 'inline-block' }} />
          Điểm của bạn
        </span>
        <span style={{ display: 'inline-flex', alignItems: 'center', gap: '6px' }}>
          <span style={{ width: '11px', height: '11px', borderRadius: '50%', background: '#facc15', border: '2px solid #ca8a04', display: 'inline-block' }} />
          Điểm TB lớp học phần
        </span>
      </div>
    </div>
  );
}

function ProgressDonut({ passedCredits, totalCredits }) {
  const safeTotal = Math.max(1, Number(totalCredits || 0));
  const safePassed = Math.max(0, Math.min(safeTotal, Number(passedCredits || 0)));
  const ratio = totalCredits > 0 ? safePassed / safeTotal : 0;
  const pct = Math.round(ratio * 100);

  const radius = 56;
  const circumference = 2 * Math.PI * radius;
  const dashOffset = circumference * (1 - ratio);

  return (
    <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', padding: '10px 0' }}>
      <div style={{ position: 'relative', width: '164px', height: '164px' }}>
        <svg viewBox="0 0 160 160" style={{ width: '164px', height: '164px', transform: 'rotate(-90deg)' }}>
          <circle cx="80" cy="80" r="68" fill="none" stroke="#3b82f6" strokeWidth="10" opacity="0.9" />
          <circle cx="80" cy="80" r={radius} fill="none" stroke="#e2e8f0" strokeWidth="12" />
          <circle
            cx="80"
            cy="80"
            r={radius}
            fill="none"
            stroke="#10b981"
            strokeWidth="12"
            strokeLinecap="round"
            strokeDasharray={circumference}
            strokeDashoffset={dashOffset}
            style={{ transition: 'stroke-dashoffset 0.5s ease' }}
          />
        </svg>
        <div
          style={{
            position: 'absolute',
            inset: 0,
            display: 'flex',
            flexDirection: 'column',
            alignItems: 'center',
            justifyContent: 'center',
          }}
        >
          <span style={{ fontSize: '24px', fontWeight: 800, color: '#0f172a' }}>{pct}%</span>
          <span style={{ fontSize: '11px', color: '#64748b' }}>Hoàn thành</span>
        </div>
      </div>
      <div style={{ marginTop: '12px', fontSize: '16px', fontWeight: 700, color: '#1e293b' }}>
        {passedCredits}/{totalCredits || 0}{' '}
        <span style={{ fontSize: '13px', fontWeight: 500, color: '#64748b' }}>tín chỉ</span>
      </div>
    </div>
  );
}

export default function Dashboard() {
  const [profile, setProfile] = useState(null);
  const [overview, setOverview] = useState(null);
  const [nextClass, setNextClass] = useState(null);
  const [schedule, setSchedule] = useState([]);
  const [notifications, setNotifications] = useState([]);
  const [semesters, setSemesters] = useState([]);
  const [gradeRows, setGradeRows] = useState([]);
  const [curriculumItems, setCurriculumItems] = useState([]);
  const [enrolledList, setEnrolledList] = useState([]);
  const [gradeSemId, setGradeSemId] = useState('');
  const [classSemId, setClassSemId] = useState('');

  useEffect(() => {
    getProfile().then(setProfile).catch(() => {});
    getOverview().then(setOverview).catch(() => {});
    getNextClass().then(setNextClass).catch(() => {});
    getWeeklySchedule().then((data) => setSchedule(Array.isArray(data) ? data : [])).catch(() => {});
    getNotifications().then((data) => setNotifications(Array.isArray(data) ? data : [])).catch(() => {});
    getCurriculum().then((data) => setCurriculumItems(Array.isArray(data) ? data : [])).catch(() => {});
    getSemesters()
      .then((list) => {
        const sems = Array.isArray(list) ? list : [];
        setSemesters(sems);
        const current = sems.find((s) => s.isCurrent) || sems[0];
        if (current) {
          setGradeSemId((prev) => prev || String(current.id));
          setClassSemId((prev) => prev || String(current.id));
        }
      })
      .catch(() => {});
  }, []);

  useEffect(() => {
    getGrades(gradeSemId || undefined)
      .then((data) => setGradeRows(Array.isArray(data) ? data : []))
      .catch(() => setGradeRows([]));
  }, [gradeSemId]);

  useEffect(() => {
    if (!classSemId) {
      setEnrolledList([]);
      return;
    }
    getEnrolledClasses(classSemId)
      .then((data) => setEnrolledList(Array.isArray(data) ? data : []))
      .catch(() => setEnrolledList([]));
  }, [classSemId]);

  const initials = profile?.fullName
    ? profile.fullName.trim().split(/\s+/).slice(-2).map((w) => w[0]).join('').toUpperCase()
    : 'SV';

  const genderLabel =
    profile?.gender === 'MALE' ? 'Nam' : profile?.gender === 'FEMALE' ? 'Nữ' : profile?.gender || '—';

  const enrollmentYear =
    profile?.enrollmentYear ||
    (profile?.enrollmentDate ? String(profile.enrollmentDate).slice(0, 4) : '—');

  const birthDateDisplay = profile?.dateOfBirth
    ? new Date(profile.dateOfBirth).toLocaleDateString('vi-VN')
    : '—';

  const unreadCount = notifications.filter((n) => !n.isRead).length;
  const examCount = schedule.filter((s) => String(s.sessionType || '').toUpperCase() === 'EXAM').length;
  const studyCount = Math.max(0, schedule.length - examCount);

  const selectedGradeRows = useMemo(
    () => gradeRows.filter((item) => item.totalScore != null || item.gradeTotal != null),
    [gradeRows]
  );

  const curriculumProgress = useMemo(() => {
    const totalCredits = curriculumItems.reduce((sum, cc) => sum + Number(cc.course?.credits || 0), 0);
    const passedFromCurriculum = curriculumItems
      .filter((cc) => cc.completionStatus === 'PASSED')
      .reduce((sum, cc) => sum + Number(cc.course?.credits || 0), 0);
    const passedCredits = passedFromCurriculum || Number(overview?.totalCreditsEarned || 0);
    return {
      passedCredits,
      totalCredits: totalCredits || Math.max(passedCredits, 145),
    };
  }, [curriculumItems, overview]);

  return (
    <div className="page active">
      {/* Row 1: Profile + KPI Cards */}
      <div className="stu-dash-row1">
        <div className="stu-dash-card">
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '14px' }}>
            <h2 style={{ fontSize: '16px', fontWeight: 700, color: '#0f172a', margin: 0 }}>
              Thông tin sinh viên
            </h2>
            <Link to="/student-info" style={{ fontSize: '12.5px', fontWeight: 600, color: 'var(--blue)', textDecoration: 'none' }}>
              Xem chi tiết →
            </Link>
          </div>

          <div style={{ display: 'flex', gap: '22px', alignItems: 'center', flexWrap: 'wrap' }}>
            <div style={{ textAlign: 'center', flexShrink: 0 }}>
              {profile?.avatarUrl ? (
                <img
                  src={profile.avatarUrl}
                  alt={profile.fullName || 'Avatar'}
                  style={{
                    width: '92px',
                    height: '92px',
                    borderRadius: '50%',
                    objectFit: 'cover',
                    border: '3px solid #bfdbfe',
                    boxShadow: '0 4px 10px rgba(26,111,181,0.14)',
                  }}
                />
              ) : (
                <div
                  style={{
                    width: '92px',
                    height: '92px',
                    borderRadius: '50%',
                    background: 'linear-gradient(135deg, #1a6fb5 0%, #60a5fa 100%)',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    color: 'white',
                    fontSize: '30px',
                    fontWeight: 700,
                    border: '3px solid #dbeafe',
                  }}
                >
                  {initials}
                </div>
              )}
            </div>

            <div
              style={{
                flex: 1,
                minWidth: '240px',
                display: 'grid',
                gridTemplateColumns: 'repeat(auto-fit, minmax(210px, 1fr))',
                gap: '8px 24px',
                fontSize: '13px',
                lineHeight: 1.5,
              }}
            >
              <div><span style={{ color: '#64748b' }}>MSSV: </span><strong>{profile?.studentCode || overview?.studentCode || '—'}</strong></div>
              <div><span style={{ color: '#64748b' }}>Lớp học: </span><strong>{profile?.className || '—'}</strong></div>
              <div><span style={{ color: '#64748b' }}>Họ tên: </span><strong>{profile?.fullName || '—'}</strong></div>
              <div><span style={{ color: '#64748b' }}>Khóa học: </span><strong>{enrollmentYear}</strong></div>
              <div><span style={{ color: '#64748b' }}>Giới tính: </span><strong>{genderLabel}</strong></div>
              <div><span style={{ color: '#64748b' }}>GPA (hệ 4): </span><strong>{overview?.gpa4 != null ? Number(overview.gpa4).toFixed(2) : '—'} ({overview?.totalCreditsEarned ?? 0} TC)</strong></div>
              <div><span style={{ color: '#64748b' }}>Ngày sinh: </span><strong>{birthDateDisplay}</strong></div>
              <div><span style={{ color: '#64748b' }}>Học lực: </span><strong>{overview?.academicRank || '—'}</strong></div>
              <div><span style={{ color: '#64748b' }}>Email: </span><strong>{profile?.email || '—'}</strong></div>
              <div><span style={{ color: '#64748b' }}>Ngành: </span><strong>{profile?.major || profile?.departmentName || '—'}</strong></div>
            </div>
          </div>
        </div>

        <div style={{ display: 'flex', flexDirection: 'column', gap: '14px' }}>
          <div className="stu-dash-card" style={{ padding: '16px 20px', flex: 1, display: 'flex', flexDirection: 'column', justifyContent: 'space-between' }}>
            <div style={{ fontSize: '13px', fontWeight: 600, color: '#475569' }}>Nhắc nhở mới, chưa xem</div>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', margin: '6px 0' }}>
              <span style={{ fontSize: '34px', fontWeight: 800, color: '#0f172a', lineHeight: 1 }}>{unreadCount}</span>
              <div style={{ width: '40px', height: '40px', borderRadius: '12px', background: '#f1f5f9', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#475569' }}>
                <Bell size={20} />
              </div>
            </div>
            <Link to="/notifications" style={{ fontSize: '12.5px', fontWeight: 600, color: 'var(--blue)', textDecoration: 'none' }}>
              Xem chi tiết
            </Link>
          </div>

          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '14px', flex: 1 }}>
            <div
              className="stu-dash-card"
              style={{
                padding: '16px 18px',
                background: 'linear-gradient(135deg, #e0f2fe 0%, #f0f9ff 100%)',
                borderColor: '#bae6fd',
                display: 'flex',
                flexDirection: 'column',
                justifyContent: 'space-between',
              }}
            >
              <div style={{ fontSize: '12.5px', fontWeight: 600, color: '#0369a1' }}>Lịch học trong tuần</div>
              <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', margin: '6px 0' }}>
                <span style={{ fontSize: '32px', fontWeight: 800, color: '#0284c7', lineHeight: 1 }}>
                  {studyCount}
                </span>
                <div style={{ width: '34px', height: '34px', borderRadius: '10px', background: 'rgba(255,255,255,0.75)', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#0284c7' }}>
                  <Calendar size={18} />
                </div>
              </div>
              <Link to="/weekly-schedule" style={{ fontSize: '12px', fontWeight: 600, color: '#0284c7', textDecoration: 'none' }}>
                Xem chi tiết
              </Link>
            </div>

            <div
              className="stu-dash-card"
              style={{
                padding: '16px 18px',
                background: 'linear-gradient(135deg, #fef9c3 0%, #fffdf2 100%)',
                borderColor: '#fde047',
                display: 'flex',
                flexDirection: 'column',
                justifyContent: 'space-between',
              }}
            >
              <div style={{ fontSize: '12.5px', fontWeight: 600, color: '#a16207' }}>Lịch thi trong tuần</div>
              <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', margin: '6px 0' }}>
                <span style={{ fontSize: '32px', fontWeight: 800, color: '#d97706', lineHeight: 1 }}>
                  {examCount}
                </span>
                <div style={{ width: '34px', height: '34px', borderRadius: '10px', background: 'rgba(255,255,255,0.75)', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#d97706' }}>
                  <FileText size={18} />
                </div>
              </div>
              <Link to="/weekly-schedule" style={{ fontSize: '12px', fontWeight: 600, color: '#d97706', textDecoration: 'none' }}>
                Xem chi tiết
              </Link>
            </div>
          </div>
        </div>
      </div>

      {/* Upcoming Next Class Banner */}
      {nextClass && (
        <div
          className="stu-dash-card"
          style={{
            marginBottom: '16px',
            padding: '14px 20px',
            borderLeft: '4px solid #1a6fb5',
            display: 'flex',
            justifyContent: 'space-between',
            alignItems: 'center',
            flexWrap: 'wrap',
            gap: '10px',
          }}
        >
          <div>
            <div style={{ fontSize: '11.5px', fontWeight: 700, color: 'var(--blue)', textTransform: 'uppercase' }}>
              Buổi học sắp tới
            </div>
            <div style={{ fontSize: '15px', fontWeight: 700, color: '#0f172a', marginTop: '2px' }}>
              {nextClass.courseName} ({nextClass.classCode})
            </div>
            <div style={{ fontSize: '12.5px', color: 'var(--text-light)', marginTop: '2px' }}>
              Ngày {nextClass.date} • Tiết {nextClass.startPeriod}–{nextClass.endPeriod} • Phòng {nextClass.roomCode} • GV: {nextClass.teacherName || '—'}
            </div>
          </div>
          <Link to="/attendance" className="btn btn-blue btn-sm" style={{ textDecoration: 'none' }}>
            Điểm danh QR
          </Link>
        </div>
      )}

      {/* Row 2: Quick Action Shortcuts */}
      <div className="stu-dash-shortcuts">
        {SHORTCUTS.map((item) => {
          const IconComponent = item.Icon;
          return (
            <Link key={item.to} to={item.to} className="stu-shortcut-btn">
              <div
                style={{
                  width: '38px',
                  height: '38px',
                  borderRadius: '11px',
                  background: '#eff6ff',
                  color: 'var(--blue)',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                }}
              >
                <IconComponent size={19} />
              </div>
              <span>{item.label}</span>
            </Link>
          );
        })}
      </div>

      {/* Row 3: Grades Combo Chart, Credit Progress Ring, Registered Classes */}
      <div className="stu-dash-row3">
        <div className="stu-dash-card">
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: '10px', marginBottom: '12px', flexWrap: 'wrap' }}>
            <h3 style={{ fontSize: '15.5px', fontWeight: 700, color: '#0f172a', margin: 0 }}>
              Kết quả học tập
            </h3>
            <select
              className="form-ctrl"
              style={{ width: '175px', borderRadius: '8px' }}
              value={gradeSemId}
              onChange={(e) => setGradeSemId(e.target.value)}
            >
              <option value="">Tất cả học kỳ</option>
              {semesters.map((s) => (
                <option key={s.id} value={s.id}>
                  {s.name}
                </option>
              ))}
            </select>
          </div>
          <ScoreComboChart rows={selectedGradeRows} />
        </div>

        <div className="stu-dash-card" style={{ display: 'flex', flexDirection: 'column', justifyContent: 'space-between' }}>
          <h3 style={{ fontSize: '15.5px', fontWeight: 700, color: '#0f172a', margin: 0 }}>
            Tiến độ học tập
          </h3>
          <ProgressDonut
            passedCredits={curriculumProgress.passedCredits}
            totalCredits={curriculumProgress.totalCredits}
          />
          <div style={{ textAlign: 'center' }}>
            <Link to="/curriculum" style={{ fontSize: '12.5px', fontWeight: 600, color: 'var(--blue)', textDecoration: 'none' }}>
              Xem chương trình khung →
            </Link>
          </div>
        </div>

        <div className="stu-dash-card" style={{ display: 'flex', flexDirection: 'column' }}>
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: '10px', marginBottom: '12px', flexWrap: 'wrap' }}>
            <h3 style={{ fontSize: '15.5px', fontWeight: 700, color: '#0f172a', margin: 0 }}>
              Lớp học phần
            </h3>
            <select
              className="form-ctrl"
              style={{ width: '175px', borderRadius: '8px' }}
              value={classSemId}
              onChange={(e) => setClassSemId(e.target.value)}
            >
              {semesters.length === 0 && <option value="">Đang tải học kỳ...</option>}
              {semesters.map((s) => (
                <option key={s.id} value={s.id}>
                  {s.name}
                </option>
              ))}
            </select>
          </div>

          <div
            style={{
              display: 'flex',
              justifyContent: 'space-between',
              fontSize: '12px',
              fontWeight: 600,
              color: '#64748b',
              paddingBottom: '8px',
              borderBottom: '1px solid #e2e8f0',
            }}
          >
            <span>Môn học/học phần</span>
            <span>Số tín chỉ</span>
          </div>

          <div style={{ flex: 1, overflowY: 'auto', maxHeight: '225px' }}>
            {enrolledList.length === 0 ? (
              <div style={{ padding: '44px 12px', textAlign: 'center', color: '#94a3b8', fontSize: '13px' }}>
                Chưa có lớp học phần trong học kỳ này
              </div>
            ) : (
              enrolledList.map((c) => (
                <div
                  key={c.classId || c.classCode}
                  style={{
                    display: 'flex',
                    justifyContent: 'space-between',
                    alignItems: 'center',
                    gap: '12px',
                    padding: '10px 4px',
                    borderBottom: '1px solid #f1f5f9',
                  }}
                >
                  <div style={{ minWidth: 0 }}>
                    <Link
                      to="/student/course-registration"
                      style={{
                        color: 'var(--blue)',
                        fontWeight: 700,
                        fontSize: '12.5px',
                        textDecoration: 'none',
                        display: 'block',
                      }}
                    >
                      {c.classCode}
                    </Link>
                    <div
                      style={{
                        fontSize: '12.5px',
                        color: '#334155',
                        whiteSpace: 'nowrap',
                        overflow: 'hidden',
                        textOverflow: 'ellipsis',
                      }}
                      title={c.courseName}
                    >
                      {c.courseName}
                    </div>
                  </div>
                  <span
                    style={{
                      fontWeight: 700,
                      color: '#0f172a',
                      fontSize: '13px',
                      flexShrink: 0,
                      background: '#f1f5f9',
                      padding: '2px 10px',
                      borderRadius: '999px',
                    }}
                  >
                    {c.credits}
                  </span>
                </div>
              ))
            )}
          </div>
        </div>
      </div>
    </div>
  );
}
