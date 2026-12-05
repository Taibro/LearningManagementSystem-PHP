import React, { useState, useEffect, useCallback } from 'react';
import { CheckCircle2, AlertTriangle, Save, UploadCloud, ExternalLink } from 'lucide-react';
import { getProfile, getSemesters, getDeclarations, createDeclaration } from '../../lecturerApi';
import { uploadFileToR2 } from '../../../utils/r2Upload';

const Declaration = () => {
  const [profile, setProfile] = useState(null);
  const [semesters, setSemesters] = useState([]);
  const [declarations, setDeclarations] = useState([]);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);

  const [semesterId, setSemesterId] = useState('');
  const [declarationType, setDeclarationType] = useState('TEACHING_HOURS');
  const [title, setTitle] = useState('');
  const [claimedHours, setClaimedHours] = useState(15);
  const [description, setDescription] = useState('');
  const [evidenceFile, setEvidenceFile] = useState(null);
  const [toast, setToast] = useState({ show: false, msg: '', type: 'success' });

  const showToast = (msg, type = 'success') => {
    setToast({ show: true, msg, type });
    setTimeout(() => setToast({ show: false, msg: '', type: 'success' }), 3500);
  };

  const loadAll = useCallback(async () => {
    try {
      const [prof, sems, decls] = await Promise.all([
        getProfile().catch(() => null),
        getSemesters().catch(() => []),
        getDeclarations().catch(() => []),
      ]);
      setProfile(prof);
      setSemesters(sems);
      setDeclarations(decls);
      if (sems.length > 0 && !semesterId) {
        const cur = sems.find((s) => s.isCurrent) || sems[0];
        setSemesterId(cur.id);
      }
    } finally {
      setLoading(false);
    }
  }, [semesterId]);

  useEffect(() => {
    loadAll();
  }, [loadAll]);

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!semesterId || !title.trim() || Number(claimedHours) <= 0) {
      showToast('Vui lòng chọn học kỳ, nhập tiêu đề và số giờ hợp lệ.', 'error');
      return;
    }

    setSaving(true);
    try {
      let evidenceUploadId = null;
      if (evidenceFile) {
        const uploaded = await uploadFileToR2(evidenceFile, {
          portal: 'lecturer',
          category: 'TEACHER_EVIDENCE',
          visibility: 'PRIVATE',
        });
        evidenceUploadId = uploaded.id;
      }

      await createDeclaration({
        semesterId,
        declarationType,
        title: title.trim(),
        description: description.trim() || null,
        claimedHours: Number(claimedHours),
        ...(evidenceUploadId ? { evidenceUploadId } : {}),
      });

      showToast('Đã gửi phiếu kê khai giảng dạy thành công!');
      setTitle('');
      setDescription('');
      setEvidenceFile(null);
      loadAll();
    } catch (err) {
      showToast(err?.response?.data?.message || err?.message || 'Lỗi khi gửi kê khai.', 'error');
    } finally {
      setSaving(false);
    }
  };

  if (loading) {
    return <div className="p-10 text-center text-gray-500">Đang tải biểu mẫu kê khai...</div>;
  }

  return (
    <div className="animate-fadeIn space-y-6 relative">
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

      <div>
        <h1 className="text-2xl font-bold text-gray-800">Khai báo khối lượng giảng dạy</h1>
        <p className="text-gray-400 text-sm mt-1">
          Giảng viên: {profile?.fullName || '—'} ({profile?.teacherCode || '—'})
        </p>
      </div>

      <form onSubmit={handleSubmit} className="card p-6 shadow-sm border border-gray-100 space-y-4">
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label className="block text-sm font-semibold text-gray-600 mb-1.5">Học kỳ kê khai</label>
            <select className="input-field text-sm" value={semesterId} onChange={(e) => setSemesterId(e.target.value)}>
              {semesters.map((s) => (
                <option key={s.id} value={s.id}>
                  {s.name} ({s.code})
                </option>
              ))}
            </select>
          </div>
          <div>
            <label className="block text-sm font-semibold text-gray-600 mb-1.5">Loại kê khai</label>
            <select
              className="input-field text-sm"
              value={declarationType}
              onChange={(e) => setDeclarationType(e.target.value)}
            >
              <option value="TEACHING_HOURS">Giờ giảng dạy chuẩn</option>
              <option value="RESEARCH">Nghiên cứu khoa học</option>
              <option value="GUIDANCE">Hướng dẫn đồ án / thực tập</option>
              <option value="OTHER">Hoạt động chuyên môn khác</option>
            </select>
          </div>
          <div>
            <label className="block text-sm font-semibold text-gray-600 mb-1.5">Tiêu đề kê khai</label>
            <input
              type="text"
              className="input-field text-sm"
              placeholder="Ví dụ: Hướng dẫn khóa luận tốt nghiệp K14"
              value={title}
              onChange={(e) => setTitle(e.target.value)}
            />
          </div>
          <div>
            <label className="block text-sm font-semibold text-gray-600 mb-1.5">Số giờ quy đổi</label>
            <input
              type="number"
              step="0.5"
              min="0.5"
              className="input-field text-sm"
              value={claimedHours}
              onChange={(e) => setClaimedHours(e.target.value)}
            />
          </div>
          <div className="md:col-span-2">
            <label className="block text-sm font-semibold text-gray-600 mb-1.5">Mô tả chi tiết</label>
            <textarea
              className="input-field text-sm"
              rows="2"
              placeholder="Nội dung chi tiết hoặc minh chứng..."
              value={description}
              onChange={(e) => setDescription(e.target.value)}
            />
          </div>
          <div className="md:col-span-2">
            <label className="block text-sm font-semibold text-gray-600 mb-1.5">Tệp minh chứng (R2 - Tùy chọn)</label>
            <label className="flex items-center gap-3 p-3 border border-dashed border-purple-200 rounded-lg cursor-pointer hover:bg-purple-50/40 text-xs text-gray-600">
              <UploadCloud className="w-5 h-5 text-purple-600" />
              <span>{evidenceFile ? evidenceFile.name : 'Chọn tệp minh chứng (PDF, ảnh, Word...)'}</span>
              <input type="file" className="hidden" onChange={(e) => setEvidenceFile(e.target.files?.[0] || null)} />
            </label>
          </div>
        </div>

        <div className="pt-2">
          <button type="submit" disabled={saving} className="btn-primary flex items-center gap-2 text-sm">
            <Save className="w-4 h-4" />
            {saving ? 'Đang gửi kê khai...' : 'Gửi phiếu kê khai'}
          </button>
        </div>
      </form>

      <div className="card p-5 shadow-sm border border-gray-100">
        <h3 className="font-bold text-gray-700 mb-4 text-sm uppercase">Lịch sử kê khai đã nộp</h3>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="bg-gray-50 text-gray-500 border-b text-xs uppercase">
                <th className="p-3 text-left">Học kỳ</th>
                <th className="p-3 text-left">Loại</th>
                <th className="p-3 text-left">Tiêu đề</th>
                <th className="p-3 text-center">Giờ kê khai</th>
                <th className="p-3 text-center">Giờ duyệt</th>
                <th className="p-3 text-center">Trạng thái</th>
                <th className="p-3 text-center">Minh chứng</th>
              </tr>
            </thead>
            <tbody>
              {declarations.map((d) => (
                <tr key={d.id} className="border-b hover:bg-gray-50">
                  <td className="p-3 font-medium">{d.semesterCode || '—'}</td>
                  <td className="p-3 text-xs">{d.declarationType}</td>
                  <td className="p-3 font-semibold text-gray-800">{d.title}</td>
                  <td className="p-3 text-center font-bold text-purple-700">{d.claimedHours}</td>
                  <td className="p-3 text-center font-bold text-green-600">{d.approvedHours ?? '—'}</td>
                  <td className="p-3 text-center">
                    <span className="px-2.5 py-0.5 rounded-full text-xs font-bold bg-orange-50 text-orange-700">
                      {d.status}
                    </span>
                  </td>
                  <td className="p-3 text-center">
                    {d.evidenceUrl ? (
                      <a href={d.evidenceUrl} target="_blank" rel="noreferrer" className="text-blue-600 inline-flex items-center gap-1 text-xs">
                        <ExternalLink size={13} /> Xem
                      </a>
                    ) : (
                      '—'
                    )}
                  </td>
                </tr>
              ))}
              {declarations.length === 0 && (
                <tr>
                  <td colSpan="7" className="p-6 text-center text-gray-400 italic">
                    Chưa có phiếu kê khai nào.
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
};

export default Declaration;
