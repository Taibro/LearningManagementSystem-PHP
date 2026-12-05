import React, { useState, useEffect, useCallback } from 'react';
import { Info } from 'lucide-react';
import { getClasses, getClassGrades } from '../../schoolAdminApi';

export default function Grades() {
  const [classes, setClasses] = useState([]);
  const [selectedClassId, setSelectedClassId] = useState('');
  const [classStatus, setClassStatus] = useState('');
  const [grades, setGrades] = useState([]);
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

  const fetchGrades = useCallback(async () => {
    if (!selectedClassId) return;
    setLoading(true);
    try {
      const res = await getClassGrades(selectedClassId);
      setClassStatus(res?.classStatus || '');
      setGrades(res?.items || []);
    } catch {
      setGrades([]);
    } finally {
      setLoading(false);
    }
  }, [selectedClassId]);

  useEffect(() => {
    if (selectedClassId) {
      fetchGrades();
    }
  }, [selectedClassId, fetchGrades]);

  return (
    <div className="page">
      <div className="ph">
        <div>
          <div className="ph-title">Bảng điểm lớp học phần</div>
          <div className="ph-sub">Tra cứu kết quả học tập theo từng lớp học phần</div>
        </div>
        {classStatus && <span className="badge b-blue">Trạng thái lớp: {classStatus}</span>}
      </div>

      <div className="card mb4">
        <div className="filter-bar">
          <select
            className="fc"
            style={{ maxWidth: '340px' }}
            value={selectedClassId}
            onChange={(e) => setSelectedClassId(e.target.value)}
          >
            {classes.length === 0 ? (
              <option value="">Chưa có lớp học phần</option>
            ) : (
              classes.map((c) => (
                <option key={c.id} value={c.id}>
                  {c.code} — {c.course?.name || c.name}
                </option>
              ))
            )}
          </select>
          <button className="btn btn-blue btn-sm" onClick={fetchGrades} disabled={!selectedClassId}>
            {loading ? 'Đang tải...' : 'Xem bảng điểm'}
          </button>
        </div>
      </div>

      <div className="card">
        <table className="tbl">
          <thead>
            <tr>
              <th>MSSV</th>
              <th>Họ tên sinh viên</th>
              <th>CC</th>
              <th>TX1</th>
              <th>GK</th>
              <th>CK</th>
              <th>Tổng</th>
              <th>Điểm chữ</th>
              <th>Kết quả</th>
            </tr>
          </thead>
          <tbody>
            {grades.map((g) => (
              <tr key={g.enrollmentId || g.studentId}>
                <td style={{ fontWeight: 700, color: 'var(--blue)' }}>{g.studentCode}</td>
                <td>{g.fullName}</td>
                <td>{g.attendanceScore ?? '—'}</td>
                <td>{g.regularScore1 ?? '—'}</td>
                <td>{g.midtermScore ?? '—'}</td>
                <td>{g.finalScore ?? '—'}</td>
                <td style={{ fontWeight: 700 }}>{g.totalScore ?? '—'}</td>
                <td style={{ fontWeight: 700 }}>{g.gradeLetter || '—'}</td>
                <td>
                  {g.isPassed === true ? (
                    <span className="badge b-green">Đạt</span>
                  ) : g.isPassed === false ? (
                    <span className="badge b-red">Chưa đạt</span>
                  ) : (
                    '—'
                  )}
                </td>
              </tr>
            ))}
            {grades.length === 0 && (
              <tr>
                <td colSpan="9" style={{ textAlign: 'center' }}>Chưa có dữ liệu bảng điểm</td>
              </tr>
            )}
          </tbody>
        </table>
        <div style={{ padding: '14px 20px', background: '#eff6ff', fontSize: '12px', color: 'var(--muted)', borderTop: '1px solid var(--border)' }}>
          <Info className="w-4 h-4 inline-block mr-2" /> Điểm số được giảng viên phụ trách cập nhật và khóa sổ trực tiếp.
        </div>
      </div>
    </div>
  );
}
