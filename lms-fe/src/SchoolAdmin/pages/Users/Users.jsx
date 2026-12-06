import React, { useState, useEffect, useCallback, useMemo } from 'react';
import { UserPlus, KeyRound, Pencil, Trash2, Lock, Unlock, Save } from 'lucide-react';
import {
  getUsers,
  getRoles,
  createUser,
  updateUser,
  resetUserPassword,
  updateUserStatus,
  deleteUser,
} from '../../schoolAdminApi';
import PaginationBar from '../../components/PaginationBar';
import { paginateStudentGroups } from '../../utils/studentGrouping';

const ROLE_LABELS = {
  SCHOOL_ADMIN: { label: 'Quản trị trường', cls: 'b-amber' },
  LECTURER: { label: 'Giảng viên', cls: 'b-purple' },
  STUDENT: { label: 'Sinh viên', cls: 'b-blue' },
};

const EMPTY_FORM = {
  fullName: '',
  email: '',
  phone: '',
  roleName: 'STUDENT',
  userCode: '',
  password: '',
  isActive: true,
};

export default function Users() {
  const [users, setUsers] = useState([]);
  const [roles, setRoles] = useState([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [roleFilter, setRoleFilter] = useState('');
  const [statusFilter, setStatusFilter] = useState('');
  const [page, setPage] = useState(1);
  const [toast, setToast] = useState(null);

  const [formOpen, setFormOpen] = useState(false);
  const [editingUser, setEditingUser] = useState(null);
  const [form, setForm] = useState(EMPTY_FORM);
  const [saving, setSaving] = useState(false);

  const [pwdModalUser, setPwdModalUser] = useState(null);
  const [newPassword, setNewPassword] = useState('');
  const [resetResult, setResetResult] = useState('');

  const showToast = (msg, type = 'success') => {
    setToast({ msg, type });
    setTimeout(() => setToast(null), 3500);
  };

  const fetchUsers = useCallback(async () => {
    setLoading(true);
    try {
      const [uList, rList] = await Promise.all([getUsers(), getRoles().catch(() => [])]);
      setUsers(uList);
      setRoles(rList);
    } catch {
      showToast('Lỗi khi tải danh sách người dùng!', 'error');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchUsers();
  }, [fetchUsers]);

  const roleOptions = useMemo(() => {
    if (roles.length > 0) {
      return roles.filter((r) => ['SCHOOL_ADMIN', 'LECTURER', 'STUDENT'].includes(r.name));
    }
    return [
      { id: 'SCHOOL_ADMIN', name: 'SCHOOL_ADMIN' },
      { id: 'LECTURER', name: 'LECTURER' },
      { id: 'STUDENT', name: 'STUDENT' },
    ];
  }, [roles]);

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    return users.filter((u) => {
      const primaryRole = u.roles?.[0]?.name || '';
      if (roleFilter && primaryRole !== roleFilter) return false;
      if (statusFilter === 'ACTIVE' && u.is_active === false) return false;
      if (statusFilter === 'LOCKED' && u.is_active !== false) return false;
      if (!q) return true;
      const code = u.student?.student_code || u.teacher?.teacher_code || '';
      const text = `${u.full_name || ''} ${u.email || ''} ${u.phone || ''} ${code}`.toLowerCase();
      return text.includes(q);
    });
  }, [users, search, roleFilter, statusFilter]);

  useEffect(() => {
    setPage(1);
  }, [search, roleFilter, statusFilter]);

  const { pagedGroups: pagedUsers, meta } = useMemo(
    () => paginateStudentGroups(filtered, page, 12),
    [filtered, page]
  );

  const openCreateModal = () => {
    setEditingUser(null);
    setForm(EMPTY_FORM);
    setFormOpen(true);
  };

  const openEditModal = (user) => {
    setEditingUser(user);
    setForm({
      fullName: user.full_name || '',
      email: user.email || '',
      phone: user.phone || '',
      roleName: user.roles?.[0]?.name || 'STUDENT',
      userCode: user.student?.student_code || user.teacher?.teacher_code || '',
      password: '',
      isActive: user.is_active !== false,
    });
    setFormOpen(true);
  };

  const handleSaveUser = async () => {
    if (!form.fullName.trim() || !form.email.trim()) {
      showToast('Vui lòng nhập đầy đủ họ tên và email!', 'error');
      return;
    }
    if (!editingUser && form.password.trim().length < 6) {
      showToast('Mật khẩu tạo mới phải có ít nhất 6 ký tự!', 'error');
      return;
    }
    if (editingUser && form.password.trim() && form.password.trim().length < 6) {
      showToast('Mật khẩu mới phải có ít nhất 6 ký tự!', 'error');
      return;
    }

    setSaving(true);
    try {
      if (editingUser) {
        const uid = editingUser.users_id || editingUser.id;
        await updateUser(uid, {
          fullName: form.fullName.trim(),
          email: form.email.trim(),
          phone: form.phone.trim() || null,
          roleName: form.roleName,
          isActive: Boolean(form.isActive),
          ...(form.password.trim() ? { password: form.password.trim() } : {}),
        });
        showToast('Cập nhật tài khoản thành công!');
      } else {
        await createUser({
          fullName: form.fullName.trim(),
          email: form.email.trim(),
          phone: form.phone.trim() || null,
          roleName: form.roleName,
          userCode: form.userCode.trim() || undefined,
          password: form.password.trim(),
          isActive: Boolean(form.isActive),
        });
        showToast('Tạo tài khoản mới thành công!');
      }
      setFormOpen(false);
      fetchUsers();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể lưu tài khoản!', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleToggleStatus = async (user) => {
    const uid = user.users_id || user.id;
    const nextActive = !user.is_active;
    try {
      await updateUserStatus(uid, nextActive);
      showToast(nextActive ? 'Đã kích hoạt tài khoản!' : 'Đã khóa tài khoản!');
      fetchUsers();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể cập nhật trạng thái tài khoản!', 'error');
    }
  };

  const openResetPwdModal = (user) => {
    setPwdModalUser(user);
    setNewPassword('');
    setResetResult('');
  };

  const handleConfirmResetPassword = async () => {
    if (!pwdModalUser) return;
    if (newPassword.trim() && newPassword.trim().length < 6) {
      showToast('Mật khẩu mới phải có ít nhất 6 ký tự!', 'error');
      return;
    }
    setSaving(true);
    try {
      const uid = pwdModalUser.users_id || pwdModalUser.id;
      const res = await resetUserPassword(uid, newPassword.trim() || undefined);
      setResetResult(res.newPassword || newPassword.trim());
      showToast('Đã cấp lại mật khẩu thành công!');
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể cấp lại mật khẩu!', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleDeleteUser = async (user) => {
    if (!window.confirm(`Xóa tài khoản "${user.full_name}" (${user.email})? Thao tác này không thể hoàn tác.`)) {
      return;
    }
    try {
      await deleteUser(user.users_id || user.id);
      showToast('Đã xóa tài khoản!');
      fetchUsers();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể xóa tài khoản!', 'error');
    }
  };

  return (
    <div className="page" style={{ position: 'relative' }}>
      {toast && (
        <div className={`toast ${toast.type === 'success' ? 'toast-ok' : 'toast-err'}`}>
          {toast.msg}
        </div>
      )}

      <div className="ph">
        <div>
          <div className="ph-title">Quản lý Tài khoản</div>
          <div className="ph-sub">
            {filtered.length} tài khoản · Tạo mới, phân quyền, cấp lại mật khẩu, khóa &amp; xóa
          </div>
        </div>
        <button className="btn btn-blue" onClick={openCreateModal}>
          <UserPlus className="w-4 h-4 inline-block mr-1" /> Tạo tài khoản
        </button>
      </div>

      <div className="filter-bar">
        <input
          className="fc"
          style={{ maxWidth: 280 }}
          placeholder="Tìm họ tên, email, SĐT, MSSV/MGV..."
          value={search}
          onChange={(e) => setSearch(e.target.value)}
        />
        <select className="fc" style={{ maxWidth: 190 }} value={roleFilter} onChange={(e) => setRoleFilter(e.target.value)}>
          <option value="">Tất cả vai trò</option>
          {roleOptions.map((r) => (
            <option key={r.name} value={r.name}>
              {ROLE_LABELS[r.name]?.label || r.name}
            </option>
          ))}
        </select>
        <select className="fc" style={{ maxWidth: 170 }} value={statusFilter} onChange={(e) => setStatusFilter(e.target.value)}>
          <option value="">Tất cả trạng thái</option>
          <option value="ACTIVE">Đang hoạt động</option>
          <option value="LOCKED">Đã khóa</option>
        </select>
      </div>

      <div className="card">
        <table className="tbl">
          <thead>
            <tr>
              <th>#</th>
              <th>Họ tên &amp; Mã</th>
              <th>Email</th>
              <th>Số điện thoại</th>
              <th>Vai trò</th>
              <th>Trạng thái</th>
              <th style={{ width: 280 }}>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            {loading ? (
              <tr>
                <td colSpan="7" style={{ textAlign: 'center', padding: 24 }}>Đang tải dữ liệu...</td>
              </tr>
            ) : pagedUsers.length === 0 ? (
              <tr>
                <td colSpan="7" style={{ textAlign: 'center', padding: 24 }}>Không có tài khoản nào phù hợp</td>
              </tr>
            ) : (
              pagedUsers.map((user, index) => {
                const roleName = user.roles?.[0]?.name || 'STUDENT';
                const roleInfo = ROLE_LABELS[roleName] || { label: roleName, cls: 'b-gray' };
                const userCode = user.student?.student_code || user.teacher?.teacher_code;
                return (
                  <tr key={user.users_id || user.id}>
                    <td>{(meta.pageNumber - 1) * meta.pageSize + index + 1}</td>
                    <td>
                      <div style={{ fontWeight: 600 }}>{user.full_name}</div>
                      {userCode && (
                        <div style={{ fontSize: 11, fontFamily: 'monospace', color: 'var(--blue)' }}>{userCode}</div>
                      )}
                    </td>
                    <td>{user.email}</td>
                    <td>{user.phone || '—'}</td>
                    <td>
                      <span className={`badge ${roleInfo.cls}`}>{roleInfo.label}</span>
                    </td>
                    <td>
                      {user.is_active !== false ? (
                        <span className="badge b-green">Hoạt động</span>
                      ) : (
                        <span className="badge b-red">Đã khóa</span>
                      )}
                    </td>
                    <td>
                      <div style={{ display: 'flex', gap: 6, flexWrap: 'wrap' }}>
                        <button className="btn btn-outline btn-xs" onClick={() => openEditModal(user)} title="Sửa">
                          <Pencil className="w-3 h-3 inline-block mr-1" /> Sửa
                        </button>
                        <button className="btn btn-outline btn-xs" onClick={() => openResetPwdModal(user)} title="Cấp lại mật khẩu">
                          <KeyRound className="w-3 h-3 inline-block mr-1" /> Cấp MK
                        </button>
                        <button
                          className={`btn btn-xs ${user.is_active !== false ? 'btn-ghost' : 'btn-blue'}`}
                          onClick={() => handleToggleStatus(user)}
                        >
                          {user.is_active !== false ? (
                            <><Lock className="w-3 h-3 inline-block mr-1" /> Khóa</>
                          ) : (
                            <><Unlock className="w-3 h-3 inline-block mr-1" /> Mở</>
                          )}
                        </button>
                        <button className="btn btn-danger btn-xs" onClick={() => handleDeleteUser(user)} title="Xóa tài khoản">
                          <Trash2 className="w-3 h-3 inline-block mr-1" /> Xóa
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

      {formOpen && (
        <div className="ov open">
          <div className="modal" style={{ width: 520 }}>
            <div className="modal-hd">
              <span className="modal-title">{editingUser ? 'Cập nhật tài khoản' : 'Tạo tài khoản mới'}</span>
              <button className="close-btn" onClick={() => setFormOpen(false)}>×</button>
            </div>
            <div className="modal-body">
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Họ và tên (*)</label>
                  <input
                    className="fc"
                    value={form.fullName}
                    onChange={(e) => setForm({ ...form, fullName: e.target.value })}
                    placeholder="Nguyễn Văn A"
                  />
                </div>
                <div className="fg">
                  <label className="fl">Email (*)</label>
                  <input
                    type="email"
                    className="fc"
                    value={form.email}
                    onChange={(e) => setForm({ ...form, email: e.target.value })}
                    placeholder="user@huit.edu.vn"
                  />
                </div>
              </div>

              <div className="grid2">
                <div className="fg">
                  <label className="fl">Số điện thoại</label>
                  <input
                    className="fc"
                    value={form.phone}
                    onChange={(e) => setForm({ ...form, phone: e.target.value })}
                    placeholder="0901234567"
                  />
                </div>
                <div className="fg">
                  <label className="fl">Vai trò (*)</label>
                  <select className="fc" value={form.roleName} onChange={(e) => setForm({ ...form, roleName: e.target.value })}>
                    {roleOptions.map((r) => (
                      <option key={r.name} value={r.name}>
                        {ROLE_LABELS[r.name]?.label || r.name}
                      </option>
                    ))}
                  </select>
                </div>
              </div>

              {!editingUser && form.roleName !== 'SCHOOL_ADMIN' && (
                <div className="fg">
                  <label className="fl">Mã định danh ({form.roleName === 'STUDENT' ? 'MSSV' : 'Mã GV'} — để trống sẽ tự sinh)</label>
                  <input
                    className="fc"
                    value={form.userCode}
                    onChange={(e) => setForm({ ...form, userCode: e.target.value })}
                    placeholder={form.roleName === 'STUDENT' ? 'VD: 2001260099' : 'VD: GV099'}
                  />
                </div>
              )}

              <div className="fg">
                <label className="fl">
                  {editingUser ? 'Mật khẩu mới (để trống nếu giữ nguyên)' : 'Mật khẩu (* tối thiểu 6 ký tự)'}
                </label>
                <input
                  type="password"
                  className="fc"
                  value={form.password}
                  onChange={(e) => setForm({ ...form, password: e.target.value })}
                  placeholder="••••••••"
                />
              </div>

              <div className="fg" style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                <input
                  type="checkbox"
                  checked={form.isActive}
                  onChange={(e) => setForm({ ...form, isActive: e.target.checked })}
                />
                <label>Cho phép đăng nhập (Kích hoạt)</label>
              </div>
            </div>
            <div className="modal-ft">
              <button className="btn btn-ghost" onClick={() => setFormOpen(false)}>Hủy</button>
              <button className="btn btn-blue" onClick={handleSaveUser} disabled={saving}>
                <Save className="w-4 h-4 inline-block mr-1" /> {saving ? 'Đang lưu...' : 'Lưu'}
              </button>
            </div>
          </div>
        </div>
      )}

      {pwdModalUser && (
        <div className="ov open">
          <div className="modal" style={{ width: 440 }}>
            <div className="modal-hd">
              <span className="modal-title">Cấp lại mật khẩu</span>
              <button className="close-btn" onClick={() => setPwdModalUser(null)}>×</button>
            </div>
            <div className="modal-body">
              <p style={{ marginBottom: 12, fontSize: 13 }}>
                Tài khoản: <strong>{pwdModalUser.full_name}</strong> ({pwdModalUser.email})
              </p>
              <div className="fg">
                <label className="fl">Mật khẩu mới (để trống để tự sinh mật khẩu mặc định)</label>
                <input
                  type="text"
                  className="fc"
                  value={newPassword}
                  onChange={(e) => setNewPassword(e.target.value)}
                  placeholder="Nhập mật khẩu >= 6 ký tự hoặc để trống"
                />
              </div>
              {resetResult && (
                <div className="info-box" style={{ background: '#ecfdf5', borderColor: '#6ee7b7', color: '#065f46' }}>
                  Mật khẩu mới đã được áp dụng: <strong style={{ fontFamily: 'monospace' }}>{resetResult}</strong>
                </div>
              )}
            </div>
            <div className="modal-ft">
              <button className="btn btn-ghost" onClick={() => setPwdModalUser(null)}>Đóng</button>
              <button className="btn btn-blue" onClick={handleConfirmResetPassword} disabled={saving}>
                <KeyRound className="w-4 h-4 inline-block mr-1" /> {saving ? 'Đang cấp...' : 'Xác nhận cấp MK'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
