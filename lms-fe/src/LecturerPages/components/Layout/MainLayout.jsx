import React, { useState } from 'react';
import { Outlet, useNavigate } from 'react-router-dom';
import { Menu } from 'lucide-react';
import Sidebar from './Sidebar';
import { useLecturerContext } from '../../context/LecturerContext';
import NotificationDropdown from '../../../components/NotificationDropdown';
import AiChatbotWidget from '../../../components/AiChatbotWidget';
import PortalErrorBoundary from '../../../components/PortalErrorBoundary';
import { logoutPortal } from '../../../config/apiConfig';

const MainLayout = () => {
  const navigate = useNavigate();
  const { classes, activeClass, setActiveClass } = useLecturerContext();
  const [sidebarOpen, setSidebarOpen] = useState(false);

  const handleLogout = async () => {
    await logoutPortal('lecturer');
    navigate('/login', { replace: true });
  };

  return (
    <div className="flex h-screen overflow-hidden bg-[#f5f7fa]">
      {sidebarOpen && (
        <div
          className="fixed inset-0 bg-slate-900/45 z-30 lg:hidden"
          onClick={() => setSidebarOpen(false)}
        />
      )}
      <Sidebar isOpen={sidebarOpen} onClose={() => setSidebarOpen(false)} />
      <div className="flex-1 flex flex-col overflow-hidden relative min-w-0">
        <div className="topbar bg-white px-4 lg:px-6 py-3 flex items-center justify-between border-b border-[#dde3ea] gap-3">
          <div className="flex items-center gap-2.5 text-sm min-w-0">
            <button
              type="button"
              onClick={() => setSidebarOpen((prev) => !prev)}
              aria-label="Mở menu"
              className="lg:hidden flex items-center justify-center w-9 h-9 rounded-lg border border-[#dde3ea] bg-white text-slate-700 hover:bg-[#f0f7ff] hover:text-[#1565c0] transition-colors cursor-pointer"
            >
              <Menu className="w-5 h-5" />
            </button>
            <span className="text-gray-500 font-bold whitespace-nowrap">Dashboard</span>
            <span className="text-gray-400">/</span>
            <span className="text-gray-700 truncate">HUIT E-Office Giảng viên</span>
          </div>

          <div className="flex items-center gap-4 lg:gap-6 shrink-0">
            {classes && classes.length > 0 && (
              <div className="hidden md:flex items-center gap-2">
                <span className="text-xs font-bold text-gray-500 uppercase">Lớp đang chọn:</span>
                <select
                  className="text-sm font-bold bg-[#f0f7ff] text-[#1565c0] border border-[#b3d4f5] rounded-lg px-3 py-1.5 outline-none cursor-pointer hover:bg-[#dbeafe] transition-colors"
                  value={activeClass?.classId || ''}
                  onChange={(e) => {
                    const selected = classes.find((c) => c.classId.toString() === e.target.value);
                    if (selected) setActiveClass(selected);
                  }}
                >
                  {classes.map((c, idx) => (
                    <option key={idx} value={c.classId}>
                      {c.className || c.subjectName || `Lớp học phần ${c.classId}`}
                    </option>
                  ))}
                </select>
              </div>
            )}

            <div className="hidden md:block h-8 w-px bg-gray-200" />

            <div className="flex items-center gap-3">
              <div className="hidden sm:block text-right">
                <div className="text-sm font-bold text-gray-800">
                  {localStorage.getItem('lecturerName') || 'Giảng viên'}
                </div>
                <div className="text-xs text-gray-400">Giảng viên</div>
              </div>

              <NotificationDropdown tokenKey="lecturerToken" />

              <div className="w-10 h-10 rounded-full bg-gradient-to-br from-[#42a5f5] to-[#1565c0] flex items-center justify-center text-white font-bold text-sm shrink-0">
                {localStorage.getItem('lecturerName') ? localStorage.getItem('lecturerName').charAt(0).toUpperCase() : 'GV'}
              </div>
              <button
                type="button"
                onClick={handleLogout}
                className="ml-1 px-3 py-1.5 bg-red-50 text-red-600 text-xs font-semibold border border-red-200 rounded-lg hover:bg-red-500 hover:text-white transition-colors cursor-pointer"
              >
                Đăng xuất
              </button>
            </div>
          </div>
        </div>
        <main className="flex-1 overflow-y-auto p-4 pb-24 lg:p-6 lg:pb-24 bg-[#f5f7fa]">
          <PortalErrorBoundary>
            <Outlet />
          </PortalErrorBoundary>
        </main>
      </div>
      <AiChatbotWidget portal="lecturer" />
    </div>
  );
};

export default MainLayout;
