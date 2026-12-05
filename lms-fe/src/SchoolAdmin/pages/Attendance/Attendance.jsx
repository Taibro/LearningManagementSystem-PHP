import React, { useState, useEffect, useMemo, useCallback } from 'react';
import { Check, Search, X, CheckCircle2, XCircle, FileText } from 'lucide-react';
import { getClasses, getAttendanceRecords } from '../../schoolAdminApi';

const DAY_LABELS = { 2: 'Thứ 2', 3: 'Thứ 3', 4: 'Thứ 4', 5: 'Thứ 5', 6: 'Thứ 6', 7: 'Thứ 7', 8: 'CN' };

export default function Attendance() {
  const [classes, setClasses] = useState([]);
  const [selectedClassId, setSelectedClassId] = useState('');
  const [selectedScheduleId, setSelectedScheduleId] = useState('');
  const [date, setDate] = useState(() => new Date().toISOString().slice(0, 10));
  const [records, setRecords] = useState([]);
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    getClasses()
      .then((items) => {
        setClasses(items);
        if (items.length > 0) {
          setSelectedClassId(items[0].id);
        }
      })
      .catch(() => {});
  }, []);

  const currentClass = useMemo(
    () => classes.find((c) => c.id === selectedClassId) || null,
    [classes, selectedClassId]
  );

  const schedules = useMemo(() => currentClass?.schedules || [], [currentClass]);

  useEffect(() => {
    if (schedules.length > 0 && !schedules.some((s) => s.id === selectedScheduleId)) {
      setSelectedScheduleId(schedules[0].id);
    } else if (schedules.length === 0) {
      setSelectedScheduleId('');
      setRecords([]);
    }
  }, [schedules, selectedScheduleId]);

  const fetchRecords = useCallback(async () => {
    if (!selectedScheduleId) return;
    setLoading(true);
    try {
      const res = await getAttendanceRecords(selectedScheduleId, date);
      setRecords(res?.items || []);
    } catch {
      setRecords([]);
    } finally {
      setLoading(false);
    }
  }, [selectedScheduleId, date]);

  useEffect(() => {
    if (selectedScheduleId) {
      fetchRecords();
    }
  }, [selectedScheduleId, fetchRecords]);

  const countPresent = records.filter((r) => r.status === 'PRESENT').length;
  const countLate = records.filter((r) => r.status === 'LATE').length;
  const countAbsent = records.filter((r) => r.status === 'ABSENT').length;

  const renderStatusBadge = (status) => {
    if (status === 'PRESENT') return <span className="badge b-green"><Check className="w-3.5 h-3.5 inline-block mr-1" /> PRESENT</span>;
    if (status === 'LATE') return <span className="badge b-amber">LATE</span>;
    if (status === 'ABSENT') return <span className="badge b-red"><X className="w-3.5 h-3.5 inline-block mr-1" /> ABSENT</span>;
    if (status === 'EXCUSED') return <span className="badge b-blue">EXCUSED</span>;
    return <span className="badge b-gray">{status}</span>;
  };

  return (
    <div className="page">
      <div className="ph">
        <div>
          <div className="ph-title">Giám sát Điểm danh</div>
          <div className="ph-sub">Tra cứu dữ liệu điểm danh theo ca học phần và ngày học</div>
        </div>
      </div>

      <div className="card mb4">
        <div className="filter-bar">
          <select
            className="fc"
            style={{ maxWidth: '280px' }}
            value={selectedClassId}
            onChange={(e) => setSelectedClassId(e.target.value)}
          >
            {classes.map((c) => (
              <option key={c.id} value={c.id}>
                {c.code} — {c.course?.name || c.name}
              </option>
            ))}
          </select>
          <select
            className="fc"
            style={{ maxWidth: '220px' }}
            value={selectedScheduleId}
            onChange={(e) => setSelectedScheduleId(e.target.value)}
          >
            {schedules.length === 0 ? (
              <option value="">-- Chưa có ca học --</option>
            ) : (
              schedules.map((s) => (
                <option key={s.id} value={s.id}>
                  {DAY_LABELS[s.dayOfWeek] || s.dayOfWeek} (T{s.startPeriod}-{s.endPeriod} • {s.roomCode})
                </option>
              ))
            )}
          </select>
          <input
            type="date"
            className="fc"
            style={{ maxWidth: '160px' }}
            value={date}
            onChange={(e) => setDate(e.target.value)}
          />
          <button className="btn btn-blue btn-sm" onClick={fetchRecords} disabled={!selectedScheduleId || loading}>
            <Search className="w-4 h-4 inline-block mr-1" /> {loading ? 'Đang tải...' : 'Tra cứu'}
          </button>
        </div>
      </div>

      <div className="grid4 mb4">
        <div className="stat">
          <div className="stat-top" style={{ background: 'var(--green)' }}></div>
          <div className="stat-icon"><CheckCircle2 className="w-4 h-4 inline-block" /></div>
          <div className="stat-label">Có mặt</div>
          <div className="stat-num">{countPresent}</div>
        </div>
        <div className="stat">
          <div className="stat-top" style={{ background: 'var(--amber)' }}></div>
          <div className="stat-label">Đi trễ</div>
          <div className="stat-num">{countLate}</div>
        </div>
        <div className="stat">
          <div className="stat-top" style={{ background: 'var(--red)' }}></div>
          <div className="stat-icon"><XCircle className="w-4 h-4 inline-block" /></div>
          <div className="stat-label">Vắng không phép</div>
          <div className="stat-num">{countAbsent}</div>
        </div>
        <div className="stat">
          <div className="stat-top" style={{ background: 'var(--blue-lt)' }}></div>
          <div className="stat-icon"><FileText className="w-4 h-4 inline-block" /></div>
          <div className="stat-label">Tổng sinh viên</div>
          <div className="stat-num">{records.length}</div>
        </div>
      </div>

      <div className="card">
        <table className="tbl">
          <thead>
            <tr>
              <th>MSSV</th>
              <th>Họ tên sinh viên</th>
              <th>Ngày</th>
              <th>Trạng thái</th>
              <th>Ghi chú</th>
            </tr>
          </thead>
          <tbody>
            {records.map((r) => (
              <tr key={r.studentId}>
                <td style={{ fontWeight: 700, color: 'var(--blue)' }}>{r.studentCode}</td>
                <td>{r.fullName}</td>
                <td>{date}</td>
                <td>{renderStatusBadge(r.status)}</td>
                <td>{r.note || '—'}</td>
              </tr>
            ))}
            {records.length === 0 && (
              <tr>
                <td colSpan="5" style={{ textAlign: 'center' }}>Chưa có bản ghi điểm danh nào</td>
              </tr>
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
}
