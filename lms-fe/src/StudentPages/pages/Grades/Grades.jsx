import React, { useEffect, useState, useMemo } from 'react';
import { getGrades } from '../../studentApi';

export default function Grades() {
  const [rows, setRows] = useState([]);
  const [semesterFilter, setSemesterFilter] = useState('');
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    getGrades()
      .then((data) => {
        setRows(Array.isArray(data) ? data : []);
        setLoading(false);
      })
      .catch(() => setLoading(false));
  }, []);

  const semesterOptions = useMemo(() => {
    const set = new Set();
    rows.forEach((r) => {
      if (r.semesterName) set.add(r.semesterName);
    });
    return Array.from(set);
  }, [rows]);

  const visibleRows = useMemo(() => {
    if (!semesterFilter) return rows;
    return rows.filter((r) => r.semesterName === semesterFilter);
  }, [rows, semesterFilter]);

  const summary = useMemo(() => {
    let totalCredits = 0;
    let gradedCredits = 0;
    let weightedSum10 = 0;
    let weightedSum4 = 0;

    visibleRows.forEach((r) => {
      const cr = Number(r.credits || 0);
      totalCredits += cr;
      if (r.gradeTotal != null && cr > 0) {
        const g10 = Number(r.gradeTotal);
        gradedCredits += cr;
        weightedSum10 += g10 * cr;
        let g4 = 0;
        if (g10 >= 8.5) g4 = 4.0;
        else if (g10 >= 8.0) g4 = 3.5;
        else if (g10 >= 7.0) g4 = 3.0;
        else if (g10 >= 6.5) g4 = 2.5;
        else if (g10 >= 5.5) g4 = 2.0;
        else if (g10 >= 5.0) g4 = 1.5;
        else if (g10 >= 4.0) g4 = 1.0;
        weightedSum4 += g4 * cr;
      }
    });

    return {
      totalCredits,
      gradedCredits,
      gpa10: gradedCredits > 0 ? (weightedSum10 / gradedCredits).toFixed(2) : '—',
      gpa4: gradedCredits > 0 ? (weightedSum4 / gradedCredits).toFixed(2) : '—',
    };
  }, [visibleRows]);

  const grouped = useMemo(
    () =>
      visibleRows.reduce((acc, row) => {
        const key = row.semesterName || 'Khác';
        if (!acc[key]) acc[key] = [];
        acc[key].push(row);
        return acc;
      }, {}),
    [visibleRows]
  );

  const gradeColor = (total) => {
    if (total == null) return undefined;
    if (total >= 8.5) return 'var(--green)';
    if (total >= 7.0) return 'var(--blue)';
    if (total >= 5.0) return 'var(--orange)';
    return 'var(--red)';
  };

  return (
    <div className="page active">
      <div className="page-title-bar" style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 12 }}>
        <div className="page-title" style={{ margin: 0 }}>Kết quả học tập</div>
        <select
          className="form-select"
          style={{ width: 240, padding: '6px 10px', borderRadius: 8, border: '1px solid var(--border)' }}
          value={semesterFilter}
          onChange={(e) => setSemesterFilter(e.target.value)}
        >
          <option value="">Tất cả học kỳ</option>
          {semesterOptions.map((sem) => (
            <option key={sem} value={sem}>{sem}</option>
          ))}
        </select>
      </div>

      {!loading && visibleRows.length > 0 && (
        <div className="card" style={{ marginBottom: 16, padding: '14px 18px', display: 'flex', gap: 28, flexWrap: 'wrap' }}>
          <div>
            <div style={{ fontSize: 12, color: 'var(--text-light)' }}>Tổng tín chỉ hiển thị</div>
            <div style={{ fontSize: 20, fontWeight: 700, color: 'var(--text)' }}>{summary.totalCredits} TC</div>
          </div>
          <div>
            <div style={{ fontSize: 12, color: 'var(--text-light)' }}>Tín chỉ đã có điểm</div>
            <div style={{ fontSize: 20, fontWeight: 700, color: 'var(--text)' }}>{summary.gradedCredits} TC</div>
          </div>
          <div>
            <div style={{ fontSize: 12, color: 'var(--text-light)' }}>Điểm TB tích lũy (Hệ 10)</div>
            <div style={{ fontSize: 20, fontWeight: 700, color: 'var(--blue)' }}>{summary.gpa10}</div>
          </div>
          <div>
            <div style={{ fontSize: 12, color: 'var(--text-light)' }}>Điểm TB tích lũy (Hệ 4)</div>
            <div style={{ fontSize: 20, fontWeight: 700, color: 'var(--green)' }}>{summary.gpa4}</div>
          </div>
        </div>
      )}

      {loading && <div style={{ padding: '30px', textAlign: 'center', color: 'var(--text-light)' }}>Đang tải...</div>}

      {Object.entries(grouped).map(([sem, items]) => (
        <div key={sem} className="card" style={{ marginBottom: '16px', overflowX: 'auto' }}>
          <div style={{ padding: '10px 16px', fontWeight: 700, color: 'var(--blue)', fontSize: '13px', borderBottom: '1px solid var(--border)' }}>
            {sem}
          </div>
          <table className="tbl" style={{ minWidth: '700px' }}>
            <tbody>
              <tr>
                <th>STT</th>
                <th>Mã môn</th>
                <th>Tên môn học/học phần</th>
                <th>Mã lớp HP</th>
                <th style={{ textAlign: 'center' }}>Số TC</th>
                <th style={{ textAlign: 'center' }}>CC</th>
                <th style={{ textAlign: 'center' }}>GK</th>
                <th style={{ textAlign: 'center' }}>CK</th>
                <th style={{ textAlign: 'center' }}>Tổng</th>
                <th style={{ textAlign: 'center' }}>Xếp loại</th>
              </tr>
              {items.map((r, i) => (
                <tr key={r.enrollmentId || i}>
                  <td>{i + 1}</td>
                  <td>{r.courseCode}</td>
                  <td>{r.courseName}</td>
                  <td>{r.classCode}</td>
                  <td style={{ textAlign: 'center' }}>{r.credits}</td>
                  <td style={{ textAlign: 'center' }}>{r.gradeAttendance ?? '—'}</td>
                  <td style={{ textAlign: 'center' }}>{r.gradeMidterm ?? '—'}</td>
                  <td style={{ textAlign: 'center' }}>{r.gradeFinal ?? '—'}</td>
                  <td style={{ textAlign: 'center', fontWeight: 700, color: gradeColor(r.gradeTotal) }}>
                    {r.gradeTotal != null ? Number(r.gradeTotal).toFixed(1) : '—'}
                  </td>
                  <td style={{ textAlign: 'center', fontWeight: 600 }}>
                    {r.gradeLetter || '—'}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      ))}

      {!loading && visibleRows.length === 0 && (
        <div className="card">
          <div className="card-body" style={{ textAlign: 'center', color: 'var(--text-light)', padding: '30px' }}>
            Chưa có dữ liệu điểm
          </div>
        </div>
      )}
    </div>
  );
}
