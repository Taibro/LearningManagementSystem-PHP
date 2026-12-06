import React, { useState } from 'react';
import { Outlet } from 'react-router-dom';
import Topbar from './Topbar';
import Sidebar from './Sidebar';
import PortalErrorBoundary from '../../../components/PortalErrorBoundary';
import AiChatbotWidget from '../../../components/AiChatbotWidget';

export default function MainLayout() {
  const [sidebarOpen, setSidebarOpen] = useState(false);
  const [sidebarCollapsed, setSidebarCollapsed] = useState(false);

  const handleToggleSidebar = () => {
    if (typeof window !== 'undefined' && window.innerWidth <= 1024) {
      setSidebarOpen((prev) => !prev);
    } else {
      setSidebarCollapsed((prev) => !prev);
    }
  };

  return (
    <div className="admin-portal-wrapper">
      <div
        className={`mobile-sidebar-backdrop ${sidebarOpen ? 'open' : ''}`}
        onClick={() => setSidebarOpen(false)}
      />
      <Sidebar isOpen={sidebarOpen} collapsed={sidebarCollapsed} onClose={() => setSidebarOpen(false)} />
      <Topbar collapsed={sidebarCollapsed} onToggleSidebar={handleToggleSidebar} />
      <main className={`admin-main ${sidebarCollapsed ? 'collapsed' : ''}`}>
        <PortalErrorBoundary>
          <Outlet />
        </PortalErrorBoundary>
      </main>
      <AiChatbotWidget portal="admin" />
    </div>
  );
}
