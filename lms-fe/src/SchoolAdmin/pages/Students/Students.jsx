import React, { useState, useEffect, useMemo, useCallback } from 'react';
import { UserPlus, Eye, Pencil, Trash2, KeyRound, Save } from 'lucide-react';
import {
  getStudents,
  getDepartments,
  getStudentDetail,
  createStudent,
  updateStudent,
  resetStudentPassword,
  deleteStudent,
} from '../../schoolAdminApi';
import PaginationBar from '../../components/PaginationBar';
import { paginateStudentGroups } from '../../utils/studentGrouping';

const EMPTY_FORM = {
  studentCode: '',
  fullName: '',
  email: '',
  phone: '',
  departmentId: '',
  gender: 'MALE',
  dateOfBirth: '',
  address: '',
  administrativeclass: '',
  major: '',
  enrollmentStatus: 'ENROLLED',
  password: '',
};

const STATUS_BADGE = {
  ENROLLED: { label: 'Đang học', cls: 'b-green' },
  RESERVED: { label: 'Bảo lưu', cls: 'b-amber' },
  GRADUATED: { label: 'Tốt nghiệp', cls: 'b-blue' },
  DROPPED: { label: 'Thôi học', cls: 'b-red' },
};

export default function Students() {
  const [students, setStudents] = useState([]);
  const [departments, setDepartments] = useState([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [deptFilter, setDeptFilter] = useState('');
  const [statusFilter, setStatusFilter] = useState('');
  const [page, setPage] = useState(1);
  const [toast, setToast] = useState(null);

  const [formOpen, setFormOpen] = useState(false);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState(EMPTY_FORM);
  const [saving, setSaving] = useState(false);

  const [detailData, setDetailData] = useState(null);
  const [detailLoading, setDetailLoading] = useState(false);

  const [pwdModalStudent, setPwdModalStudent] = useState(null);
  const [newPassword, setNewPassword] = useState('');
  const [resetResult, setResetResult] = useState('');

  const showToast = (msg, type = 'success') => {
    setToast({ msg, type });
    setTimeout(() => setToast(null), 3500);
  };

  const loadData = useCallback(() => {
    setLoading(true);
    Promise.all([getStudents().catch(() => []), getDepartments().catch(() => [])])
      .then(([stList, deptList]) => {
        setStudents(stList);
        setDepartments(deptList);
      })
      .finally(() => setLoading(false));
  }, []);

  useEffect(() => {
    loadData();
  }, [loadData]);

  const deptMap = useMemo(() => {
    const map = new Map();
    departments.forEach((d) => map.set(Number(d.numericId), d.name));
    return map;
  }, [departments]);

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    return students.filter((st) => {
      if (deptFilter && String(st.department_id) !== String(deptFilter)) return false;
      if (statusFilter && (st.enrollment_status || 'ENROLLED') !== statusFilter) return false;
      if (!q) return true;
      const clsName = st.administrativeclass || st.class_name || '';
      const text = `${st.student_code || ''} ${st.user?.full_name || ''} ${st.user?.email || ''} ${clsName} ${st.major || ''}`.toLowerCase();
      return text.includes(q);
    });
  }, [students, search, deptFilter, statusFilter]);

  useEffect(() => {
    setPage(1);
  }, [search, deptFilter, statusFilter]);

  const { pagedGroups: pagedStudents, meta } = useMemo(
    () => paginateStudentGroups(filtered, page, 12),
    [filtered, page]
  );

  const getInitials = (name) => {
    if (!name) return 'SV';
    const parts = name.trim().split(' ');
    if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase();
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
  };

  const openCreateModal = () => {
    setEditing(null);
    setForm({
      ...EMPTY_FORM,
      departmentId: departments[0]?.numericId || '',
    });
    setFormOpen(true);
  };

  const openEditModal = (st) => {
    setEditing(st);
    setForm({
      studentCode: st.student_code || '',
      fullName: st.user?.full_name || '',
      email: st.user?.email || '',
      phone: st.user?.phone || '',
      departmentId: st.department_id || '',
      gender: st.gender || 'MALE',
      dateOfBirth: st.date_of_birth ? String(st.date_of_birth).slice(0, 10) : '',
      address: st.address || '',
      administrativeclass: st.administrativeclass || st.class_name || '',
      major: st.major || '',
      enrollmentStatus: st.enrollment_status || 'ENROLLED',
      password: '',
    });
    setFormOpen(true);
  };

  const handleSave = async () => {
    if (!form.studentCode.trim() || !form.fullName.trim() || !form.email.trim()) {
      showToast('Vui lòng nhập MSSV, Họ tên và Email!', 'error');
      return;
    }
    setSaving(true);
    try {
      const payload = {
        studentCode: form.studentCode.trim(),
        fullName: form.fullName.trim(),
        email: form.email.trim(),
        phone: form.phone.trim() || null,
        departmentId: form.departmentId || null,
        gender: form.gender || null,
        dateOfBirth: form.dateOfBirth || null,
        address: form.address.trim() || null,
        administrativeclass: form.administrativeclass.trim() || null,
        major: form.major.trim() || null,
        enrollmentStatus: form.enrollmentStatus,
      };
      if (editing) {
        await updateStudent(editing.students_id || editing.id, payload);
        showToast('Cập nhật sinh viên thành công!');
      } else {
        if (form.password.trim()) payload.password = form.password.trim();
        await createStudent(payload);
        showToast('Thêm sinh viên và cấp tài khoản thành công!');
      }
      setFormOpen(false);
      loadData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể lưu thông tin sinh viên!', 'error');
    } finally {
      setSaving(false);
    }
  };

  const openDetailModal = async (st) => {
    setDetailLoading(true);
    setDetailData({ student: st, enrollments: [], summaries: [], attendanceSummary: {} });
    try {
      const res = await getStudentDetail(st.students_id || st.id);
      setDetailData(res);
    } catch {
      showToast('Không thể tải hồ sơ chi tiết sinh viên!', 'error');
    } finally {
      setDetailLoading(false);
    }
  };

  const handleResetPwd = async () => {
    if (!pwdModalStudent) return;
    if (newPassword.trim() && newPassword.trim().length < 6) {
      showToast('Mật khẩu mới phải có ít nhất 6 ký tự!', 'error');
      return;
    }
    setSaving(true);
    try {
      const res = await resetStudentPassword(
        pwdModalStudent.students_id || pwdModalStudent.id,
        newPassword.trim() || undefined
      );
      setResetResult(res.newPassword || newPassword.trim());
      showToast('Cấp lại mật khẩu sinh viên thành công!');
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể cấp lại mật khẩu!', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (st) => {
    if (!window.confirm(`Xóa sinh viên ${st.user?.full_name || st.student_code} (${st.student_code})?`)) return;
    try {
      await deleteStudent(st.students_id || st.id);
      showToast('Đã xóa sinh viên!');
      loadData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể xóa sinh viên!', 'error');
    }
  };

  return (
    <div className="page" style={{ position: 'relative' }}>
      {toast && <div className={`toast ${toast.type === 'success' ? 'toast-ok' : 'toast-err'}`}>{toast.msg}</div>}

      <div className="ph">
        <div>
          <div className="ph-title">Quản lý Sinh viên</div>
          <div className="ph-sub">{filtered.length} sinh viên · Hồ sơ 360°, cấp tài khoản &amp; mật khẩu</div>
        </div>
        <button className="btn btn-blue" onClick={openCreateModal}>
          <UserPlus className="w-4 h-4 inline-block mr-1" /> Thêm sinh viên
        </button>
      </div>

      <div className="filter-bar">
        <input
          className="fc"
          style={{ maxWidth: 260 }}
          placeholder="Tìm MSSV, họ tên, lớp, chuyên ngành..."
          value={search}
          onChange={(e) => setSearch(e.target.value)}
        />
        <select className="fc" style={{ maxWidth: 200 }} value={deptFilter} onChange={(e) => setDeptFilter(e.target.value)}>
          <option value="">Tất cả khoa</option>
          {departments.map((d) => (
            <option key={d.id} value={d.numericId}>{d.name}</option>
          ))}
        </select>
        <select className="fc" style={{ maxWidth: 170 }} value={statusFilter} onChange={(e) => setStatusFilter(e.target.value)}>
          <option value="">Tất cả trạng thái</option>
          <option value="ENROLLED">Đang học</option>
          <option value="RESERVED">Bảo lưu</option>
          <option value="GRADUATED">Tốt nghiệp</option>
          <option value="DROPPED">Thôi học</option>
        </select>
      </div>

      <div className="card">
        <table className="tbl">
          <thead>
            <tr>
              <th>MSSV</th>
              <th>Sinh viên</th>
              <th>Khoa</th>
              <th>Chuyên ngành</th>
              <th>Lớp HC</th>
              <th>Trạng thái</th>
              <th style={{ width: 250 }}>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            {loading ? (
              <tr><td colSpan="7" style={{ textAlign: 'center', padding: 24 }}>Đang tải...</td></tr>
            ) : pagedStudents.length === 0 ? (
              <tr><td colSpan="7" style={{ textAlign: 'center', padding: 24 }}>Chưa có sinh viên nào</td></tr>
            ) : (
              pagedStudents.map((st) => {
                const fullName = st.user?.full_name || 'Chưa cập nhật';
                const email = st.user?.email || '—';
                const statusInfo = STATUS_BADGE[st.enrollment_status || 'ENROLLED'] || { label: st.enrollment_status, cls: 'b-gray' };
                return (
                  <tr key={st.students_id || st.id}>
                    <td style={{ fontWeight: 700, color: 'var(--blue)' }}>{st.student_code}</td>
                    <td>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 9 }}>
                        <div className="av av-blue av-lg">{getInitials(fullName)}</div>
                        <div>
                          <div style={{ fontWeight: 700 }}>{fullName}</div>
                          <div style={{ fontSize: 11, color: 'var(--muted)' }}>{email}</div>
                        </div>
                      </div>
                    </td>
                    <td>{st.department?.name || deptMap.get(Number(st.department_id)) || '—'}</td>
                    <td>{st.major || '—'}</td>
                    <td style={{ fontFamily: 'monospace' }}>{st.administrativeclass || st.class_name || '—'}</td>
                    <td><span className={`badge ${statusInfo.cls}`}>{statusInfo.label}</span></td>
                    <td>
                      <div style={{ display: 'flex', gap: 6, flexWrap: 'wrap' }}>
                        <button className="btn btn-outline btn-xs" onClick={() => openDetailModal(st)} title="Hồ sơ chi tiết">
                          <Eye className="w-3 h-3 inline-block mr-1" /> Chi tiết
                        </button>
                        <button className="btn btn-outline btn-xs" onClick={() => openEditModal(st)} title="Sửa">
                          <Pencil className="w-3 h-3" />
                        </button>
                        <button
                          className="btn btn-outline btn-xs"
                          onClick={() => {
                            setPwdModalStudent(st);
                            setNewPassword('');
                            setResetResult('');
                          }}
                          title="Cấp lại MK"
                        >
                          <KeyRound className="w-3 h-3" />
                        </button>
                        <button className="btn btn-danger btn-xs" onClick={() => handleDelete(st)} title="Xóa">
                          <Trash2 className="w-3 h-3" />
                        </button>
                      </div>
                    </td>
                  </tr>
                );
              })
            )}
          </tbody>
        </table>
        <PaginationBar meta={meta} onPageChange={setPage} />
      </div>

      {formOpen && (
        <div className="ov open">
          <div className="modal" style={{ width: 620, maxHeight: '90vh', overflowY: 'auto' }}>
            <div className="modal-hd">
              <span className="modal-title">{editing ? 'Cập nhật sinh viên' : 'Thêm sinh viên mới'}</span>
              <button className="close-btn" onClick={() => setFormOpen(false)}>×</button>
            </div>
            <div className="modal-body">
              <div className="grid2">
                <div className="fg">
                  <label className="fl">MSSV (*)</label>
                  <input className="fc" value={form.studentCode} onChange={(e) => setForm({ ...form, studentCode: e.target.value })} placeholder="VD: 2001260099" />
                </div>
                <div className="fg">
                  <label className="fl">Họ và tên (*)</label>
                  <input className="fc" value={form.fullName} onChange={(e) => setForm({ ...form, fullName: e.target.value })} placeholder="Nguyễn Văn A" />
                </div>
              </div>
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Email (*)</label>
                  <input type="email" className="fc" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} />
                </div>
                <div className="fg">
                  <label className="fl">Số điện thoại</label>
                  <input className="fc" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} />
                </div>
              </div>
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Khoa</label>
                  <select className="fc" value={form.departmentId} onChange={(e) => setForm({ ...form, departmentId: e.target.value })}>
                    <option value="">-- Chọn khoa --</option>
                    {departments.map((d) => (
                      <option key={d.id} value={d.numericId}>{d.name}</option>
                    ))}
                  </select>
                </div>
                <div className="fg">
                  <label className="fl">Chuyên ngành</label>
                  <input className="fc" value={form.major} onChange={(e) => setForm({ ...form, major: e.target.value })} placeholder="Kỹ thuật phần mềm" />
                </div>
              </div>
              <div className="grid3">
                <div className="fg">
                  <label className="fl">Lớp hành chính</label>
                  <input className="fc" value={form.administrativeclass} onChange={(e) => setForm({ ...form, administrativeclass: e.target.value })} placeholder="14DHTH01" />
                </div>
                <div className="fg">
                  <label className="fl">Giới tính</label>
                  <select className="fc" value={form.gender} onChange={(e) => setForm({ ...form, gender: e.target.value })}>
                    <option value="MALE">Nam</option>
                    <option value="FEMALE">Nữ</option>
                    <option value="OTHER">Khác</option>
                  </select>
                </div>
                <div className="fg">
                  <label className="fl">Ngày sinh</label>
                  <input type="date" className="fc" value={form.dateOfBirth} onChange={(e) => setForm({ ...form, dateOfBirth: e.target.value })} />
                </div>
              </div>
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Trạng thái học tập</label>
                  <select className="fc" value={form.enrollmentStatus} onChange={(e) => setForm({ ...form, enrollmentStatus: e.target.value })}>
                    <option value="ENROLLED">Đang học (ENROLLED)</option>
                    <option value="RESERVED">Bảo lưu (RESERVED)</option>
                    <option value="GRADUATED">Tốt nghiệp (GRADUATED)</option>
                    <option value="DROPPED">Thôi học (DROPPED)</option>
                  </select>
                </div>
                {!editing && (
                  <div className="fg">
                    <label className="fl">Mật khẩu khởi tạo (mặc định Student@123)</label>
                    <input type="password" className="fc" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} />
                  </div>
                )}
              </div>
              <div className="fg">
                <label className="fl">Địa chỉ</label>
                <input className="fc" value={form.address} onChange={(e) => setForm({ ...form, address: e.target.value })} />
              </div>
            </div>
            <div className="modal-ft">
              <button className="btn btn-ghost" onClick={() => setFormOpen(false)}>Hủy</button>
              <button className="btn btn-blue" onClick={handleSave} disabled={saving}>
                <Save className="w-4 h-4 inline-block mr-1" /> {saving ? 'Đang lưu...' : 'Lưu sinh viên'}
              </button>
            </div>
          </div>
        </div>
      )}

      {detailData && (
        <div className="ov open">
          <div className="modal" style={{ width: 740, maxHeight: '90vh', overflowY: 'auto' }}>
            <div className="modal-hd">
              <span className="modal-title">
                Hồ sơ 360° — {detailData.student?.user?.full_name} ({detailData.student?.student_code})
              </span>
              <button className="close-btn" onClick={() => setDetailData(null)}>×</button>
            </div>
            <div className="modal-body">
              {detailLoading ? (
                <div style={{ padding: 24, textAlign: 'center' }}>Đang tải hồ sơ chi tiết...</div>
              ) : (
                <>
                  <div className="grid4" style={{ marginBottom: 14 }}>
                    <div className="stat-card" style={{ padding: 12 }}>
                      <div style={{ fontSize: 11, color: 'var(--muted)' }}>Có mặt</div>
                      <div style={{ fontSize: 20, fontWeight: 800, color: '#059669' }}>{detailData.attendanceSummary?.present ?? 0}</div>
                    </div>
                    <div className="stat-card" style={{ padding: 12 }}>
                      <div style={{ fontSize: 11, color: 'var(--muted)' }}>Đi trễ</div>
                      <div style={{ fontSize: 20, fontWeight: 800, color: '#d97706' }}>{detailData.attendanceSummary?.late ?? 0}</div>
                    </div>
                    <div className="stat-card" style={{ padding: 12 }}>
                      <div style={{ fontSize: 11, color: 'var(--muted)' }}>Vắng mặt</div>
                      <div style={{ fontSize: 20, fontWeight: 800, color: '#dc2626' }}>{detailData.attendanceSummary?.absent ?? 0}</div>
                    </div>
                    <div className="stat-card" style={{ padding: 12 }}>
                      <div style={{ fontSize: 11, color: 'var(--muted)' }}>Có phép</div>
                      <div style={{ fontSize: 20, fontWeight: 800, color: '#2563eb' }}>{detailData.attendanceSummary?.excused ?? 0}</div>
                    </div>
                  </div>

                  <div style={{ fontWeight: 700, marginBottom: 6 }}>Tổng kết học kỳ ({detailData.summaries?.length || 0})</div>
                  <table className="tbl" style={{ marginBottom: 16 }}>
                    <thead>
                      <tr>
                        <th>Học kỳ</th>
                        <th>Tín chỉ</th>
                        <th>GPA (10)</th>
                        <th>GPA (4)</th>
                        <th>Rèn luyện</th>
                        <th>Học bổng</th>
                      </tr>
                    </thead>
                    <tbody>
                      {(detailData.summaries || []).length === 0 ? (
                        <tr><td colSpan="6" style={{ textAlign: 'center' }}>Chưa có dữ liệu tổng kết</td></tr>
                      ) : (
                        detailData.summaries.map((sum) => (
                          <tr key={sum.student_semester_summaries_id || sum.id}>
                            <td>{sum.semester?.name || sum.semester?.code || '—'}</td>
                            <td>{sum.credits_earned ?? 0}</td>
                            <td style={{ fontWeight: 700 }}>{sum.gpa_10 ?? '—'}</td>
                            <td style={{ fontWeight: 700, color: 'var(--blue)' }}>{sum.gpa_4 ?? '—'}</td>
                            <td>{sum.conduct_score ?? '—'} ({sum.conduct_rank || '—'})</td>
                            <td>
                              {sum.is_eligible_scholarship ? (
                                <span className="badge b-green">{sum.scholarship_type || 'Đủ điều kiện'}</span>
                              ) : (
                                <span className="badge b-gray">Không</span>
                              )}
                            </td>
                          </tr>
                        ))
                      )}
                    </tbody>
                  </table>

                  <div style={{ fontWeight: 700, marginBottom: 6 }}>Lớp học phần đã đăng ký ({detailData.enrollments?.length || 0})</div>
                  <table className="tbl">
                    <thead>
                      <tr>
                        <th>Mã LHP</th>
                        <th>Môn học</th>
                        <th>Học kỳ</th>
                        <th>Tổng kết (10)</th>
                        <th>Xếp loại</th>
                        <th>Trạng thái</th>
                      </tr>
                    </thead>
                    <tbody>
                      {(detailData.enrollments || []).length === 0 ? (
                        <tr><td colSpan="6" style={{ textAlign: 'center' }}>Chưa đăng ký lớp nào</td></tr>
                      ) : (
                        detailData.enrollments.map((en) => (
                          <tr key={en.enrollments_id || en.id}>
                            <td style={{ fontFamily: 'monospace' }}>{en.class?.code || '—'}</td>
                            <td>{en.class?.course?.name || en.class?.name || '—'}</td>
                            <td>{en.class?.semester?.code || '—'}</td>
                            <td style={{ fontWeight: 700 }}>{en.final_grade_10 ?? '—'}</td>
                            <td>{en.letter_grade || '—'}</td>
                            <td><span className="badge b-blue">{en.status}</span></td>
                          </tr>
                        ))
                      )}
                    </tbody>
                  </table>
                </>
              )}
            </div>
            <div className="modal-ft">
              <button className="btn btn-ghost" onClick={() => setDetailData(null)}>Đóng</button>
            </div>
          </div>
        </div>
      )}

      {pwdModalStudent && (
        <div className="ov open">
          <div className="modal" style={{ width: 440 }}>
            <div className="modal-hd">
              <span className="modal-title">Cấp lại mật khẩu sinh viên</span>
              <button className="close-btn" onClick={() => setPwdModalStudent(null)}>×</button>
            </div>
            <div className="modal-body">
              <p style={{ marginBottom: 10 }}>
                Sinh viên: <strong>{pwdModalStudent.user?.full_name}</strong> — <code>{pwdModalStudent.student_code}</code>
              </p>
              <div className="fg">
                <label className="fl">Mật khẩu mới (để trống để dùng Student@123)</label>
                <input
                  type="text"
                  className="fc"
                  value={newPassword}
                  onChange={(e) => setNewPassword(e.target.value)}
                  placeholder="Nhập mật khẩu >= 6 ký tự hoặc để trống"
                />
              </div>
              {resetResult && (
                <div className="info-box" style={{ background: '#ecfdf5', borderColor: '#6ee7b7', color: '#065f46' }}>
                  Mật khẩu mới đã cấp: <strong style={{ fontFamily: 'monospace' }}>{resetResult}</strong>
                </div>
              )}
            </div>
            <div className="modal-ft">
              <button className="btn btn-ghost" onClick={() => setPwdModalStudent(null)}>Đóng</button>
              <button className="btn btn-blue" onClick={handleResetPwd} disabled={saving}>
                <KeyRound className="w-4 h-4 inline-block mr-1" /> {saving ? 'Đang cấp...' : 'Xác nhận cấp MK'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
