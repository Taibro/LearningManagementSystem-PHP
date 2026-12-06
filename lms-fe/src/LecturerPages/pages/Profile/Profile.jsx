import React, { useState, useEffect, useRef } from 'react';
import { Camera, Save } from 'lucide-react';
import { getProfile, updateProfile } from '../../lecturerApi';
import { uploadFileToR2 } from '../../../utils/r2Upload';

const Profile = () => {
  const [profile, setProfile] = useState(null);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [uploadingAvatar, setUploadingAvatar] = useState(false);
  const [message, setMessage] = useState({ text: '', type: '' });
  const fileInputRef = useRef(null);

  useEffect(() => {
    getProfile()
      .then((res) => setProfile(res))
      .catch(() => setMessage({ text: 'Lỗi khi tải thông tin hồ sơ từ máy chủ!', type: 'error' }))
      .finally(() => setLoading(false));
  }, []);

  const handleInputChange = (e) => {
    const { name, value } = e.target;
    setProfile((prev) => ({ ...prev, [name]: value }));
  };

  const handleAvatarChange = async (e) => {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;

    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    if (!allowedTypes.includes(file.type)) {
      setMessage({ text: 'Chỉ hỗ trợ ảnh định dạng JPG, PNG hoặc WEBP.', type: 'error' });
      return;
    }
    if (file.size > 5 * 1024 * 1024) {
      setMessage({ text: 'Dung lượng ảnh tối đa 5 MB.', type: 'error' });
      return;
    }

    setUploadingAvatar(true);
    setMessage({ text: '', type: '' });
    try {
      const uploaded = await uploadFileToR2(file, { portal: 'lecturer', category: 'AVATAR' });
      const updated = await updateProfile({ avatarUploadId: uploaded.id });
      setProfile((prev) => ({ ...prev, ...updated }));
      setMessage({ text: 'Cập nhật ảnh đại diện thành công!', type: 'success' });
      setTimeout(() => setMessage({ text: '', type: '' }), 3000);
    } catch (err) {
      setMessage({
        text: err?.response?.data?.message || err?.message || 'Không thể tải ảnh đại diện.',
        type: 'error',
      });
    } finally {
      setUploadingAvatar(false);
    }
  };

  const handleUpdate = async () => {
    if (!profile) return;
    setSaving(true);
    setMessage({ text: '', type: '' });
    try {
      const updated = await updateProfile({
        fullName: profile.fullName,
        phone: profile.phone || null,
        specialization: profile.specialization || null,
        qualification: profile.qualification || null,
      });
      setProfile((prev) => ({ ...prev, ...updated }));
      if (updated?.fullName) {
        localStorage.setItem('lecturerName', updated.fullName);
      }
      setMessage({ text: updated?.message || 'Cập nhật hồ sơ thành công!', type: 'success' });
      setTimeout(() => setMessage({ text: '', type: '' }), 3000);
    } catch (err) {
      setMessage({ text: err?.response?.data?.message || 'Lỗi cập nhật. Vui lòng thử lại!', type: 'error' });
    } finally {
      setSaving(false);
    }
  };

  if (loading) {
    return <div className="p-10 text-center text-gray-500">Đang tải hồ sơ từ máy chủ...</div>;
  }

  if (!profile) return null;

  return (
    <div className="animate-fadeIn">
      <div className="mb-6 flex justify-between items-center flex-wrap gap-2">
        <div>
          <h1 className="text-2xl font-bold text-gray-800">Hồ sơ giảng viên</h1>
          <p className="text-gray-400 text-sm mt-1">Mã giảng viên: {profile.teacherCode}</p>
        </div>
        {message.text && (
          <div
            className={`px-4 py-2 rounded-lg text-sm font-medium ${
              message.type === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'
            }`}
          >
            {message.text}
          </div>
        )}
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div className="card p-6 flex flex-col items-center">
          {profile.avatarUrl ? (
            <img
              src={profile.avatarUrl}
              alt={profile.fullName || 'Avatar'}
              className="w-24 h-24 rounded-full object-cover mb-3 shadow-lg border-4 border-blue-100"
            />
          ) : (
            <div className="w-24 h-24 rounded-full bg-gradient-to-br from-[#42a5f5] to-[#1565c0] flex items-center justify-center text-white text-3xl font-bold mb-3 shadow-lg">
              {profile.fullName ? profile.fullName.charAt(0).toUpperCase() : 'GV'}
            </div>
          )}

          <input
            ref={fileInputRef}
            type="file"
            accept="image/jpeg,image/png,image/webp"
            hidden
            onChange={handleAvatarChange}
          />
          <button
            type="button"
            onClick={() => fileInputRef.current?.click()}
            disabled={uploadingAvatar}
            className="mb-3 px-3 py-1.5 rounded-full border border-gray-200 bg-gray-50 hover:bg-gray-100 text-xs font-semibold text-gray-700 inline-flex items-center gap-1.5"
          >
            <Camera className="w-3.5 h-3.5" />
            {uploadingAvatar ? 'Đang tải ảnh...' : 'Đổi ảnh đại diện'}
          </button>
          <h3 className="font-bold text-gray-800 text-lg text-center">{profile.fullName}</h3>
          <p className="text-gray-400 text-sm mt-1">{profile.qualification || 'Giảng viên'}</p>
          <p className="text-[#1565c0] text-sm font-medium mt-1 text-center">
            {profile.department?.name || 'Chưa cập nhật khoa/bộ môn'}
          </p>

          <div className="mt-6 w-full pt-6 border-t border-gray-100 text-sm text-gray-500 space-y-2">
            <div className="flex justify-between">
              <span>Mã GV:</span> <span className="font-medium text-gray-700">{profile.teacherCode}</span>
            </div>
            <div className="flex justify-between">
              <span>Ngày vào làm:</span> <span className="font-medium text-gray-700">{profile.hireDate || '—'}</span>
            </div>
            <div className="flex justify-between">
              <span>Trạng thái:</span> <span className="font-medium text-green-600">{profile.status || 'ACTIVE'}</span>
            </div>
          </div>
        </div>

        <div className="card p-6 lg:col-span-2">
          <h3 className="font-semibold text-gray-700 mb-5 border-b pb-3">Thông tin chi tiết</h3>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label className="block text-xs font-semibold text-gray-500 mb-1">Họ và tên</label>
              <input name="fullName" value={profile.fullName || ''} onChange={handleInputChange} className="input-field text-sm" />
            </div>
            <div>
              <label className="block text-xs font-semibold text-gray-500 mb-1">Email</label>
              <input value={profile.email || ''} disabled className="input-field text-sm bg-gray-100 cursor-not-allowed" />
            </div>
            <div>
              <label className="block text-xs font-semibold text-gray-500 mb-1">Số điện thoại</label>
              <input name="phone" value={profile.phone || ''} onChange={handleInputChange} className="input-field text-sm" />
            </div>
            <div>
              <label className="block text-xs font-semibold text-gray-500 mb-1">Học hàm / Học vị</label>
              <input
                name="qualification"
                value={profile.qualification || ''}
                onChange={handleInputChange}
                placeholder="Thạc sĩ, Tiến sĩ..."
                className="input-field text-sm"
              />
            </div>
            <div className="md:col-span-2">
              <label className="block text-xs font-semibold text-gray-500 mb-1">Chuyên ngành giảng dạy</label>
              <input
                name="specialization"
                value={profile.specialization || ''}
                onChange={handleInputChange}
                className="input-field text-sm"
              />
            </div>
          </div>

          <div className="mt-8 flex justify-end">
            <button onClick={handleUpdate} disabled={saving} className="btn-primary text-sm min-w-[160px] flex items-center justify-center gap-2">
              <Save className="w-4 h-4" />
              {saving ? 'Đang lưu...' : 'Cập nhật thông tin'}
            </button>
          </div>
        </div>
      </div>
    </div>
  );
};

export default Profile;
