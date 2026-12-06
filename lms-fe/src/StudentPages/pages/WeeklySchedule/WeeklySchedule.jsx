import React, { useEffect, useState } from 'react';
import { getProgressSchedule, getSemesters, getWeeklySchedule } from '../../studentApi';

const DAY_NAMES = ['', 'Chủ nhật', 'Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7'];
const DAYS = [2, 3, 4, 5, 6, 7, 1]; // Thứ 2 → Chủ nhật

function parseLocalDate(dateInput) {
  if (dateInput instanceof Date) {
    return new Date(dateInput.getFullYear(), dateInput.getMonth(), dateInput.getDate());
  }
  const str = String(dateInput || '');
  const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(str);
  if (m) {
    return new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
  }
  const d = new Date(dateInput);
  return new Date(d.getFullYear(), d.getMonth(), d.getDate());
}

function getMondayOf(date) {
  const d = parseLocalDate(date);
  const day = d.getDay();
  const diff = day === 0 ? -6 : 1 - day;
  d.setDate(d.getDate() + diff);
  return d;
}

function toLocalIso(d) {
  const local = parseLocalDate(d);
  const y = local.getFullYear();
  const m = String(local.getMonth() + 1).padStart(2, '0');
  const day = String(local.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
}

export default function WeeklySchedule() {
  const [rows, setRows] = useState([]);
  const [semesters, setSemesters] = useState([]);
  const [selectedSemId, setSelectedSemId] = useState('');
  const [progressRanges, setProgressRanges] = useState([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const [selectedDate, setSelectedDate] = useState(() => toLocalIso(new Date()));

  const todayIso = toLocalIso(new Date());
  const monday = getMondayOf(selectedDate);
  const weekDates = DAYS.map((_, i) => {
    const d = new Date(monday);
    d.setDate(monday.getDate() + i);
    return d;
  });
  const mondayDisplay = monday.toLocaleDateString('vi-VN');
  const sundayDisplay = weekDates[6].toLocaleDateString('vi-VN');

  useEffect(() => {
    getSemesters()
      .then((list) => {
        if (Array.isArray(list)) setSemesters(list);
      })
      .catch(() => {});
  }, []);

  const handleJumpSemester = (semId, mode = 'study') => {
    setSelectedSemId(semId);
    const sem = semesters.find((s) => String(s.id) === String(semId));
    if (!sem) return;
    if (mode === 'exam' && sem.endDate) {
      const d = parseLocalDate(sem.endDate);
      d.setDate(d.getDate() - 13);
      setSelectedDate(toLocalIso(d));
    } else if (sem.startDate) {
      const d = parseLocalDate(sem.startDate);
      d.setDate(d.getDate() + 7);
      setSelectedDate(toLocalIso(d));
    }
  };

  useEffect(() => {
    let active = true;
    setLoading(true);
    setError('');
    getWeeklySchedule(selectedDate)
      .then((data) => {
        if (!active) return;
        const processed = [];
        data.forEach((r) => {
          processed.push({ ...r, isOriginal: true });

          if (r.makeupStatus === 'APPROVED' && r.replacementDate) {
            const repDate = parseLocalDate(r.replacementDate);
            const dow = repDate.getDay() === 0 ? 1 : repDate.getDay() + 1;
            processed.push({
              ...r,
              dayOfWeek: dow,
              startPeriod: r.replacementStartPeriod,
              endPeriod: r.replacementEndPeriod,
              roomName: r.replacementRoomName || '—',
              isMakeup: true,
              makeupDateStr: toLocalIso(repDate),
            });
          }
        });
        setRows(processed);
        if (processed.length === 0) {
          getProgressSchedule()
            .then((prog) => {
              if (!active) return;
              setProgressRanges(prog.filter((p) => p.startDate));
            })
            .catch(() => {});
        } else {
          setProgressRanges([]);
        }
      })
      .catch((err) => {
        if (!active) return;
        setRows([]);
        setError(err?.response?.data?.message || 'Không thể tải lịch học tuần này từ máy chủ.');
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, [selectedDate]);

  const byDay = {};
  rows.forEach((r) => {
    const d = r.dayOfWeek;
    if (!byDay[d]) byDay[d] = [];
    byDay[d].push(r);
  });

  const sessionClass = (type) => {
    const normalized = String(type || '').toUpperCase();
    if (normalized === 'EXAM') return 'sched-yellow';
    if (normalized === 'LAB' || normalized === 'PRACTICE') return 'sched-blue';
    if (normalized === 'REGULAR' || normalized === 'THEORY') return 'sched-green';
    return 'sched-gray';
  };

  const goWeek = (delta) => {
    const d = parseLocalDate(selectedDate);
    d.setDate(d.getDate() + delta * 7);
    setSelectedDate(toLocalIso(d));
  };

  const suggestedDate = progressRanges[0]?.startDate ? toLocalIso(progressRanges[0].startDate) : '';
  const sessionWindows = [
    { label: 'Sáng', sub: 'Tiết 1 - 6', check: (p) => p >= 1 && p <= 5 },
    { label: 'Chiều', sub: 'Tiết 7 - 12', check: (p) => p >= 6 && p <= 9 },
    { label: 'Tối', sub: 'Tiết 13 - 15', check: (p) => p >= 10 || p === 0 },
  ];

  return (
    <div className="page active">
      <div className="page-title-bar" style={{ gap: '12px' }}>
        <div>
          <div className="page-title" style={{ margin: 0 }}>Lịch học, lịch thi theo tuần</div>
          <div style={{ fontSize: '12.5px', color: 'var(--text-light)', marginTop: '3px' }}>
            Tuần từ <strong>{mondayDisplay}</strong> đến <strong>{sundayDisplay}</strong>
          </div>
        </div>
        <div style={{ display: 'flex', alignItems: 'center', gap: '8px', flexWrap: 'wrap' }}>
          {semesters.length > 0 && (
            <select
              className="form-ctrl"
              style={{ width: '195px' }}
              value={selectedSemId}
              onChange={(e) => handleJumpSemester(e.target.value, 'study')}
              aria-label="Chọn nhanh học kỳ"
            >
              <option value="">-- Xem nhanh theo học kỳ --</option>
              {semesters.map((s) => (
                <option key={s.id} value={s.id}>
                  {s.name}
                </option>
              ))}
            </select>
          )}
          {selectedSemId && (
            <button
              type="button"
              className="btn btn-outline btn-sm"
              style={{ borderColor: '#eab308', color: '#854d0e', background: '#fef9c3' }}
              onClick={() => handleJumpSemester(selectedSemId, 'exam')}
            >
              Tuần thi HK
            </button>
          )}
          <input
            type="date"
            className="form-ctrl"
            style={{ width: '150px' }}
            value={selectedDate}
            onChange={(e) => {
              if (e.target.value) {
                setSelectedSemId('');
                setSelectedDate(e.target.value);
              }
            }}
          />
          <button
            type="button"
            className="btn btn-blue btn-sm"
            onClick={() => {
              setSelectedSemId('');
              setSelectedDate(toLocalIso(new Date()));
            }}
          >
            Hiện tại
          </button>
          <button type="button" className="btn btn-outline btn-sm" onClick={() => goWeek(-1)}>
            ‹ Trở về
          </button>
          <button type="button" className="btn btn-blue btn-sm" onClick={() => goWeek(1)}>
            Tiếp ›
          </button>
        </div>
      </div>

      {error && (
        <div className="card" style={{ marginBottom: '12px', padding: '12px 16px', background: '#fef2f2', border: '1px solid #fecaca', color: '#b91c1c', fontSize: '13px' }}>
          {error}
        </div>
      )}

      {!loading && !error && rows.length === 0 && (
        <div className="card" style={{ marginBottom: '12px', padding: '12px 16px', background: '#fffbeb', border: '1px solid #fde68a', color: '#92400e', fontSize: '13px', display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: '8px' }}>
          <span>
            {progressRanges.length > 0
              ? `Tuần này (${mondayDisplay} – ${sundayDisplay}) không có buổi học nào. Lịch học các lớp đã đăng ký bắt đầu từ ${new Date(progressRanges[0].startDate).toLocaleDateString('vi-VN')}.`
              : `Tuần này (${mondayDisplay} – ${sundayDisplay}) chưa có lịch học nào được xếp hoặc bạn chưa đăng ký học phần.`}
          </span>
          {suggestedDate && suggestedDate !== selectedDate && (
            <button type="button" className="btn btn-blue btn-sm" onClick={() => setSelectedDate(suggestedDate)}>
              Chuyển tới tuần bắt đầu học ({new Date(progressRanges[0].startDate).toLocaleDateString('vi-VN')})
            </button>
          )}
        </div>
      )}

      <div className="card" style={{ overflowX: 'auto', display: 'flex', flexDirection: 'column', minHeight: '580px' }}>
        {loading ? (
          <div style={{ flex: 1, display: 'flex', alignItems: 'center', justifyContent: 'center', color: 'var(--text-light)', minHeight: '520px' }}>
            Đang tải dữ liệu lịch...
          </div>
        ) : (
          <table className="week-tbl">
            <colgroup>
              <col style={{ width: '82px' }} />
              {DAYS.map((dow) => (
                <col key={dow} />
              ))}
            </colgroup>
            <tbody>
              <tr>
                <th>Ca học</th>
                {DAYS.map((dow, i) => {
                  const colIso = toLocalIso(weekDates[i]);
                  const isToday = colIso === todayIso;
                  return (
                    <th key={dow} className={isToday ? 'week-th-today' : ''}>
                      <div style={{ fontWeight: 700, fontSize: '13px' }}>{DAY_NAMES[dow]}</div>
                      <div style={{ fontSize: '11px', fontWeight: 400, color: '#dbeafe', marginTop: '2px' }}>
                        {weekDates[i].toLocaleDateString('vi-VN')}
                      </div>
                    </th>
                  );
                })}
              </tr>
              {sessionWindows.map((session) => (
                <tr key={session.label}>
                  <td className="ca">
                    <div>{session.label}</div>
                    <div style={{ fontSize: '10px', fontWeight: 500, color: 'var(--text-light)', marginTop: '4px' }}>
                      {session.sub}
                    </div>
                  </td>
                  {DAYS.map((dow, i) => {
                    const cellDate = toLocalIso(weekDates[i]);
                    const isToday = cellDate === todayIso;
                    const items = (byDay[dow] || []).filter((r) => {
                      const p = r.startPeriod || 0;
                      return session.check(p);
                    });
                    return (
                      <td key={dow} className={isToday ? 'week-td-today' : ''}>
                        {items.map((r, idx) => {
                          const isExceptionDay = r.exceptionDate === cellDate && r.isOriginal;
                          const isCancelled = (isExceptionDay && r.exceptionType === 'CANCELLED') || r.status === 'CANCELLED';
                          const isSubstituted = (isExceptionDay && r.exceptionType === 'SUBSTITUTED') || Boolean(r.isSubstitute);
                          const isMakeupHere = r.isMakeup && r.makeupDateStr === cellDate;
                          const isExam = String(r.sessionType || '').toUpperCase() === 'EXAM';

                          if (r.isMakeup && !isMakeupHere) return null;

                          let bgClass = sessionClass(r.sessionType);
                          if (isCancelled) bgClass = 'sched-gray opacity-70';
                          if (isMakeupHere) bgClass = 'sched-blue ring-2 ring-[#3b82f6] shadow-md';

                          return (
                            <div key={r.scheduleId || idx} className={`relative ${bgClass}`} style={{ marginBottom: idx < items.length - 1 ? '6px' : 0 }}>
                              {isCancelled && (
                                <div className="absolute top-0 right-0 bg-red-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-bl-lg rounded-tr-sm z-10">
                                  Nghỉ
                                </div>
                              )}
                              {!isCancelled && isMakeupHere && (
                                <div className="absolute top-0 right-0 bg-blue-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-bl-lg rounded-tr-sm z-10">
                                  Học bù
                                </div>
                              )}
                              {!isCancelled && !isMakeupHere && isExam && (
                                <div
                                  style={{
                                    display: 'inline-block',
                                    background: '#facc15',
                                    color: '#713f12',
                                    fontSize: '10px',
                                    fontWeight: 700,
                                    padding: '1px 6px',
                                    borderRadius: '4px',
                                    marginBottom: '4px',
                                  }}
                                >
                                  Lịch thi
                                </div>
                              )}
                              <div style={{ fontWeight: 700 }}>{r.courseName}</div>
                              <div style={{ fontSize: '11px', opacity: 0.9 }}>
                                {r.classCode}{r.courseCode ? ` – ${r.courseCode}` : ''}
                              </div>
                              <div>Tiết: {r.startPeriod} – {r.endPeriod}</div>
                              <div>Phòng: <strong>{r.roomName || '—'}</strong></div>
                              <div>
                                {isExam ? 'CBCT: ' : 'GV: '}
                                {isSubstituted && r.substituteTeacherName ? (
                                  <span className="text-blue-700 font-bold">{r.substituteTeacherName} (Dạy thay)</span>
                                ) : (
                                  <span className={isCancelled ? 'line-through text-gray-400' : ''}>{r.teacherName || '—'}</span>
                                )}
                              </div>
                            </div>
                          );
                        })}
                      </td>
                    );
                  })}
                </tr>
              ))}
            </tbody>
          </table>
        )}
        <div style={{ padding: '12px 16px', display: 'flex', gap: '18px', fontSize: '11.5px', borderTop: '1px solid var(--border)', flexWrap: 'wrap', background: '#f8fafc', marginTop: 'auto' }}>
          <span style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
            <span style={{ width: '12px', height: '12px', background: '#d1fae5', borderLeft: '3px solid #22c55e', borderRadius: '2px', display: 'inline-block' }} />
            Lý thuyết
          </span>
          <span style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
            <span style={{ width: '12px', height: '12px', background: '#dbeafe', borderLeft: '3px solid #3b82f6', borderRadius: '2px', display: 'inline-block' }} />
            Thực hành
          </span>
          <span style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
            <span style={{ width: '12px', height: '12px', background: '#fef9c3', borderLeft: '3px solid #eab308', borderRadius: '2px', display: 'inline-block' }} />
            Lịch thi
          </span>
          <span style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
            <span style={{ width: '12px', height: '12px', background: '#f1f5f9', borderLeft: '3px solid #94a3b8', borderRadius: '2px', display: 'inline-block' }} />
            Tạm ngưng / Khác
          </span>
        </div>
      </div>
    </div>
  );
}
