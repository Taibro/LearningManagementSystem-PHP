import React, { useState, useEffect } from 'react';
import { Settings as SettingsIcon, School, Lock } from 'lucide-react';
import { getDashboardStats } from '../../schoolAdminApi';
import ChangePasswordPanel from '../../../components/ChangePasswordPanel';

export default function Settings() {
  const [stats, setStats] = useState({
    totalStudents: 0,
    totalTeachers: 0,
    totalClasses: 0,
    totalCourses: 0,
    totalRooms: 0,
  });

  const [activeTab, setActiveTab] = useState('general');

  useEffect(() => {
    getDashboardStats()
      .then((data) => setStats(data))
      .catch(() => {});
  }, []);

  const schoolName = localStorage.getItem('schoolName') || 'Trường đối tác LMS';
  const schoolShort = localStorage.getItem('schoolShortName') || 'LMS';

  return (
    <div className="page">
      <div
        className="ph"
        style={{
          marginBottom: '24px',
          background: 'linear-gradient(135deg, #0f172a, #1e293b)',
          padding: '28px',
          borderRadius: '16px',
          color: 'white',
        }}
      >
        <div style={{ display: 'flex', alignItems: 'center', gap: '18px' }}>
          <div
            style={{
              width: '56px',
              height: '56px',
              background: 'rgba(255,255,255,0.1)',
              borderRadius: '12px',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
            }}
          >
            <SettingsIcon size={26} />
          </div>
          <div>
            <div style={{ fontSize: '22px', fontWeight: '800' }}>Cấu hình &amp; Bảo mật</div>
            <div style={{ fontSize: '13px', color: '#94a3b8', marginTop: '4px' }}>
              {schoolName} ({schoolShort})
            </div>
          </div>
        </div>
      </div>

      <div style={{ display: 'flex', gap: '24px', alignItems: 'flex-start', flexWrap: 'wrap' }}>
        <div style={{ width: '240px', flexShrink: 0, display: 'flex', flexDirection: 'column', gap: '8px' }}>
          <button
            type="button"
            onClick={() => setActiveTab('general')}
            style={{
              textAlign: 'left',
              padding: '12px 16px',
              borderRadius: '10px',
              background: activeTab === 'general' ? '#eff6ff' : 'transparent',
              color: activeTab === 'general' ? '#1d4ed8' : '#64748b',
              fontWeight: activeTab === 'general' ? '700' : '600',
              border: 'none',
              cursor: 'pointer',
              display: 'flex',
              alignItems: 'center',
              gap: '10px',
            }}
          >
            <School size={16} /> Tổng quan hệ thống
          </button>
          <button
            type="button"
            onClick={() => setActiveTab('security')}
            style={{
              textAlign: 'left',
              padding: '12px 16px',
              borderRadius: '10px',
              background: activeTab === 'security' ? '#eff6ff' : 'transparent',
              color: activeTab === 'security' ? '#1d4ed8' : '#64748b',
              fontWeight: activeTab === 'security' ? '700' : '600',
              border: 'none',
              cursor: 'pointer',
              display: 'flex',
              alignItems: 'center',
              gap: '10px',
            }}
          >
            <Lock size={16} /> Đổi mật khẩu Admin
          </button>
        </div>

        <div style={{ flex: 1, minWidth: 300 }}>
          {activeTab === 'general' && (
            <div className="card" style={{ padding: '24px' }}>
              <div style={{ fontSize: '17px', fontWeight: '700', marginBottom: '20px', borderBottom: '1px solid #e2e8f0', paddingBottom: '12px' }}>
                Số liệu vận hành trường
              </div>
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: '16px' }}>
                <div style={{ border: '1px solid #e2e8f0', padding: '16px', borderRadius: '12px', textAlign: 'center' }}>
                  <div style={{ fontSize: '28px', fontWeight: '800', color: '#10b981' }}>{stats.totalStudents}</div>
                  <div style={{ fontSize: '12px', color: '#64748b', fontWeight: '600' }}>SINH VIÊN</div>
                </div>
                <div style={{ border: '1px solid #e2e8f0', padding: '16px', borderRadius: '12px', textAlign: 'center' }}>
                  <div style={{ fontSize: '28px', fontWeight: '800', color: '#3b82f6' }}>{stats.totalTeachers}</div>
                  <div style={{ fontSize: '12px', color: '#64748b', fontWeight: '600' }}>GIẢNG VIÊN ACTIVE</div>
                </div>
                <div style={{ border: '1px solid #e2e8f0', padding: '16px', borderRadius: '12px', textAlign: 'center' }}>
                  <div style={{ fontSize: '28px', fontWeight: '800', color: '#f59e0b' }}>{stats.totalClasses}</div>
                  <div style={{ fontSize: '12px', color: '#64748b', fontWeight: '600' }}>LỚP HỌC PHẦN</div>
                </div>
              </div>
            </div>
          )}

          {activeTab === 'security' && (
            <ChangePasswordPanel portal="admin" title="Đổi mật khẩu Quản trị trường" />
          )}
        </div>
      </div>
    </div>
  );
}
