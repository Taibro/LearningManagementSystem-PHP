import React, { useEffect, useState } from 'react';
import { Download, FileText, BookOpen, RefreshCw } from 'lucide-react';
import { getEnrolledClasses, getClassMaterials } from '../../studentApi';
import { formatFileSize } from '../../../utils/r2Upload';

export default function Materials() {
  const [classes, setClasses] = useState([]);
  const [selectedClassId, setSelectedClassId] = useState('');
  const [materials, setMaterials] = useState([]);
  const [loadingClasses, setLoadingClasses] = useState(true);
  const [loadingMaterials, setLoadingMaterials] = useState(false);

  useEffect(() => {
    setLoadingClasses(true);
    getEnrolledClasses()
      .then((items) => {
        setClasses(items);
        if (items.length > 0) {
          setSelectedClassId(items[0].classId);
        }
      })
      .catch(() => {})
      .finally(() => setLoadingClasses(false));
  }, []);

  const loadMaterials = (classId) => {
    if (!classId) return;
    setLoadingMaterials(true);
    getClassMaterials(classId)
      .then((items) => setMaterials(items))
      .catch(() => setMaterials([]))
      .finally(() => setLoadingMaterials(false));
  };

  useEffect(() => {
    if (selectedClassId) {
      loadMaterials(selectedClassId);
    }
  }, [selectedClassId]);

  return (
    <div className="page active">
      <div className="page-title-bar">
        <div className="page-title" style={{ margin: 0 }}>Học liệu &amp; Bài giảng lớp học phần</div>
        <button
          type="button"
          className="btn btn-outline btn-sm"
          onClick={() => loadMaterials(selectedClassId)}
          disabled={!selectedClassId || loadingMaterials}
        >
          <RefreshCw size={14} style={{ display: 'inline', marginRight: 6 }} />
          Làm mới
        </button>
      </div>

      <div className="card" style={{ marginBottom: 16 }}>
        <div className="card-body" style={{ display: 'flex', alignItems: 'center', gap: 12, flexWrap: 'wrap' }}>
          <label style={{ fontWeight: 600, fontSize: 13 }}>Chọn lớp học phần đã đăng ký:</label>
          <select
            className="form-ctrl"
            style={{ minWidth: 280 }}
            value={selectedClassId}
            onChange={(e) => setSelectedClassId(e.target.value)}
            disabled={loadingClasses || classes.length === 0}
          >
            {classes.length === 0 ? (
              <option value="">Chưa đăng ký lớp học phần nào</option>
            ) : (
              classes.map((cls) => (
                <option key={cls.classId} value={cls.classId}>
                  {cls.classCode} — {cls.courseName}
                </option>
              ))
            )}
          </select>
        </div>
      </div>

      <div className="card">
        <div className="card-body">
          {loadingMaterials ? (
            <div style={{ textAlign: 'center', padding: 30, color: 'var(--text-light)' }}>
              Đang tải danh sách học liệu...
            </div>
          ) : materials.length === 0 ? (
            <div style={{ textAlign: 'center', padding: 36, color: 'var(--text-light)' }}>
              <BookOpen size={36} style={{ margin: '0 auto 10px', opacity: 0.4 }} />
              <div>Lớp học phần này chưa có học liệu nào được giảng viên đăng tải.</div>
            </div>
          ) : (
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(280px, 1fr))', gap: 14 }}>
              {materials.map((mat) => (
                <div
                  key={mat.id}
                  style={{
                    border: '1px solid var(--border)',
                    borderRadius: 10,
                    padding: 16,
                    display: 'flex',
                    flexDirection: 'column',
                    justifyContent: 'space-between',
                    gap: 10,
                    background: '#ffffff',
                  }}
                >
                  <div>
                    <div style={{ display: 'flex', alignItems: 'flex-start', gap: 10 }}>
                      <div style={{ padding: 8, borderRadius: 8, background: '#eff6ff', color: '#2563eb' }}>
                        <FileText size={20} />
                      </div>
                      <div style={{ flex: 1 }}>
                        <div style={{ fontWeight: 700, fontSize: 14, color: 'var(--text)' }}>{mat.title}</div>
                        <div style={{ fontSize: 12, color: 'var(--text-light)', marginTop: 2 }}>
                          {mat.fileType || 'Tệp đính kèm'} • {formatFileSize(mat.fileSize)}
                        </div>
                      </div>
                    </div>
                    {mat.description && (
                      <p style={{ fontSize: 12, color: 'var(--text-light)', marginTop: 8, marginBottom: 0 }}>
                        {mat.description}
                      </p>
                    )}
                  </div>

                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', paddingTop: 8, borderTop: '1px solid #f1f5f9' }}>
                    <span style={{ fontSize: 11, color: 'var(--text-light)' }}>
                      {mat.createdAt ? new Date(mat.createdAt).toLocaleDateString('vi-VN') : ''}
                    </span>
                    {mat.downloadUrl ? (
                      <a
                        href={mat.downloadUrl}
                        target="_blank"
                        rel="noreferrer"
                        className="btn btn-blue btn-sm"
                        style={{ display: 'inline-flex', alignItems: 'center', gap: 6, textDecoration: 'none' }}
                      >
                        <Download size={13} /> Tải / Xem
                      </a>
                    ) : (
                      <span style={{ fontSize: 11, color: '#94a3b8' }}>Chưa có liên kết tải</span>
                    )}
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
