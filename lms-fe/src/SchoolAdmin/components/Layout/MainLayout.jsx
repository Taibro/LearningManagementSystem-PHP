import React from 'react';
import { Outlet } from 'react-router-dom';
import Topbar from './Topbar';
import Sidebar from './Sidebar';
import AiChatbotWidget from '../../../components/AiChatbotWidget';

export default function MainLayout() {
  return (
    <div>
      <Sidebar />
      <Topbar />
      <main className="admin-main">
        <Outlet />
      </main>
      <AiChatbotWidget portal="admin" />
    </div>
  );
}
