import React, { useState, useEffect, useRef, useCallback } from 'react';
import { X, UploadCloud, FileText, Download, Trash2, CheckCircle2, Search, AlertTriangle, Save } from 'lucide-react';
import { useLecturerContext } from '../../context/LecturerContext';
import { getClassMaterials, createClassMaterial, deleteClassMaterial } from '../../lecturerApi';
import { uploadFileToR2, formatFileSize } from '../../../utils/r2Upload';

const Documents = () => {
  const { classes, activeClass } = useLecturerContext();
  const [selectedClassId, setSelectedClassId] = useState('');
  const [uploadClassId, setUploadClassId] = useState('');

  const [isModalOpen, setIsModalOpen] = useState(false);
  const [materials, setMaterials] = useState([]);
  const [loading, setLoading] = useState(false);

  const [file, setFile] = useState(null);
  const [title, setTitle] = useState('');
  const [description, setDescription] = useState('');
  const [uploading, setUploading] = useState(false);
  const fileInputRef = useRef(null);

  const [toast, setToast] = useState({ show: false, msg: '', type: 'success' });

  const showToast = (msg, type = 'success') => {
    setToast({ show: true, msg, type });
    setTimeout(() => setToast({ show: false, msg: '', type: 'success' }), 3000);
  };

  useEffect(() => {
    if (!selectedClassId && (activeClass?.classId || classes.length > 0)) {
      const id = activeClass?.classId || classes[0].classId || classes[0].id;
      setSelectedClassId(id);
      setUploadClassId(id);
    }
  }, [activeClass, classes, selectedClassId]);

  const fetchMaterials = useCallback(async () => {
    if (!selectedClassId) return;
    setLoading(true);
    try {
      const items = await getClassMaterials(selectedClassId);
      setMaterials(items);
    } catch (err) {
      console.error(err);
      setMaterials([]);
    } finally {
      setLoading(false);
    }
  }, [selectedClassId]);

  useEffect(() => {
    if (selectedClassId) {
      fetchMaterials();
    }
  }, [selectedClassId, fetchMaterials]);

  const handleUpload = async () => {
    if (!file || !title.trim() || !uploadClassId) {
      showToast('Vui lòng chọn lớp, nhập tiêu đề và chọn tệp tài liệu!', 'error');
      return;
    }

    setUploading(true);
    try {
      const uploaded = await uploadFileToR2(file, {
        portal: 'lecturer',
        category: 'CLASS_MATERIAL',
        visibility: 'PRIVATE',
      });

      await createClassMaterial(uploadClassId, {
        title: title.trim(),
        description: description.trim() || null,
        fileUploadId: uploaded.id,
      });

      showToast('Đã tải học liệu lên Cloudflare R2 và gửi thông báo cho sinh viên!');
      setIsModalOpen(false);
      setFile(null);
      setTitle('');
      setDescription('');
      if (uploadClassId === selectedClassId) {
        fetchMaterials();
      } else {
        setSelectedClassId(uploadClassId);
      }
    } catch (err) {
      showToast(err?.response?.data?.message || err?.message || 'Có lỗi khi tải lên R2', 'error');
    } finally {
      setUploading(false);
    }
  };

  const handleDelete = async (materialId) => {
    if (!window.confirm('Bạn có chắc chắn muốn xóa tài liệu này?')) return;
    try {
      await deleteClassMaterial(selectedClassId, materialId);
      showToast('Đã xóa tài liệu thành công!');
      fetchMaterials();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Lỗi khi xóa tài liệu', 'error');
    }
  };

  return (
    <>
      <div className="animate-fadeIn relative">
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

        <div className="flex items-center justify-between mb-6 flex-wrap gap-3">
          <div>
            <h1 className="text-2xl font-bold text-gray-800">Quản lý tài liệu bài giảng (R2)</h1>
            <p className="text-gray-400 text-sm mt-1">Đăng tải slide, bài tập và giáo trình trực tiếp cho sinh viên</p>
          </div>
          <button onClick={() => setIsModalOpen(true)} className="btn-primary text-sm shadow-md">
            + Thêm học liệu mới
          </button>
        </div>

        <div className="card p-5 mb-5 shadow-sm border border-gray-100">
          <div className="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div className="md:col-span-2">
              <label className="block text-sm font-medium text-gray-600 mb-1.5">Lớp học phần</label>
              <select
                className="input-field font-medium"
                value={selectedClassId}
                onChange={(e) => setSelectedClassId(e.target.value)}
              >
                {classes.length === 0 ? (
                  <option value="">-- Chưa có lớp học phần --</option>
                ) : (
                  classes.map((cls) => {
                    const id = cls.classId ?? cls.id;
                    return (
                      <option key={id} value={id}>
                        {cls.classCode || cls.code} - {cls.courseName || cls.course?.name}
                      </option>
                    );
                  })
                )}
              </select>
            </div>
            <button onClick={fetchMaterials} disabled={!selectedClassId} className="btn-primary w-full shadow-md flex items-center justify-center gap-2">
              <Search className="w-4 h-4" /> {loading ? 'Đang tải...' : 'Làm mới danh sách'}
            </button>
          </div>
        </div>

        {materials.length > 0 ? (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            {materials.map((mat) => (
              <div key={mat.id} className="card p-5 hover:shadow-lg transition-all border border-gray-100">
                <div className="flex items-start gap-4">
                  <div className="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center text-purple-600 flex-shrink-0">
                    <FileText className="w-6 h-6" />
                  </div>
                  <div className="flex-1 min-w-0">
                    <h4 className="font-bold text-gray-800 text-sm truncate" title={mat.title}>
                      {mat.title}
                    </h4>
                    <p className="text-xs text-gray-500 mt-1 line-clamp-2">{mat.description || 'Tài liệu lớp học phần'}</p>
                    <div className="flex items-center gap-2 mt-2 font-medium text-xs text-gray-400">
                      <span>{formatFileSize(mat.fileSize)}</span>
                      <span>•</span>
                      <span>{mat.createdAt ? new Date(mat.createdAt).toLocaleDateString('vi-VN') : ''}</span>
                    </div>
                  </div>
                </div>
                <div className="flex gap-2 mt-5 pt-4 border-t border-gray-100">
                  {mat.downloadUrl && (
                    <a
                      href={mat.downloadUrl}
                      target="_blank"
                      rel="noreferrer"
                      className="flex-1 text-xs px-2 py-2 bg-blue-50 text-blue-700 font-bold rounded-lg hover:bg-blue-100 flex items-center justify-center gap-1 transition-colors no-underline"
                    >
                      <Download className="w-3.5 h-3.5" /> Tải / Xem
                    </a>
                  )}
                  <button
                    onClick={() => handleDelete(mat.id)}
                    className="flex-1 text-xs px-2 py-2 bg-red-50 text-red-600 font-bold rounded-lg hover:bg-red-100 flex items-center justify-center gap-1 transition-colors"
                  >
                    <Trash2 className="w-3.5 h-3.5" /> Xóa
                  </button>
                </div>
              </div>
            ))}
          </div>
        ) : (
          <div className="card p-10 text-center text-gray-400 font-medium flex flex-col items-center">
            <FileText className="w-16 h-16 text-gray-200 mb-3" />
            <p>{loading ? 'Đang tải danh sách học liệu...' : 'Chưa có học liệu nào được tải lên lớp này.'}</p>
          </div>
        )}
      </div>

      {isModalOpen && (
        <div className="fixed inset-0 z-[9999] flex justify-center items-center bg-black/40 backdrop-blur-sm">
          <div className="relative bg-white w-full max-w-xl rounded-2xl shadow-2xl border border-gray-200 overflow-hidden animate-fadeIn">
            <div className="flex justify-between items-center px-6 py-4 border-b border-gray-100 bg-gray-50/50">
              <h3 className="font-extrabold text-lg text-gray-800">Thêm học liệu mới lên R2</h3>
              <button
                onClick={() => setIsModalOpen(false)}
                className="text-gray-400 hover:text-red-500 bg-white hover:bg-red-50 p-1.5 rounded-lg"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <div className="p-6 space-y-4">
              <div>
                <label className="block text-xs font-bold text-gray-500 uppercase mb-1.5">Lớp học phần</label>
                <select
                  value={uploadClassId}
                  onChange={(e) => setUploadClassId(e.target.value)}
                  className="input-field text-sm bg-gray-50"
                >
                  {classes.map((cls) => {
                    const id = cls.classId ?? cls.id;
                    return (
                      <option key={id} value={id}>
                        {cls.classCode || cls.code} - {cls.courseName || cls.course?.name}
                      </option>
                    );
                  })}
                </select>
              </div>

              <div>
                <label className="block text-xs font-bold text-gray-500 uppercase mb-1.5">Tiêu đề học liệu</label>
                <input
                  type="text"
                  value={title}
                  onChange={(e) => setTitle(e.target.value)}
                  className="input-field text-sm"
                  placeholder="Ví dụ: Chương 1 - Tổng quan kiến trúc hệ thống"
                />
              </div>

              <div>
                <label className="block text-xs font-bold text-gray-500 uppercase mb-1.5">Mô tả (tùy chọn)</label>
                <textarea
                  rows="2"
                  value={description}
                  onChange={(e) => setDescription(e.target.value)}
                  className="input-field text-sm"
                  placeholder="Ghi chú thêm cho sinh viên..."
                />
              </div>

              <div>
                <label className="block text-xs font-bold text-gray-500 uppercase mb-1.5">Tệp đính kèm</label>
                <div
                  onClick={() => fileInputRef.current?.click()}
                  className={`border-2 border-dashed ${
                    file ? 'border-[#6B4FA0] bg-purple-50/50' : 'border-gray-200 hover:bg-purple-50'
                  } rounded-xl p-6 flex flex-col items-center justify-center text-gray-400 cursor-pointer`}
                >
                  <UploadCloud className={`w-9 h-9 mb-2 ${file ? 'text-[#6B4FA0]' : 'text-gray-300'}`} />
                  {file ? (
                    <div className="text-center">
                      <span className="text-sm font-bold text-[#6B4FA0] block">{file.name}</span>
                      <span className="text-xs text-gray-400 mt-1 block">{formatFileSize(file.size)}</span>
                    </div>
                  ) : (
                    <span className="text-sm font-bold text-gray-500">Nhấn để chọn tệp (PDF, DOCX, PPTX, ZIP...)</span>
                  )}
                </div>
                <input type="file" ref={fileInputRef} className="hidden" onChange={(e) => setFile(e.target.files?.[0] || null)} />
              </div>
            </div>

            <div className="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-3">
              <button onClick={() => setIsModalOpen(false)} className="btn-outline text-sm">
                Hủy bỏ
              </button>
              <button onClick={handleUpload} disabled={uploading} className="btn-primary text-sm flex items-center gap-2">
                <Save className="w-4 h-4" />
                {uploading ? 'Đang tải lên R2...' : 'Lưu học liệu'}
              </button>
            </div>
          </div>
        </div>
      )}
    </>
  );
};

export default Documents;
