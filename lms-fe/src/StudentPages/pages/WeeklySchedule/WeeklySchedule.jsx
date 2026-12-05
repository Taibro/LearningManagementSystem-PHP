import React, { useEffect, useState } from 'react';
import { getProgressSchedule, getWeeklySchedule } from '../../studentApi';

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

// Tính ngày đầu tuần (Thứ 2) từ một ngày bất kỳ theo giờ địa phương
function getMondayOf(date) {
  const d = parseLocalDate(date);
  const day = d.getDay(); // 0=CN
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
  const [progressRanges, setProgressRanges] = useState([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const [selectedDate, setSelectedDate] = useState(() => toLocalIso(new Date()));

  const monday = getMondayOf(selectedDate);
  const weekDates = DAYS.map((_, i) => {
    const d = new Date(monday);
    d.setDate(monday.getDate() + i);
    return d;
  });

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

  // Map dayOfWeek → danh sách lịch
  const byDay = {};
  rows.forEach(r => {
    const d = r.dayOfWeek;
    if (!byDay[d]) byDay[d] = [];
    byDay[d].push(r);
  });

  const sessionClass = (type) => {
    if (type === 'REGULAR') return 'sched-green';
    if (type === 'LAB') return 'sched-blue';
    return 'sched-gray';
  };

  const goWeek = (delta) => {
    const d = parseLocalDate(selectedDate);
    d.setDate(d.getDate() + delta * 7);
    setSelectedDate(toLocalIso(d));
  };

  const suggestedDate = progressRanges[0]?.startDate ? toLocalIso(progressRanges[0].startDate) : '';

  return (
    <div className="page active">
      <div className="page-title-bar">
        <div className="page-title" style={{margin:0}}>Lịch học, lịch thi theo tuần</div>
        <div style={{display:'flex',alignItems:'center',gap:'8px',flexWrap:'wrap'}}>
          <input type="date" className="form-ctrl" style={{width:'150px'}}
            value={selectedDate}
            onChange={e => setSelectedDate(e.target.value)} />
          <button className="btn btn-blue btn-sm" onClick={() => setSelectedDate(toLocalIso(new Date()))}>Hiện tại</button>
          <button className="btn btn-outline btn-sm" onClick={() => goWeek(-1)}>‹ Trở về</button>
          <button className="btn btn-blue btn-sm" onClick={() => goWeek(1)}>Tiếp ›</button>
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
              ? `Tuần này (${weekDates[0].toLocaleDateString('vi-VN')} – ${weekDates[6].toLocaleDateString('vi-VN')}) không có buổi học nào. Lịch học các lớp đã đăng ký bắt đầu từ ${new Date(progressRanges[0].startDate).toLocaleDateString('vi-VN')}.`
              : `Tuần này (${weekDates[0].toLocaleDateString('vi-VN')} – ${weekDates[6].toLocaleDateString('vi-VN')}) chưa có lịch học nào được xếp hoặc bạn chưa đăng ký học phần.`}
          </span>
          {suggestedDate && suggestedDate !== selectedDate && (
            <button className="btn btn-blue btn-sm" onClick={() => setSelectedDate(suggestedDate)}>
              Chuyển tới tuần bắt đầu học ({new Date(progressRanges[0].startDate).toLocaleDateString('vi-VN')})
            </button>
          )}
        </div>
      )}

      <div className="card" style={{overflowX:'auto'}}>
        {loading && <div style={{padding:'20px',textAlign:'center',color:'var(--text-light)'}}>Đang tải...</div>}
        {!loading && (
          <table className="week-tbl">
            <tbody>
              <tr>
                <th style={{width:'70px'}}>Ca học</th>
                {DAYS.map((dow, i) => (
                  <th key={dow}>
                    <div style={{fontWeight:700}}>{DAY_NAMES[dow]}</div>
                    <div style={{fontSize:'11px',fontWeight:400,color:'#bfdbfe'}}>
                      {weekDates[i].toLocaleDateString('vi-VN')}
                    </div>
                  </th>
                ))}
              </tr>
              {['Sáng', 'Chiều', 'Tối'].map((session, si) => (
                <tr key={session}>
                  <td className="ca">{session}</td>
                  {DAYS.map((dow, i) => {
                    const cellDate = toLocalIso(weekDates[i]);
                    const items = (byDay[dow] || []).filter(r => {
                      const p = r.startPeriod || 0;
                      if (si === 0) return p >= 1 && p <= 5;
                      if (si === 1) return p >= 6 && p <= 9;
                      return p >= 10;
                    });
                    return (
                      <td key={dow}>
                        {items.map((r, i) => {
                          const isExceptionDay = r.exceptionDate === cellDate && r.isOriginal;
                          const isCancelled = isExceptionDay && r.exceptionType === 'CANCELLED';
                          const isSubstituted = isExceptionDay && r.exceptionType === 'SUBSTITUTED';
                          
                          const isMakeupHere = r.isMakeup && r.makeupDateStr === cellDate;
                          
                          // If it's a makeup object but not for this cell's date (it could be in a different week), skip it
                          if (r.isMakeup && !isMakeupHere) return null;
                          
                          let bgClass = sessionClass(r.sessionType);
                          if (isCancelled) bgClass = 'sched-gray opacity-70';
                          if (isMakeupHere) bgClass = 'sched-blue ring-2 ring-[#3b82f6] shadow-md';
                          
                          return (
                            <div key={i} className={`relative ${bgClass}`} style={{marginBottom: i < items.length - 1 ? '4px' : 0}}>
                              {isCancelled && (
                                <div className="absolute top-0 right-0 bg-red-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-bl-lg rounded-tr-sm z-10">
                                  Nghỉ
                                </div>
                              )}
                              {isMakeupHere && (
                                <div className="absolute top-0 right-0 bg-blue-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-bl-lg rounded-tr-sm z-10">
                                  Học bù
                                </div>
                              )}
                              <strong>{r.courseName}</strong><br/>
                              {r.classCode} – {r.courseCode}<br/>
                              Tiết: {r.startPeriod} – {r.endPeriod}<br/>
                              Phòng: {r.roomName || '—'}<br/>
                              GV: {isSubstituted && r.substituteTeacherName ? (
                                <span className="text-purple-600 font-bold">{r.substituteTeacherName} (Dạy thay)</span>
                              ) : (
                                <span className={isCancelled ? 'line-through text-gray-400' : ''}>{r.teacherName || '—'}</span>
                              )}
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
        <div style={{padding:'10px 12px',display:'flex',gap:'16px',fontSize:'11px',borderTop:'1px solid var(--border)'}}>
          <span style={{display:'flex',alignItems:'center',gap:'4px'}}><span style={{width:'12px',height:'12px',background:'#d1fae5',borderLeft:'3px solid #22c55e',display:'inline-block'}}></span>Lý thuyết</span>
          <span style={{display:'flex',alignItems:'center',gap:'4px'}}><span style={{width:'12px',height:'12px',background:'#dbeafe',borderLeft:'3px solid #3b82f6',display:'inline-block'}}></span>Thực hành</span>
          <span style={{display:'flex',alignItems:'center',gap:'4px'}}><span style={{width:'12px',height:'12px',background:'#f1f5f9',borderLeft:'3px solid #94a3b8',display:'inline-block'}}></span>Khác</span>
        </div>
      </div>
    </div>
  );
}