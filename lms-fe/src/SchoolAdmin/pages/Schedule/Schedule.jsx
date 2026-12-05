import React, { useState, useEffect, useMemo } from 'react';
import { Link } from 'react-router-dom';
import { CalendarDays } from 'lucide-react';
import { getClasses, getCatalogSemesters } from '../../schoolAdminApi';

const DAYS = [2, 3, 4, 5, 6, 7, 8];
const DAY_LABELS = { 2: 'Thứ 2', 3: 'Thứ 3', 4: 'Thứ 4', 5: 'Thứ 5', 6: 'Thứ 6', 7: 'Thứ 7', 8: 'Chủ nhật' };

export default function Schedule() {
  const [classes, setClasses] = useState([]);
  const [semesters, setSemesters] = useState([]);
  const [semesterId, setSemesterId] = useState('');
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    getCatalogSemesters()
      .then((sems) => {
        setSemesters(sems);
        const cur = sems.find((s) => s.isCurrent) || sems[0];
        if (cur) setSemesterId(cur.id);
      })
      .catch(() => {});
  }, []);

  useEffect(() => {
    setLoading(true);
    getClasses(semesterId ? { semesterId } : {})
      .then((items) => setClasses(items))
      .catch(() => setClasses([]))
      .finally(() => setLoading(false));
  }, [semesterId]);

  const slots = useMemo(() => {
    const out = [];
    classes.forEach((cls) => {
      (cls.schedules || []).forEach((s) => {
        out.push({
          ...s,
          classCode: cls.code,
          courseName: cls.course?.name || cls.name,
          teacherName: cls.teacher?.fullName || '—',
        });
      });
    });
    return out;
  }, [classes]);

  const renderCell = (day, shift) => {
    const matches = slots.filter((sc) => {
      if (Number(sc.dayOfWeek) !== day) return false;
      const p = Number(sc.startPeriod || 1);
      if (shift === 'morning') return p <= 5;
      if (shift === 'afternoon') return p >= 6 && p <= 9;
      return p >= 10;
    });

    if (matches.length === 0) return <div key={`${day}-${shift}`} className="wk-cell"></div>;

    return (
      <div key={`${day}-${shift}`} className="wk-cell">
        {matches.map((item) => (
          <div
            key={item.id}
            className={`sc-card ${item.sessionType === 'PRACTICE' || item.sessionType === 'LAB' ? 'sc-lab' : 'sc-reg'}`}
            style={{ marginBottom: 4 }}
          >
            <strong>{item.classCode}</strong>
            <br />
            <span style={{ fontSize: 11 }}>{item.courseName}</span>
            <br />
            Tiết {item.startPeriod}–{item.endPeriod} • Phòng {item.roomCode}
            <br />
            GV: {item.teacherName}
          </div>
        ))}
      </div>
    );
  };

  return (
    <div className="page">
      <div className="ph">
        <div>
          <div className="ph-title" style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
            <CalendarDays size={20} /> Thời khóa biểu toàn trường
          </div>
          <div className="ph-sub">Tổng hợp lịch học các lớp học phần đang mở trong học kỳ</div>
        </div>
        <div style={{ display: 'flex', gap: 8, alignItems: 'center' }}>
          <select
            className="fc"
            style={{ width: 220 }}
            value={semesterId}
            onChange={(e) => setSemesterId(e.target.value)}
          >
            <option value="">Tất cả học kỳ</option>
            {semesters.map((s) => (
              <option key={s.id} value={s.id}>
                {s.name} ({s.code})
              </option>
            ))}
          </select>
          <Link to="/batch-scheduling" className="btn btn-blue btn-sm" style={{ textDecoration: 'none' }}>
            + Xếp lịch tự động
          </Link>
        </div>
      </div>

      <div className="card" style={{ overflowX: 'auto' }}>
        {loading ? (
          <div style={{ padding: 30, textAlign: 'center', color: 'var(--muted)' }}>Đang tải thời khóa biểu...</div>
        ) : (
          <div className="wk-grid">
            <div className="wk-head" style={{ fontSize: '10px' }}>Ca học</div>
            {DAYS.map((dow) => (
              <div key={dow} className="wk-head">
                <div>{DAY_LABELS[dow]}</div>
              </div>
            ))}

            <div className="wk-cell ca">SÁNG</div>
            {DAYS.map((day) => renderCell(day, 'morning'))}

            <div className="wk-cell ca">CHIỀU</div>
            {DAYS.map((day) => renderCell(day, 'afternoon'))}

            <div className="wk-cell ca">TỐI</div>
            {DAYS.map((day) => renderCell(day, 'evening'))}
          </div>
        )}
      </div>
    </div>
  );
}
