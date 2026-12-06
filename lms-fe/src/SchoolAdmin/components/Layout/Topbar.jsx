import React, { useState, useRef, useEffect } from 'react';
import { useLocation, useNavigate } from 'react-router-dom';
import { Settings, ChevronDown, School, Search, Menu, LogOut } from 'lucide-react';
import NotificationDropdown from '../../../components/NotificationDropdown';
import { logoutPortal } from '../../../config/apiConfig';
import { getSemesters } from '../../schoolAdminApi';

const ROUTE_TITLES = [
  ['/dashboard', 'Dashboard'],
  ['/branches', 'Cơ sở & Phòng học'],
  ['/departments', 'Khoa / Bộ môn'],
  ['/semesters', 'Năm học & Học kỳ'],
  ['/courses', 'Quản lý Môn học'],
  ['/classes', 'Quản lý Lớp học phần'],
  ['/batch-scheduling', 'Xếp lịch tự động'],
  ['/schedule', 'Thời khóa biểu & Lịch học'],
  ['/teachers', 'Quản lý Giảng viên'],
  ['/students', 'Quản lý Sinh viên'],
  ['/users', 'Tài khoản & Phân quyền'],
  ['/enrollments', 'Đăng ký học phần'],
  ['/attendance', 'Theo dõi Điểm danh'],
  ['/grades', 'Kết quả học tập & Học bổng'],
  ['/notifications', 'Quản lý Thông báo'],
  ['/settings', 'Cài đặt trường'],
];

export default function Topbar({ collapsed = false, onToggleSidebar }) {
  const navigate = useNavigate();
  const location = useLocation();
  const [open, setOpen] = useState(false);
  const [quickQuery, setQuickQuery] = useState('');
  const [semesterLabel, setSemesterLabel] = useState('Học kỳ hiện tại');
  const ref = useRef(null);

  useEffect(() => {
    const handler = (e) => {
      if (ref.current && !ref.current.contains(e.target)) setOpen(false);
    };
    document.addEventListener('mousedown', handler);
    return () => document.removeEventListener('mousedown', handler);
  }, []);

  useEffect(() => {
    const refreshSemester = () => {
      getSemesters()
        .then((sems) => {
          const cur = (Array.isArray(sems) ? sems : []).find((s) => s.isCurrent) || sems[0];
          if (cur?.name) setSemesterLabel(cur.name);
        })
        .catch(() => {});
    };
    refreshSemester();
    window.addEventListener('lms-semester-updated', refreshSemester);
    return () => window.removeEventListener('lms-semester-updated', refreshSemester);
  }, []);

  const currentTitle =
    ROUTE_TITLES.find(([prefix]) => location.pathname.endsWith(prefix))?.[1] || 'Quản trị nhà trường';

  const handleQuickSearch = (e) => {
    e.preventDefault();
    const q = quickQuery.trim().toLowerCase();
    if (!q) return;
    const match = ROUTE_TITLES.find(([, label]) => label.toLowerCase().includes(q));
    if (match) {
      navigate(match[0]);
      setQuickQuery('');
    }
  };

  const handleLogout = async () => {
    await logoutPortal('admin');
    navigate('/login', { replace: true });
  };

  const adminName = localStorage.getItem('adminName') || 'Quản trị viên';
  const adminEmail = localStorage.getItem('adminEmail') || '';

  return (
    <header className={`admin-topbar ${collapsed ? 'collapsed' : ''}`}>
      <div className="breadcrumb">
        <button
          type="button"
          className="mobile-menu-btn"
          aria-label="Mở menu"
          onClick={onToggleSidebar}
        >
          <Menu className="w-5 h-5" />
        </button>
        <span className="bc-root">
          <School className="w-4 h-4 inline-block mr-2" /> {localStorage.getItem('schoolName') || 'Trường học'}
        </span>
        <span className="bc-sep">/</span>
        <span className="bc-cur">{currentTitle}</span>
      </div>

      <div className="topbar-right">
        <form className="search-wrap" onSubmit={handleQuickSearch}>
          <span style={{ color: 'var(--muted2)', fontSize: '13px' }}>
            <Search className="w-4 h-4 inline-block mr-1" />
          </span>
          <input
            value={quickQuery}
            onChange={(e) => setQuickQuery(e.target.value)}
            placeholder="Đi nhanh tới mục (vd: Sinh viên)..."
          />
        </form>
        <button type="button" className="school-chip" onClick={() => navigate('/semesters')}>
          <School className="w-4 h-4 inline-block mr-1" /> {semesterLabel}
        </button>
        <NotificationDropdown tokenKey="adminToken" />
        <button type="button" className="top-btn" title="Cài đặt trường" onClick={() => navigate('/settings')}>
          <Settings className="w-4 h-4 inline-block" />
        </button>

        <div ref={ref} style={{ position: 'relative' }}>
          <div
            onClick={() => setOpen(!open)}
            style={{
              display: 'flex',
              alignItems: 'center',
              gap: '8px',
              padding: '5px 12px',
              background: open ? '#dbeafe' : 'var(--blue-pale)',
              border: '1px solid #b3d4f5',
              borderRadius: '8px',
              cursor: 'pointer',
              userSelect: 'none',
            }}
          >
            <div className="av av-blue" style={{ width: '28px', height: '28px', fontSize: '11px' }}>
              {adminName.charAt(0).toUpperCase()}
            </div>
            <span style={{ fontSize: '12.5px', fontWeight: 700, color: 'var(--blue)' }}>
              {adminName}
            </span>
            <span style={{ fontSize: '10px', color: 'var(--blue)', marginLeft: '2px' }}>
              {open ? '▲' : <ChevronDown className="w-4 h-4 inline-block" />}
            </span>
          </div>

          {open && (
            <div
              style={{
                position: 'absolute',
                top: 'calc(100% + 6px)',
                right: 0,
                background: 'white',
                border: '1px solid #e2e8f0',
                borderRadius: '12px',
                boxShadow: '0 12px 30px rgba(0,0,0,0.12)',
                minWidth: '210px',
                padding: '8px',
                zIndex: 200,
              }}
            >
              <div style={{ padding: '10px 12px', borderBottom: '1px solid #f1f5f9', marginBottom: '6px' }}>
                <div style={{ fontSize: '13px', fontWeight: 700, color: '#0f172a' }}>{adminName}</div>
                <div style={{ fontSize: '11.5px', color: '#64748b', marginTop: '2px' }}>{adminEmail}</div>
              </div>
              <button
                type="button"
                onClick={handleLogout}
                style={{
                  width: '100%',
                  display: 'flex',
                  alignItems: 'center',
                  gap: '8px',
                  padding: '10px 12px',
                  background: '#fef2f2',
                  color: '#ef4444',
                  border: 'none',
                  borderRadius: '8px',
                  cursor: 'pointer',
                  fontSize: '13px',
                  fontWeight: 600,
                  textAlign: 'left',
                }}
                onMouseEnter={(e) => { e.currentTarget.style.background = '#fee2e2'; }}
                onMouseLeave={(e) => { e.currentTarget.style.background = '#fef2f2'; }}
              >
                <LogOut className="w-4 h-4" />
                Đăng xuất tài khoản
              </button>
            </div>
          )}
        </div>
      </div>
    </header>
  );
}
