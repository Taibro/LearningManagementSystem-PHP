import React, { useState, useEffect, useMemo } from 'react';
import { getTeachers, getDepartments } from '../../schoolAdminApi';

export default function Teachers() {
  const [teachers, setTeachers] = useState([]);
  const [departments, setDepartments] = useState([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [deptFilter, setDeptFilter] = useState('');

  useEffect(() => {
    Promise.all([getTeachers().catch(() => []), getDepartments().catch(() => [])])
      .then(([tchList, deptList]) => {
        setTeachers(tchList);
        setDepartments(deptList);
      })
      .finally(() => setLoading(false));
  }, []);

  const deptMap = useMemo(() => {
    const map = new Map();
    departments.forEach((d) => map.set(Number(d.numericId), d.name));
    return map;
  }, [departments]);

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    return teachers.filter((t) => {
      if (deptFilter && String(t.department_id) !== String(deptFilter)) return false;
      if (!q) return true;
      const text = `${t.teacher_code || ''} ${t.user?.full_name || ''} ${t.user?.email || ''}`.toLowerCase();
      return text.includes(q);
    });
  }, [teachers, search, deptFilter]);

  const getInitials = (name) => {
    if (!name) return 'GV';
    const parts = name.trim().split(' ');
    if (parts.length === 1) return parts[0].charAt(0).toUpperCase();
    return (parts[0].charAt(0) + parts[parts.length - 1].charAt(0)).toUpperCase();
  };

  return (
    <div className="page">
      <div className="ph">
        <div>
          <div className="ph-title">Quản lý Giảng viên</div>
          <div className="ph-sub">{filtered.length} giảng viên trong trường</div>
        </div>
      </div>

      <div className="filter-bar">
        <input
          className="fc"
          style={{ maxWidth: '280px' }}
          placeholder="Tìm theo tên, mã GV..."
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

      <table className="tbl" style={{ background: 'white' }}>
        <thead>
          <tr>
            <th>Mã GV</th>
            <th>Giảng viên</th>
            <th>Khoa</th>
            <th>Học vị</th>
            <th>Chuyên ngành</th>
            <th>Trạng thái</th>
          </tr>
        </thead>
        <tbody>
          {loading ? (
            <tr>
              <td colSpan="6" style={{ textAlign: 'center', padding: 20 }}>Đang tải...</td>
            </tr>
          ) : filtered.length === 0 ? (
            <tr>
              <td colSpan="6" style={{ textAlign: 'center', padding: 20 }}>Chưa có giảng viên nào</td>
            </tr>
          ) : (
            filtered.map((t) => {
              const fullName = t.user?.full_name || 'Chưa cập nhật';
              const email = t.user?.email || '—';
              return (
                <tr key={t.teachers_id || t.id}>
                  <td style={{ fontWeight: 700, color: 'var(--blue)' }}>{t.teacher_code}</td>
                  <td>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '9px' }}>
                      <div className="av av-blue av-lg">{getInitials(fullName)}</div>
                      <div>
                        <div style={{ fontWeight: 700 }}>{fullName}</div>
                        <div style={{ fontSize: '11px', color: 'var(--muted)' }}>{email}</div>
                      </div>
                    </div>
                  </td>
                  <td>{deptMap.get(Number(t.department_id)) || '—'}</td>
                  <td>
                    <span className="badge b-purple">{t.qualification || 'Giảng viên'}</span>
                  </td>
                  <td style={{ fontSize: '12px', color: 'var(--muted)' }}>{t.specialization || '—'}</td>
                  <td>
                    <span className={`badge ${t.status === 'ACTIVE' ? 'b-green' : 'b-gray'}`}>
                      {t.status || 'ACTIVE'}
                    </span>
                  </td>
                </tr>
              );
            })
          )}
        </tbody>
      </table>
    </div>
  );
}
