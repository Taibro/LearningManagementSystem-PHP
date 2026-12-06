import React, { useState, useEffect, useCallback, useMemo } from 'react';
import { Link } from 'react-router-dom';
import { GraduationCap, Save, Ban, Pencil, Trash2 } from 'lucide-react';
import {
  getClasses,
  getCatalogCourses,
  getCatalogSemesters,
  getCatalogTeachers,
  getBranches,
  createClass,
  updateClass,
  deleteClass,
  cancelClass,
} from '../../schoolAdminApi';
import PaginationBar from '../../components/PaginationBar';
import { paginateStudentGroups } from '../../utils/studentGrouping';

const DAY_LABELS = { 2: 'T2', 3: 'T3', 4: 'T4', 5: 'T5', 6: 'T6', 7: 'T7', 8: 'CN' };

export default function Classes() {
  const [classes, setClasses] = useState([]);
  const [courses, setCourses] = useState([]);
  const [semesters, setSemesters] = useState([]);
  const [teachers, setTeachers] = useState([]);
  const [branches, setBranches] = useState([]);
  const [toast, setToast] = useState(null);

  const [search, setSearch] = useState('');
  const [semesterFilter, setSemesterFilter] = useState('');
  const [statusFilter, setStatusFilter] = useState('');
  const [page, setPage] = useState(1);

  const [cModal, setCModal] = useState(false);
  const [editClassModal, setEditClassModal] = useState(null);
  const [saving, setSaving] = useState(false);
  const [currentClass, setCurrentClass] = useState({
    code: '',
    name: '',
    courseId: '',
    semesterId: '',
    teacherId: '',
    preferredBranchId: '',
    maxStudents: 40,
    autoSchedule: true,
    sessionsPerWeek: 1,
    periodsPerSession: 3,
    effectiveFrom: new Date().toISOString().slice(0, 10),
    notes: '',
  });

  const [editForm, setEditForm] = useState({
    name: '',
    teacherId: '',
    maxStudents: 40,
    status: 'OPEN',
    notes: '',
  });

  const showToast = (msg, type = 'success') => {
    setToast({ msg, type });
    setTimeout(() => setToast(null), 3500);
  };

  const loadData = useCallback(async () => {
    try {
      const [cls, crs, sems, tch, brs] = await Promise.all([
        getClasses().catch(() => []),
        getCatalogCourses().catch(() => []),
        getCatalogSemesters().catch(() => []),
        getCatalogTeachers().catch(() => []),
        getBranches().catch(() => []),
      ]);
      setClasses(cls);
      setCourses(crs);
      setSemesters(sems);
      setTeachers(tch);
      setBranches(brs);
    } catch {
      showToast('Lỗi tải dữ liệu lớp học!', 'error');
    }
  }, []);

  useEffect(() => {
    loadData();
  }, [loadData]);

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    return classes.filter((c) => {
      if (semesterFilter && c.semester?.id !== semesterFilter) return false;
      if (statusFilter && c.status !== statusFilter) return false;
      if (!q) return true;
      const text = `${c.code || ''} ${c.name || ''} ${c.course?.name || ''} ${c.course?.code || ''} ${c.teacher?.fullName || ''}`.toLowerCase();
      return text.includes(q);
    });
  }, [classes, search, semesterFilter, statusFilter]);

  useEffect(() => {
    setPage(1);
  }, [search, semesterFilter, statusFilter]);

  const { pagedGroups: pagedClasses, meta } = useMemo(
    () => paginateStudentGroups(filtered, page, 12),
    [filtered, page]
  );

  const generateClassCode = (cId, sId) => {
    if (!cId || !sId) return '';
    const course = courses.find((c) => c.id === cId);
    const semester = semesters.find((s) => s.id === sId);
    if (!course || !semester) return '';
    const existingCount = classes.filter((c) => c.course?.id === cId && c.semester?.id === sId).length;
    const seq = String(existingCount + 1).padStart(2, '0');
    return `${course.code}-${semester.code}-${seq}`;
  };

  const handleCourseSemesterChange = (field, value) => {
    const updated = { ...currentClass, [field]: value };
    updated.code = generateClassCode(updated.courseId, updated.semesterId);
    setCurrentClass(updated);
  };

  const handleCreateClass = async () => {
    if (!currentClass.semesterId || !currentClass.courseId || !currentClass.code) {
      showToast('Vui lòng chọn môn học, học kỳ và nhập mã lớp!', 'error');
      return;
    }

    setSaving(true);
    try {
      await createClass({
        semesterId: currentClass.semesterId,
        courseId: currentClass.courseId,
        code: currentClass.code,
        name: currentClass.name || null,
        maxStudents: Number(currentClass.maxStudents),
        teacherId: currentClass.teacherId || null,
        preferredBranchId: currentClass.preferredBranchId || null,
        autoSchedule: Boolean(currentClass.autoSchedule),
        sessionsPerWeek: Number(currentClass.sessionsPerWeek),
        periodsPerSession: Number(currentClass.periodsPerSession),
        effectiveFrom: currentClass.autoSchedule ? currentClass.effectiveFrom : null,
        notes: currentClass.notes || null,
      });

      showToast('Tạo lớp học phần và tự động xếp lịch thành công!');
      setCModal(false);
      loadData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể tạo lớp học phần!', 'error');
    } finally {
      setSaving(false);
    }
  };

  const openEditModal = (cls) => {
    setEditClassModal(cls);
    setEditForm({
      name: cls.name || cls.course?.name || '',
      teacherId: cls.teacher?.id || '',
      maxStudents: cls.maxStudents || 40,
      status: cls.status || 'OPEN',
      notes: cls.notes || '',
    });
  };

  const handleUpdateClass = async () => {
    if (!editClassModal) return;
    setSaving(true);
    try {
      await updateClass(editClassModal.id, {
        name: editForm.name || null,
        teacherId: editForm.teacherId || null,
        maxStudents: Number(editForm.maxStudents),
        status: editForm.status,
        notes: editForm.notes || null,
      });
      showToast('Cập nhật lớp học phần thành công!');
      setEditClassModal(null);
      loadData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể cập nhật lớp!', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleCancelClass = async (cls) => {
    if (!window.confirm(`Hủy lớp học phần ${cls.code}? Tất cả sinh viên đang học sẽ được rút lớp và nhận thông báo.`)) {
      return;
    }
    try {
      const res = await cancelClass(cls.id);
      showToast(`Đã hủy lớp ${cls.code} (rút ${res.droppedStudents ?? 0} sinh viên).`);
      loadData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể hủy lớp!', 'error');
    }
  };

  const handleDeleteClass = async (cls) => {
    if (!window.confirm(`Xóa vĩnh viễn lớp học phần ${cls.code}?`)) return;
    try {
      await deleteClass(cls.id);
      showToast(`Đã xóa lớp ${cls.code}!`);
      loadData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể xóa lớp!', 'error');
    }
  };

  const openModal = () => {
    const defaultSem = semesters.find((s) => s.isCurrent)?.id || semesters[0]?.id || '';
    const defaultCourse = courses[0]?.id || '';
    setCurrentClass({
      code: generateClassCode(defaultCourse, defaultSem),
      name: '',
      courseId: defaultCourse,
      semesterId: defaultSem,
      teacherId: '',
      preferredBranchId: branches[0]?.id || '',
      maxStudents: 40,
      autoSchedule: true,
      sessionsPerWeek: 1,
      periodsPerSession: 3,
      effectiveFrom: new Date().toISOString().slice(0, 10),
      notes: '',
    });
    setCModal(true);
  };

  const renderStatusBadge = (status) => {
    if (status === 'OPEN') return <span className="badge b-green">MỞ ĐĂNG KÝ</span>;
    if (status === 'ONGOING' || status === 'IN_PROGRESS') return <span className="badge b-blue">ĐANG HỌC</span>;
    if (status === 'COMPLETED') return <span className="badge b-gray">ĐÃ KẾT THÚC</span>;
    if (status === 'CANCELLED') return <span className="badge b-red">ĐÃ HỦY</span>;
    return <span className="badge b-amber">{status}</span>;
  };

  return (
    <div className="page" style={{ position: 'relative' }}>
      {toast && (
        <div className={`toast ${toast.type === 'success' ? 'toast-ok' : 'toast-err'}`}>
          {toast.msg}
        </div>
      )}

      <div className="ph">
        <div>
          <div className="ph-title">Quản lý Lớp học phần</div>
          <div className="ph-sub">{filtered.length} lớp học phần · Tạo lớp, sửa, hủy lớp &amp; xếp lịch tự động</div>
        </div>
        <div style={{ display: 'flex', gap: 8 }}>
          <Link to="/batch-scheduling" className="btn btn-ghost" style={{ border: '1px solid #cbd5e1', textDecoration: 'none' }}>
            Xếp lịch hàng loạt →
          </Link>
          <button className="btn btn-blue" onClick={openModal}>+ Tạo lớp học</button>
        </div>
      </div>

      <div className="filter-bar">
        <input
          className="fc"
          style={{ maxWidth: 260 }}
          placeholder="Tìm mã LHP, tên môn, giảng viên..."
          value={search}
          onChange={(e) => setSearch(e.target.value)}
        />
        <select className="fc" style={{ maxWidth: 210 }} value={semesterFilter} onChange={(e) => setSemesterFilter(e.target.value)}>
          <option value="">Tất cả học kỳ</option>
          {semesters.map((s) => (
            <option key={s.id} value={s.id}>{s.name} ({s.code})</option>
          ))}
        </select>
        <select className="fc" style={{ maxWidth: 170 }} value={statusFilter} onChange={(e) => setStatusFilter(e.target.value)}>
          <option value="">Tất cả trạng thái</option>
          <option value="OPEN">Mở đăng ký</option>
          <option value="ONGOING">Đang học</option>
          <option value="COMPLETED">Đã kết thúc</option>
          <option value="CANCELLED">Đã hủy</option>
        </select>
      </div>

      <div className="card">
        {classes.length === 0 ? (
          <div className="card-body" style={{ textAlign: 'center', padding: '50px', color: 'var(--muted)' }}>
            <div style={{ fontSize: '48px', marginBottom: '12px' }}>
              <GraduationCap className="w-8 h-8 inline-block" />
            </div>
            <div style={{ fontSize: '16px', fontWeight: 700, marginBottom: '8px' }}>Chưa có lớp học nào</div>
            <button className="btn btn-blue" style={{ marginTop: '16px' }} onClick={openModal}>
              + Tạo lớp đầu tiên
            </button>
          </div>
        ) : (
          <>
            <table className="tbl">
              <thead>
                <tr>
                  <th>Mã lớp</th>
                  <th>Môn học</th>
                  <th>Học kỳ</th>
                  <th>Giảng viên</th>
                  <th>Lịch học</th>
                  <th>Sĩ số</th>
                  <th>Trạng thái</th>
                  <th style={{ width: 200 }}>Thao tác</th>
                </tr>
              </thead>
              <tbody>
                {pagedClasses.length === 0 ? (
                  <tr><td colSpan="8" style={{ textAlign: 'center', padding: 20 }}>Không tìm thấy lớp học phù hợp</td></tr>
                ) : (
                  pagedClasses.map((c) => (
                    <tr key={c.id}>
                      <td style={{ fontFamily: 'monospace', fontSize: 12, color: 'var(--blue)', fontWeight: 700 }}>{c.code}</td>
                      <td>
                        <div style={{ fontWeight: 600 }}>{c.course?.name || c.name}</div>
                        <div style={{ fontSize: 11, color: 'var(--muted)' }}>{c.course?.code}</div>
                      </td>
                      <td>{c.semester?.code || c.semester?.name}</td>
                      <td>{c.teacher?.fullName || <span className="badge b-gray">Chưa phân công</span>}</td>
                      <td style={{ fontSize: 12 }}>
                        {(c.schedules || []).map((s) => `${DAY_LABELS[s.dayOfWeek] || s.dayOfWeek} (T${s.startPeriod}-${s.endPeriod} @ ${s.roomCode})`).join(', ') || '—'}
                      </td>
                      <td>
                        <span style={{ fontWeight: 700, color: c.enrolledCount >= c.maxStudents ? 'var(--red)' : 'var(--blue)' }}>
                          {c.enrolledCount ?? 0}
                        </span>
                        <span style={{ color: 'var(--muted)' }}>/{c.maxStudents}</span>
                      </td>
                      <td>{renderStatusBadge(c.status)}</td>
                      <td>
                        <div style={{ display: 'flex', gap: 5, flexWrap: 'wrap' }}>
                          <button className="btn btn-outline btn-xs" onClick={() => openEditModal(c)} title="Sửa lớp">
                            <Pencil size={12} className="inline-block mr-1" /> Sửa
                          </button>
                          {c.status !== 'CANCELLED' && (
                            <button className="btn btn-ghost btn-xs" onClick={() => handleCancelClass(c)} title="Hủy mở lớp">
                              <Ban size={12} className="inline-block mr-1" /> Hủy
                            </button>
                          )}
                          <button className="btn btn-danger btn-xs" onClick={() => handleDeleteClass(c)} title="Xóa lớp">
                            <Trash2 size={12} />
                          </button>
                        </div>
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
            <PaginationBar meta={meta} onPageChange={setPage} />
          </>
        )}
      </div>

      {cModal && (
        <div className="ov open">
          <div className="modal" style={{ maxHeight: '90vh', overflowY: 'auto', width: 580 }}>
            <div className="modal-hd">
              <span className="modal-title">
                <GraduationCap className="w-4 h-4 inline-block mr-2" /> Tạo Lớp học phần mới
              </span>
              <button className="close-btn" onClick={() => setCModal(false)}>×</button>
            </div>
            <div className="modal-body">
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Môn học (*)</label>
                  <select className="fc" value={currentClass.courseId} onChange={(e) => handleCourseSemesterChange('courseId', e.target.value)}>
                    <option value="">-- Chọn Môn học --</option>
                    {courses.map((c) => <option key={c.id} value={c.id}>{c.name} ({c.code})</option>)}
                  </select>
                </div>
                <div className="fg">
                  <label className="fl">Học kỳ (*)</label>
                  <select className="fc" value={currentClass.semesterId} onChange={(e) => handleCourseSemesterChange('semesterId', e.target.value)}>
                    <option value="">-- Chọn Học kỳ --</option>
                    {semesters.map((s) => <option key={s.id} value={s.id}>{s.name} ({s.code})</option>)}
                  </select>
                </div>
              </div>

              <div className="grid2">
                <div className="fg">
                  <label className="fl">Mã lớp (*)</label>
                  <input className="fc" value={currentClass.code} onChange={(e) => setCurrentClass({ ...currentClass, code: e.target.value })} placeholder="VD: INT101-HK2-01" />
                </div>
                <div className="fg">
                  <label className="fl">Sĩ số tối đa (*)</label>
                  <input type="number" className="fc" min="1" max="500" value={currentClass.maxStudents} onChange={(e) => setCurrentClass({ ...currentClass, maxStudents: e.target.value })} />
                </div>
              </div>

              <div className="grid2">
                <div className="fg">
                  <label className="fl">Giảng viên (để trống = Tự động xếp)</label>
                  <select className="fc" value={currentClass.teacherId} onChange={(e) => setCurrentClass({ ...currentClass, teacherId: e.target.value })}>
                    <option value="">-- Tự động phân công (Min-Load) --</option>
                    {teachers.map((t) => <option key={t.id} value={t.id}>{t.teacherCode} - {t.fullName}</option>)}
                  </select>
                </div>
                <div className="fg">
                  <label className="fl">Cơ sở ưu tiên</label>
                  <select className="fc" value={currentClass.preferredBranchId} onChange={(e) => setCurrentClass({ ...currentClass, preferredBranchId: e.target.value })}>
                    <option value="">-- Bất kỳ --</option>
                    {branches.map((b) => <option key={b.id} value={b.id}>{b.name}</option>)}
                  </select>
                </div>
              </div>

              <div className="fg" style={{ display: 'flex', alignItems: 'center', gap: 10 }}>
                <input type="checkbox" checked={currentClass.autoSchedule} onChange={(e) => setCurrentClass({ ...currentClass, autoSchedule: e.target.checked })} />
                <label>Tự động tìm phòng &amp; xếp thời khóa biểu không xung đột</label>
              </div>

              {currentClass.autoSchedule && (
                <div className="grid3">
                  <div className="fg">
                    <label className="fl">Ngày bắt đầu học (*)</label>
                    <input type="date" className="fc" value={currentClass.effectiveFrom} onChange={(e) => setCurrentClass({ ...currentClass, effectiveFrom: e.target.value })} />
                  </div>
                  <div className="fg">
                    <label className="fl">Số buổi / tuần</label>
                    <input type="number" className="fc" min="1" max="6" value={currentClass.sessionsPerWeek} onChange={(e) => setCurrentClass({ ...currentClass, sessionsPerWeek: e.target.value })} />
                  </div>
                  <div className="fg">
                    <label className="fl">Số tiết / buổi</label>
                    <input type="number" className="fc" min="1" max="5" value={currentClass.periodsPerSession} onChange={(e) => setCurrentClass({ ...currentClass, periodsPerSession: e.target.value })} />
                  </div>
                </div>
              )}

              <div className="fg">
                <label className="fl">Ghi chú</label>
                <textarea className="fc" rows="2" value={currentClass.notes} onChange={(e) => setCurrentClass({ ...currentClass, notes: e.target.value })} placeholder="Ghi chú lớp học phần..." />
              </div>
            </div>
            <div className="modal-ft">
              <button className="btn btn-ghost" onClick={() => setCModal(false)}>Hủy</button>
              <button className="btn btn-blue" onClick={handleCreateClass} disabled={saving}>
                <Save className="w-4 h-4 inline-block mr-2" /> {saving ? 'Đang tạo...' : 'Tạo lớp học'}
              </button>
            </div>
          </div>
        </div>
      )}

      {editClassModal && (
        <div className="ov open">
          <div className="modal" style={{ width: 520 }}>
            <div className="modal-hd">
              <span className="modal-title">Cập nhật lớp {editClassModal.code}</span>
              <button className="close-btn" onClick={() => setEditClassModal(null)}>×</button>
            </div>
            <div className="modal-body">
              <div className="fg">
                <label className="fl">Tên lớp</label>
                <input className="fc" value={editForm.name} onChange={(e) => setEditForm({ ...editForm, name: e.target.value })} />
              </div>
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Giảng viên phụ trách</label>
                  <select className="fc" value={editForm.teacherId} onChange={(e) => setEditForm({ ...editForm, teacherId: e.target.value })}>
                    <option value="">-- Chưa phân công --</option>
                    {teachers.map((t) => <option key={t.id} value={t.id}>{t.teacherCode} - {t.fullName}</option>)}
                  </select>
                </div>
                <div className="fg">
                  <label className="fl">Sĩ số tối đa</label>
                  <input type="number" className="fc" min="1" max="500" value={editForm.maxStudents} onChange={(e) => setEditForm({ ...editForm, maxStudents: e.target.value })} />
                </div>
              </div>
              <div className="fg">
                <label className="fl">Trạng thái lớp</label>
                <select className="fc" value={editForm.status} onChange={(e) => setEditForm({ ...editForm, status: e.target.value })}>
                  <option value="OPEN">OPEN (Mở đăng ký)</option>
                  <option value="ONGOING">ONGOING (Đang học)</option>
                  <option value="COMPLETED">COMPLETED (Đã kết thúc)</option>
                  <option value="CANCELLED">CANCELLED (Đã hủy)</option>
                </select>
              </div>
              <div className="fg">
                <label className="fl">Ghi chú</label>
                <textarea className="fc" rows="2" value={editForm.notes} onChange={(e) => setEditForm({ ...editForm, notes: e.target.value })} />
              </div>
            </div>
            <div className="modal-ft">
              <button className="btn btn-ghost" onClick={() => setEditClassModal(null)}>Hủy</button>
              <button className="btn btn-blue" onClick={handleUpdateClass} disabled={saving}>
                <Save className="w-4 h-4 inline-block mr-1" /> {saving ? 'Đang lưu...' : 'Lưu thay đổi'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
