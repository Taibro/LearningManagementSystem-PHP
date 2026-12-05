import React, { useEffect, useState } from 'react';
import { QrCode, MapPin, CheckCircle2, AlertTriangle } from 'lucide-react';
import { getAttendance, checkInAttendance } from '../../studentApi';

function getOrCreateDeviceFingerprint() {
  const key = 'student_attendance_device_fp';
  let fp = localStorage.getItem(key);
  if (!fp || fp.length < 6) {
    fp = `web-${crypto?.randomUUID ? crypto.randomUUID() : `${Date.now()}-${Math.random().toString(36).slice(2, 10)}`}`;
    localStorage.setItem(key, fp);
  }
  return fp;
}

export default function Attendance() {
  const [rows, setRows] = useState([]);
  const [loading, setLoading] = useState(true);

  const [qrToken, setQrToken] = useState('');
  const [useGps, setUseGps] = useState(false);
  const [checkingIn, setCheckingIn] = useState(false);
  const [checkInResult, setCheckInResult] = useState(null);

  const loadSummary = () => {
    setLoading(true);
    getAttendance()
      .then((data) => setRows(data))
      .catch(() => {})
      .finally(() => setLoading(false));
  };

  useEffect(() => {
    loadSummary();
  }, []);

  const handleQrCheckIn = async (e) => {
    e.preventDefault();
    if (!qrToken.trim()) {
      setCheckInResult({ type: 'error', message: 'Vui lòng nhập hoặc dán mã QR Token từ giảng viên.' });
      return;
    }

    setCheckingIn(true);
    setCheckInResult(null);

    try {
      let coords = {};
      if (useGps && navigator.geolocation) {
        coords = await new Promise((resolve) => {
          navigator.geolocation.getCurrentPosition(
            (pos) => resolve({ latitude: pos.coords.latitude, longitude: pos.coords.longitude }),
            () => resolve({}),
            { enableHighAccuracy: true, timeout: 6000 }
          );
        });
      }

      const res = await checkInAttendance({
        qrToken: qrToken.trim(),
        deviceFingerprint: getOrCreateDeviceFingerprint(),
        ...coords,
      });

      setCheckInResult({
        type: 'success',
        message: res?.message || `Điểm danh thành công (${res?.status || 'PRESENT'})!`,
      });
      setQrToken('');
      loadSummary();
    } catch (err) {
      setCheckInResult({
        type: 'error',
        message: err?.response?.data?.message || 'Mã QR không hợp lệ, đã hết hạn hoặc ngoài phạm vi điểm danh.',
      });
    } finally {
      setCheckingIn(false);
    }
  };

  const grouped = rows.reduce((acc, row) => {
    const key = row.semesterName;
    if (!acc[key]) acc[key] = [];
    acc[key].push(row);
    return acc;
  }, {});

  const totalPermission = rows.reduce((s, r) => s + (r.absentWithPermission || 0), 0);
  const totalNoPermission = rows.reduce((s, r) => s + (r.absentWithoutPermission || 0), 0);

  return (
    <div className="page active">
      <div className="page-title-bar">
        <div className="page-title" style={{ margin: 0 }}>Thông tin điểm danh</div>
      </div>

      {/* Check-in QR nhanh */}
      <div className="card" style={{ marginBottom: 16 }}>
        <div className="card-body">
          <div style={{ display: 'flex', alignItems: 'center', gap: 8, fontWeight: 700, fontSize: 14, color: 'var(--blue)', marginBottom: 10 }}>
            <QrCode size={18} /> Điểm danh buổi học bằng mã QR Token
          </div>
          <form onSubmit={handleQrCheckIn} style={{ display: 'flex', gap: 10, flexWrap: 'wrap', alignItems: 'center' }}>
            <input
              type="text"
              className="form-ctrl"
              style={{ flex: 1, minWidth: 260 }}
              placeholder="Dán mã QR Token được chiếu trên lớp..."
              value={qrToken}
              onChange={(e) => setQrToken(e.target.value)}
            />
            <label style={{ display: 'flex', alignItems: 'center', gap: 6, fontSize: 13, cursor: 'pointer', color: 'var(--text-light)' }}>
              <input type="checkbox" checked={useGps} onChange={(e) => setUseGps(e.target.checked)} />
              <MapPin size={14} /> Gửi vị trí GPS
            </label>
            <button type="submit" className="btn btn-blue" disabled={checkingIn}>
              {checkingIn ? 'Đang điểm danh...' : 'Xác nhận điểm danh'}
            </button>
          </form>

          {checkInResult && (
            <div
              style={{
                marginTop: 10,
                padding: '8px 12px',
                borderRadius: 8,
                fontSize: 13,
                display: 'flex',
                alignItems: 'center',
                gap: 8,
                background: checkInResult.type === 'success' ? '#ecfdf5' : '#fef2f2',
                color: checkInResult.type === 'success' ? '#047857' : '#b91c1c',
              }}
            >
              {checkInResult.type === 'success' ? <CheckCircle2 size={16} /> : <AlertTriangle size={16} />}
              <span>{checkInResult.message}</span>
            </div>
          )}
        </div>
      </div>

      <div className="card" style={{ overflowX: 'auto' }}>
        <table className="tbl">
          <tbody>
            <tr>
              <th>STT</th>
              <th>Mã lớp học phần</th>
              <th>Tên môn học/học phần</th>
              <th style={{ textAlign: 'center' }}>Có mặt</th>
              <th style={{ textAlign: 'center' }}>Đi trễ</th>
              <th style={{ textAlign: 'center' }}>Vắng có phép</th>
              <th style={{ textAlign: 'center' }}>Vắng không phép</th>
              <th style={{ textAlign: 'center' }}>Tỷ lệ vắng</th>
            </tr>
            {loading && (
              <tr>
                <td colSpan="8" style={{ textAlign: 'center', padding: '20px', color: 'var(--text-light)' }}>
                  Đang tải...
                </td>
              </tr>
            )}
            {!loading && rows.length === 0 && (
              <tr>
                <td colSpan="8" style={{ textAlign: 'center', padding: '30px', color: 'var(--text-light)' }}>
                  Chưa có dữ liệu điểm danh
                </td>
              </tr>
            )}
            {!loading &&
              Object.entries(grouped).map(([sem, items]) => (
                <React.Fragment key={sem}>
                  <tr className="section-row">
                    <td colSpan="8">{sem}</td>
                  </tr>
                  {items.map((r, i) => (
                    <tr key={r.classId || i}>
                      <td>{i + 1}</td>
                      <td>{r.classCode}</td>
                      <td>{r.courseName}</td>
                      <td style={{ textAlign: 'center', color: 'var(--green)', fontWeight: 600 }}>{r.present || 0}</td>
                      <td style={{ textAlign: 'center', color: 'var(--orange)' }}>{r.late || 0}</td>
                      <td style={{ textAlign: 'center' }}>{r.absentWithPermission || 0}</td>
                      <td
                        style={{
                          textAlign: 'center',
                          color: r.absentWithoutPermission > 0 ? 'var(--red)' : undefined,
                          fontWeight: r.absentWithoutPermission > 0 ? 700 : undefined,
                        }}
                      >
                        {r.absentWithoutPermission || 0}
                      </td>
                      <td style={{ textAlign: 'center' }}>
                        <span style={{ fontWeight: 700, color: r.examBanWarning ? 'var(--red)' : 'var(--text)' }}>
                          {r.absenceRate ?? 0}%
                        </span>
                        {r.examBanWarning && (
                          <span style={{ marginLeft: 6, fontSize: 11, background: '#fee2e2', color: '#b91c1c', padding: '1px 6px', borderRadius: 4, fontWeight: 700 }}>
                            Cảnh báo cấm thi
                          </span>
                        )}
                      </td>
                    </tr>
                  ))}
                </React.Fragment>
              ))}
            {!loading && rows.length > 0 && (
              <tr style={{ background: '#f0f6ff' }}>
                <td colSpan="5" style={{ textAlign: 'center', fontWeight: 700, color: 'var(--blue)' }}>
                  TỔNG VẮNG:
                </td>
                <td style={{ textAlign: 'center', fontWeight: 700, color: 'var(--blue)' }}>{totalPermission}</td>
                <td style={{ textAlign: 'center', fontWeight: 700, color: 'var(--red)' }}>{totalNoPermission}</td>
                <td></td>
              </tr>
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
}
