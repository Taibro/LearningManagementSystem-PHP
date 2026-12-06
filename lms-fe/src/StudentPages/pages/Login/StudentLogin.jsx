import React, { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import SearchableSelect from '../../../components/SearchableSelect';
import { Loader2 } from 'lucide-react';
import './StudentLogin.css';
import {
  fetchActiveSchools,
  hasAuthenticatedUserPayload,
  loginViaApi,
  registerViaApi,
  savePortalSession,
} from '../../../config/apiConfig';

export default function StudentLogin({ initialSchool }) {
  const [mode, setMode] = useState('login'); // 'login' | 'register'
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [school, setSchool] = useState(initialSchool || '');

  // Register state
  const [regFullName, setRegFullName] = useState('');
  const [regStudentCode, setRegStudentCode] = useState('');
  const [regEmail, setRegEmail] = useState('');
  const [regClassName, setRegClassName] = useState('');
  const [regPassword, setRegPassword] = useState('');

  const [errorEmail, setErrorEmail] = useState(false);
  const [errorPass, setErrorPass] = useState(false);
  const [errorSchool, setErrorSchool] = useState(false);
  const [generalError, setGeneralError] = useState('');
  const [successMsg, setSuccessMsg] = useState('');

  const [showPass, setShowPass] = useState(false);
  const [rememberMe, setRememberMe] = useState(false);
  const [loading, setLoading] = useState(false);
  const [shake, setShake] = useState(false);
  const [showSuccess, setShowSuccess] = useState(false);
  const [progressWidth, setProgressWidth] = useState('0%');
  const [schoolOptions, setSchoolOptions] = useState([]);

  useEffect(() => {
    fetchActiveSchools().then(data => {
      setSchoolOptions(data);
      if (initialSchool) {
        const matched = data.find(
          s => String(s.value).toLowerCase() === String(initialSchool).toLowerCase()
        );
        if (matched) setSchool(matched.value);
      }
    });
  }, [initialSchool]);

  const navigate = useNavigate();

  const saveSessionAndRedirect = (data) => {
    const selectedSchool = schoolOptions.find(
      s => String(s.value).toLowerCase() === String(school).toLowerCase()
    );
    savePortalSession('student', data, selectedSchool);

    setShowSuccess(true);
    setTimeout(() => setProgressWidth('100%'), 50);

    setTimeout(() => {
      navigate('/dashboard');
    }, 1800);
  };

  const handleLogin = async () => {
    let hasError = false;

    if (!email.trim()) { setErrorEmail(true); hasError = true; } else { setErrorEmail(false); }
    if (!password) { setErrorPass(true); hasError = true; } else { setErrorPass(false); }
    if (!school) { setErrorSchool(true); hasError = true; } else { setErrorSchool(false); }

    setGeneralError('');
    setSuccessMsg('');

    if (hasError) {
      setShake(true);
      setTimeout(() => setShake(false), 350);
      return;
    }

    setLoading(true);

    try {
      const data = await loginViaApi({
        userType: 'STUDENT',
        loginCode: email.trim(),
        password,
        school,
      });

      if (hasAuthenticatedUserPayload(data)) {
        saveSessionAndRedirect(data);
      } else {
        setGeneralError('Đăng nhập thất bại. Vui lòng thử lại.');
        setLoading(false);
      }
    } catch (err) {
      setGeneralError(err.message || 'Tài khoản hoặc mật khẩu không chính xác.');
      setLoading(false);
    }
  };

  const handleRegister = async () => {
    setGeneralError('');
    setSuccessMsg('');

    if (!school) {
      setErrorSchool(true);
      setGeneralError('Vui lòng chọn trường học của bạn.');
      return;
    }
    if (!regFullName.trim() || !regStudentCode.trim() || !regEmail.trim() || !regPassword) {
      setGeneralError('Vui lòng điền đầy đủ Họ tên, Mã sinh viên, Email và Mật khẩu.');
      return;
    }

    setLoading(true);
    try {
      const studentCode = regStudentCode.trim();
      const data = await registerViaApi({
        userType: 'STUDENT',
        school,
        fullName: regFullName.trim(),
        userCode: studentCode,
        loginCode: studentCode,
        studentCode,
        email: regEmail.trim(),
        className: regClassName.trim() || undefined,
        password: regPassword,
      });

      if (hasAuthenticatedUserPayload(data)) {
        saveSessionAndRedirect(data);
      } else {
        setLoading(false);
        setSuccessMsg('Đăng ký tài khoản thành công! Vui lòng đăng nhập.');
        setEmail(studentCode);
        setPassword(regPassword);
        setMode('login');
      }
    } catch (err) {
      setGeneralError(err.message || 'Đăng ký tài khoản thất bại.');
      setLoading(false);
    }
  };

  return (
    <div className="student-login-body">
      <div className="sl-layout">
        {/* ══════════ LEFT ══════════ */}
        <div className="sl-left">
          <div className="sl-blob sl-blob-1"></div>
          <div className="sl-blob sl-blob-2"></div>
          <div className="sl-blob sl-blob-3"></div>

          <div className="logo-wrap sl-fl">
            <div className="logo-icon">E</div>
            <div>
              <div className="logo-text">EduSpace</div>
              <div className="logo-sub">Student Portal</div>
            </div>
          </div>

          <div style={{ position: 'relative', zIndex: 1 }}>
            <div className="badge-student sl-fl d1" style={{ marginBottom: '24px' }}>
              <span className="badge-dot"></span>
              CỔNG SINH VIÊN
            </div>
            <h1 className="headline sl-fl d2">
              Học tập.<br />
              <span className="accent">Phát triển</span><br />
              toàn diện.
            </h1>
            <div style={{ width: '40px', height: '3px', background: 'rgba(167,139,250,.5)', borderRadius: '2px', margin: '22px 0' }} className="sl-fl d3"></div>
            <p className="desc sl-fl d3">Xem lịch học, đăng ký môn học, tra cứu điểm số và nhận thông báo từ giảng viên mọi lúc mọi nơi.</p>

            <div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px', marginTop: '28px' }} className="sl-fl d4">
              <div className="feature-chip">
                <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M5 13l4 4L19 7" /></svg>
                Lịch học cá nhân
              </div>
              <div className="feature-chip">
                <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M5 13l4 4L19 7" /></svg>
                Đăng ký môn học
              </div>
              <div className="feature-chip">
                <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M5 13l4 4L19 7" /></svg>
                Tra cứu điểm số
              </div>
              <div className="feature-chip">
                <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M5 13l4 4L19 7" /></svg>
                Tài liệu học tập
              </div>
              <div className="feature-chip">
                <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M5 13l4 4L19 7" /></svg>
                Học phí & Học bổng
              </div>
            </div>
          </div>

          <div style={{ display: 'flex', gap: '16px', position: 'relative', zIndex: 1 }} className="sl-fl d5">
            <div className="stat-box"><div className="stat-num">62,840</div><div className="stat-lbl">Sinh viên</div></div>
            <div className="stat-box"><div className="stat-num">38</div><div className="stat-lbl">Trường / TT</div></div>
            <div className="stat-box"><div className="stat-num">4.8★</div><div className="stat-lbl">Đánh giá</div></div>
          </div>
        </div>

        {/* ══════════ RIGHT ══════════ */}
        <div className="sl-right">
          <div className={`success-wrap ${showSuccess ? 'show' : ''}`} id="success">
            <div className="sl-loader-crest" aria-hidden="true">
              <div className="sl-loader-ring" />
              <div className="sl-loader-core">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.4" strokeLinecap="round" strokeLinejoin="round">
                  <path d="M5 12.5l4.2 4.2L19 7" />
                </svg>
              </div>
            </div>
            <div className="sl-loader-pill">Xác thực SSO thành công</div>
            <div className="success-title">Chào mừng trở lại!</div>
            <div className="success-sub">Đang chuẩn bị không gian học tập của bạn...</div>
            <div className="progress-bar"><div className="progress-fill" style={{ width: progressWidth, transition: 'width 1.1s ease' }}></div></div>
          </div>

          <div className="form-section" style={{ margin: 'auto 0' }}>
            <div className="sl-fu d1">
              <h2 className="form-title">
                {mode === 'login' ? <>Đăng nhập<br />Sinh viên</> : <>Đăng ký<br />Sinh viên</>}
              </h2>
              <p className="form-sub">
                {mode === 'login'
                  ? 'Nhập thông tin tài khoản SSO được cấp bởi nhà trường'
                  : 'Khởi tạo tài khoản Sinh viên đồng bộ Keycloak SSO'}
              </p>
            </div>
            <div className="hr-line sl-fu d2"></div>

            {/* Chọn trường */}
            <div className="sl-fu d2" style={{ position: 'relative', zIndex: 20, marginBottom: '14px' }}>
              <label className="lbl">Trường / Trung tâm</label>
              <SearchableSelect
                options={schoolOptions}
                value={school}
                onChange={(val) => { setSchool(val); setErrorSchool(false); }}
                hasError={errorSchool}
                icon={<svg width="20" height="20" style={{ color: '#94A3B8' }} fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0H5m9-7h-4" /></svg>}
                triggerStyle={{ background: '#F8FAFC', border: errorSchool ? '1px solid #ef4444' : '1px solid #E2E8F0', height: '48px', borderRadius: '12px' }}
              />
              <div className={`err-msg ${errorSchool ? 'on' : ''}`}>Vui lòng chọn trường của bạn</div>
            </div>

            {mode === 'login' ? (
              <>
                {/* Mã SV / Email */}
                <div className="sl-fu d2">
                  <label className="lbl">Mã sinh viên / Email</label>
                  <div className="field">
                    <svg className="field-ico" style={{ color: '#94A3B8' }} fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                    <input
                      className="inp"
                      type="text"
                      placeholder="2001230773 hoặc email"
                      autoComplete="username"
                      value={email}
                      onChange={(e) => { setEmail(e.target.value); setErrorEmail(false); }}
                    />
                  </div>
                  <div className={`err-msg ${errorEmail ? 'on' : ''}`}>Vui lòng nhập mã sinh viên hoặc email</div>
                </div>

                {/* Mật khẩu */}
                <div className="sl-fu d3">
                  <label className="lbl">Mật khẩu</label>
                  <div className="field">
                    <svg className="field-ico" style={{ color: '#94A3B8' }} fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                    <input
                      className="inp inp-pass"
                      type={showPass ? 'text' : 'password'}
                      placeholder="••••••••••••"
                      autoComplete="current-password"
                      value={password}
                      onChange={(e) => { setPassword(e.target.value); setErrorPass(false); }}
                      onKeyDown={(e) => e.key === 'Enter' && handleLogin()}
                    />
                    <button className="eye-btn" onClick={() => setShowPass(!showPass)} type="button" style={{ color: showPass ? '#475569' : '#94A3B8' }}>
                      <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                    </button>
                  </div>
                  <div className={`err-msg ${errorPass ? 'on' : ''}`}>Mật khẩu không được để trống</div>
                </div>

                {generalError && <div className="err-general sl-fu d3">{generalError}</div>}
                {successMsg && (
                  <div style={{ padding: '10px 14px', borderRadius: '10px', background: '#dcfce7', color: '#166534', fontSize: '13px', marginBottom: '12px' }}>
                    {successMsg}
                  </div>
                )}

                <div className="row-mid sl-fu d4">
                  <div className="check-row" onClick={() => setRememberMe(!rememberMe)}>
                    <div className={`custom-cb ${rememberMe ? 'on' : ''}`}></div>
                    <span className="cb-lbl">Ghi nhớ đăng nhập</span>
                  </div>
                  <a href="#" className="forgot">Quên mật khẩu?</a>
                </div>

                <button className={`btn-login sl-fu d4 ${loading ? 'loading' : ''} ${shake ? 'shake' : ''}`} onClick={handleLogin} disabled={loading}>
                  {loading ? (
                    <div className="sl-spinner-container">
                      <Loader2 className="sl-spin-icon" size={18} />
                      <span style={{ fontSize: '13px' }}>Đang đăng nhập...</span>
                    </div>
                  ) : (
                    <span className="btn-txt">Đăng nhập ngay</span>
                  )}
                </button>

                <p className="form-footer sl-fu d6" style={{ marginTop: '16px' }}>
                  Chưa có tài khoản?{' '}
                  <a href="#register" onClick={(e) => { e.preventDefault(); setGeneralError(''); setMode('register'); }}>
                    Đăng ký ngay →
                  </a>
                </p>
              </>
            ) : (
              <>
                <div className="sl-fu d2">
                  <label className="lbl">Họ và tên</label>
                  <div className="field">
                    <input
                      className="inp"
                      style={{ paddingLeft: '14px' }}
                      type="text"
                      placeholder="Nguyễn Thành Tài"
                      value={regFullName}
                      onChange={(e) => setRegFullName(e.target.value)}
                    />
                  </div>
                </div>

                <div className="sl-fu d2" style={{ marginTop: '10px' }}>
                  <label className="lbl">Mã sinh viên (MSSV)</label>
                  <div className="field">
                    <input
                      className="inp"
                      style={{ paddingLeft: '14px' }}
                      type="text"
                      placeholder="2001230773"
                      value={regStudentCode}
                      onChange={(e) => setRegStudentCode(e.target.value)}
                    />
                  </div>
                </div>

                <div className="sl-fu d3" style={{ marginTop: '10px' }}>
                  <label className="lbl">Email sinh viên</label>
                  <div className="field">
                    <input
                      className="inp"
                      style={{ paddingLeft: '14px' }}
                      type="email"
                      placeholder="sinhvien@huit.edu.vn"
                      value={regEmail}
                      onChange={(e) => setRegEmail(e.target.value)}
                    />
                  </div>
                </div>

                <div className="sl-fu d3" style={{ marginTop: '10px' }}>
                  <label className="lbl">Lớp niên chế (Tùy chọn)</label>
                  <div className="field">
                    <input
                      className="inp"
                      style={{ paddingLeft: '14px' }}
                      type="text"
                      placeholder="14DHTH01"
                      value={regClassName}
                      onChange={(e) => setRegClassName(e.target.value)}
                    />
                  </div>
                </div>

                <div className="sl-fu d3" style={{ marginTop: '10px' }}>
                  <label className="lbl">Mật khẩu (tối thiểu 6 ký tự)</label>
                  <div className="field">
                    <input
                      className="inp"
                      style={{ paddingLeft: '14px' }}
                      type={showPass ? 'text' : 'password'}
                      placeholder="••••••••••••"
                      value={regPassword}
                      onChange={(e) => setRegPassword(e.target.value)}
                    />
                  </div>
                </div>

                {generalError && <div className="err-general sl-fu d3" style={{ marginTop: '10px' }}>{generalError}</div>}

                <button
                  className={`btn-login sl-fu d4 ${loading ? 'loading' : ''}`}
                  style={{ marginTop: '16px' }}
                  onClick={handleRegister}
                  disabled={loading}
                >
                  {loading ? (
                    <div className="sl-spinner-container">
                      <Loader2 className="sl-spin-icon" size={18} />
                      <span style={{ fontSize: '13px' }}>Đang tạo tài khoản Keycloak...</span>
                    </div>
                  ) : (
                    <span className="btn-txt">Đăng ký tài khoản</span>
                  )}
                </button>

                <p className="form-footer sl-fu d6" style={{ marginTop: '16px' }}>
                  Đã có tài khoản?{' '}
                  <a href="#login" onClick={(e) => { e.preventDefault(); setGeneralError(''); setMode('login'); }}>
                    ← Quay lại Đăng nhập
                  </a>
                </p>
              </>
            )}

            <p className="form-footer sl-fu d6">
              Giảng viên? <a href={`/${school || 'HUIT'}/lecturer/login`}>Đăng nhập tại đây →</a>
            </p>
          </div>
        </div>
      </div>
    </div>
  );
}
