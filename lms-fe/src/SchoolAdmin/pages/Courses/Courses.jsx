import React, { useState, useEffect, useCallback, useMemo } from 'react';
import { Plus, Edit, CheckCircle2, XCircle, AlertTriangle, Save } from 'lucide-react';
import {
  getCourses,
  getDepartments,
  createCourse,
  updateCourse,
  deleteCourse,
} from '../../schoolAdminApi';
import PaginationBar from '../../components/PaginationBar';
import { paginateStudentGroups } from '../../utils/studentGrouping';

export default function Courses() {
  const [courses, setCourses] = useState([]);
  const [departments, setDepartments] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [search, setSearch] = useState('');
  const [deptFilter, setDeptFilter] = useState('');
  const [page, setPage] = useState(1);

  const [showModal, setShowModal] = useState(false);
  const [isEditMode, setIsEditMode] = useState(false);
  const [currentCourse, setCurrentCourse] = useState({
    id: null,
    code: '',
    name: '',
    credits: 3,
    theoryPeriods: 30,
    practicePeriods: 15,
    description: '',
    departmentId: '',
  });

  const [toast, setToast] = useState({ show: false, msg: '', type: 'success' });
  const showToast = (msg, type = 'success') => {
    setToast({ show: true, msg, type });
    setTimeout(() => setToast({ show: false, msg: '', type: 'success' }), 3000);
  };

  const fetchData = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const [crs, depts] = await Promise.all([getCourses(), getDepartments()]);
      setCourses(crs);
      setDepartments(depts);
    } catch (err) {
      setError(err?.response?.data?.message || err.message || 'Không thể tải danh sách môn học');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchData();
  }, [fetchData]);

  const deptNameByNumericId = useMemo(() => {
    const map = new Map();
    departments.forEach((d) => map.set(Number(d.numericId), d.name));
    return map;
  }, [departments]);

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    return courses.filter((c) => {
      if (deptFilter && String(c.departmentId) !== String(deptFilter)) return false;
      if (!q) return true;
      return `${c.code || ''} ${c.name || ''} ${c.description || ''}`.toLowerCase().includes(q);
    });
  }, [courses, search, deptFilter]);

  useEffect(() => {
    setPage(1);
  }, [search, deptFilter]);

  const { pagedGroups: pagedCourses, meta } = useMemo(
    () => paginateStudentGroups(filtered, page, 12),
    [filtered, page]
  );

  const openAddModal = () => {
    setIsEditMode(false);
    setCurrentCourse({
      id: null,
      code: '',
      name: '',
      credits: 3,
      theoryPeriods: 30,
      practicePeriods: 15,
      description: '',
      departmentId: departments.length > 0 ? departments[0].numericId : '',
    });
    setShowModal(true);
  };

  const openEditModal = (course) => {
    setIsEditMode(true);
    setCurrentCourse({
      ...course,
      departmentId: course.departmentId || '',
      theoryPeriods: course.theoryPeriods ?? 30,
      practicePeriods: course.practicePeriods ?? 15,
      description: course.description || '',
    });
    setShowModal(true);
  };

  const handleInputChange = (e) => {
    const { name, value } = e.target;
    setCurrentCourse((prev) => ({ ...prev, [name]: value }));
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    const theory = parseInt(currentCourse.theoryPeriods, 10) || 0;
    const practice = parseInt(currentCourse.practicePeriods, 10) || 0;
    try {
      if (isEditMode) {
        await updateCourse(currentCourse.id, {
          departmentId: currentCourse.departmentId ? parseInt(currentCourse.departmentId, 10) : null,
          name: currentCourse.name,
          credits: parseInt(currentCourse.credits, 10),
          totalPeriods: Math.max(1, theory + practice),
          theoryPeriods: theory,
          practicePeriods: practice,
          description: currentCourse.description || null,
        });
        showToast('Cập nhật môn học thành công!', 'success');
      } else {
        await createCourse({
          departmentId: currentCourse.departmentId ? parseInt(currentCourse.departmentId, 10) : null,
          code: currentCourse.code,
          name: currentCourse.name,
          credits: parseInt(currentCourse.credits, 10),
          totalPeriods: Math.max(1, theory + practice),
          theoryPeriods: theory,
          practicePeriods: practice,
          description: currentCourse.description || null,
          isActive: true,
        });
        showToast('Thêm môn học thành công!', 'success');
      }
      setShowModal(false);
      fetchData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Lỗi khi lưu môn học', 'error');
    }
  };

  const handleDelete = async (id) => {
    if (!window.confirm('Bạn có chắc muốn xóa môn học này không?')) return;
    try {
      await deleteCourse(id);
      showToast('Xóa môn học thành công!', 'success');
      fetchData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Xóa môn học thất bại', 'error');
    }
  };

  return (
    <div className="page">
      <div className="ph">
        <div>
          <div className="ph-title">Quản lý Môn học</div>
          <div className="ph-sub">{filtered.length} môn học trong chương trình đào tạo</div>
        </div>
        <button className="btn btn-blue btn-sm" onClick={openAddModal}>
          + Thêm môn học
        </button>
      </div>

      <div className="filter-bar">
        <input
          className="fc"
          style={{ maxWidth: 260 }}
          placeholder="Tìm theo mã môn, tên môn..."
          value={search}
          onChange={(e) => setSearch(e.target.value)}
        />
        <select className="fc" style={{ maxWidth: 210 }} value={deptFilter} onChange={(e) => setDeptFilter(e.target.value)}>
          <option value="">Tất cả khoa</option>
          {departments.map((d) => (
            <option key={d.id} value={d.numericId}>{d.name}</option>
          ))}
        </select>
      </div>

      <div className="card">
        {loading && <p style={{ padding: 20 }}>Đang tải dữ liệu môn học...</p>}
        {error && (
          <p style={{ padding: 20, color: 'red' }}>
            <XCircle className="w-4 h-4 inline-block mr-2" /> {error}
          </p>
        )}
        {!loading && !error && pagedCourses.length === 0 && (
          <p style={{ padding: 20 }}>Không có môn học nào phù hợp.</p>
        )}

        {!loading && !error && pagedCourses.length > 0 && (
          <>
            <table className="tbl">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Mã môn</th>
                  <th>Tên môn</th>
                  <th>Số TC</th>
                  <th>LT / TH</th>
                  <th>Tổng số tiết</th>
                  <th>Thuộc Khoa</th>
                  <th>Thao tác</th>
                </tr>
              </thead>
              <tbody>
                {pagedCourses.map((course, idx) => (
                  <tr key={course.id}>
                    <td>{(meta.pageNumber - 1) * meta.pageSize + idx + 1}</td>
                    <td style={{ fontWeight: 700, color: 'var(--blue)' }}>{course.code}</td>
                    <td style={{ fontWeight: 500 }}>{course.name}</td>
                    <td>{course.credits}</td>
                    <td>{course.theoryPeriods} / {course.practicePeriods}</td>
                    <td style={{ fontWeight: 600 }}>{course.totalPeriods}</td>
                    <td>
                      <span className="badge b-gray">
                        {deptNameByNumericId.get(Number(course.departmentId)) || 'Chung'}
                      </span>
                    </td>
                    <td style={{ display: 'flex', gap: 6 }}>
                      <button className="btn btn-ghost btn-xs" onClick={() => openEditModal(course)}>Sửa</button>
                      <button className="btn btn-danger btn-xs" onClick={() => handleDelete(course.id)}>Xóa</button>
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
          <div className="modal" style={{ width: 520 }}>
            <div className="modal-hd">
              <span className="modal-title">
                {isEditMode ? (
                  <>
                    <Edit className="w-4 h-4 inline-block mr-2" /> Sửa thông tin Môn học
                  </>
                ) : (
                  <>
                    <Plus className="w-4 h-4 inline-block mr-2" /> Thêm Môn học mới
                  </>
                )}
              </span>
              <button className="close-btn" onClick={() => setShowModal(false)}>×</button>
            </div>
            <form onSubmit={handleSubmit}>
              <div className="modal-body">
                <div className="grid2">
                  <div className="fg">
                    <label className="fl">Mã môn (*)</label>
                    <input
                      className="fc"
                      name="code"
                      value={currentCourse.code}
                      onChange={handleInputChange}
                      required
                      disabled={isEditMode}
                      placeholder="VD: INT101"
                    />
                  </div>
                  <div className="fg">
                    <label className="fl">Tên môn học (*)</label>
                    <input
                      className="fc"
                      name="name"
                      value={currentCourse.name}
                      onChange={handleInputChange}
                      required
                      placeholder="VD: Lập trình Web"
                    />
                  </div>
                </div>

                <div className="fg">
                  <label className="fl">Thuộc Khoa / Bộ môn</label>
                  <select
                    className="fc"
                    name="departmentId"
                    value={currentCourse.departmentId}
                    onChange={handleInputChange}
                  >
                    <option value="">-- Không phân khoa --</option>
                    {departments.map((dept) => (
                      <option key={dept.id} value={dept.numericId}>
                        {dept.name} ({dept.code})
                      </option>
                    ))}
                  </select>
                </div>

                <div className="grid3">
                  <div className="fg">
                    <label className="fl">Số Tín chỉ (*)</label>
                    <input
                      type="number"
                      className="fc"
                      name="credits"
                      value={currentCourse.credits}
                      min="1"
                      max="20"
                      onChange={handleInputChange}
                      required
                    />
                  </div>
                  <div className="fg">
                    <label className="fl">Tiết Lý thuyết</label>
                    <input
                      type="number"
                      className="fc"
                      name="theoryPeriods"
                      value={currentCourse.theoryPeriods}
                      min="0"
                      onChange={handleInputChange}
                      required
                    />
                  </div>
                  <div className="fg">
                    <label className="fl">Tiết Thực hành</label>
                    <input
                      type="number"
                      className="fc"
                      name="practicePeriods"
                      value={currentCourse.practicePeriods}
                      min="0"
                      onChange={handleInputChange}
                      required
                    />
                  </div>
                </div>

                <div className="fg">
                  <label className="fl">Mô tả môn học</label>
                  <textarea
                    className="fc"
                    name="description"
                    value={currentCourse.description || ''}
                    onChange={handleInputChange}
                    placeholder="Mô tả tóm tắt..."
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
