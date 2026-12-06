import React, { useState, useEffect } from 'react';
import { Settings as SettingsIcon, School, Lock, Save, Building2 } from 'lucide-react';
import { getDashboardStats, getSchoolSettings, updateSchoolSettings } from '../../schoolAdminApi';
import ChangePasswordPanel from '../../../components/ChangePasswordPanel';

export default function Settings() {
  const [stats, setStats] = useState({
    totalStudents: 0,
    totalTeachers: 0,
    totalClasses: 0,
    totalCourses: 0,
    totalRooms: 0,
  });

  const [schoolForm, setSchoolForm] = useState({
    code: '',
    name: '',
    domain: '',
    address: '',
    phone: '',
    email: '',
  });
  const [saving, setSaving] = useState(false);
  const [toast, setToast] = useState(null);
  const [activeTab, setActiveTab] = useState('general');

  const showToast = (msg, type = 'success') => {
    setToast({ msg, type });
    setTimeout(() => setToast(null), 3500);
  };

  useEffect(() => {
    getDashboardStats()
      .then((data) => setStats(data))
      .catch(() => {});
    getSchoolSettings()
      .then((s) => {
        if (s) {
          setSchoolForm({
            code: s.code || '',
            name: s.name || '',
            domain: s.domain || '',
            address: s.address || '',
            phone: s.phone || '',
            email: s.email || '',
          });
        }
      })
      .catch(() => {});
  }, []);

  const handleSaveSchool = async (e) => {
    e.preventDefault();
    if (!schoolForm.name.trim()) {
      showToast('Tên trường không được để trống!', 'error');
      return;
    }
    setSaving(true);
    try {
      const updated = await updateSchoolSettings({
        name: schoolForm.name.trim(),
        domain: schoolForm.domain.trim() || null,
        address: schoolForm.address.trim() || null,
        phone: schoolForm.phone.trim() || null,
        email: schoolForm.email.trim() || null,
      });
      if (updated?.name) {
        localStorage.setItem('schoolName', updated.name);
      }
      showToast('Đã lưu thông tin cấu hình trường!');
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể lưu cấu hình trường!', 'error');
    } finally {
      setSaving(false);
    }
  };

  const schoolName = schoolForm.name || localStorage.getItem('schoolName') || 'Trường đối tác LMS';
  const schoolShort = schoolForm.code || localStorage.getItem('schoolShortName') || 'LMS';

  return (
    <div className="page" style={{ position: 'relative' }}>
      {toast && <div className={`toast ${toast.type === 'success' ? 'toast-ok' : 'toast-err'}`}>{toast.msg}</div>}

      <div
        className="ph"
        style={{
          marginBottom: 24,
          background: 'linear-gradient(135deg, #0f172a, #1e293b)',
          padding: 28,
          borderRadius: 16,
          color: 'white',
        }}
      >
        <div style={{ display: 'flex', alignItems: 'center', gap: 18 }}>
          <div
            style={{
              width: 56,
              height: 56,
              background: 'rgba(255,255,255,0.1)',
              borderRadius: 12,
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
            }}
          >
            <SettingsIcon size={26} />
          </div>
          <div>
            <div style={{ fontSize: 22, fontWeight: 800 }}>Cấu hình &amp; Bảo mật</div>
            <div style={{ fontSize: 13, color: '#94a3b8', marginTop: 4 }}>
              {schoolName} ({schoolShort})
            </div>
          </div>
        </div>
      </div>

      <div style={{ display: 'flex', gap: 24, alignItems: 'flex-start', flexWrap: 'wrap' }}>
        <div style={{ width: 240, flexShrink: 0, display: 'flex', flexDirection: 'column', gap: 8 }}>
          <button
            type="button"
            onClick={() => setActiveTab('general')}
            style={{
              textAlign: 'left',
              padding: '12px 16px',
              borderRadius: 10,
              background: activeTab === 'general' ? '#eff6ff' : 'transparent',
              color: activeTab === 'general' ? '#1d4ed8' : '#64748b',
              fontWeight: activeTab === 'general' ? '700' : '600',
              border: 'none',
              cursor: 'pointer',
              display: 'flex',
              alignItems: 'center',
              gap: 10,
            }}
          >
            <School size={16} /> Tổng quan hệ thống
          </button>
          <button
            type="button"
            onClick={() => setActiveTab('school')}
            style={{
              textAlign: 'left',
              padding: '12px 16px',
              borderRadius: 10,
              background: activeTab === 'school' ? '#eff6ff' : 'transparent',
              color: activeTab === 'school' ? '#1d4ed8' : '#64748b',
              fontWeight: activeTab === 'school' ? '700' : '600',
              border: 'none',
              cursor: 'pointer',
              display: 'flex',
              alignItems: 'center',
              gap: 10,
            }}
          >
            <Building2 size={16} /> Thông tin Trường
          </button>
          <button
            type="button"
            onClick={() => setActiveTab('security')}
            style={{
              textAlign: 'left',
              padding: '12px 16px',
              borderRadius: 10,
              background: activeTab === 'security' ? '#eff6ff' : 'transparent',
              color: activeTab === 'security' ? '#1d4ed8' : '#64748b',
              fontWeight: activeTab === 'security' ? '700' : '600',
              border: 'none',
              cursor: 'pointer',
              display: 'flex',
              alignItems: 'center',
              gap: 10,
            }}
          >
            <Lock size={16} /> Đổi mật khẩu Admin
          </button>
        </div>

        <div style={{ flex: 1, minWidth: 300 }}>
          {activeTab === 'general' && (
            <div className="card" style={{ padding: 24 }}>
              <div style={{ fontSize: 17, fontWeight: 700, marginBottom: 20, borderBottom: '1px solid #e2e8f0', paddingBottom: 12 }}>
                Số liệu vận hành trường
              </div>
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 16 }}>
                <div style={{ border: '1px solid #e2e8f0', padding: 16, borderRadius: 12, textAlign: 'center' }}>
                  <div style={{ fontSize: 28, fontWeight: 800, color: '#10b981' }}>{stats.totalStudents}</div>
                  <div style={{ fontSize: 12, color: '#64748b', fontWeight: 600 }}>SINH VIÊN</div>
                </div>
                <div style={{ border: '1px solid #e2e8f0', padding: 16, borderRadius: 12, textAlign: 'center' }}>
                  <div style={{ fontSize: 28, fontWeight: 800, color: '#3b82f6' }}>{stats.totalTeachers}</div>
                  <div style={{ fontSize: 12, color: '#64748b', fontWeight: 600 }}>GIẢNG VIÊN ACTIVE</div>
                </div>
                <div style={{ border: '1px solid #e2e8f0', padding: 16, borderRadius: 12, textAlign: 'center' }}>
                  <div style={{ fontSize: 28, fontWeight: 800, color: '#f59e0b' }}>{stats.totalClasses}</div>
                  <div style={{ fontSize: 12, color: '#64748b', fontWeight: 600 }}>LỚP HỌC PHẦN</div>
                </div>
              </div>
            </div>
          )}

          {activeTab === 'school' && (
            <form className="card" style={{ padding: 24 }} onSubmit={handleSaveSchool}>
              <div style={{ fontSize: 17, fontWeight: 700, marginBottom: 20, borderBottom: '1px solid #e2e8f0', paddingBottom: 12 }}>
                Cập nhật thông tin Trường học
              </div>
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Mã trường</label>
                  <input className="fc" value={schoolForm.code} disabled />
                </div>
                <div className="fg">
                  <label className="fl">Tên trường (*)</label>
                  <input className="fc" value={schoolForm.name} onChange={(e) => setSchoolForm({ ...schoolForm, name: e.target.value })} required />
                </div>
              </div>
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Tên miền / Website</label>
                  <input className="fc" value={schoolForm.domain} onChange={(e) => setSchoolForm({ ...schoolForm, domain: e.target.value })} placeholder="huit.edu.vn" />
                </div>
                <div className="fg">
                  <label className="fl">Email liên hệ</label>
                  <input type="email" className="fc" value={schoolForm.email} onChange={(e) => setSchoolForm({ ...schoolForm, email: e.target.value })} placeholder="contact@huit.edu.vn" />
                </div>
              </div>
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Số điện thoại</label>
                  <input className="fc" value={schoolForm.phone} onChange={(e) => setSchoolForm({ ...schoolForm, phone: e.target.value })} placeholder="028 3816 1673" />
                </div>
                <div className="fg">
                  <label className="fl">Địa chỉ trụ sở</label>
                  <input className="fc" value={schoolForm.address} onChange={(e) => setSchoolForm({ ...schoolForm, address: e.target.value })} placeholder="140 Lê Trọng Tấn, Tân Phú, TP.HCM" />
                </div>
              </div>
              <div style={{ display: 'flex', justifyContent: 'flex-end', marginTop: 12 }}>
                <button type="submit" className="btn btn-blue" disabled={saving}>
                  <Save className="w-4 h-4 inline-block mr-1" /> {saving ? 'Đang lưu...' : 'Lưu thông tin trường'}
                </button>
              </div>
            </form>
          )}

          {activeTab === 'security' && (
            <ChangePasswordPanel portal="admin" title="Đổi mật khẩu Quản trị trường" />
          )}
        </div>
      </div>
    </div>
  );
}
