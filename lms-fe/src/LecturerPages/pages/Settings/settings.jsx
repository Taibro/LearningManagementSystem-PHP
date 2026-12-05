import React, { useState, useEffect } from 'react';
import { CheckCircle2, AlertTriangle, Save } from 'lucide-react';
import { getProfile, updateProfile } from '../../lecturerApi';
import ChangePasswordPanel from '../../../components/ChangePasswordPanel';

const Settings = () => {
  const [profile, setProfile] = useState({ fullName: '', email: '', phone: '', specialization: '', qualification: '' });
  const [loading, setLoading] = useState(true);
  const [savingProfile, setSavingProfile] = useState(false);
  const [toast, setToast] = useState({ show: false, msg: '', type: 'success' });

  const showToast = (msg, type = 'success') => {
    setToast({ show: true, msg, type });
    setTimeout(() => setToast({ show: false, msg: '', type: 'success' }), 3000);
  };

  useEffect(() => {
    getProfile()
      .then((res) => setProfile(res))
      .catch(() => showToast('Lỗi tải thông tin cá nhân', 'error'))
      .finally(() => setLoading(false));
  }, []);

  const handleUpdateProfile = async () => {
    setSavingProfile(true);
    try {
      await updateProfile({
        fullName: profile.fullName,
        phone: profile.phone || null,
        specialization: profile.specialization || null,
        qualification: profile.qualification || null,
      });
      showToast('Cập nhật hồ sơ thành công!');
    } catch (err) {
      showToast(err?.response?.data?.message || 'Có lỗi khi cập nhật hồ sơ', 'error');
    } finally {
      setSavingProfile(false);
    }
  };

  if (loading) {
    return <div className="p-10 text-center text-gray-400">Đang tải cấu hình...</div>;
  }

  return (
    <div className="animate-fadeIn p-4 md:p-6 bg-gray-50/30 min-h-screen font-sans relative">
      {toast.show && (
        <div
          style={{
            position: 'fixed',
            top: 24,
            right: 24,
            zIndex: 10000,
            background: toast.type === 'success' ? '#10b981' : '#ef4444',
            color: 'white',
            padding: '14px 24px',
            borderRadius: 8,
            boxShadow: '0 10px 25px rgba(0,0,0,0.2)',
            fontWeight: 600,
            fontSize: 14,
          }}
        >
          {toast.type === 'success' ? (
            <CheckCircle2 className="w-4 h-4 inline-block mr-2" />
          ) : (
            <AlertTriangle className="w-4 h-4 inline-block mr-2" />
          )}
          {toast.msg}
        </div>
      )}

      <div className="mb-8">
        <h1 className="text-3xl font-extrabold text-gray-800">Cài đặt tài khoản</h1>
        <p className="text-gray-400 text-sm mt-1">Quản lý thông tin liên hệ và bảo mật tài khoản giảng viên</p>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        <div className="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
          <h3 className="font-bold text-gray-800 text-lg mb-6 border-b border-gray-50 pb-3">Thông tin giảng viên</h3>

          <div className="grid grid-cols-1 gap-4">
            <div>
              <label className="block text-[11px] font-black text-gray-400 uppercase mb-1.5">Họ và tên</label>
              <input
                type="text"
                value={profile.fullName || ''}
                onChange={(e) => setProfile({ ...profile, fullName: e.target.value })}
                className="input-field text-sm"
              />
            </div>
            <div>
              <label className="block text-[11px] font-black text-gray-400 uppercase mb-1.5">Email</label>
              <input type="email" value={profile.email || ''} disabled className="input-field text-sm bg-gray-100 cursor-not-allowed" />
            </div>
            <div>
              <label className="block text-[11px] font-black text-gray-400 uppercase mb-1.5">Số điện thoại</label>
              <input
                type="text"
                value={profile.phone || ''}
                onChange={(e) => setProfile({ ...profile, phone: e.target.value })}
                placeholder="Nhập số điện thoại liên hệ"
                className="input-field text-sm"
              />
            </div>
          </div>

          <div className="mt-6 flex justify-end">
            <button onClick={handleUpdateProfile} disabled={savingProfile} className="btn-primary flex items-center gap-2 text-sm">
              <Save className="w-4 h-4" />
              {savingProfile ? 'Đang lưu...' : 'Cập nhật hồ sơ'}
            </button>
          </div>
        </div>

        <ChangePasswordPanel portal="lecturer" title="Đổi mật khẩu giảng viên" />
      </div>
    </div>
  );
};

export default Settings;
