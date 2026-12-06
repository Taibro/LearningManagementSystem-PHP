import React, { useState, useEffect, useCallback, useMemo } from 'react';
import { Plus, Edit, CheckCircle2, XCircle, AlertTriangle, Save } from 'lucide-react';
import {
  getDepartments,
  createDepartment,
  updateDepartment,
  deleteDepartment,
} from '../../schoolAdminApi';
import PaginationBar from '../../components/PaginationBar';
import { paginateStudentGroups } from '../../utils/studentGrouping';

export default function Departments() {
  const [departments, setDepartments] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const [showModal, setShowModal] = useState(false);
  const [isEditMode, setIsEditMode] = useState(false);
  const [currentDept, setCurrentDept] = useState({ id: null, code: '', name: '', description: '', isActive: true });

  const [toast, setToast] = useState({ show: false, msg: '', type: 'success' });
  const showToast = (msg, type = 'success') => {
    setToast({ show: true, msg, type });
    setTimeout(() => setToast({ show: false, msg: '', type: 'success' }), 3000);
  };

  const fetchDepartments = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const items = await getDepartments();
      setDepartments(items);
    } catch (err) {
      setError(err?.response?.data?.message || err.message || 'Không thể tải danh sách khoa/bộ môn');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchDepartments();
  }, [fetchDepartments]);

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    if (!q) return departments;
    return departments.filter((d) =>
      `${d.code || ''} ${d.name || ''} ${d.description || ''}`.toLowerCase().includes(q)
    );
  }, [departments, search]);

  useEffect(() => {
    setPage(1);
  }, [search]);

  const { pagedGroups: pagedDepartments, meta } = useMemo(
    () => paginateStudentGroups(filtered, page, 12),
    [filtered, page]
  );

  const openAddModal = () => {
    setIsEditMode(false);
    setCurrentDept({ id: null, code: '', name: '', description: '', isActive: true });
    setShowModal(true);
  };

  const openEditModal = (dept) => {
    setIsEditMode(true);
    setCurrentDept({ ...dept });
    setShowModal(true);
  };

  const handleInputChange = (e) => {
    const { name, value } = e.target;
    setCurrentDept((prev) => ({ ...prev, [name]: value }));
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    try {
      if (isEditMode) {
        await updateDepartment(currentDept.id, {
          name: currentDept.name,
          description: currentDept.description || null,
          isActive: Boolean(currentDept.isActive),
        });
        showToast('Cập nhật khoa/bộ môn thành công!');
      } else {
        await createDepartment({
          code: currentDept.code,
          name: currentDept.name,
          description: currentDept.description || null,
          isActive: true,
        });
        showToast('Thêm khoa/bộ môn thành công!');
      }
      setShowModal(false);
      fetchDepartments();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Lỗi khi lưu khoa/bộ môn', 'error');
    }
  };

  const handleDelete = async (id) => {
    if (!window.confirm('Bạn có chắc muốn xóa khoa này không?')) return;
    try {
      await deleteDepartment(id);
      showToast('Xóa khoa thành công!');
      fetchDepartments();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Lỗi khi xóa khoa', 'error');
    }
  };

  return (
    <div className="page">
      <div className="ph">
        <div>
          <div className="ph-title">Khoa / Bộ môn</div>
          <div className="ph-sub">{filtered.length} khoa / bộ môn</div>
        </div>
        <button className="btn btn-blue btn-sm" onClick={openAddModal}>
          + Thêm khoa mới
        </button>
      </div>

      <div className="filter-bar">
        <input
          className="fc"
          style={{ maxWidth: 280 }}
          placeholder="Tìm theo mã khoa, tên khoa..."
          value={search}
          onChange={(e) => setSearch(e.target.value)}
        />
      </div>

      <div className="card">
        {loading && <p style={{ padding: 20 }}>Đang tải dữ liệu...</p>}
        {error && (
          <p style={{ padding: 20, color: 'red' }}>
            <XCircle className="w-4 h-4 inline-block mr-2" /> {error}
          </p>
        )}
        {!loading && !error && pagedDepartments.length === 0 && (
          <p style={{ padding: 20 }}>Không có khoa nào phù hợp.</p>
        )}
        {!loading && !error && pagedDepartments.length > 0 && (
          <>
            <table className="tbl">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Mã khoa</th>
                  <th>Tên khoa</th>
                  <th>Mô tả</th>
                  <th>Trạng thái</th>
                  <th>Thao tác</th>
                </tr>
              </thead>
              <tbody>
                {pagedDepartments.map((dept, idx) => (
                  <tr key={dept.id}>
                    <td>{(meta.pageNumber - 1) * meta.pageSize + idx + 1}</td>
                    <td style={{ fontWeight: 700, color: 'var(--blue)' }}>{dept.code}</td>
                    <td>{dept.name}</td>
                    <td>{dept.description || '—'}</td>
                    <td>
                      {dept.isActive ? (
                        <span className="badge b-green">Hoạt động</span>
                      ) : (
                        <span className="badge b-gray">Tạm ngưng</span>
                      )}
                    </td>
                    <td style={{ display: 'flex', gap: 6 }}>
                      <button className="btn btn-ghost btn-xs" onClick={() => openEditModal(dept)}>Sửa</button>
                      <button className="btn btn-danger btn-xs" onClick={() => handleDelete(dept.id)}>Xóa</button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
            <PaginationBar meta={meta} onPageChange={setPage} />
          </>
        )}
      </div>

      {showModal && (
        <div className="ov open">
          <div className="modal" style={{ width: 420 }}>
            <div className="modal-hd">
              <span className="modal-title">
                {isEditMode ? (
                  <>
                    <Edit className="w-4 h-4 inline-block mr-2" /> Sửa thông tin Khoa
                  </>
                ) : (
                  <>
                    <Plus className="w-4 h-4 inline-block mr-2" /> Thêm Khoa mới
                  </>
                )}
              </span>
              <button className="close-btn" onClick={() => setShowModal(false)}>×</button>
            </div>
            <form onSubmit={handleSubmit}>
              <div className="modal-body">
                <div className="fg">
                  <label className="fl">Mã khoa (*)</label>
                  <input
                    className="fc"
                    name="code"
                    value={currentDept.code}
                    onChange={handleInputChange}
                    required
                    disabled={isEditMode}
                    placeholder="VD: CNTT"
                  />
                </div>
                <div className="fg">
                  <label className="fl">Tên khoa (*)</label>
                  <input
                    className="fc"
                    name="name"
                    value={currentDept.name}
                    onChange={handleInputChange}
                    required
                    placeholder="VD: Công nghệ Thông tin"
                  />
                </div>
                <div className="fg">
                  <label className="fl">Mô tả</label>
                  <textarea
                    className="fc"
                    name="description"
                    value={currentDept.description || ''}
                    onChange={handleInputChange}
                    placeholder="Nhập mô tả khoa..."
                    rows="3"
                  />
                </div>
              </div>
              <div className="modal-ft">
                <button type="button" className="btn btn-ghost" onClick={() => setShowModal(false)}>
                  Hủy
                </button>
                <button type="submit" className="btn btn-blue">
                  <Save className="w-4 h-4 inline-block mr-2" /> Lưu
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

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
    </div>
  );
}
