import React, { useState, useEffect } from 'react';
import { getEnrollments } from '../../schoolAdminApi';

export default function Enrollments() {
  const [enrollments, setEnrollments] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    getEnrollments()
      .then((items) => setEnrollments(items))
      .catch(() => setEnrollments([]))
      .finally(() => setLoading(false));
  }, []);

  const formatDate = (dateString) => {
    if (!dateString) return '—';
    return new Date(dateString).toLocaleDateString('vi-VN');
  };

  const renderStatusBadge = (status) => {
    if (status === 'ENROLLED') return <span className="badge b-green">ENROLLED</span>;
    if (status === 'DROPPED') return <span className="badge b-gray">DROPPED</span>;
    if (status === 'COMPLETED') return <span className="badge b-blue">COMPLETED</span>;
    return <span className="badge b-amber">{status}</span>;
  };

  return (
    <div className="page">
      <div className="ph">
        <div>
          <div className="ph-title">Đăng ký học phần</div>
          <div className="ph-sub">{enrollments.length} lượt ghi danh gần nhất</div>
        </div>
      </div>

      <div className="card">
        <table className="tbl">
          <thead>
            <tr>
              <th>#</th>
              <th>Sinh viên</th>
              <th>Lớp học phần</th>
              <th>Hình thức</th>
              <th>Ngày ĐK</th>
              <th>Trạng thái</th>
              <th>Điểm GK</th>
              <th>Điểm CK</th>
              <th>Điểm TK</th>
            </tr>
          </thead>
          <tbody>
            {enrollments.map((en, index) => (
              <tr key={en.enrollments_id || en.id}>
                <td style={{ color: 'var(--muted)' }}>{index + 1}</td>
                <td>{en.student?.user?.full_name || en.student?.student_code || `SV #${en.student_id}`}</td>
                <td style={{ fontFamily: 'monospace', fontSize: '12px', color: 'var(--blue)' }}>
                  {en.class?.code || `Class #${en.class_id}`}
                </td>
                <td>{en.enrollment_type || 'NORMAL'}</td>
                <td>{formatDate(en.enrolled_at || en.created_at)}</td>
                <td>{renderStatusBadge(en.status)}</td>
                <td>{en.midterm_score ?? '—'}</td>
                <td>{en.final_score ?? '—'}</td>
                <td style={{ fontWeight: 700 }}>{en.total_score ?? '—'}</td>
              </tr>
            ))}
            {!loading && enrollments.length === 0 && (
              <tr>
                <td colSpan="9" style={{ textAlign: 'center' }}>Chưa có lượt đăng ký nào</td>
              </tr>
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
}
