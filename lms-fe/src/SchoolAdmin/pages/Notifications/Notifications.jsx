import React, { useState, useEffect, useCallback } from 'react';
import { Send } from 'lucide-react';
import {
  getNotifications,
  markNotificationRead,
  broadcastNotification,
} from '../../schoolAdminApi';

export default function Notifications() {
  const [notifications, setNotifications] = useState([]);
  const [toast, setToast] = useState(null);
  const [nModal, setNModal] = useState(false);
  const [sending, setSending] = useState(false);

  const [broadcastForm, setBroadcastForm] = useState({ title: '', message: '' });

  const showToast = (msg, type = 'success') => {
    setToast({ msg, type });
    setTimeout(() => setToast(null), 3500);
  };

  const fetchNotifications = useCallback(async () => {
    try {
      const items = await getNotifications();
      setNotifications(items);
    } catch {
      showToast('Lỗi tải danh sách thông báo!', 'error');
    }
  }, []);

  useEffect(() => {
    fetchNotifications();
  }, [fetchNotifications]);

  const handleBroadcast = async () => {
    if (!broadcastForm.title.trim() || !broadcastForm.message.trim()) {
      showToast('Vui lòng nhập đầy đủ tiêu đề và nội dung thông báo!', 'error');
      return;
    }

    setSending(true);
    try {
      const res = await broadcastNotification({
        title: broadcastForm.title.trim(),
        message: broadcastForm.message.trim(),
      });
      showToast(`Đã gửi thông báo toàn trường tới ${res?.recipientCount ?? 0} tài khoản!`);
      setBroadcastForm({ title: '', message: '' });
      setNModal(false);
      fetchNotifications();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Lỗi khi phát thông báo toàn trường!', 'error');
    } finally {
      setSending(false);
    }
  };

  const handleMarkRead = async (id) => {
    try {
      await markNotificationRead(id);
      fetchNotifications();
    } catch {
      /* ignore */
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
          <div className="ph-title">Thông báo toàn trường</div>
          <div className="ph-sub">Phát thông báo đẩy &amp; real-time đến toàn bộ người dùng đang hoạt động</div>
        </div>
        <button className="btn btn-blue" onClick={() => setNModal(true)}>
          Gửi thông báo toàn trường
        </button>
      </div>

      <div className="card">
        <table className="tbl">
          <thead>
            <tr>
              <th>#</th>
              <th>Tiêu đề</th>
              <th>Nội dung</th>
              <th>Loại</th>
              <th>Trạng thái</th>
              <th>Thời gian</th>
            </tr>
          </thead>
          <tbody>
            {notifications.map((n, idx) => (
              <tr key={n.id} style={{ background: !n.isRead ? '#f8fafc' : 'transparent' }}>
                <td style={{ color: 'var(--muted)' }}>{idx + 1}</td>
                <td style={{ fontWeight: 600 }}>{n.title}</td>
                <td style={{ fontSize: 12, color: 'var(--muted)' }}>{n.message || n.body}</td>
                <td><span className="badge b-blue">{n.type}</span></td>
                <td>
                  {n.isRead ? (
                    <span className="badge b-green">Đã đọc</span>
                  ) : (
                    <span className="badge b-red" style={{ cursor: 'pointer' }} onClick={() => handleMarkRead(n.id)}>
                      Chưa đọc (click)
                    </span>
                  )}
                </td>
                <td style={{ fontSize: '11px', color: 'var(--muted)' }}>
                  {n.createdAt ? new Date(n.createdAt).toLocaleString('vi-VN') : '—'}
                </td>
              </tr>
            ))}
            {notifications.length === 0 && (
              <tr>
                <td colSpan="6" style={{ textAlign: 'center' }}>Chưa có thông báo nào</td>
              </tr>
            )}
          </tbody>
        </table>
      </div>

      {nModal && (
        <div className="ov open">
          <div className="modal">
            <div className="modal-hd">
              <span className="modal-title">Phát thông báo toàn trường</span>
              <button className="close-btn" onClick={() => setNModal(false)}>×</button>
            </div>
            <div className="modal-body">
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
                  placeholder="Nội dung chi tiết gửi tới giảng viên và sinh viên..."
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
