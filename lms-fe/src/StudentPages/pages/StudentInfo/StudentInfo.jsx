import React, { useEffect, useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import { Mail, Phone, MapPin, GraduationCap, UserCheck, Edit3, Camera } from 'lucide-react';
import { getProfile, uploadStudentAvatar } from '../../studentApi';

function ProfileField({ label, value }) {
  return (
    <div
      style={{
        background: '#f8fafc',
        border: '1px solid #e2e8f0',
        borderRadius: '10px',
        padding: '10px 14px',
      }}
    >
      <div style={{ fontSize: '11px', fontWeight: 600, color: '#64748b', textTransform: 'uppercase', letterSpacing: '0.4px', marginBottom: '4px' }}>
        {label}
      </div>
      <div style={{ fontSize: '14px', fontWeight: 600, color: '#0f172a', wordBreak: 'break-word' }}>
        {value || '—'}
      </div>
    </div>
  );
}

export default function StudentInfo() {
  const [profile, setProfile] = useState(null);
  const [loading, setLoading] = useState(true);
  const [uploadingAvatar, setUploadingAvatar] = useState(false);
  const [avatarNotice, setAvatarNotice] = useState(null);
  const [error, setError] = useState(null);
  const fileInputRef = useRef(null);

  useEffect(() => {
    getProfile()
      .then((data) => {
        setProfile(data);
        setLoading(false);
      })
      .catch(() => {
        setError('Không thể tải thông tin sinh viên');
        setLoading(false);
      });
  }, []);

  const handleAvatarChange = async (e) => {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;

    setUploadingAvatar(true);
    setAvatarNotice(null);
    try {
      const nextUrl = await uploadStudentAvatar(file);
      if (nextUrl) {
        setProfile((prev) => ({ ...prev, avatarUrl: nextUrl }));
      } else {
        const refreshed = await getProfile();
        setProfile(refreshed);
      }
      setAvatarNotice({ type: 'success', text: 'Đã cập nhật ảnh đại diện!' });
      setTimeout(() => setAvatarNotice(null), 3000);
    } catch (err) {
      setAvatarNotice({
        type: 'error',
        text: err?.response?.data?.message || err?.message || 'Không thể tải ảnh đại diện.',
      });
    } finally {
      setUploadingAvatar(false);
    }
  };

  if (loading) {
    return (
      <div className="page active">
        <div className="page-title">Đang tải hồ sơ sinh viên...</div>
      </div>
    );
  }
  if (error) {
    return (
      <div className="page active">
        <div className="page-title" style={{ color: 'var(--red)' }}>{error}</div>
      </div>
    );
  }
  if (!profile) return null;

  const initials = profile.fullName
    ? profile.fullName.trim().split(/\s+/).slice(-2).map((w) => w[0]).join('').toUpperCase()
    : 'SV';

  const formatDate = (d) => (d ? new Date(d).toLocaleDateString('vi-VN') : '—');
  const genderLabel =
    profile.gender === 'MALE' ? 'Nam' : profile.gender === 'FEMALE' ? 'Nữ' : profile.gender || '—';
  const enrollmentYear =
    profile.enrollmentYear ||
    (profile.enrollmentDate ? String(profile.enrollmentDate).slice(0, 4) : '—');
  const statusLabel =
    profile.enrollmentStatus === 'GRADUATED'
      ? 'Đã tốt nghiệp'
      : profile.enrollmentStatus === 'SUSPENDED'
        ? 'Tạm ngưng'
        : profile.enrollmentStatus === 'DROPPED'
          ? 'Đã thôi học'
          : 'Đang học';

  return (
    <div className="page active">
      <div className="page-title-bar">
        <div>
          <div className="page-title" style={{ margin: 0 }}>Thông tin sinh viên</div>
          <div style={{ fontSize: '13px', color: 'var(--text-light)', marginTop: '2px' }}>
            Hồ sơ học vấn &amp; thông tin liên hệ chính thức tại {profile.schoolName || 'HUIT'}
          </div>
        </div>
        <Link to="/declaration" className="btn btn-blue btn-sm" style={{ textDecoration: 'none', borderRadius: '8px', padding: '8px 14px' }}>
          <Edit3 size={15} /> Cập nhật liên hệ
        </Link>
      </div>

      <div className="stu-profile-layout">
        {/* Left Identity Card */}
        <div className="stu-dash-card" style={{ textAlign: 'center' }}>
          {profile.avatarUrl ? (
            <img
              src={profile.avatarUrl}
              alt={profile.fullName || 'Avatar'}
              style={{
                width: '112px',
                height: '112px',
                borderRadius: '50%',
                objectFit: 'cover',
                margin: '0 auto 12px',
                border: '4px solid #dbeafe',
                boxShadow: '0 6px 16px rgba(26,111,181,0.16)',
              }}
            />
          ) : (
            <div
              style={{
                width: '112px',
                height: '112px',
                borderRadius: '50%',
                background: 'linear-gradient(135deg, #1a6fb5 0%, #60a5fa 100%)',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                color: 'white',
                fontSize: '36px',
                fontWeight: 800,
                margin: '0 auto 12px',
                border: '4px solid #dbeafe',
              }}
            >
              {initials}
            </div>
          )}

          <div style={{ marginBottom: '12px' }}>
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
              className="btn btn-outline btn-sm"
              style={{ borderRadius: '999px', padding: '5px 12px', fontSize: '12px', display: 'inline-flex', alignItems: 'center', gap: '6px' }}
            >
              <Camera size={14} />
              {uploadingAvatar ? 'Đang tải ảnh...' : 'Đổi ảnh đại diện'}
            </button>
            {avatarNotice && (
              <div
                style={{
                  marginTop: '6px',
                  fontSize: '12px',
                  fontWeight: 600,
                  color: avatarNotice.type === 'success' ? '#15803d' : '#dc2626',
                }}
              >
                {avatarNotice.text}
              </div>
            )}
          </div>

          <div style={{ fontSize: '18px', fontWeight: 800, color: '#0f172a', marginBottom: '6px' }}>
            {profile.fullName}
          </div>
          <div style={{ display: 'flex', justifyContent: 'center', gap: '8px', flexWrap: 'wrap', marginBottom: '16px' }}>
            <span
              style={{
                background: '#eff6ff',
                color: 'var(--blue)',
                fontSize: '12px',
                fontWeight: 700,
                padding: '3px 10px',
                borderRadius: '999px',
              }}
            >
              MSSV: {profile.studentCode}
            </span>
            <span
              style={{
                background: '#dcfce7',
                color: '#15803d',
                fontSize: '12px',
                fontWeight: 700,
                padding: '3px 10px',
                borderRadius: '999px',
              }}
            >
              {statusLabel}
            </span>
          </div>

          <div
            style={{
              textAlign: 'left',
              borderTop: '1px solid #e2e8f0',
              paddingTop: '14px',
              display: 'grid',
              gap: '10px',
              fontSize: '13px',
              color: '#334155',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
              <GraduationCap size={16} color="#1a6fb5" />
              <span>Lớp: <strong>{profile.className || '—'}</strong></span>
            </div>
            <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
              <Mail size={16} color="#1a6fb5" />
              <span style={{ wordBreak: 'break-all' }}>{profile.email || '—'}</span>
            </div>
            <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
              <Phone size={16} color="#1a6fb5" />
              <span>{profile.phone || 'Chưa cập nhật'}</span>
            </div>
            <div style={{ display: 'flex', alignItems: 'flex-start', gap: '8px' }}>
              <MapPin size={16} color="#1a6fb5" style={{ flexShrink: 0, marginTop: '2px' }} />
              <span>{profile.address || 'Chưa cập nhật địa chỉ'}</span>
            </div>
          </div>
        </div>

        {/* Right Detailed Sections */}
        <div style={{ display: 'flex', flexDirection: 'column', gap: '18px' }}>
          <div className="stu-dash-card">
            <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '14px' }}>
              <GraduationCap size={18} color="#1a6fb5" />
              <h3 style={{ fontSize: '15.5px', fontWeight: 700, color: '#0f172a', margin: 0 }}>
                Thông tin học vấn
              </h3>
            </div>
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))', gap: '12px' }}>
              <ProfileField label="Lớp học" value={profile.className} />
              <ProfileField label="Khóa học" value={enrollmentYear} />
              <ProfileField label="Khoa" value={profile.departmentName} />
              <ProfileField label="Ngành đào tạo" value={profile.major || profile.departmentName} />
              <ProfileField label="Bậc đào tạo" value={profile.degreeLevel || 'Đại học'} />
              <ProfileField label="Loại hình đào tạo" value={profile.trainingType || 'Chính quy'} />
            </div>
          </div>

          <div className="stu-dash-card">
            <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '14px' }}>
              <UserCheck size={18} color="#1a6fb5" />
              <h3 style={{ fontSize: '15.5px', fontWeight: 700, color: '#0f172a', margin: 0 }}>
                Thông tin cá nhân
              </h3>
            </div>
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))', gap: '12px' }}>
              <ProfileField label="Ngày sinh" value={formatDate(profile.dateOfBirth)} />
              <ProfileField label="Giới tính" value={genderLabel} />
              <ProfileField label="Nơi sinh" value={profile.placeOfBirth} />
              <ProfileField label="Số CCCD" value={profile.citizenIdNumber} />
              <ProfileField label="Email liên hệ" value={profile.email} />
              <ProfileField label="Số điện thoại" value={profile.phone} />
            </div>
            <div style={{ marginTop: '12px' }}>
              <ProfileField label="Địa chỉ thường trú / liên hệ" value={profile.address} />
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
