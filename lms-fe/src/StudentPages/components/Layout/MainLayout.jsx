import React from 'react';
import { Outlet } from 'react-router-dom';
import Topbar from './Topbar';
import Sidebar from './Sidebar';
import AiChatbotWidget from '../../../components/AiChatbotWidget';

export default function MainLayout() {
  return (
    <div className="student-portal-wrapper">
      <Topbar />
      <div className="layout">
        <Sidebar />
        <main className="main">
         
          <Outlet />
        </main>
      </div>
      <AiChatbotWidget portal="student" />
    </div>
  );
}