import React, { useState, useEffect, useCallback } from 'react';
import { getUsers, updateUserStatus } from '../../schoolAdminApi';

export default function Users() {
  const [users, setUsers] = useState([]);
  const [toast, setToast] = useState(null);

  const showToast = (msg, type = 'success') => {
    setToast({ msg, type });
    setTimeout(() => setToast(null), 3000);
  };

  const fetchUsers = useCallback(async () => {
    try {
      const items = await getUsers();
      setUsers(items);
    } catch {
      showToast('Lỗi khi tải danh sách người dùng!', 'error');
    }
  }, []);

  useEffect(() => {
    fetchUsers();
  }, [fetchUsers]);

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

  return (
    <div className="page" style={{ position: 'relative' }}>
      {toast && (
        <div
          style={{
            position: 'fixed',
            top: '20px',
            right: '20px',
            zIndex: 9999,
            padding: '12px 20px',
            borderRadius: '4px',
            color: '#fff',
            boxShadow: '0 4px 12px rgba(0,0,0,0.15)',
            background: toast.type === 'success' ? '#4caf50' : '#f44336',
          }}
        >
          {toast.msg}
        </div>
      )}

      <div className="ph">
        <div>
          <div className="ph-title">Tài khoản trong trường</div>
          <div className="ph-sub">Quản lý trạng thái hoạt động tài khoản người dùng</div>
        </div>
      </div>

      <div className="card">
        <table className="tbl">
          <thead>
            <tr>
              <th>#</th>
              <th>Họ tên</th>
              <th>Email</th>
              <th>Số điện thoại</th>
              <th>Trạng thái</th>
              <th>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            {users.map((user, index) => (
              <tr key={user.users_id || user.id}>
                <td>{index + 1}</td>
                <td style={{ fontWeight: 600 }}>{user.full_name}</td>
                <td>{user.email}</td>
                <td>{user.phone || '—'}</td>
                <td>
                  {user.is_active !== false ? (
                    <span className="badge b-green">Active</span>
                  ) : (
                    <span className="badge b-red">Locked</span>
                  )}
                </td>
                <td>
                  <button
                    className={`btn btn-xs ${user.is_active !== false ? 'btn-danger' : 'btn-blue'}`}
                    onClick={() => handleToggleStatus(user)}
                  >
                    {user.is_active !== false ? 'Khóa tài khoản' : 'Mở khóa'}
                  </button>
                </td>
              </tr>
            ))}
            {users.length === 0 && (
              <tr>
                <td colSpan="6" style={{ textAlign: 'center' }}>Chưa có tài khoản nào</td>
              </tr>
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
}
