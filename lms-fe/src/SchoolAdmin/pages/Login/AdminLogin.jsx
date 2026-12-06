import React, { useState, useEffect, useRef } from 'react';
import { useNavigate } from 'react-router-dom';
import SearchableSelect from '../../../components/SearchableSelect';
import './AdminLogin.css';
import {
  Check,
  CheckCircle2,
  XCircle,
  School,
  AlertTriangle,
  Info,
  Mail,
  Lock,
  EyeOff,
  Eye,
  Upload,
  Zap,
  Loader2,
  User,
} from 'lucide-react';
import {
  fetchActiveSchools,
  hasAuthenticatedUserPayload,
  loginViaApi,
  registerViaApi,
  setup2faViaApi,
  verifySetup2faViaApi,
  verifyLogin2faViaApi,
  savePortalSession,
} from '../../../config/apiConfig';

export default function AdminLogin({ initialSchool }) {
  const navigate = useNavigate();

  // Screen States
  const [activeScreen, setActiveScreen] = useState('school'); // 'school' | 'saas'
  const [schoolView, setSchoolView] = useState('main'); // 'main' | 'register' | 'forgot' | 'otp' | 'setup'
  const [saasView, setSaasView] = useState('main'); // 'main' | 'otp'

  const [tempToken, setTempToken] = useState('');
  const [pendingAdminAuth, setPendingAdminAuth] = useState(null);
  const [pendingSaasAuth, setPendingSaasAuth] = useState(null);
  const [qrCodeUrl, setQrCodeUrl] = useState('');

  // Input States
  const [sEmail, setSEmail] = useState('');
  const [sPass, setSPass] = useState('');
  const [school, setSchool] = useState(initialSchool || '');
  const [sShowPass, setSShowPass] = useState(false);
  const [sLoading, setSLoading] = useState(false);
  const [sError, setSError] = useState('');
  const [shake, setShake] = useState(false);
  const [rememberMe, setRememberMe] = useState(true);
  const [showSuccess, setShowSuccess] = useState(false);
  const [progressWidth, setProgressWidth] = useState('0%');

  // Register School Admin State
  const [regName, setRegName] = useState('');
  const [regCode, setRegCode] = useState('');
  const [regEmail, setRegEmail] = useState('');
  const [regPass, setRegPass] = useState('');

  // SaaS Super Admin State
  const [saEmail, setSaEmail] = useState('');
  const [saPass, setSaPass] = useState('');
  const [saShowPass, setSaShowPass] = useState(false);
  const [saLoading, setSaLoading] = useState(false);
  const [saError, setSaError] = useState('');

  // Toast State
  const [toasts, setToasts] = useState([]);
  const toastIdRef = useRef(0);
  const [schoolOptions, setSchoolOptions] = useState([]);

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

  const addToast = (msg, type = 'blue') => {
    const id = ++toastIdRef.current;
    setToasts((prev) => [...prev, { id, msg, type }]);
    setTimeout(() => setToasts((prev) => prev.filter((t) => t.id !== id)), 4000);
  };

  const getSelectedSchool = () =>
    schoolOptions.find(
      (s) => String(s.value).toLowerCase() === String(school).toLowerCase()
    );

  const triggerSuccessRedirect = (callback) => {
    setShowSuccess(true);
    setTimeout(() => setProgressWidth('100%'), 50);
    setTimeout(callback, 1000);
  };

  const handleSchoolLogin = async () => {
    setSError('');
    if (!school) return setSError('Vui lòng chọn trường học.');
    if (!sEmail.trim()) return setSError('Vui lòng nhập email hoặc mã quản trị.');
    if (!sPass) return setSError('Vui lòng nhập mật khẩu.');

    setSLoading(true);
    try {
      const data = await loginViaApi({
        loginCode: sEmail.trim(),
        password: sPass,
        userType: 'SCHOOL_ADMIN',
        school,
      });

      if (!hasAuthenticatedUserPayload(data)) {
        throw new Error('Phản hồi đăng nhập không hợp lệ.');
      }
      const token = data?.accessToken || data?.token || '';

      if (data.requireSetup) {
        setPendingAdminAuth(data);
        setTempToken(token);
        fetchQrCode(data.email || sEmail.trim(), token);
        setSchoolView('setup');
        addToast('Vui lòng thiết lập Xác thực 2 bước', 'blue');
      } else if (data.require2fa) {
        setPendingAdminAuth(data);
        setTempToken(token);
        setSchoolView('otp');
        addToast('Mã OTP đã gửi đến thiết bị xác thực', 'blue');
      } else {
        savePortalSession('admin', data, getSelectedSchool());
        triggerSuccessRedirect(() => navigate('/dashboard'));
      }
    } catch (err) {
      setSError(err.message || 'Email hoặc mật khẩu không đúng!');
      setShake(true);
      setTimeout(() => setShake(false), 400);
    } finally {
      setSLoading(false);
    }
  };

  const handleSchoolRegister = async () => {
    setSError('');
    if (!school) return setSError('Vui lòng chọn trường học.');
    if (!regName.trim() || !regCode.trim() || !regEmail.trim() || !regPass) {
      return setSError('Vui lòng điền đầy đủ thông tin đăng ký.');
    }

    setSLoading(true);
    try {
      const code = regCode.trim();
      const data = await registerViaApi({
        userType: 'SCHOOL_ADMIN',
        school,
        fullName: regName.trim(),
        userCode: code,
        loginCode: code,
        email: regEmail.trim(),
        password: regPass,
      });

      if (hasAuthenticatedUserPayload(data)) {
        savePortalSession('admin', data, getSelectedSchool());
        triggerSuccessRedirect(() => navigate('/dashboard'));
      } else {
        addToast('Đăng ký thành công! Vui lòng đăng nhập.', 'green');
        setSEmail(regEmail.trim());
        setSPass(regPass);
        setSchoolView('main');
      }
    } catch (err) {
      setSError(err.message || 'Đăng ký tài khoản thất bại.');
    } finally {
      setSLoading(false);
    }
  };

  const handleSaasLogin = async () => {
    setSaError('');
    if (!saEmail.trim()) return setSaError('Vui lòng nhập email Super Admin.');
    if (!saPass) return setSaError('Vui lòng nhập mật khẩu.');

    setSaLoading(true);
    try {
      const data = await loginViaApi({
        userType: 'SAAS_ADMIN',
        loginCode: saEmail.trim(),
        password: saPass,
      });

      if (!hasAuthenticatedUserPayload(data)) {
        throw new Error('Sai thông tin Super Admin.');
      }
      const token = data?.accessToken || data?.token || '';

      if (data.require2fa) {
        setPendingSaasAuth(data);
        setTempToken(token);
        setSaasView('otp');
        addToast('Mã OTP đã gửi đến thiết bị xác thực', 'blue');
      } else {
        savePortalSession('saas', data);
        triggerSuccessRedirect(() => { window.location.href = '/saas/dashboard'; });
      }
    } catch (err) {
      setSaError(err.message || 'Sai thông tin Super Admin.');
    } finally {
      setSaLoading(false);
    }
  };

  const fetchQrCode = async (email, accessToken) => {
    try {
      const data = await setup2faViaApi(email, accessToken);
      setQrCodeUrl(data?.qrCodeImageUri || '');
    } catch (error) {
      console.error('Error fetching QR code', error);
    }
  };

  const handleVerifySchoolOtp = async (codeOverride) => {
    const inputs = document.querySelectorAll('.school-bg .otp-input');
    const code = typeof codeOverride === 'string'
      ? codeOverride
      : Array.from(inputs).map((inp) => inp.value).join('');

    if (code.length !== 6) {
      return addToast('Vui lòng nhập đủ 6 số OTP', 'red');
    }

    const emailFor2fa = pendingAdminAuth?.email || sEmail.trim();
    const activeTempToken = pendingAdminAuth?.accessToken || pendingAdminAuth?.token || tempToken;

    try {
      if (schoolView === 'setup') {
        const isValid = await verifySetup2faViaApi(code, activeTempToken);
        if (!isValid) {
          addToast('Mã OTP không đúng, vui lòng thử lại', 'red');
          setShake(true);
          setTimeout(() => setShake(false), 400);
          return;
        }
      }

      const verifiedData = await verifyLogin2faViaApi(
        { email: emailFor2fa, code },
        activeTempToken
      );
      savePortalSession(
        'admin',
        { ...pendingAdminAuth, ...verifiedData },
        getSelectedSchool()
      );
      triggerSuccessRedirect(() => navigate('/dashboard'));
    } catch (err) {
      addToast(err.message || 'Mã OTP không chính xác!', 'red');
      setShake(true);
      setTimeout(() => setShake(false), 400);
    }
  };

  const handleVerifySaasOtp = async (codeOverride) => {
    const inputs = document.querySelectorAll('.saas-screen .otp-input');
    const code = typeof codeOverride === 'string'
      ? codeOverride
      : Array.from(inputs).map((inp) => inp.value).join('');

    if (code.length !== 6) {
      return addToast('Vui lòng nhập đủ 6 số OTP', 'red');
    }

    const emailFor2fa = pendingSaasAuth?.email || saEmail.trim();
    const activeTempToken = pendingSaasAuth?.accessToken || pendingSaasAuth?.token || tempToken;

    try {
      const verifiedData = await verifyLogin2faViaApi(
        { email: emailFor2fa, code },
        activeTempToken
      );
      savePortalSession('saas', { ...pendingSaasAuth, ...verifiedData });
      triggerSuccessRedirect(() => { window.location.href = '/saas/dashboard'; });
    } catch (err) {
      addToast(err.message || 'Mã OTP không chính xác hoặc đã hết hạn!', 'red');
    }
  };

  const handleOtpInput = (e, nextIdx, verifyFunc) => {
    e.target.value = e.target.value.replace(/\D/g, '');
    if (e.target.value && nextIdx < 6) {
      e.target.nextElementSibling?.focus();
    }
    if (nextIdx === 6 && e.target.value) {
      setTimeout(verifyFunc, 300);
    }
  };

  const handleOtpKey = (e, prevIdx) => {
    if (e.key === 'Backspace' && !e.target.value && prevIdx >= 0) {
      e.target.previousElementSibling?.focus();
    }
  };

  return (
    <div className="admin-login-body">
      {/* TOAST WRAPPER */}
      <div className="toast-wrap">
        {toasts.map((t) => {
          const colors = { green: '#16a34a', blue: '#059669', amber: '#d97706', red: '#dc2626' };
          const icons = {
            green: <CheckCircle2 className="w-4 h-4" />,
            blue: <Info className="w-4 h-4" />,
            amber: <AlertTriangle className="w-4 h-4" />,
            red: <XCircle className="w-4 h-4" />,
          };
          return (
            <div key={t.id} className="toast" style={{ borderLeftColor: colors[t.type] || colors.blue }}>
              <span style={{ color: colors[t.type] || colors.blue }}>{icons[t.type]}</span>
              <span style={{ color: '#0f172a', flex: 1 }}>{t.msg}</span>
              <span
                style={{ color: '#94a3b8', cursor: 'pointer', fontSize: '18px' }}
                onClick={() => setToasts((prev) => prev.filter((x) => x.id !== t.id))}
              >
                ×
              </span>
            </div>
          );
        })}
      </div>

      {activeScreen === 'school' ? (
        <div className="al-layout">
          {/* ══════════ LEFT – DEEP EMERALD ══════════ */}
          <div className="al-left">
            <div className="al-blob al-blob-1" />
            <div className="al-blob al-blob-2" />
            <div className="al-blob al-blob-3" />

            <div className="logo-wrap al-fl">
              <div className="logo-icon">E</div>
              <div>
                <div className="logo-text">EduSpace</div>
                <div className="logo-sub">School Admin Portal</div>
              </div>
            </div>

            <div style={{ position: 'relative', zIndex: 1 }}>
              <div className="badge-admin al-fl d1" style={{ marginBottom: '24px' }}>
                <span className="badge-dot" />
                CỔNG QUẢN TRỊ NHÀ TRƯỜNG
              </div>
              <h1 className="headline al-fl d2">
                Điều hành.<br />
                <span className="accent">Quản trị</span><br />
                thông minh.
              </h1>
              <div style={{ width: '40px', height: '3px', background: 'rgba(52,211,153,.55)', borderRadius: '2px', margin: '22px 0' }} className="al-fl d3" />
              <p className="desc al-fl d3">
                Quản lý năm học, học kỳ, lớp học phần, xếp lịch tự động và giám sát toàn bộ hoạt động đào tạo theo thời gian thực.
              </p>

              <div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px', marginTop: '28px' }} className="al-fl d4">
                <div className="feature-chip">
                  <Check size={14} strokeWidth={2.5} /> Năm học &amp; Học kỳ
                </div>
                <div className="feature-chip">
                  <Check size={14} strokeWidth={2.5} /> Xếp lịch tự động
                </div>
                <div className="feature-chip">
                  <Check size={14} strokeWidth={2.5} /> Quản lý Khoa &amp; Bộ môn
                </div>
                <div className="feature-chip">
                  <Check size={14} strokeWidth={2.5} /> Điểm danh &amp; Kết quả
                </div>
                <div className="feature-chip">
                  <Check size={14} strokeWidth={2.5} /> Bảo mật 2FA TOTP
                </div>
              </div>
            </div>

            <div style={{ display: 'flex', gap: '16px', position: 'relative', zIndex: 1 }} className="al-fl d5">
              <div className="stat-box"><div className="stat-num">99.9%</div><div className="stat-lbl">Uptime</div></div>
              <div className="stat-box"><div className="stat-num">38</div><div className="stat-lbl">Cơ sở ĐT</div></div>
              <div className="stat-box"><div className="stat-num">2FA</div><div className="stat-lbl">Bảo mật SSO</div></div>
            </div>
          </div>

          {/* ══════════ RIGHT – SCHOOL ADMIN FORM ══════════ */}
          <div className="al-right school-bg">
            <div className={`success-wrap ${showSuccess ? 'show' : ''}`}>
              <div className="sl-loader-crest" aria-hidden="true">
                <div className="sl-loader-ring" />
                <div className="sl-loader-core">
                  <Check size={24} strokeWidth={2.5} />
                </div>
              </div>
              <div className="sl-loader-pill">Xác thực quản trị thành công</div>
              <div className="success-title">Chào mừng Quản trị viên!</div>
              <div className="success-sub">Đang khởi tạo bảng điều khiển nhà trường...</div>
              <div className="progress-bar"><div className="progress-fill" style={{ width: progressWidth, transition: 'width 1s ease' }} /></div>
            </div>

            <div className={`form-section ${shake ? 'shake' : ''}`}>
              <div className="al-fu d1">
                <h2 className="form-title">
                  {schoolView === 'main' && <>Đăng nhập<br />Quản trị trường</>}
                  {schoolView === 'register' && <>Đăng ký<br />Quản trị trường</>}
                  {schoolView === 'forgot' && <>Khôi phục<br />Mật khẩu</>}
                  {schoolView === 'otp' && <>Xác thực<br />2 bước (OTP)</>}
                  {schoolView === 'setup' && <>Thiết lập<br />Token 2FA</>}
                </h2>
                <p className="form-sub">
                  {schoolView === 'main' && 'Nhập thông tin tài khoản quản trị do nhà trường cấp'}
                  {schoolView === 'register' && 'Khởi tạo tài khoản quản trị đồng bộ Keycloak SSO'}
                  {schoolView === 'forgot' && 'Nhập email đăng ký để gửi yêu cầu đặt lại mật khẩu'}
                  {schoolView === 'otp' && `Nhập mã 6 số từ ứng dụng xác thực cho ${sEmail || 'tài khoản'}`}
                  {schoolView === 'setup' && 'Dùng ứng dụng Authenticator quét mã QR bên dưới'}
                </p>
              </div>
              <div className="hr-line al-fu d2" />

              {schoolView === 'main' && (
                <>
                  <div className="al-fu d2" style={{ position: 'relative', zIndex: 20, marginBottom: '16px' }}>
                    <label className="lbl">Trường / Trung tâm</label>
                    <SearchableSelect
                      options={schoolOptions}
                      value={school}
                      onChange={setSchool}
                      icon={<School className="w-5 h-5" style={{ color: '#94A3B8' }} />}
                      triggerStyle={{ background: '#fff', border: '1.5px solid #E2E8F0', height: '48px', borderRadius: '10px' }}
                    />
                  </div>

                  <div className="al-fu d2">
                    <label className="lbl">Email hoặc Mã quản trị</label>
                    <div className="field">
                      <Mail className="field-ico" />
                      <input
                        type="text"
                        placeholder="admin@huit.edu.vn"
                        className="inp"
                        value={sEmail}
                        onChange={(e) => setSEmail(e.target.value)}
                      />
                    </div>
                  </div>

                  <div className="al-fu d3">
                    <label className="lbl">Mật khẩu</label>
                    <div className="field">
                      <Lock className="field-ico" />
                      <input
                        type={sShowPass ? 'text' : 'password'}
                        placeholder="••••••••••••"
                        className="inp inp-pass"
                        value={sPass}
                        onChange={(e) => setSPass(e.target.value)}
                        onKeyDown={(e) => e.key === 'Enter' && handleSchoolLogin()}
                      />
                      <button type="button" className="eye-btn" onClick={() => setSShowPass(!sShowPass)}>
                        {sShowPass ? <EyeOff size={17} /> : <Eye size={17} />}
                      </button>
                    </div>
                  </div>

                  <div className="row-mid al-fu d4">
                    <label className="check-row">
                      <input
                        type="checkbox"
                        className="custom-cb"
                        checked={rememberMe}
                        onChange={(e) => setRememberMe(e.target.checked)}
                      />
                      <span className="cb-lbl">Ghi nhớ đăng nhập</span>
                    </label>
                    <button type="button" className="forgot" onClick={() => setSchoolView('forgot')}>
                      Quên mật khẩu?
                    </button>
                  </div>

                  {sError && (
                    <div className="err-general al-fu d3">
                      <AlertTriangle size={16} />
                      <span>{sError}</span>
                    </div>
                  )}

                  <button type="button" className="btn-login al-fu d4" disabled={sLoading} onClick={handleSchoolLogin}>
                    {sLoading ? (
                      <div className="sl-spinner-container">
                        <Loader2 className="sl-spin-icon" size={18} />
                        <span style={{ fontSize: '13.5px' }}>Đang đăng nhập...</span>
                      </div>
                    ) : (
                      <span>Đăng nhập hệ thống</span>
                    )}
                  </button>

                  <p className="form-footer al-fu d5">
                    Chưa có tài khoản Quản trị trường?{' '}
                    <button type="button" onClick={() => { setSError(''); setSchoolView('register'); }}>
                      Đăng ký ngay →
                    </button>
                  </p>
                  <p className="form-footer al-fu d6" style={{ marginTop: '8px' }}>
                    Bạn là Super Admin?{' '}
                    <button type="button" style={{ color: '#4F46E5' }} onClick={() => setActiveScreen('saas')}>
                      Truy cập SaaS Console →
                    </button>
                  </p>
                </>
              )}

              {schoolView === 'register' && (
                <>
                  <div style={{ position: 'relative', zIndex: 20, marginBottom: '12px' }}>
                    <label className="lbl">Trường / Trung tâm</label>
                    <SearchableSelect
                      options={schoolOptions}
                      value={school}
                      onChange={setSchool}
                      icon={<School className="w-5 h-5" style={{ color: '#94A3B8' }} />}
                      triggerStyle={{ background: '#fff', border: '1.5px solid #E2E8F0', height: '46px', borderRadius: '10px' }}
                    />
                  </div>
                  <div className="field" style={{ marginBottom: '12px' }}>
                    <User className="field-ico" />
                    <input
                      type="text"
                      placeholder="Họ và tên Quản trị viên"
                      className="inp"
                      value={regName}
                      onChange={(e) => setRegName(e.target.value)}
                    />
                  </div>
                  <div className="field" style={{ marginBottom: '12px' }}>
                    <School className="field-ico" />
                    <input
                      type="text"
                      placeholder="Mã cán bộ / Username (VD: ad_huit_02)"
                      className="inp"
                      value={regCode}
                      onChange={(e) => setRegCode(e.target.value)}
                    />
                  </div>
                  <div className="field" style={{ marginBottom: '12px' }}>
                    <Mail className="field-ico" />
                    <input
                      type="email"
                      placeholder="Email công vụ (admin2@huit.edu.vn)"
                      className="inp"
                      value={regEmail}
                      onChange={(e) => setRegEmail(e.target.value)}
                    />
                  </div>
                  <div className="field" style={{ marginBottom: '14px' }}>
                    <Lock className="field-ico" />
                    <input
                      type="password"
                      placeholder="Mật khẩu (tối thiểu 6 ký tự)"
                      className="inp"
                      value={regPass}
                      onChange={(e) => setRegPass(e.target.value)}
                    />
                  </div>

                  {sError && (
                    <div className="err-general">
                      <AlertTriangle size={16} />
                      <span>{sError}</span>
                    </div>
                  )}

                  <button type="button" className="btn-login" disabled={sLoading} onClick={handleSchoolRegister}>
                    {sLoading ? (
                      <div className="sl-spinner-container">
                        <Loader2 className="sl-spin-icon" size={18} />
                        <span style={{ fontSize: '13.5px' }}>Đang tạo tài khoản...</span>
                      </div>
                    ) : (
                      <span>Đăng ký Quản trị viên</span>
                    )}
                  </button>

                  <p className="form-footer">
                    Đã có tài khoản?{' '}
                    <button type="button" onClick={() => { setSError(''); setSchoolView('main'); }}>
                      ← Quay lại đăng nhập
                    </button>
                  </p>
                </>
              )}

              {schoolView === 'forgot' && (
                <>
                  <div className="field">
                    <Mail className="field-ico" />
                    <input type="email" placeholder="Email tài khoản quản trị của bạn" className="inp" />
                  </div>
                  <button
                    type="button"
                    className="btn-login"
                    onClick={() => { addToast('Đã gửi liên kết khôi phục mật khẩu qua email', 'green'); setSchoolView('main'); }}
                  >
                    <Upload size={17} /> Gửi link khôi phục
                  </button>
                  <p className="form-footer">
                    <button type="button" onClick={() => setSchoolView('main')}>
                      ← Quay lại đăng nhập
                    </button>
                  </p>
                </>
              )}

              {schoolView === 'otp' && (
                <>
                  <div style={{ display: 'flex', justifyContent: 'center', gap: '10px', marginBottom: '20px' }}>
                    {[0, 1, 2, 3, 4, 5].map((idx) => (
                      <input
                        key={idx}
                        className="otp-input"
                        maxLength="1"
                        onInput={(e) => handleOtpInput(e, idx + 1, () => handleVerifySchoolOtp())}
                        onKeyDown={(e) => handleOtpKey(e, idx - 1)}
                      />
                    ))}
                  </div>
                  <button type="button" className="btn-login" onClick={() => handleVerifySchoolOtp()}>
                    <Check size={17} /> Xác nhận OTP
                  </button>
                  <p className="form-footer">
                    <button type="button" onClick={() => setSchoolView('main')}>
                      ← Quay lại
                    </button>
                  </p>
                </>
              )}

              {schoolView === 'setup' && (
                <>
                  {qrCodeUrl ? (
                    <div style={{ display: 'flex', justifyContent: 'center', marginBottom: '18px' }}>
                      <img src={qrCodeUrl} alt="QR Code" style={{ width: '160px', height: '160px', borderRadius: '12px', border: '2px solid #e2e8f0' }} />
                    </div>
                  ) : (
                    <div style={{ display: 'flex', justifyContent: 'center', marginBottom: '18px', height: '160px', alignItems: 'center' }}>
                      <Loader2 className="sl-spin-icon" size={28} color="#059669" />
                    </div>
                  )}
                  <div style={{ display: 'flex', justifyContent: 'center', gap: '10px', marginBottom: '20px' }}>
                    {[0, 1, 2, 3, 4, 5].map((idx) => (
                      <input
                        key={idx}
                        className="otp-input"
                        maxLength="1"
                        onInput={(e) => handleOtpInput(e, idx + 1, () => handleVerifySchoolOtp())}
                        onKeyDown={(e) => handleOtpKey(e, idx - 1)}
                      />
                    ))}
                  </div>
                  <button type="button" className="btn-login" onClick={() => handleVerifySchoolOtp()}>
                    <Check size={17} /> Xác nhận thiết lập 2FA
                  </button>
                  <p className="form-footer">
                    <button type="button" onClick={() => setSchoolView('main')}>
                      ← Hủy
                    </button>
                  </p>
                </>
              )}
            </div>
          </div>
        </div>
      ) : (
        /* ══════════ SCREEN 2: SAAS SUPER ADMIN ══════════ */
        <div className="al-layout saas-screen active">
          <div className="al-left saas-mode">
            <div className="al-blob al-blob-1" style={{ background: 'rgba(99, 102, 241, .16)' }} />
            <div className="al-blob al-blob-2" style={{ background: 'rgba(139, 92, 246, .12)' }} />

            <div className="logo-wrap al-fl">
              <div className="logo-icon saas">S</div>
              <div>
                <div className="logo-text">EduSaaS</div>
                <div className="logo-sub" style={{ color: 'rgba(165, 180, 252, .75)' }}>Super Admin Console</div>
              </div>
            </div>

            <div style={{ position: 'relative', zIndex: 1 }}>
              <div className="badge-admin al-fl d1" style={{ marginBottom: '24px', background: 'rgba(99, 102, 241, .14)', borderColor: 'rgba(129, 140, 248, .3)', color: '#A5B4FC' }}>
                <span className="badge-dot" style={{ background: '#818CF8' }} />
                SUPER ADMIN CONSOLE
              </div>
              <h1 className="headline al-fl d2">
                Quản trị<br />
                <span className="accent" style={{ color: '#A5B4FC' }}>tập trung</span><br />
                mọi tổ chức.
              </h1>
              <div style={{ width: '40px', height: '3px', background: 'rgba(129, 140, 248, .55)', borderRadius: '2px', margin: '22px 0' }} className="al-fl d3" />
              <p className="desc al-fl d3">
                Nền tảng SaaS cho phép quản lý đồng thời nhiều trường học, phân tách tenant dữ liệu và theo dõi vận hành toàn hệ thống.
              </p>
            </div>

            <div style={{ display: 'flex', gap: '16px', position: 'relative', zIndex: 1 }} className="al-fl d5">
              <div className="stat-box"><div className="stat-num">RLS</div><div className="stat-lbl">Tenant Isolation</div></div>
              <div className="stat-box"><div className="stat-num">RS256</div><div className="stat-lbl">Keycloak JWT</div></div>
            </div>
          </div>

          <div className="al-right">
            <div style={{ position: 'relative', zIndex: 2, marginBottom: '12px' }}>
              <button
                type="button"
                onClick={() => setActiveScreen('school')}
                style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', padding: '7px 14px', border: '1px solid #E2E8F0', borderRadius: '8px', background: '#fff', fontSize: '13px', fontWeight: 600, color: '#475569', cursor: 'pointer' }}
              >
                ← Quay lại School Admin Login
              </button>
            </div>

            <div className={`form-section ${shake ? 'shake' : ''}`}>
              <div className="al-fu d1">
                <h2 className="form-title">
                  {saasView === 'main' ? <>Super Admin<br />Console</> : <>Xác thực<br />Super Admin</>}
                </h2>
                <p className="form-sub">
                  {saasView === 'main'
                    ? 'Đăng nhập để quản lý toàn bộ hệ thống multi-tenant'
                    : `Nhập mã OTP 2FA cho ${saEmail}`}
                </p>
              </div>
              <div className="hr-line" style={{ background: 'linear-gradient(90deg, #4F46E5, #818CF8)' }} />

              {saasView === 'main' ? (
                <>
                  <div>
                    <label className="lbl">Super Admin Email / Username</label>
                    <div className="field">
                      <Mail className="field-ico" />
                      <input
                        type="text"
                        placeholder="superadmin@edusaas.io"
                        className="inp"
                        value={saEmail}
                        onChange={(e) => setSaEmail(e.target.value)}
                      />
                    </div>
                  </div>
                  <div>
                    <label className="lbl">Mật khẩu</label>
                    <div className="field">
                      <Lock className="field-ico" />
                      <input
                        type={saShowPass ? 'text' : 'password'}
                        placeholder="••••••••••••"
                        className="inp inp-pass"
                        value={saPass}
                        onChange={(e) => setSaPass(e.target.value)}
                        onKeyDown={(e) => e.key === 'Enter' && handleSaasLogin()}
                      />
                      <button type="button" className="eye-btn" onClick={() => setSaShowPass(!saShowPass)}>
                        {saShowPass ? <EyeOff size={17} /> : <Eye size={17} />}
                      </button>
                    </div>
                  </div>

                  {saError && (
                    <div className="err-general">
                      <AlertTriangle size={16} />
                      <span>{saError}</span>
                    </div>
                  )}

                  <button type="button" className="btn-login saas-btn" disabled={saLoading} onClick={handleSaasLogin}>
                    {saLoading ? (
                      <div className="sl-spinner-container">
                        <Loader2 className="sl-spin-icon" size={18} />
                        <span style={{ fontSize: '13.5px' }}>Đang xác thực...</span>
                      </div>
                    ) : (
                      <>
                        <span>Đăng nhập hệ thống</span>
                        <Zap size={17} />
                      </>
                    )}
                  </button>
                </>
              ) : (
                <>
                  <div style={{ display: 'flex', justifyContent: 'center', gap: '10px', marginBottom: '20px' }}>
                    {[0, 1, 2, 3, 4, 5].map((idx) => (
                      <input
                        key={idx}
                        className="otp-input"
                        maxLength="1"
                        onInput={(e) => handleOtpInput(e, idx + 1, handleVerifySaasOtp)}
                        onKeyDown={(e) => handleOtpKey(e, idx - 1)}
                      />
                    ))}
                  </div>
                  <button type="button" className="btn-login saas-btn" onClick={() => handleVerifySaasOtp()}>
                    <Zap size={17} /> Xác nhận &amp; Vào hệ thống
                  </button>
                  <p className="form-footer">
                    <button type="button" style={{ color: '#4F46E5' }} onClick={() => setSaasView('main')}>
                      ← Quay lại
                    </button>
                  </p>
                </>
              )}
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
