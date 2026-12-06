import React, { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import SearchableSelect from '../../../components/SearchableSelect';
import './LecturerLogin.css';
import {
  Lock,
  User,
  AlertCircle,
  ArrowRight,
  Loader2,
  School,
  Mail,
  BookOpen,
  Eye,
  EyeOff,
  Check,
} from 'lucide-react';
import {
  fetchActiveSchools,
  hasAuthenticatedUserPayload,
  loginViaApi,
  registerViaApi,
  savePortalSession,
} from '../../../config/apiConfig';

const LecturerLogin = ({ initialSchool }) => {
  const [mode, setMode] = useState('login'); // 'login' | 'register'
  const [loginCode, setLoginCode] = useState('');
  const [password, setPassword] = useState('');
  const [school, setSchool] = useState(initialSchool || '');
  const [showPass, setShowPass] = useState(false);
  const [rememberMe, setRememberMe] = useState(false);

  // Register state
  const [regFullName, setRegFullName] = useState('');
  const [regTeacherCode, setRegTeacherCode] = useState('');
  const [regEmail, setRegEmail] = useState('');
  const [regSpecialization, setRegSpecialization] = useState('');
  const [regPassword, setRegPassword] = useState('');

  const [error, setError] = useState('');
  const [successMsg, setSuccessMsg] = useState('');
  const [isLoading, setIsLoading] = useState(false);
  const [shake, setShake] = useState(false);
  const [showSuccess, setShowSuccess] = useState(false);
  const [progressWidth, setProgressWidth] = useState('0%');
  const [schoolOptions, setSchoolOptions] = useState([]);
  const navigate = useNavigate();

  useEffect(() => {
    fetchActiveSchools().then((data) => {
      setSchoolOptions(data);
      if (initialSchool) {
        const matched = data.find(
          (s) => String(s.value).toLowerCase() === String(initialSchool).toLowerCase()
        );
        if (matched) setSchool(matched.value);
      }
    });
  }, [initialSchool]);

  const triggerShake = () => {
    setShake(true);
    setTimeout(() => setShake(false), 350);
  };

  const saveSessionAndRedirect = (data) => {
    const selectedSchool = schoolOptions.find(
      (s) => String(s.value).toLowerCase() === String(school).toLowerCase()
    );
    savePortalSession('lecturer', data, selectedSchool);

    setShowSuccess(true);
    setTimeout(() => setProgressWidth('100%'), 50);
    setTimeout(() => navigate('/weekly-schedule'), 1000);
  };

  const handleLogin = async (e) => {
    e.preventDefault();
    setError('');
    setSuccessMsg('');

    if (!school) {
      setError('Vui lòng chọn trường học!');
      triggerShake();
      return;
    }

    setIsLoading(true);
    try {
      const data = await loginViaApi({
        loginCode: loginCode.trim(),
        password,
        userType: 'LECTURER',
        school,
      });

      if (hasAuthenticatedUserPayload(data)) {
        saveSessionAndRedirect(data);
      } else {
        setError('Mã giảng viên hoặc mật khẩu không chính xác!');
        triggerShake();
        setIsLoading(false);
      }
    } catch (err) {
      setError(err.message || 'Lỗi kết nối máy chủ. Vui lòng thử lại sau!');
      triggerShake();
      setIsLoading(false);
    }
  };

  const handleRegister = async (e) => {
    e.preventDefault();
    setError('');
    setSuccessMsg('');

    if (!school) {
      setError('Vui lòng chọn trường học!');
      triggerShake();
      return;
    }

    setIsLoading(true);
    try {
      const teacherCode = regTeacherCode.trim();
      const data = await registerViaApi({
        userType: 'LECTURER',
        school,
        fullName: regFullName.trim(),
        userCode: teacherCode,
        loginCode: teacherCode,
        teacherCode,
        email: regEmail.trim(),
        specialization: regSpecialization.trim() || undefined,
        password: regPassword,
      });

      if (hasAuthenticatedUserPayload(data)) {
        saveSessionAndRedirect(data);
      } else {
        setSuccessMsg('Đăng ký tài khoản Giảng viên thành công! Vui lòng đăng nhập.');
        setLoginCode(teacherCode);
        setPassword(regPassword);
        setMode('login');
        setIsLoading(false);
      }
    } catch (err) {
      setError(err.message || 'Không thể đăng ký tài khoản Giảng viên.');
      triggerShake();
      setIsLoading(false);
    }
  };

  return (
    <div className="lecturer-login-body">
      <div className="ll-layout">
        {/* ══════════ LEFT – OCEAN SAPPHIRE BLUE ══════════ */}
        <div className="ll-left">
          <div className="ll-blob ll-blob-1" />
          <div className="ll-blob ll-blob-2" />
          <div className="ll-blob ll-blob-3" />

          <div className="logo-wrap ll-fl">
            <div className="logo-icon">E</div>
            <div>
              <div className="logo-text">EduSpace</div>
              <div className="logo-sub">Lecturer Portal</div>
            </div>
          </div>

          <div style={{ position: 'relative', zIndex: 1 }}>
            <div className="badge-lecturer ll-fl d1" style={{ marginBottom: '24px' }}>
              <span className="badge-dot" />
              CỔNG GIẢNG VIÊN
            </div>
            <h1 className="headline ll-fl d2">
              Giảng dạy.<br />
              <span className="accent">Kết nối</span><br />
              hiệu quả.
            </h1>
            <div style={{ width: '40px', height: '3px', background: 'rgba(96,165,250,.55)', borderRadius: '2px', margin: '22px 0' }} className="ll-fl d3" />
            <p className="desc ll-fl d3">
              Quản lý lịch giảng dạy, điểm danh QR thông minh, nhập điểm sinh viên, tài liệu lớp học và nhóm trao đổi trực tuyến.
            </p>

            <div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px', marginTop: '28px' }} className="ll-fl d4">
              <div className="feature-chip">
                <Check size={14} strokeWidth={2.5} /> Lịch giảng dạy tuần
              </div>
              <div className="feature-chip">
                <Check size={14} strokeWidth={2.5} /> Điểm danh QR Code
              </div>
              <div className="feature-chip">
                <Check size={14} strokeWidth={2.5} /> Nhập &amp; Khóa sổ điểm
              </div>
              <div className="feature-chip">
                <Check size={14} strokeWidth={2.5} /> Tài liệu &amp; Class Chat
              </div>
              <div className="feature-chip">
                <Check size={14} strokeWidth={2.5} /> Khai báo giờ giảng
              </div>
            </div>
          </div>

          <div style={{ display: 'flex', gap: '16px', position: 'relative', zIndex: 1 }} className="ll-fl d5">
            <div className="stat-box"><div className="stat-num">1,240+</div><div className="stat-lbl">Giảng viên</div></div>
            <div className="stat-box"><div className="stat-num">38</div><div className="stat-lbl">Khoa / Trường</div></div>
            <div className="stat-box"><div className="stat-num">SSO</div><div className="stat-lbl">E-Office</div></div>
          </div>
        </div>

        {/* ══════════ RIGHT – LECTURER FORM ══════════ */}
        <div className="ll-right">
          <div className={`success-wrap ${showSuccess ? 'show' : ''}`}>
            <div className="sl-loader-crest" aria-hidden="true">
              <div className="sl-loader-ring" />
              <div className="sl-loader-core">
                <Check size={24} strokeWidth={2.5} />
              </div>
            </div>
            <div className="sl-loader-pill">Xác thực E-Office thành công</div>
            <div className="success-title">Chào mừng Giảng viên!</div>
            <div className="success-sub">Đang chuyển đến không gian giảng dạy...</div>
            <div className="progress-bar"><div className="progress-fill" style={{ width: progressWidth, transition: 'width 1s ease' }} /></div>
          </div>

          <div className={`form-section ${shake ? 'shake' : ''}`}>
            <div className="ll-fu d1">
              <h2 className="form-title">
                {mode === 'login' ? <>Đăng nhập<br />Giảng viên</> : <>Đăng ký<br />Giảng viên</>}
              </h2>
              <p className="form-sub">
                {mode === 'login'
                  ? 'Nhập thông tin tài khoản E-Office được cấp bởi nhà trường'
                  : 'Khởi tạo tài khoản Giảng viên đồng bộ Keycloak SSO'}
              </p>
            </div>
            <div className="hr-line ll-fu d2" />

            <div className="ll-fu d2" style={{ position: 'relative', zIndex: 20, marginBottom: '16px' }}>
              <label className="lbl">Trường / Trung tâm</label>
              <SearchableSelect
                options={schoolOptions}
                value={school}
                onChange={setSchool}
                icon={<School className="w-5 h-5" style={{ color: '#94A3B8' }} />}
                triggerStyle={{ background: '#fff', border: '1.5px solid #E2E8F0', height: '48px', borderRadius: '10px' }}
              />
            </div>

            {mode === 'login' ? (
              <form onSubmit={handleLogin}>
                <div className="ll-fu d2">
                  <label className="lbl">Mã giảng viên / Email</label>
                  <div className="field">
                    <User className="field-ico" />
                    <input
                      type="text"
                      required
                      value={loginCode}
                      onChange={(e) => setLoginCode(e.target.value)}
                      className="inp"
                      placeholder="Nhập mã giảng viên (VD: gv001) hoặc Email"
                      autoComplete="username"
                    />
                  </div>
                </div>

                <div className="ll-fu d3">
                  <label className="lbl">Mật khẩu</label>
                  <div className="field">
                    <Lock className="field-ico" />
                    <input
                      type={showPass ? 'text' : 'password'}
                      required
                      value={password}
                      onChange={(e) => setPassword(e.target.value)}
                      className="inp inp-pass"
                      placeholder="••••••••••••"
                      autoComplete="current-password"
                    />
                    <button type="button" className="eye-btn" onClick={() => setShowPass(!showPass)}>
                      {showPass ? <EyeOff size={17} /> : <Eye size={17} />}
                    </button>
                  </div>
                </div>

                <div className="row-mid ll-fu d4">
                  <label className="check-row">
                    <input
                      type="checkbox"
                      className="custom-cb"
                      checked={rememberMe}
                      onChange={(e) => setRememberMe(e.target.checked)}
                    />
                    <span className="cb-lbl">Ghi nhớ đăng nhập</span>
                  </label>
                  <a href="#forgot" onClick={(e) => e.preventDefault()} className="forgot">
                    Quên mật khẩu?
                  </a>
                </div>

                {error && (
                  <div className="err-general ll-fu d3">
                    <AlertCircle size={16} />
                    <span>{error}</span>
                  </div>
                )}

                {successMsg && (
                  <div style={{ padding: '10px 14px', borderRadius: '10px', background: '#dcfce7', color: '#166534', fontSize: '13px', marginBottom: '14px' }}>
                    {successMsg}
                  </div>
                )}

                <button type="submit" disabled={isLoading} className="btn-login ll-fu d4">
                  {isLoading ? (
                    <div className="sl-spinner-container">
                      <Loader2 className="sl-spin-icon" size={18} />
                      <span style={{ fontSize: '13.5px' }}>Đang đăng nhập...</span>
                    </div>
                  ) : (
                    <>
                      <span>Đăng nhập ngay</span>
                      <ArrowRight size={17} />
                    </>
                  )}
                </button>

                <p className="form-footer ll-fu d5">
                  Chưa có tài khoản Giảng viên?{' '}
                  <button type="button" onClick={() => { setError(''); setMode('register'); }}>
                    Đăng ký ngay →
                  </button>
                </p>
              </form>
            ) : (
              <form onSubmit={handleRegister}>
                <div className="field" style={{ marginBottom: '12px' }}>
                  <User className="field-ico" />
                  <input
                    type="text"
                    required
                    value={regFullName}
                    onChange={(e) => setRegFullName(e.target.value)}
                    className="inp"
                    placeholder="Họ và tên Giảng viên (VD: Nguyễn Văn A)"
                  />
                </div>
                <div className="field" style={{ marginBottom: '12px' }}>
                  <BookOpen className="field-ico" />
                  <input
                    type="text"
                    required
                    value={regTeacherCode}
                    onChange={(e) => setRegTeacherCode(e.target.value)}
                    className="inp"
                    placeholder="Mã giảng viên (VD: GV002)"
                  />
                </div>
                <div className="field" style={{ marginBottom: '12px' }}>
                  <Mail className="field-ico" />
                  <input
                    type="email"
                    required
                    value={regEmail}
                    onChange={(e) => setRegEmail(e.target.value)}
                    className="inp"
                    placeholder="Email công vụ (giangvien@huit.edu.vn)"
                  />
                </div>
                <div className="field" style={{ marginBottom: '12px' }}>
                  <School className="field-ico" />
                  <input
                    type="text"
                    value={regSpecialization}
                    onChange={(e) => setRegSpecialization(e.target.value)}
                    className="inp"
                    placeholder="Chuyên ngành (Tùy chọn)"
                  />
                </div>
                <div className="field" style={{ marginBottom: '14px' }}>
                  <Lock className="field-ico" />
                  <input
                    type="password"
                    required
                    value={regPassword}
                    onChange={(e) => setRegPassword(e.target.value)}
                    className="inp"
                    placeholder="Mật khẩu (tối thiểu 6 ký tự)"
                  />
                </div>

                {error && (
                  <div className="err-general">
                    <AlertCircle size={16} />
                    <span>{error}</span>
                  </div>
                )}

                <button type="submit" disabled={isLoading} className="btn-login">
                  {isLoading ? (
                    <div className="sl-spinner-container">
                      <Loader2 className="sl-spin-icon" size={18} />
                      <span style={{ fontSize: '13.5px' }}>Đang tạo tài khoản...</span>
                    </div>
                  ) : (
                    <>
                      <span>Đăng ký tài khoản</span>
                      <ArrowRight size={17} />
                    </>
                  )}
                </button>

                <p className="form-footer">
                  Đã có tài khoản?{' '}
                  <button type="button" onClick={() => { setError(''); setMode('login'); }}>
                    ← Quay lại Đăng nhập
                  </button>
                </p>
              </form>
            )}

            <p className="form-footer ll-fu d6" style={{ marginTop: '10px' }}>
              Sinh viên? <a href={`/${school || 'HUIT'}/student/login`}>Đăng nhập tại đây →</a>
            </p>
          </div>
        </div>
      </div>
    </div>
  );
};

export default LecturerLogin;
