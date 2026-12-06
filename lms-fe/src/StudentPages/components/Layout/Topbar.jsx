import React, { useState, useRef, useEffect } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { Bell, Menu } from 'lucide-react';
import { FaHome } from 'react-icons/fa';
import useNotifications from '../../../hooks/useNotifications';
import { logoutPortal } from '../../../config/apiConfig';

const QUICK_ROUTES = [
  ['kết quả học tập điểm gpa', '/grades'],
  ['lịch tuần thời khóa biểu', '/weekly-schedule'],
  ['tiến độ học tập', '/progress-schedule'],
  ['điểm danh qr', '/attendance'],
  ['học liệu tài liệu bài giảng', '/materials'],
  ['nhóm chat nhắn tin lớp học', '/chat'],
  ['khảo sát giảng viên đánh giá', '/surveys'],
  ['rèn luyện', '/conduct-score'],
  ['học bổng', '/scholarships'],
  ['chương trình khung', '/curriculum'],
  ['đăng ký học phần dkhp', '/student/course-registration'],
  ['đổi mật khẩu', '/change-password'],
  ['thông tin sinh viên hồ sơ', '/student-info'],
];

export default function Topbar({ onToggleSidebar }) {
  const [showDropdown, setShowDropdown] = useState(false);
  const [searchQuery, setSearchQuery] = useState('');
  const dropdownRef = useRef(null);
  const navigate = useNavigate();
  const { unreadCount } = useNotifications('token');

  const rawSchoolName = localStorage.getItem('schoolName') || 'Đại học Công Thương TP.HCM';
  const schoolName = rawSchoolName.replace(/\n/g, ' ');
  const schoolShort = localStorage.getItem('schoolShortName') || 'HUIT';

  const userStr = localStorage.getItem('user');
  let fullName = 'Sinh viên';
  let shortName = 'SV';
  let avatarUrl = '';
  if (userStr) {
    try {
      const userObj = JSON.parse(userStr);
      if (userObj.fullName) {
        fullName = userObj.fullName;
        const words = fullName.trim().split(/\s+/);
        if (words.length >= 2) {
          shortName = words[0][0].toUpperCase() + words[words.length - 1][0].toUpperCase();
        } else {
          shortName = fullName.substring(0, 2).toUpperCase();
        }
      }
      if (userObj.avatarUrl) avatarUrl = userObj.avatarUrl;
    } catch {
      /* ignore invalid JSON */
    }
  }

  useEffect(() => {
    const handleClickOutside = (event) => {
      if (dropdownRef.current && !dropdownRef.current.contains(event.target)) {
        setShowDropdown(false);
      }
    };
    document.addEventListener('mousedown', handleClickOutside);
    return () => document.removeEventListener('mousedown', handleClickOutside);
  }, []);

  const handleSearchSubmit = (e) => {
    e.preventDefault();
    const q = searchQuery.trim().toLowerCase();
    if (!q) return;
    const match = QUICK_ROUTES.find(([keywords]) => keywords.includes(q));
    if (match) {
      navigate(match[1]);
      setSearchQuery('');
    }
  };

  const handleLogout = async () => {
    await logoutPortal('student');
    navigate('/login', { replace: true });
  };

  return (
    <div className="topbar">
      <div className="logo-wrap">
        <button
          type="button"
          className="mobile-menu-btn"
          aria-label="Mở menu"
          onClick={onToggleSidebar}
        >
          <Menu className="w-5 h-5" />
        </button>
        <div
          style={{
            width: '42px',
            height: '42px',
            background: 'linear-gradient(135deg,#1a6fb5,#2e87d4)',
            borderRadius: '8px',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            color: 'white',
            fontWeight: 800,
            fontSize: '14px',
            textAlign: 'center',
            flexShrink: 0,
          }}
        >
          {schoolShort}
        </div>
        <div
          className="logo-text"
          style={{
            color: '#0f172a',
            textTransform: 'uppercase',
            fontSize: '12px',
            maxWidth: '180px',
            display: '-webkit-box',
            WebkitLineClamp: 2,
            WebkitBoxOrient: 'vertical',
            overflow: 'hidden',
          }}
        >
          {schoolName}
        </div>
      </div>

      <form className="search-box" onSubmit={handleSearchSubmit}>
        <svg width="14" height="14" fill="none" stroke="#94a3b8" viewBox="0 0 24 24">
          <circle cx="11" cy="11" r="8" />
          <path d="m21 21-4.35-4.35" />
        </svg>
        <input
          value={searchQuery}
          onChange={(e) => setSearchQuery(e.target.value)}
          placeholder="Tìm nhanh chức năng (vd: điểm, lịch, học liệu)..."
        />
      </form>

      <div className="topbar-right">
        <Link className="topbar-link" to="/dashboard">
          <FaHome className="inline-block mr-1" /> Trang chủ
        </Link>
        <Link className="topbar-link" to="/notifications">
          <Bell className="w-4 h-4 inline-block mr-1" /> Tin tức
          {unreadCount > 0 && <span className="notif-badge">{unreadCount}</span>}
        </Link>

        <div className="user-chip-container" ref={dropdownRef} style={{ position: 'relative' }}>
          <button
            type="button"
            className="user-chip"
            style={{ textDecoration: 'none', color: 'inherit', cursor: 'pointer', background: 'transparent', border: 'none' }}
            onClick={() => setShowDropdown(!showDropdown)}
          >
            {avatarUrl ? (
              <img
                src={avatarUrl}
                alt={fullName}
                style={{ width: '32px', height: '32px', borderRadius: '50%', objectFit: 'cover' }}
              />
            ) : (
              <div
                style={{
                  width: '32px',
                  height: '32px',
                  borderRadius: '50%',
                  background: 'linear-gradient(135deg,#1a6fb5,#60a5fa)',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  color: 'white',
                  fontSize: '13px',
                  fontWeight: 700,
                }}
              >
                {shortName}
              </div>
            )}
            <span style={{ fontSize: '13px', fontWeight: 500 }}>{fullName} ▾</span>
          </button>

          {showDropdown && (
            <div
              style={{
                position: 'absolute',
                top: '100%',
                right: 0,
                marginTop: '8px',
                width: '210px',
                background: 'white',
                boxShadow: '0 10px 25px rgba(0,0,0,0.1)',
                borderRadius: '10px',
                border: '1px solid #e2e8f0',
                overflow: 'hidden',
                zIndex: 1000,
              }}
            >
              <Link
                to="/student-info"
                style={{
                  display: 'block',
                  padding: '12px 16px',
                  color: '#475569',
                  textDecoration: 'none',
                  borderBottom: '1px solid #f1f5f9',
                  fontSize: '13px',
                }}
                onClick={() => setShowDropdown(false)}
              >
                Thông tin cá nhân
              </Link>
              <Link
                to="/change-password"
                style={{
                  display: 'block',
                  padding: '12px 16px',
                  color: '#475569',
                  textDecoration: 'none',
                  borderBottom: '1px solid #f1f5f9',
                  fontSize: '13px',
                }}
                onClick={() => setShowDropdown(false)}
              >
                Đổi mật khẩu
              </Link>
              <button
                type="button"
                onClick={handleLogout}
                style={{
                  width: '100%',
                  textAlign: 'left',
                  background: 'transparent',
                  border: 'none',
                  display: 'block',
                  padding: '12px 16px',
                  color: '#ef4444',
                  cursor: 'pointer',
                  fontSize: '13px',
                  fontWeight: 600,
                }}
              >
                Đăng xuất
              </button>
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
