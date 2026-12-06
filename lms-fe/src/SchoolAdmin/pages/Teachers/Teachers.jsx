import React, { useState, useEffect, useMemo, useCallback } from 'react';
import { UserPlus, Pencil, Trash2, KeyRound, Save } from 'lucide-react';
import {
  getTeachers,
  getDepartments,
  createTeacher,
  updateTeacher,
  deleteTeacher,
  resetUserPassword,
} from '../../schoolAdminApi';
import PaginationBar from '../../components/PaginationBar';
import { paginateStudentGroups } from '../../utils/studentGrouping';

const EMPTY_FORM = {
  teacherCode: '',
  fullName: '',
  email: '',
  phone: '',
  departmentId: '',
  qualification: 'Thạc sĩ',
  specialization: '',
  hireDate: '',
  status: 'ACTIVE',
  password: '',
};

export default function Teachers() {
  const [teachers, setTeachers] = useState([]);
  const [departments, setDepartments] = useState([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [deptFilter, setDeptFilter] = useState('');
  const [statusFilter, setStatusFilter] = useState('');
  const [page, setPage] = useState(1);
  const [toast, setToast] = useState(null);

  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState(EMPTY_FORM);
  const [saving, setSaving] = useState(false);

  const showToast = (msg, type = 'success') => {
    setToast({ msg, type });
    setTimeout(() => setToast(null), 3500);
  };

  const loadData = useCallback(() => {
    setLoading(true);
    Promise.all([getTeachers().catch(() => []), getDepartments().catch(() => [])])
      .then(([tchList, deptList]) => {
        setTeachers(tchList);
        setDepartments(deptList);
      })
      .finally(() => setLoading(false));
  }, []);

  useEffect(() => {
    loadData();
  }, [loadData]);

  const deptMap = useMemo(() => {
    const map = new Map();
    departments.forEach((d) => map.set(Number(d.numericId), d.name));
    return map;
  }, [departments]);

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    return teachers.filter((t) => {
      if (deptFilter && String(t.department_id) !== String(deptFilter)) return false;
      if (statusFilter && (t.status || 'ACTIVE') !== statusFilter) return false;
      if (!q) return true;
      const text = `${t.teacher_code || ''} ${t.user?.full_name || ''} ${t.user?.email || ''} ${t.specialization || ''}`.toLowerCase();
      return text.includes(q);
    });
  }, [teachers, search, deptFilter, statusFilter]);

  useEffect(() => {
    setPage(1);
  }, [search, deptFilter, statusFilter]);

  const { pagedGroups: pagedTeachers, meta } = useMemo(
    () => paginateStudentGroups(filtered, page, 12),
    [filtered, page]
  );

  const getInitials = (name) => {
    if (!name) return 'GV';
    const parts = name.trim().split(' ');
    if (parts.length === 1) return parts[0].charAt(0).toUpperCase();
    return (parts[0].charAt(0) + parts[parts.length - 1].charAt(0)).toUpperCase();
  };

  const openCreateModal = () => {
    setEditing(null);
    setForm({
      ...EMPTY_FORM,
      departmentId: departments[0]?.numericId || '',
    });
    setModalOpen(true);
  };

  const openEditModal = (t) => {
    setEditing(t);
    setForm({
      teacherCode: t.teacher_code || '',
      fullName: t.user?.full_name || '',
      email: t.user?.email || '',
      phone: t.user?.phone || '',
      departmentId: t.department_id || '',
      qualification: t.qualification || 'Thạc sĩ',
      specialization: t.specialization || '',
      hireDate: t.hire_date ? String(t.hire_date).slice(0, 10) : '',
      status: t.status || 'ACTIVE',
      password: '',
    });
    setModalOpen(true);
  };

  const handleSave = async () => {
    if (!form.teacherCode.trim() || !form.fullName.trim() || !form.email.trim()) {
      showToast('Vui lòng nhập Mã GV, Họ tên và Email!', 'error');
      return;
    }
    setSaving(true);
    try {
      const payload = {
        teacherCode: form.teacherCode.trim(),
        fullName: form.fullName.trim(),
        email: form.email.trim(),
        phone: form.phone.trim() || null,
        departmentId: form.departmentId || null,
        qualification: form.qualification.trim() || null,
        specialization: form.specialization.trim() || null,
        hireDate: form.hireDate || null,
        status: form.status,
      };
      if (editing) {
        await updateTeacher(editing.teachers_id || editing.id, payload);
        showToast('Cập nhật giảng viên thành công!');
      } else {
        if (form.password.trim()) payload.password = form.password.trim();
        await createTeacher(payload);
        showToast('Thêm giảng viên và tài khoản thành công!');
      }
      setModalOpen(false);
      loadData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể lưu thông tin giảng viên!', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleResetPassword = async (t) => {
    const uid = t.user?.users_id || t.user_id;
    if (!uid) {
      showToast('Giảng viên chưa liên kết tài khoản người dùng!', 'error');
      return;
    }
    if (!window.confirm(`Cấp lại mật khẩu cho giảng viên ${t.user?.full_name || t.teacher_code}?`)) return;
    try {
      const res = await resetUserPassword(uid);
      showToast(`Mật khẩu mới của ${t.teacher_code}: ${res.newPassword}`);
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể cấp lại mật khẩu!', 'error');
    }
  };

  const handleDelete = async (t) => {
    if (!window.confirm(`Xóa giảng viên ${t.user?.full_name || t.teacher_code}?`)) return;
    try {
      await deleteTeacher(t.teachers_id || t.id);
      showToast('Đã xóa giảng viên!');
      loadData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể xóa giảng viên!', 'error');
    }
  };

  return (
    <div className="page" style={{ position: 'relative' }}>
      {toast && <div className={`toast ${toast.type === 'success' ? 'toast-ok' : 'toast-err'}`}>{toast.msg}</div>}

      <div className="ph">
        <div>
          <div className="ph-title">Quản lý Giảng viên</div>
          <div className="ph-sub">{filtered.length} giảng viên trong trường</div>
        </div>
        <button className="btn btn-blue" onClick={openCreateModal}>
          <UserPlus className="w-4 h-4 inline-block mr-1" /> Thêm giảng viên
        </button>
      </div>

      <div className="filter-bar">
        <input
          className="fc"
          style={{ maxWidth: 260 }}
          placeholder="Tìm theo tên, mã GV, email..."
          value={search}
          onChange={(e) => setSearch(e.target.value)}
        />
        <select className="fc" style={{ maxWidth: 200 }} value={deptFilter} onChange={(e) => setDeptFilter(e.target.value)}>
          <option value="">Tất cả khoa</option>
          {departments.map((d) => (
            <option key={d.id} value={d.numericId}>{d.name}</option>
          ))}
        </select>
        <select className="fc" style={{ maxWidth: 160 }} value={statusFilter} onChange={(e) => setStatusFilter(e.target.value)}>
          <option value="">Tất cả trạng thái</option>
          <option value="ACTIVE">Đang giảng dạy</option>
          <option value="ON_LEAVE">Nghỉ phép</option>
          <option value="INACTIVE">Ngừng công tác</option>
        </select>
      </div>

      <div className="card">
        <table className="tbl">
          <thead>
            <tr>
              <th>Mã GV</th>
              <th>Giảng viên</th>
              <th>Khoa</th>
              <th>Học vị</th>
              <th>Chuyên ngành</th>
              <th>SĐT</th>
              <th>Trạng thái</th>
              <th style={{ width: 210 }}>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            {loading ? (
              <tr><td colSpan="8" style={{ textAlign: 'center', padding: 20 }}>Đang tải...</td></tr>
            ) : pagedTeachers.length === 0 ? (
              <tr><td colSpan="8" style={{ textAlign: 'center', padding: 20 }}>Chưa có giảng viên nào</td></tr>
            ) : (
              pagedTeachers.map((t) => {
                const fullName = t.user?.full_name || 'Chưa cập nhật';
                const email = t.user?.email || '—';
                return (
                  <tr key={t.teachers_id || t.id}>
                    <td style={{ fontWeight: 700, color: 'var(--blue)' }}>{t.teacher_code}</td>
                    <td>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 9 }}>
                        <div className="av av-blue av-lg">{getInitials(fullName)}</div>
                        <div>
                          <div style={{ fontWeight: 700 }}>{fullName}</div>
                          <div style={{ fontSize: 11, color: 'var(--muted)' }}>{email}</div>
                        </div>
                      </div>
                    </td>
                    <td>{t.department?.name || deptMap.get(Number(t.department_id)) || '—'}</td>
                    <td><span className="badge b-purple">{t.qualification || 'Giảng viên'}</span></td>
                    <td style={{ fontSize: 12, color: 'var(--muted)' }}>{t.specialization || '—'}</td>
                    <td>{t.user?.phone || '—'}</td>
                    <td>
                      <span className={`badge ${t.status === 'ACTIVE' ? 'b-green' : t.status === 'ON_LEAVE' ? 'b-amber' : 'b-gray'}`}>
                        {t.status || 'ACTIVE'}
                      </span>
                    </td>
                    <td>
                      <div style={{ display: 'flex', gap: 6 }}>
                        <button className="btn btn-outline btn-xs" onClick={() => openEditModal(t)}>
                          <Pencil className="w-3 h-3 inline-block mr-1" /> Sửa
                        </button>
                        <button className="btn btn-outline btn-xs" onClick={() => handleResetPassword(t)} title="Cấp lại MK">
                          <KeyRound className="w-3 h-3" />
                        </button>
                        <button className="btn btn-danger btn-xs" onClick={() => handleDelete(t)}>
                          <Trash2 className="w-3 h-3" />
                        </button>
                      </div>
                    </td>
                  </tr>
                );
              })
            )}
          </tbody>
        </table>
        <PaginationBar meta={meta} onPageChange={setPage} />
      </div>

      {modalOpen && (
        <div className="ov open">
          <div className="modal" style={{ width: 580, maxHeight: '90vh', overflowY: 'auto' }}>
            <div className="modal-hd">
              <span className="modal-title">{editing ? 'Cập nhật giảng viên' : 'Thêm giảng viên mới'}</span>
              <button className="close-btn" onClick={() => setModalOpen(false)}>×</button>
            </div>
            <div className="modal-body">
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Mã giảng viên (*)</label>
                  <input className="fc" value={form.teacherCode} onChange={(e) => setForm({ ...form, teacherCode: e.target.value })} placeholder="VD: GV010" />
                </div>
                <div className="fg">
                  <label className="fl">Họ và tên (*)</label>
                  <input className="fc" value={form.fullName} onChange={(e) => setForm({ ...form, fullName: e.target.value })} placeholder="ThS. Trần Thị B" />
                </div>
              </div>
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Email (*)</label>
                  <input type="email" className="fc" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} />
                </div>
                <div className="fg">
                  <label className="fl">Số điện thoại</label>
                  <input className="fc" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} />
                </div>
              </div>
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Khoa chuyên môn</label>
                  <select className="fc" value={form.departmentId} onChange={(e) => setForm({ ...form, departmentId: e.target.value })}>
                    <option value="">-- Chọn khoa --</option>
                    {departments.map((d) => (
                      <option key={d.id} value={d.numericId}>{d.name}</option>
                    ))}
                  </select>
                </div>
                <div className="fg">
                  <label className="fl">Học vị / Chức danh</label>
                  <input className="fc" value={form.qualification} onChange={(e) => setForm({ ...form, qualification: e.target.value })} placeholder="Thạc sĩ / Tiến sĩ" />
                </div>
              </div>
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Chuyên ngành</label>
                  <input className="fc" value={form.specialization} onChange={(e) => setForm({ ...form, specialization: e.target.value })} placeholder="Công nghệ phần mềm" />
                </div>
                <div className="fg">
                  <label className="fl">Ngày vào trường</label>
                  <input type="date" className="fc" value={form.hireDate} onChange={(e) => setForm({ ...form, hireDate: e.target.value })} />
                </div>
              </div>
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Trạng thái</label>
                  <select className="fc" value={form.status} onChange={(e) => setForm({ ...form, status: e.target.value })}>
                    <option value="ACTIVE">Đang giảng dạy (ACTIVE)</option>
                    <option value="ON_LEAVE">Nghỉ phép (ON_LEAVE)</option>
                    <option value="INACTIVE">Ngừng công tác (INACTIVE)</option>
                  </select>
                </div>
                {!editing && (
                  <div className="fg">
                    <label className="fl">Mật khẩu khởi tạo (mặc định Teacher@123)</label>
                    <input type="password" className="fc" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} placeholder="Tối thiểu 6 ký tự" />
                  </div>
                )}
              </div>
            </div>
            <div className="modal-ft">
              <button className="btn btn-ghost" onClick={() => setModalOpen(false)}>Hủy</button>
              <button className="btn btn-blue" onClick={handleSave} disabled={saving}>
                <Save className="w-4 h-4 inline-block mr-1" /> {saving ? 'Đang lưu...' : 'Lưu giảng viên'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
