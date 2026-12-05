import React from 'react';
import useNotifications from '../../../hooks/useNotifications';
import { CheckCheck } from 'lucide-react';

export default function Notifications() {
  const {
    notifications: items,
    unreadCount,
    markAsRead,
    markAllAsRead,
  } = useNotifications('token');

  const typeColor = (type) => {
    if (type === 'SCHEDULE_CHANGE') return 'var(--orange)';
    if (type === 'GRADE') return 'var(--green)';
    if (type === 'REMINDER') return 'var(--red)';
    return 'var(--blue)';
  };

  const formatDate = (dt) => (dt ? new Date(dt).toLocaleString('vi-VN') : '');

  return (
    <div className="page active">
      <div className="page-title-bar">
        <div className="page-title" style={{ margin: 0 }}>Thông báo &amp; Nhắc nhở</div>
        <div style={{ display: 'flex', alignItems: 'center', gap: 12 }}>
          <span style={{ fontSize: '13px', color: 'var(--text-light)' }}>{unreadCount} chưa đọc</span>
          {unreadCount > 0 && (
            <button type="button" className="btn btn-outline btn-sm" onClick={markAllAsRead}>
              <CheckCheck size={14} style={{ display: 'inline', marginRight: 5 }} />
              Đánh dấu tất cả đã đọc
            </button>
          )}
        </div>
      </div>

      <div className="card">
        <div className="card-body" style={{ padding: 0 }}>
          {items.length === 0 && (
            <div style={{ padding: '30px', textAlign: 'center', color: 'var(--text-light)' }}>
              Không có thông báo
            </div>
          )}
          {items.map((n, i) => (
            <div
              key={n.id || i}
              onClick={() => !n.isRead && markAsRead(n.id)}
              style={{
                padding: '14px 20px',
                borderBottom: '1px solid #f0f2f5',
                display: 'flex',
                justifyContent: 'space-between',
                alignItems: 'flex-start',
                background: n.isRead ? 'transparent' : '#fff8f0',
                cursor: n.isRead ? 'default' : 'pointer',
              }}
            >
              <div>
                <div style={{ fontWeight: 600, color: typeColor(n.type), fontSize: '13px' }}>
                  {n.title}
                  {!n.isRead && (
                    <span
                      style={{
                        marginLeft: '8px',
                        background: 'var(--red)',
                        color: 'white',
                        borderRadius: '99px',
                        padding: '1px 6px',
                        fontSize: '10px',
                      }}
                    >
                      MỚI
                    </span>
                  )}
                </div>
                {(n.body || n.message) && (
                  <div style={{ fontSize: '12px', color: 'var(--text-light)', marginTop: '4px' }}>
                    {n.body || n.message}
                  </div>
                )}
                <div style={{ fontSize: '11px', color: 'var(--text-light)', marginTop: '4px' }}>
                  {formatDate(n.createdAt)}
                </div>
              </div>
              {!n.isRead && (
                <button
                  type="button"
                  className="btn btn-outline btn-sm"
                  onClick={(e) => {
                    e.stopPropagation();
                    markAsRead(n.id);
                  }}
                >
                  Đã đọc
                </button>
              )}
            </div>
          ))}
        </div>
      </div>
    </div>
  );
}
