import React, { useState, useEffect, useCallback, useMemo } from 'react';
import { Send, Trash2, Bell } from 'lucide-react';
import {
  getAdminNotifications,
  getClasses,
  broadcastNotification,
  deleteAdminNotification,
} from '../../schoolAdminApi';
import PaginationBar from '../../components/PaginationBar';
import { paginateStudentGroups } from '../../utils/studentGrouping';

const TYPE_BADGE = {
  ANNOUNCEMENT: { label: 'Thông báo chung', cls: 'b-blue' },
  URGENT: { label: 'Khẩn cấp', cls: 'b-red' },
  REMINDER: { label: 'Nhắc nhở', cls: 'b-amber' },
  ACADEMIC: { label: 'Học vụ', cls: 'b-green' },
};

export default function Notifications() {
  const [notifications, setNotifications] = useState([]);
  const [classes, setClasses] = useState([]);
  const [search, setSearch] = useState('');
  const [typeFilter, setTypeFilter] = useState('');
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [toast, setToast] = useState(null);
  const [nModal, setNModal] = useState(false);
  const [sending, setSending] = useState(false);

  const [broadcastForm, setBroadcastForm] = useState({
    title: '',
    message: '',
    targetType: 'ALL',
    classId: '',
    notificationType: 'ANNOUNCEMENT',
  });

  const showToast = (msg, type = 'success') => {
    setToast({ msg, type });
    setTimeout(() => setToast(null), 3500);
  };

  const fetchNotifications = useCallback(async () => {
    setLoading(true);
    try {
      const [items, clsList] = await Promise.all([
        getAdminNotifications(),
        getClasses().catch(() => []),
      ]);
      setNotifications(Array.isArray(items) ? items : []);
      setClasses(Array.isArray(clsList) ? clsList : []);
    } catch {
      showToast('Lỗi tải danh sách thông báo!', 'error');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchNotifications();
  }, [fetchNotifications]);

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    return notifications.filter((n) => {
      const nType = n.notification_type || n.type || 'ANNOUNCEMENT';
      if (typeFilter && nType !== typeFilter) return false;
      if (!q) return true;
      const text = `${n.title || ''} ${n.message || ''} ${n.user?.full_name || ''} ${n.user?.email || ''}`.toLowerCase();
      return text.includes(q);
    });
  }, [notifications, search, typeFilter]);

  useEffect(() => {
    setPage(1);
  }, [search, typeFilter]);

  const { pagedGroups: pagedItems, meta } = useMemo(
    () => paginateStudentGroups(filtered, page, 12),
    [filtered, page]
  );

  const handleBroadcast = async () => {
    if (!broadcastForm.title.trim() || !broadcastForm.message.trim()) {
      showToast('Vui lòng nhập đầy đủ tiêu đề và nội dung thông báo!', 'error');
      return;
    }
    if (broadcastForm.targetType === 'CLASS' && !broadcastForm.classId) {
      showToast('Vui lòng chọn lớp học phần nhận thông báo!', 'error');
      return;
    }

    setSending(true);
    try {
      const res = await broadcastNotification({
        title: broadcastForm.title.trim(),
        message: broadcastForm.message.trim(),
        targetType: broadcastForm.targetType,
        classId: broadcastForm.targetType === 'CLASS' ? broadcastForm.classId : undefined,
        notificationType: broadcastForm.notificationType,
      });
      showToast(`Đã gửi thông báo tới ${res?.recipientCount ?? 0} tài khoản!`);
      setBroadcastForm({
        title: '',
        message: '',
        targetType: 'ALL',
        classId: '',
        notificationType: 'ANNOUNCEMENT',
      });
      setNModal(false);
      fetchNotifications();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Lỗi khi phát thông báo!', 'error');
    } finally {
      setSending(false);
    }
  };

  const handleDelete = async (n) => {
    const nid = n.notifications_id || n.id;
    if (!window.confirm(`Xóa thông báo "${n.title}"?`)) return;
    try {
      await deleteAdminNotification(nid);
      showToast('Đã xóa thông báo!');
      fetchNotifications();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể xóa thông báo!', 'error');
    }
  };

  return (
    <div className="page" style={{ position: 'relative' }}>
      {toast && <div className={`toast ${toast.type === 'success' ? 'toast-ok' : 'toast-err'}`}>{toast.msg}</div>}

      <div className="ph">
        <div>
          <div className="ph-title" style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
            <Bell size={20} /> Quản lý Thông báo trường
          </div>
          <div className="ph-sub">
            {filtered.length} thông báo · Phát thông báo toàn trường hoặc theo nhóm đối tượng (SV / GV / Lớp HP)
          </div>
        </div>
        <button className="btn btn-blue" onClick={() => setNModal(true)}>
          <Send className="w-4 h-4 inline-block mr-1" /> Gửi thông báo mới
        </button>
      </div>

      <div className="filter-bar">
        <input
          className="fc"
          style={{ maxWidth: 280 }}
          placeholder="Tìm tiêu đề, nội dung, người nhận..."
          value={search}
          onChange={(e) => setSearch(e.target.value)}
        />
        <select className="fc" style={{ maxWidth: 200 }} value={typeFilter} onChange={(e) => setTypeFilter(e.target.value)}>
          <option value="">Tất cả phân loại</option>
          <option value="ANNOUNCEMENT">Thông báo chung</option>
          <option value="ACADEMIC">Học vụ</option>
          <option value="REMINDER">Nhắc nhở</option>
          <option value="URGENT">Khẩn cấp</option>
        </select>
      </div>

      <div className="card">
        <table className="tbl">
          <thead>
            <tr>
              <th>#</th>
              <th>Tiêu đề</th>
              <th>Nội dung</th>
              <th>Người nhận</th>
              <th>Loại</th>
              <th>Trạng thái</th>
              <th>Thời gian</th>
              <th>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            {loading ? (
              <tr><td colSpan="8" style={{ textAlign: 'center', padding: 24 }}>Đang tải thông báo...</td></tr>
            ) : pagedItems.length === 0 ? (
              <tr><td colSpan="8" style={{ textAlign: 'center', padding: 24 }}>Chưa có thông báo nào</td></tr>
            ) : (
              pagedItems.map((n, idx) => {
                const nType = n.notification_type || n.type || 'ANNOUNCEMENT';
                const badge = TYPE_BADGE[nType] || { label: nType, cls: 'b-blue' };
                const isRead = n.is_read ?? n.isRead;
                const created = n.created_at || n.createdAt;
                return (
                  <tr key={n.notifications_id || n.id} style={{ background: !isRead ? '#f8fafc' : 'transparent' }}>
                    <td style={{ color: 'var(--muted)' }}>{(meta.pageNumber - 1) * meta.pageSize + idx + 1}</td>
                    <td style={{ fontWeight: 600 }}>{n.title}</td>
                    <td style={{ fontSize: 12, color: 'var(--muted)', maxWidth: 280 }}>{n.message || n.body}</td>
                    <td style={{ fontSize: 12 }}>{n.user?.full_name || n.user?.email || 'Hệ thống'}</td>
                    <td><span className={`badge ${badge.cls}`}>{badge.label}</span></td>
                    <td>
                      {isRead ? <span className="badge b-green">Đã đọc</span> : <span className="badge b-amber">Chưa đọc</span>}
                    </td>
                    <td style={{ fontSize: 11, color: 'var(--muted)' }}>
                      {created ? new Date(created).toLocaleString('vi-VN') : '—'}
                    </td>
                    <td>
                      <button className="btn btn-danger btn-xs" onClick={() => handleDelete(n)} title="Xóa thông báo">
                        <Trash2 className="w-3 h-3" />
                      </button>
                    </td>
                  </tr>
                );
              })
            )}
          </tbody>
        </table>
        <PaginationBar meta={meta} onPageChange={setPage} />
      </div>

      {nModal && (
        <div className="ov open">
          <div className="modal" style={{ width: 540 }}>
            <div className="modal-hd">
              <span className="modal-title">Phát thông báo</span>
              <button className="close-btn" onClick={() => setNModal(false)}>×</button>
            </div>
            <div className="modal-body">
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Đối tượng nhận (*)</label>
                  <select
                    className="fc"
                    value={broadcastForm.targetType}
                    onChange={(e) => setBroadcastForm({ ...broadcastForm, targetType: e.target.value })}
                  >
                    <option value="ALL">Toàn trường (ALL)</option>
                    <option value="ALL_STUDENTS">Tất cả Sinh viên</option>
                    <option value="ALL_LECTURERS">Tất cả Giảng viên</option>
                    <option value="CLASS">Theo Lớp học phần</option>
                  </select>
                </div>
                <div className="fg">
                  <label className="fl">Phân loại</label>
                  <select
                    className="fc"
                    value={broadcastForm.notificationType}
                    onChange={(e) => setBroadcastForm({ ...broadcastForm, notificationType: e.target.value })}
                  >
                    <option value="ANNOUNCEMENT">Thông báo chung</option>
                    <option value="ACADEMIC">Học vụ</option>
                    <option value="REMINDER">Nhắc nhở</option>
                    <option value="URGENT">Khẩn cấp</option>
                  </select>
                </div>
              </div>

              {broadcastForm.targetType === 'CLASS' && (
                <div className="fg">
                  <label className="fl">Chọn Lớp học phần (*)</label>
                  <select
                    className="fc"
                    value={broadcastForm.classId}
                    onChange={(e) => setBroadcastForm({ ...broadcastForm, classId: e.target.value })}
                  >
                    <option value="">-- Chọn lớp học phần --</option>
                    {classes.map((c) => (
                      <option key={c.id} value={c.id}>
                        {c.code} — {c.course?.name || c.name}
                      </option>
                    ))}
                  </select>
                </div>
              )}

              <div className="fg">
                <label className="fl">Tiêu đề (*)</label>
                <input
                  className="fc"
                  value={broadcastForm.title}
                  onChange={(e) => setBroadcastForm({ ...broadcastForm, title: e.target.value })}
                  placeholder="VD: Thông báo kế hoạch nghỉ lễ / lịch thi cuối kỳ"
                />
              </div>
              <div className="fg">
                <label className="fl">Nội dung (*)</label>
                <textarea
                  className="fc"
                  rows="4"
                  value={broadcastForm.message}
                  onChange={(e) => setBroadcastForm({ ...broadcastForm, message: e.target.value })}
                  placeholder="Nội dung chi tiết gửi tới người nhận..."
                />
              </div>
            </div>
            <div className="modal-ft">
              <button className="btn btn-ghost" onClick={() => setNModal(false)}>Hủy</button>
              <button className="btn btn-blue" onClick={handleBroadcast} disabled={sending}>
                <Send className="w-4 h-4 inline-block mr-2" /> {sending ? 'Đang gửi...' : 'Phát thông báo'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
