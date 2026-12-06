import React, { useEffect, useState, useMemo } from 'react';
import { getCurriculum } from '../../studentApi';

export default function Curriculum() {
  const [items, setItems] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    getCurriculum()
      .then((data) => setItems(data))
      .catch(() => setItems([]))
      .finally(() => setLoading(false));
  }, []);

  const grouped = useMemo(() => {
    const map = new Map();
    items.forEach((item) => {
      const sem = item.semesterNumber || 1;
      if (!map.has(sem)) {
        map.set(sem, { semesterNumber: sem, totalCredits: 0, courses: [] });
      }
      const group = map.get(sem);
      group.courses.push(item);
      group.totalCredits += Number(item.course?.credits || 0);
    });
    return Array.from(map.values()).sort((a, b) => a.semesterNumber - b.semesterNumber);
  }, [items]);

  const renderStatus = (status) => {
    if (status === 'PASSED') {
      return <span style={{ color: '#16a34a', fontWeight: 700 }}>✔ Đã đạt</span>;
    }
    if (status === 'IN_PROGRESS') {
      return <span style={{ color: '#2563eb', fontWeight: 700 }}>● Đang học</span>;
    }
    return <span style={{ color: '#94a3b8' }}>— Chưa học</span>;
  };

  const totalCreditsAll = useMemo(
    () => items.reduce((sum, item) => sum + Number(item.course?.credits || 0), 0),
    [items]
  );
  const passedCreditsAll = useMemo(
    () =>
      items
        .filter((item) => item.completionStatus === 'PASSED')
        .reduce((sum, item) => sum + Number(item.course?.credits || 0), 0),
    [items]
  );

  let rowCounter = 0;

  return (
    <div className="page active">
      <div className="page-title-bar">
        <div className="page-title" style={{ margin: 0 }}>Chương trình khung</div>
        {items.length > 0 && (
          <div style={{ fontSize: '13px', color: 'var(--text-light)' }}>
            Đã tích lũy: <strong style={{ color: 'var(--blue)' }}>{passedCreditsAll}</strong> /{' '}
            <strong>{totalCreditsAll} TC</strong>
          </div>
        )}
      </div>
      <div className="card" style={{ overflowX: 'auto' }}>
        <table className="tbl" style={{ minWidth: '800px' }}>
          <tbody>
            <tr>
              <th>STT</th>
              <th>Tên môn học/Học phần</th>
              <th>Mã Học phần</th>
              <th>Tính chất</th>
              <th style={{ textAlign: 'center' }}>Số TC</th>
              <th>Nhóm tự chọn</th>
              <th style={{ textAlign: 'center' }}>Trạng thái</th>
            </tr>
            {loading && (
              <tr>
                <td colSpan="7" style={{ textAlign: 'center', padding: 24, color: 'var(--text-light)' }}>
                  Đang tải chương trình khung...
                </td>
              </tr>
            )}
            {!loading && grouped.length === 0 && (
              <tr>
                <td colSpan="7" style={{ textAlign: 'center', padding: 30, color: 'var(--text-light)' }}>
                  Chưa có dữ liệu chương trình khung cho ngành của bạn.
                </td>
              </tr>
            )}
            {!loading &&
              grouped.map((group) => (
                <React.Fragment key={group.semesterNumber}>
                  <tr className="section-row">
                    <td colSpan="7" style={{ backgroundColor: '#f1f5f9', fontWeight: 'bold', color: '#1e293b' }}>
                      Học kỳ {group.semesterNumber} &nbsp;&nbsp;&nbsp;{' '}
                      <span style={{ color: '#3b82f6' }}>{group.totalCredits} TC</span>
                    </td>
                  </tr>
                  {group.courses.map((cc) => {
                    rowCounter += 1;
                    return (
                      <tr key={cc.id}>
                        <td>{rowCounter}</td>
                        <td>{cc.course?.name || '—'}</td>
                        <td>{cc.course?.code || '—'}</td>
                        <td>{cc.isMandatory ? 'Bắt buộc' : 'Tự chọn'}</td>
                        <td style={{ textAlign: 'center' }}>{cc.course?.credits ?? 0}</td>
                        <td>{cc.electiveGroup || '—'}</td>
                        <td style={{ textAlign: 'center' }}>{renderStatus(cc.completionStatus)}</td>
                      </tr>
                    );
                  })}
                </React.Fragment>
              ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
