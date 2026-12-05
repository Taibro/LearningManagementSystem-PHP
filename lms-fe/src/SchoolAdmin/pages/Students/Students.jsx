import React, { useState, useEffect, useMemo } from 'react';
import { getStudents, getDepartments } from '../../schoolAdminApi';

export default function Students() {
  const [students, setStudents] = useState([]);
  const [departments, setDepartments] = useState([]);
  const [search, setSearch] = useState('');
  const [deptFilter, setDeptFilter] = useState('');

  useEffect(() => {
    Promise.all([getStudents().catch(() => []), getDepartments().catch(() => [])]).then(
      ([stList, deptList]) => {
        setStudents(stList);
        setDepartments(deptList);
      }
    );
  }, []);

  const deptMap = useMemo(() => {
    const map = new Map();
    departments.forEach((d) => map.set(Number(d.numericId), d.name));
    return map;
  }, [departments]);

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    return students.filter((st) => {
      if (deptFilter && String(st.department_id) !== String(deptFilter)) return false;
      if (!q) return true;
      const text = `${st.student_code || ''} ${st.user?.full_name || ''} ${st.user?.email || ''} ${st.class_name || ''}`.toLowerCase();
      return text.includes(q);
    });
  }, [students, search, deptFilter]);

  const getInitials = (name) => {
    if (!name) return 'SV';
    const parts = name.trim().split(' ');
    if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase();
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
  };

  return (
    <div className="page">
      <div className="ph">
        <div>
          <div className="ph-title">Quản lý Sinh viên</div>
          <div className="ph-sub">{filtered.length} sinh viên đang theo học</div>
        </div>
      </div>

      <div className="filter-bar">
        <input
          className="fc"
          style={{ maxWidth: '280px' }}
          placeholder="Tìm theo MSSV, họ tên, email..."
          value={search}
          onChange={(e) => setSearch(e.target.value)}
        />
        <select
          className="fc"
          style={{ maxWidth: '200px' }}
          value={deptFilter}
          onChange={(e) => setDeptFilter(e.target.value)}
        >
          <option value="">Tất cả khoa</option>
          {departments.map((d) => (
            <option key={d.id} value={d.numericId}>
              {d.name}
            </option>
          ))}
        </select>
      </div>

      <div className="card">
        <table className="tbl">
          <thead>
            <tr>
              <th>MSSV</th>
              <th>Sinh viên</th>
              <th>Khoa</th>
              <th>Chuyên ngành</th>
              <th>Lớp hành chính</th>
              <th>Khóa nhập học</th>
            </tr>
          </thead>
          <tbody>
            {filtered.map((st) => {
              const fullName = st.user?.full_name || 'Chưa cập nhật';
              const email = st.user?.email || '—';
              return (
                <tr key={st.students_id || st.id}>
                  <td style={{ fontWeight: 700, color: 'var(--blue)' }}>{st.student_code}</td>
                  <td>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '9px' }}>
                      <div className="av av-blue av-lg">{getInitials(fullName)}</div>
                      <div>
                        <div style={{ fontWeight: 700 }}>{fullName}</div>
                        <div style={{ fontSize: '11px', color: 'var(--muted)' }}>{email}</div>
                      </div>
                    </div>
                  </td>
                  <td>{deptMap.get(Number(st.department_id)) || '—'}</td>
                  <td>{st.major || '—'}</td>
                  <td style={{ fontFamily: 'monospace' }}>{st.class_name || '—'}</td>
                  <td>{st.enrollment_year || '—'}</td>
                </tr>
              );
            })}
            {filtered.length === 0 && (
              <tr>
                <td colSpan="6" style={{ textAlign: 'center' }}>Chưa có sinh viên nào</td>
              </tr>
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
}
