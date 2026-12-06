import React, { useState, useEffect, useMemo, useCallback } from 'react';
import { Users, Plus, Pencil, Trash2, Save } from 'lucide-react';
import PaginationBar from '../../components/PaginationBar';
import StudentGroupCard from '../../components/StudentGroupedView';
import { groupRecordsByStudent, paginateStudentGroups } from '../../utils/studentGrouping';
import {
  getEnrollments,
  getStudents,
  getClasses,
  createEnrollment,
  updateEnrollment,
  deleteEnrollment,
} from '../../schoolAdminApi';

const STATUS_BADGE = {
  ENROLLED: { label: 'Đang học', cls: 'b-green' },
  COMPLETED: { label: 'Hoàn thành', cls: 'b-blue' },
  DROPPED: { label: 'Đã hủy', cls: 'b-gray' },
};

const TYPE_LABEL = {
  NORMAL: 'Đăng ký mới',
  RETAKE: 'Học lại',
  IMPROVE: 'Học cải thiện',
};

export default function Enrollments() {
  const [enrollments, setEnrollments] = useState([]);
  const [students, setStudents] = useState([]);
  const [classes, setClasses] = useState([]);
  const [search, setSearch] = useState('');
  const [statusFilter, setStatusFilter] = useState('');
  const [page, setPage] = useState(1);
  const [expandedMap, setExpandedMap] = useState({});
  const [loading, setLoading] = useState(true);
  const [toast, setToast] = useState(null);

  const [addOpen, setAddOpen] = useState(false);
  const [addForm, setAddForm] = useState({ studentId: '', classId: '', enrollmentType: 'NORMAL', notes: '' });
  const [editItem, setEditItem] = useState(null);
  const [editForm, setEditForm] = useState({
    status: 'ENROLLED',
    attendanceScore: '',
    regularScore1: '',
    midtermScore: '',
    finalScore: '',
    notes: '',
  });
  const [saving, setSaving] = useState(false);

  const showToast = (msg, type = 'success') => {
    setToast({ msg, type });
    setTimeout(() => setToast(null), 3500);
  };

  const loadData = useCallback(() => {
    setLoading(true);
    Promise.all([
      getEnrollments().catch(() => []),
      getStudents().catch(() => []),
      getClasses().catch(() => []),
    ])
      .then(([enList, stList, clsList]) => {
        setEnrollments(Array.isArray(enList) ? enList : []);
        setStudents(Array.isArray(stList) ? stList : []);
        setClasses(Array.isArray(clsList) ? clsList : []);
      })
      .finally(() => setLoading(false));
  }, []);

  useEffect(() => {
    loadData();
  }, [loadData]);

  const normalized = useMemo(
    () =>
      enrollments.map((en) => ({
        ...en,
        id: en.enrollments_id || en.id,
        studentId: en.student_id || en.student?.id || '',
        studentCode: en.student?.student_code || `SV#${en.student_id || '?'}`,
        studentName: en.student?.user?.full_name || en.student?.full_name || en.student?.student_code || `Sinh viên #${en.student_id || '?'}`,
        classCode: en.class?.code || `Class #${en.class_id}`,
        courseName: en.class?.course?.name || en.class?.name || '—',
        credits: en.class?.course?.credits ?? en.credits ?? '—',
        enrollmentType: en.enrollment_type || 'NORMAL',
        enrolledAt: en.enrolled_at || en.created_at,
        totalDisplay: en.final_grade_10 ?? en.total_score ?? null,
      })),
    [enrollments]
  );

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    return normalized.filter((e) => {
      if (statusFilter && e.status !== statusFilter) return false;
      if (!q) return true;
      return (
        String(e.studentCode || '').toLowerCase().includes(q) ||
        String(e.studentName || '').toLowerCase().includes(q) ||
        String(e.classCode || '').toLowerCase().includes(q) ||
        String(e.courseName || '').toLowerCase().includes(q)
      );
    });
  }, [normalized, statusFilter, search]);

  const studentGroups = useMemo(() => groupRecordsByStudent(filtered), [filtered]);
  const { pagedGroups, meta } = useMemo(
    () => paginateStudentGroups(studentGroups, page, 10),
    [studentGroups, page]
  );

  useEffect(() => {
    if (studentGroups.length > 0 && studentGroups.length <= 2) {
      setExpandedMap((prev) => {
        const next = { ...prev };
        studentGroups.forEach((g) => {
          next[g.key] = true;
        });
        return next;
      });
    }
  }, [studentGroups]);

  const toggleAll = (open) => {
    const next = {};
    studentGroups.forEach((g) => {
      next[g.key] = open;
    });
    setExpandedMap(next);
  };

  const formatDate = (dateString) => {
    if (!dateString) return '—';
    return new Date(dateString).toLocaleDateString('vi-VN');
  };

  const openAddModal = () => {
    setAddForm({
      studentId: students[0]?.students_id || students[0]?.id || '',
      classId: classes[0]?.id || '',
      enrollmentType: 'NORMAL',
      notes: '',
    });
    setAddOpen(true);
  };

  const handleCreate = async () => {
    if (!addForm.studentId || !addForm.classId) {
      showToast('Vui lòng chọn sinh viên và lớp học phần!', 'error');
      return;
    }
    setSaving(true);
    try {
      await createEnrollment(addForm);
      showToast('Ghi danh sinh viên vào lớp thành công!');
      setAddOpen(false);
      loadData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể ghi danh sinh viên!', 'error');
    } finally {
      setSaving(false);
    }
  };

  const openEditModal = (en) => {
    setEditItem(en);
    setEditForm({
      status: en.status || 'ENROLLED',
      attendanceScore: en.attendance_score ?? '',
      regularScore1: en.regular_score_1 ?? '',
      midtermScore: en.midterm_score ?? '',
      finalScore: en.final_score ?? '',
      notes: en.notes || '',
    });
  };

  const handleUpdate = async () => {
    if (!editItem) return;
    setSaving(true);
    try {
      const numOrNull = (val) => (val === '' || val === null ? null : Number(val));
      await updateEnrollment(editItem.id, {
        status: editForm.status,
        attendanceScore: numOrNull(editForm.attendanceScore),
        regularScore1: numOrNull(editForm.regularScore1),
        midtermScore: numOrNull(editForm.midtermScore),
        finalScore: numOrNull(editForm.finalScore),
        notes: editForm.notes || null,
      });
      showToast('Cập nhật ghi danh & điểm số thành công!');
      setEditItem(null);
      loadData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể cập nhật ghi danh!', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (en) => {
    if (!window.confirm(`Xóa lượt ghi danh của ${en.studentCode} ở lớp ${en.classCode}?`)) return;
    try {
      await deleteEnrollment(en.id);
      showToast('Đã xóa lượt ghi danh!');
      loadData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể xóa lượt ghi danh!', 'error');
    }
  };

  return (
    <div className="page" style={{ position: 'relative' }}>
      {toast && <div className={`toast ${toast.type === 'success' ? 'toast-ok' : 'toast-err'}`}>{toast.msg}</div>}

      <div className="ph mb6">
        <div>
          <div className="ph-title">Quản lý Đăng ký học phần theo Sinh viên</div>
          <div className="ph-sub">
            Gom nhóm danh sách lớp học phần theo từng sinh viên ({enrollments.length} lượt ghi danh)
          </div>
        </div>
        <button className="btn btn-blue" onClick={openAddModal}>
          <Plus className="w-4 h-4 inline-block mr-1" /> Ghi danh sinh viên
        </button>
      </div>

      <div className="card">
        <div className="card-hd" style={{ flexWrap: 'wrap', gap: 10 }}>
          <div className="card-title">
            <Users className="w-4 h-4 inline-block mr-2" /> {studentGroups.length} sinh viên · {filtered.length} lượt đăng ký
          </div>
          <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap', alignItems: 'center' }}>
            <input
              className="fi"
              style={{ width: 220, padding: '6px 10px' }}
              placeholder="Tìm MSSV, tên SV, mã lớp..."
              value={search}
              onChange={(e) => {
                setSearch(e.target.value);
                setPage(1);
              }}
            />
            <select
              className="fi"
              style={{ width: 150, padding: '6px 10px' }}
              value={statusFilter}
              onChange={(e) => {
                setStatusFilter(e.target.value);
                setPage(1);
              }}
            >
              <option value="">Mọi trạng thái</option>
              <option value="ENROLLED">Đang học</option>
              <option value="COMPLETED">Hoàn thành</option>
              <option value="DROPPED">Đã hủy</option>
            </select>
            <button type="button" className="btn btn-ghost btn-sm" onClick={() => toggleAll(true)}>
              Mở tất cả
            </button>
            <button type="button" className="btn btn-ghost btn-sm" onClick={() => toggleAll(false)}>
              Thu gọn
            </button>
          </div>
        </div>

        <div style={{ padding: 14, display: 'flex', flexDirection: 'column', gap: 10 }}>
          {pagedGroups.length === 0 ? (
            <div style={{ textAlign: 'center', color: 'var(--muted)', padding: 28 }}>
              {loading ? 'Đang tải dữ liệu sinh viên...' : 'Chưa có lượt đăng ký nào phù hợp.'}
            </div>
          ) : (
            pagedGroups.map((group) => {
              const enrolledCnt = group.items.filter((i) => i.status === 'ENROLLED').length;
              const completedCnt = group.items.filter((i) => i.status === 'COMPLETED').length;
              const isExpanded = Boolean(expandedMap[group.key]);

              return (
                <StudentGroupCard
                  key={group.key}
                  group={group}
                  expanded={isExpanded}
                  onToggle={() => setExpandedMap((prev) => ({ ...prev, [group.key]: !prev[group.key] }))}
                  badges={
                    <>
                      <span className="badge b-blue">{group.items.length} lớp</span>
                      {enrolledCnt > 0 && <span className="badge b-green">{enrolledCnt} đang học</span>}
                      {completedCnt > 0 && <span className="badge b-gray">{completedCnt} hoàn thành</span>}
                    </>
                  }
                >
                  <table className="tbl">
                    <thead>
                      <tr>
                        <th>#</th>
                        <th>Lớp / Môn học</th>
                        <th>Hình thức</th>
                        <th>Ngày ĐK</th>
                        <th>Điểm GK</th>
                        <th>Điểm CK</th>
                        <th>Tổng kết</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                      </tr>
                    </thead>
                    <tbody>
                      {group.items.map((en, idx) => {
                        const badge = STATUS_BADGE[en.status] || { label: en.status, cls: 'b-amber' };
                        return (
                          <tr key={en.id || idx}>
                            <td style={{ color: 'var(--muted)' }}>{idx + 1}</td>
                            <td>
                              <div className="mono">{en.classCode}</div>
                              <div style={{ fontSize: 12, color: 'var(--muted)' }}>{en.courseName}</div>
                            </td>
                            <td>
                              <span className="badge b-gray">{TYPE_LABEL[en.enrollmentType] || en.enrollmentType}</span>
                            </td>
                            <td>{formatDate(en.enrolledAt)}</td>
                            <td>{en.midterm_score ?? '—'}</td>
                            <td>{en.final_score ?? '—'}</td>
                            <td style={{ fontWeight: 700, color: 'var(--blue)' }}>{en.totalDisplay ?? '—'}</td>
                            <td>
                              <span className={`badge ${badge.cls}`}>{badge.label}</span>
                            </td>
                            <td>
                              <div style={{ display: 'flex', gap: 5 }}>
                                <button className="btn btn-outline btn-xs" onClick={() => openEditModal(en)} title="Sửa điểm / trạng thái">
                                  <Pencil className="w-3 h-3" />
                                </button>
                                <button className="btn btn-danger btn-xs" onClick={() => handleDelete(en)} title="Xóa ghi danh">
                                  <Trash2 className="w-3 h-3" />
                                </button>
                              </div>
                            </td>
                          </tr>
                        );
                      })}
                    </tbody>
                  </table>
                </StudentGroupCard>
              );
            })
          )}
        </div>
        <PaginationBar meta={meta} onPageChange={setPage} />
      </div>

      {addOpen && (
        <div className="ov open">
          <div className="modal" style={{ width: 520 }}>
            <div className="modal-hd">
              <span className="modal-title">Ghi danh sinh viên vào lớp học phần</span>
              <button className="close-btn" onClick={() => setAddOpen(false)}>×</button>
            </div>
            <div className="modal-body">
              <div className="fg">
                <label className="fl">Sinh viên (*)</label>
                <select className="fc" value={addForm.studentId} onChange={(e) => setAddForm({ ...addForm, studentId: e.target.value })}>
                  <option value="">-- Chọn sinh viên --</option>
                  {students.map((s) => (
                    <option key={s.students_id || s.id} value={s.students_id || s.id}>
                      {s.student_code} — {s.user?.full_name || 'Chưa cập nhật'}
                    </option>
                  ))}
                </select>
              </div>
              <div className="fg">
                <label className="fl">Lớp học phần (*)</label>
                <select className="fc" value={addForm.classId} onChange={(e) => setAddForm({ ...addForm, classId: e.target.value })}>
                  <option value="">-- Chọn lớp học phần --</option>
                  {classes.map((c) => (
                    <option key={c.id} value={c.id}>
                      {c.code} — {c.course?.name || c.name} ({c.enrolledCount ?? 0}/{c.maxStudents})
                    </option>
                  ))}
                </select>
              </div>
              <div className="fg">
                <label className="fl">Hình thức đăng ký</label>
                <select className="fc" value={addForm.enrollmentType} onChange={(e) => setAddForm({ ...addForm, enrollmentType: e.target.value })}>
                  <option value="NORMAL">Đăng ký mới (NORMAL)</option>
                  <option value="RETAKE">Học lại (RETAKE)</option>
                  <option value="IMPROVE">Học cải thiện (IMPROVE)</option>
                </select>
              </div>
              <div className="fg">
                <label className="fl">Ghi chú</label>
                <input className="fc" value={addForm.notes} onChange={(e) => setAddForm({ ...addForm, notes: e.target.value })} placeholder="Ghi chú..." />
              </div>
            </div>
            <div className="modal-ft">
              <button className="btn btn-ghost" onClick={() => setAddOpen(false)}>Hủy</button>
              <button className="btn btn-blue" onClick={handleCreate} disabled={saving}>
                <Save className="w-4 h-4 inline-block mr-1" /> {saving ? 'Đang ghi danh...' : 'Xác nhận ghi danh'}
              </button>
            </div>
          </div>
        </div>
      )}

      {editItem && (
        <div className="ov open">
          <div className="modal" style={{ width: 540 }}>
            <div className="modal-hd">
              <span className="modal-title">Cập nhật ghi danh — {editItem.studentCode} ({editItem.classCode})</span>
              <button className="close-btn" onClick={() => setEditItem(null)}>×</button>
            </div>
            <div className="modal-body">
              <div className="fg">
                <label className="fl">Trạng thái ghi danh</label>
                <select className="fc" value={editForm.status} onChange={(e) => setEditForm({ ...editForm, status: e.target.value })}>
                  <option value="ENROLLED">Đang học (ENROLLED)</option>
                  <option value="COMPLETED">Hoàn thành (COMPLETED)</option>
                  <option value="DROPPED">Đã hủy (DROPPED)</option>
                </select>
              </div>
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Chuyên cần (CC)</label>
                  <input type="number" step="0.1" min="0" max="10" className="fc" value={editForm.attendanceScore} onChange={(e) => setEditForm({ ...editForm, attendanceScore: e.target.value })} />
                </div>
                <div className="fg">
                  <label className="fl">Thường xuyên (TX1)</label>
                  <input type="number" step="0.1" min="0" max="10" className="fc" value={editForm.regularScore1} onChange={(e) => setEditForm({ ...editForm, regularScore1: e.target.value })} />
                </div>
              </div>
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Giữa kỳ (GK)</label>
                  <input type="number" step="0.1" min="0" max="10" className="fc" value={editForm.midtermScore} onChange={(e) => setEditForm({ ...editForm, midtermScore: e.target.value })} />
                </div>
                <div className="fg">
                  <label className="fl">Cuối kỳ (CK)</label>
                  <input type="number" step="0.1" min="0" max="10" className="fc" value={editForm.finalScore} onChange={(e) => setEditForm({ ...editForm, finalScore: e.target.value })} />
                </div>
              </div>
              <div className="fg">
                <label className="fl">Ghi chú</label>
                <input className="fc" value={editForm.notes} onChange={(e) => setEditForm({ ...editForm, notes: e.target.value })} />
              </div>
            </div>
            <div className="modal-ft">
              <button className="btn btn-ghost" onClick={() => setEditItem(null)}>Hủy</button>
              <button className="btn btn-blue" onClick={handleUpdate} disabled={saving}>
                <Save className="w-4 h-4 inline-block mr-1" /> {saving ? 'Đang lưu...' : 'Lưu cập nhật'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
