import React, { useEffect, useState } from 'react';
import { NavLink, useNavigate } from 'react-router-dom';
import {
  BarChart,
  CalendarDays,
  Settings,
  User,
  ClipboardList,
  CheckCircle2,
  GraduationCap,
  School,
  Bell,
  MapPin,
  Landmark,
  Library,
  LogOut,
} from 'lucide-react';
import { logoutPortal } from '../../../config/apiConfig';
import { getDashboardStats } from '../../schoolAdminApi';

export default function Sidebar({ isOpen = false, collapsed = false, onClose }) {
  const navigate = useNavigate();
  const navClass = ({ isActive }) => `nav-item ${isActive ? 'active' : ''}`;
  const [counts, setCounts] = useState({
    totalClasses: null,
    totalTeachers: null,
    totalStudents: null,
  });

  useEffect(() => {
    getDashboardStats()
      .then((data) => {
        if (data && typeof data === 'object') {
          setCounts({
            totalClasses: data.totalClasses ?? null,
            totalTeachers: data.totalTeachers ?? null,
            totalStudents: data.totalStudents ?? null,
          });
        }
      })
      .catch(() => {});
  }, []);

  const handleLogout = async () => {
    await logoutPortal('admin');
    navigate('/login', { replace: true });
  };

  const adminName = localStorage.getItem('adminName') || 'Quản trị viên';
  const adminEmail = localStorage.getItem('adminEmail') || 'admin@huit.edu.vn';
  const schoolShort = localStorage.getItem('schoolShortName') || 'HUIT';
  const rawSchoolName = localStorage.getItem('schoolName') || 'Đại học Công Thương TP.HCM';
  const schoolName = rawSchoolName.replace(/\n/g, ' ');

  const isHuit = schoolShort.toUpperCase() === 'HUIT';
  const sidebarStyle = isHuit ? { backgroundColor: '#0d3a82' } : {};
  const badgeStyle = isHuit ? { backgroundColor: '#ff9800', color: '#fff' } : {};

  return (
    <aside
      className={`admin-sidebar ${isOpen ? 'open' : ''} ${collapsed ? 'collapsed' : ''}`}
      style={sidebarStyle}
      onClick={(e) => {
        if (onClose && e.target.closest('a')) onClose();
      }}
    >
      <div className="logo-zone">
        <div className="logo-badge" style={badgeStyle}>{schoolShort}</div>
        <div>
          <div className="admin-logo-text">{schoolName}</div>
          <div className="logo-sub">Quản trị cơ sở đào tạo</div>
        </div>
      </div>

      <div className="nav-wrap">
        <div className="nav-section">
          <div className="nav-label">Tổng quan</div>
          <NavLink to="/dashboard" className={navClass}>
            <span className="nav-icon">⬡</span> Dashboard
          </NavLink>
        </div>

        <div className="nav-section">
          <div className="nav-label">Cơ sở hạ tầng</div>
          <NavLink to="/branches" className={navClass}>
            <span className="nav-icon"><MapPin className="w-4 h-4 inline-block mr-2" /></span> Cơ sở &amp; Phòng học
          </NavLink>
          <NavLink to="/departments" className={navClass}>
            <span className="nav-icon"><Landmark className="w-4 h-4 inline-block mr-2" /></span> Khoa / Bộ môn
          </NavLink>
          <NavLink to="/semesters" className={navClass}>
            <span className="nav-icon"><CalendarDays className="w-4 h-4 inline-block mr-2" /></span> Năm học &amp; Học kỳ
          </NavLink>
        </div>

        <div className="nav-section">
          <div className="nav-label">Học vụ</div>
          <NavLink to="/courses" className={navClass}>
            <span className="nav-icon"><Library className="w-4 h-4 inline-block mr-2" /></span> Môn học
          </NavLink>
          <NavLink to="/classes" className={navClass}>
            <span className="nav-icon"><GraduationCap className="w-4 h-4 inline-block mr-2" /></span> Lớp học
            {counts.totalClasses !== null && <span className="nav-badge">{counts.totalClasses}</span>}
          </NavLink>
          <NavLink to="/batch-scheduling" className={navClass}>
            <span className="nav-icon"><CalendarDays className="w-4 h-4 inline-block mr-2" /></span> Xếp lịch tự động
          </NavLink>
          <NavLink to="/schedule" className={navClass}>
            <span className="nav-icon"><CalendarDays className="w-4 h-4 inline-block mr-2" /></span> Lịch học
          </NavLink>
        </div>

        <div className="nav-section">
          <div className="nav-label">Nhân sự &amp; Sinh viên</div>
          <NavLink to="/teachers" className={navClass}>
            <span className="nav-icon"><School className="w-4 h-4 inline-block mr-2" /></span> Giảng viên
            {counts.totalTeachers !== null && <span className="nav-badge">{counts.totalTeachers}</span>}
          </NavLink>
          <NavLink to="/students" className={navClass}>
            <span className="nav-icon"><GraduationCap className="w-4 h-4 inline-block mr-2" /></span> Sinh viên
            {counts.totalStudents !== null && <span className="nav-badge">{counts.totalStudents}</span>}
          </NavLink>
          <NavLink to="/users" className={navClass}>
            <span className="nav-icon"><User className="w-4 h-4 inline-block mr-2" /></span> Tài khoản
          </NavLink>
        </div>

        <div className="nav-section">
          <div className="nav-label">Học tập</div>
          <NavLink to="/enrollments" className={navClass}>
            <span className="nav-icon"><CheckCircle2 className="w-4 h-4 inline-block mr-2" /></span> Đăng ký học phần
          </NavLink>
          <NavLink to="/attendance" className={navClass}>
            <span className="nav-icon"><ClipboardList className="w-4 h-4 inline-block mr-2" /></span> Điểm danh
          </NavLink>
          <NavLink to="/grades" className={navClass}>
            <span className="nav-icon"><BarChart className="w-4 h-4 inline-block mr-2" /></span> Kết quả &amp; Học bổng
          </NavLink>
        </div>

        <div className="nav-section">
          <div className="nav-label">Hệ thống</div>
          <NavLink to="/notifications" className={navClass}>
            <span className="nav-icon"><Bell className="w-4 h-4 inline-block mr-2" /></span> Thông báo
          </NavLink>
          <NavLink to="/settings" className={navClass}>
            <span className="nav-icon"><Settings className="w-4 h-4 inline-block mr-2" /></span> Cài đặt trường
          </NavLink>
        </div>
      </div>

      <div className="sidebar-bottom">
        <div className="user-chip">
          <div className="user-av">{adminName.charAt(0).toUpperCase()}</div>
          <div style={{ overflow: 'hidden' }}>
            <div className="user-name" style={{ whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }}>
              {adminName}
            </div>
            <div className="user-role" style={{ whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }}>
              {adminEmail}
            </div>
          </div>
          <button
            type="button"
            title="Đăng xuất"
            style={{
              marginLeft: 'auto',
              flexShrink: 0,
              display: 'flex',
              alignItems: 'center',
              gap: '6px',
              background: 'rgba(255,0,0,0.1)',
              color: '#ff6b6b',
              border: '1px solid rgba(255,0,0,0.2)',
              borderRadius: '6px',
              padding: '6px 10px',
              cursor: 'pointer',
              fontWeight: 'bold',
              fontSize: '12px',
            }}
            onClick={handleLogout}
          >
            <LogOut className="w-3.5 h-3.5" />
            Đăng xuất
          </button>
        </div>
      </div>
    </aside>
  );
}
