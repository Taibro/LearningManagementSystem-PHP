import React, { useState } from 'react';
import { NavLink, useNavigate } from 'react-router-dom';
import { Settings, CheckCircle2, GraduationCap, LogOut, UserCheck } from 'lucide-react';
import { FaHome } from 'react-icons/fa';
import { logoutPortal } from '../../../config/apiConfig';

export default function Sidebar({ isOpen = false, collapsed = false, onClose }) {
  const navigate = useNavigate();
  const [open, setOpen] = useState({
    ttc: true,
    hoctap: true,
    dkhp: false,
    khac: false,
  });

  const toggle = (id) => setOpen((prev) => ({ ...prev, [id]: !prev[id] }));
  const navClass = ({ isActive }) => `sidebar-item ${isActive ? 'active' : ''}`;

  const handleLogout = async () => {
    await logoutPortal('student');
    navigate('/login', { replace: true });
  };

  return (
    <aside
      className={`sidebar ${isOpen ? 'open' : ''} ${collapsed ? 'collapsed' : ''}`}
      onClick={(e) => {
        if (onClose && e.target.closest('a')) onClose();
      }}
    >
      <div className="sidebar-section">
        <div className="sidebar-header">
          <span className="icon" />
          <FaHome /> TRANG CHỦ
        </div>
        <NavLink to="/dashboard" className={navClass}>
          Trang chủ
        </NavLink>
      </div>

      <div className="sidebar-section">
        <div className={`sidebar-parent ${open.ttc ? 'open' : ''}`} onClick={() => toggle('ttc')}>
          <span>
            <UserCheck className="w-4 h-4 inline-block mr-2" /> THÔNG TIN CHUNG
          </span>
          <span className="caret">▾</span>
        </div>
        <div className={`sub-menu ${open.ttc ? 'open' : ''}`}>
          <NavLink to="/student-info" className={navClass}>
            Thông tin sinh viên
          </NavLink>
        </div>
      </div>

      <div className="sidebar-section">
        <div className={`sidebar-parent ${open.hoctap ? 'open' : ''}`} onClick={() => toggle('hoctap')}>
          <span>
            <GraduationCap className="w-4 h-4 inline-block mr-2" /> HỌC TẬP
          </span>
          <span className="caret">▾</span>
        </div>
        <div className={`sub-menu ${open.hoctap ? 'open' : ''}`}>
          <NavLink to="/grades" className={navClass}>
            Kết quả học tập
          </NavLink>
          <NavLink to="/weekly-schedule" className={navClass}>
            Lịch theo tuần
          </NavLink>
          <NavLink to="/progress-schedule" className={navClass}>
            Lịch theo tiến độ
          </NavLink>
          <NavLink to="/attendance" className={navClass}>
            Thông tin điểm danh
          </NavLink>
          <NavLink to="/conduct-score" className={navClass}>
            Kết quả rèn luyện
          </NavLink>
          <NavLink to="/scholarships" className={navClass}>
            Mức học bổng được xét
          </NavLink>
          <NavLink to="/materials" className={navClass}>
            Học liệu lớp học
          </NavLink>
          <NavLink to="/chat" className={navClass}>
            Nhóm chat lớp học
          </NavLink>
          <NavLink to="/surveys" className={navClass}>
            Khảo sát giảng viên
          </NavLink>
        </div>
      </div>

      <div className="sidebar-section">
        <div className={`sidebar-parent ${open.dkhp ? 'open' : ''}`} onClick={() => toggle('dkhp')}>
          <span>
            <CheckCircle2 className="w-4 h-4 inline-block mr-2" /> ĐĂNG KÝ HỌC PHẦN
          </span>
          <span className="caret">▾</span>
        </div>
        <div className={`sub-menu ${open.dkhp ? 'open' : ''}`}>
          <NavLink to="/curriculum" className={navClass}>
            Chương trình khung
          </NavLink>
          <NavLink to="/student/course-registration" className={navClass}>
            Đăng ký học phần
          </NavLink>
        </div>
      </div>

      <div className="sidebar-section">
        <div className={`sidebar-parent ${open.khac ? 'open' : ''}`} onClick={() => toggle('khac')}>
          <span>
            <Settings className="w-4 h-4 inline-block mr-2" /> KHÁC
          </span>
          <span className="caret">▾</span>
        </div>
        <div className={`sub-menu ${open.khac ? 'open' : ''}`}>
          <NavLink to="/change-password" className={navClass}>
            Đổi mật khẩu
          </NavLink>
        </div>
      </div>

      <div className="sidebar-section" style={{ marginTop: 'auto' }}>
        <div className="sidebar-parent" onClick={handleLogout} style={{ cursor: 'pointer', color: '#ef4444' }}>
          <span>
            <LogOut className="w-4 h-4 inline-block mr-2" /> ĐĂNG XUẤT
          </span>
        </div>
      </div>
    </aside>
  );
}
