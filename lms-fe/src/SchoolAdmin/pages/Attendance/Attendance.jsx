import React, { useState, useEffect, useMemo, useCallback } from 'react';
import { Check, Search, X, CheckCircle2, XCircle, FileText, Plus, Pencil, Trash2, Save } from 'lucide-react';
import {
  getClasses,
  getAttendanceRecords,
  getStudents,
  createAttendanceRecord,
  updateAttendanceRecord,
  deleteAttendanceRecord,
} from '../../schoolAdminApi';

const DAY_LABELS = { 2: 'Thứ 2', 3: 'Thứ 3', 4: 'Thứ 4', 5: 'Thứ 5', 6: 'Thứ 6', 7: 'Thứ 7', 8: 'CN' };

export default function Attendance() {
  const [classes, setClasses] = useState([]);
  const [students, setStudents] = useState([]);
  const [selectedClassId, setSelectedClassId] = useState('');
  const [selectedScheduleId, setSelectedScheduleId] = useState('');
  const [date, setDate] = useState(() => new Date().toISOString().slice(0, 10));
  const [records, setRecords] = useState([]);
  const [loading, setLoading] = useState(false);
  const [toast, setToast] = useState(null);

  const [modalOpen, setModalOpen] = useState(false);
  const [editingRecord, setEditingRecord] = useState(null);
  const [form, setForm] = useState({ studentId: '', status: 'PRESENT', note: '' });
  const [saving, setSaving] = useState(false);

  const showToast = (msg, type = 'success') => {
    setToast({ msg, type });
    setTimeout(() => setToast(null), 3500);
  };

  useEffect(() => {
    Promise.all([getClasses().catch(() => []), getStudents().catch(() => [])]).then(([clsList, stList]) => {
      setClasses(clsList);
      setStudents(stList);
      if (clsList.length > 0) setSelectedClassId(clsList[0].id);
    });
  }, []);

  const currentClass = useMemo(
    () => classes.find((c) => c.id === selectedClassId) || null,
    [classes, selectedClassId]
  );

  const schedules = useMemo(() => currentClass?.schedules || [], [currentClass]);

  useEffect(() => {
    if (schedules.length > 0 && !schedules.some((s) => s.id === selectedScheduleId)) {
      setSelectedScheduleId(schedules[0].id);
    } else if (schedules.length === 0) {
      setSelectedScheduleId('');
      setRecords([]);
    }
  }, [schedules, selectedScheduleId]);

  const fetchRecords = useCallback(async () => {
    if (!selectedScheduleId) return;
    setLoading(true);
    try {
      const res = await getAttendanceRecords(selectedScheduleId, date);
      setRecords(res?.items || []);
    } catch {
      setRecords([]);
    } finally {
      setLoading(false);
    }
  }, [selectedScheduleId, date]);

  useEffect(() => {
    if (selectedScheduleId) {
      fetchRecords();
    }
  }, [selectedScheduleId, fetchRecords]);

  const countPresent = records.filter((r) => r.status === 'PRESENT').length;
  const countLate = records.filter((r) => r.status === 'LATE').length;
  const countAbsent = records.filter((r) => r.status === 'ABSENT').length;

  const openCreateModal = (presetStudentId = '') => {
    if (!selectedScheduleId) {
      showToast('Vui lòng chọn ca học trước khi điểm danh!', 'error');
      return;
    }
    setEditingRecord(null);
    setForm({
      studentId: presetStudentId || students[0]?.students_id || students[0]?.id || '',
      status: 'PRESENT',
      note: '',
    });
    setModalOpen(true);
  };

  const openEditModal = (r) => {
    const recId = r.attendanceId || r.attendance_id || r.id;
    if (!recId) {
      openCreateModal(r.studentId);
      return;
    }
    setEditingRecord({ ...r, recId });
    setForm({
      studentId: r.studentId,
      status: r.status || 'PRESENT',
      note: r.note || '',
    });
    setModalOpen(true);
  };

  const handleSave = async () => {
    if (!selectedScheduleId) return;
    setSaving(true);
    try {
      if (editingRecord) {
        await updateAttendanceRecord(editingRecord.recId, {
          status: form.status,
          note: form.note || null,
        });
        showToast('Cập nhật điểm danh thành công!');
      } else {
        await createAttendanceRecord({
          scheduleId: selectedScheduleId,
          studentId: form.studentId,
          attendanceDate: date,
          status: form.status,
          note: form.note || null,
        });
        showToast('Đã lưu bản ghi điểm danh!');
      }
      setModalOpen(false);
      fetchRecords();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể lưu điểm danh!', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (r) => {
    const recId = r.attendanceId || r.attendance_id || r.id;
    if (!recId) return;
    if (!window.confirm(`Xóa bản ghi điểm danh của ${r.studentCode} ngày ${date}?`)) return;
    try {
      await deleteAttendanceRecord(recId);
      showToast('Đã xóa bản ghi điểm danh!');
      fetchRecords();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể xóa bản ghi!', 'error');
    }
  };

  const renderStatusBadge = (status) => {
    if (status === 'PRESENT') return <span className="badge b-green"><Check className="w-3.5 h-3.5 inline-block mr-1" /> PRESENT</span>;
    if (status === 'LATE') return <span className="badge b-amber">LATE</span>;
    if (status === 'ABSENT') return <span className="badge b-red"><X className="w-3.5 h-3.5 inline-block mr-1" /> ABSENT</span>;
    if (status === 'EXCUSED') return <span className="badge b-blue">EXCUSED</span>;
    return <span className="badge b-gray">{status || 'CHƯA ĐD'}</span>;
  };

  return (
    <div className="page" style={{ position: 'relative' }}>
      {toast && <div className={`toast ${toast.type === 'success' ? 'toast-ok' : 'toast-err'}`}>{toast.msg}</div>}

      <div className="ph">
        <div>
          <div className="ph-title">Giám sát Điểm danh</div>
          <div className="ph-sub">Tra cứu, bổ sung và điều chỉnh dữ liệu điểm danh theo ca học &amp; ngày học</div>
        </div>
        <button className="btn btn-blue" onClick={() => openCreateModal()} disabled={!selectedScheduleId}>
          <Plus className="w-4 h-4 inline-block mr-1" /> Điểm danh thủ công
        </button>
      </div>

      <div className="card mb4">
        <div className="filter-bar">
          <select className="fc" style={{ maxWidth: 280 }} value={selectedClassId} onChange={(e) => setSelectedClassId(e.target.value)}>
            {classes.map((c) => (
              <option key={c.id} value={c.id}>{c.code} — {c.course?.name || c.name}</option>
            ))}
          </select>
          <select className="fc" style={{ maxWidth: 220 }} value={selectedScheduleId} onChange={(e) => setSelectedScheduleId(e.target.value)}>
            {schedules.length === 0 ? (
              <option value="">-- Chưa có ca học --</option>
            ) : (
              schedules.map((s) => (
                <option key={s.id} value={s.id}>
                  {DAY_LABELS[s.dayOfWeek] || s.dayOfWeek} (T{s.startPeriod}-{s.endPeriod} • {s.roomCode})
                </option>
              ))
            )}
          </select>
          <input type="date" className="fc" style={{ maxWidth: 160 }} value={date} onChange={(e) => setDate(e.target.value)} />
          <button className="btn btn-blue btn-sm" onClick={fetchRecords} disabled={!selectedScheduleId || loading}>
            <Search className="w-4 h-4 inline-block mr-1" /> {loading ? 'Đang tải...' : 'Tra cứu'}
          </button>
        </div>
      </div>

      <div className="grid4 mb4">
        <div className="stat">
          <div className="stat-top" style={{ background: 'var(--green)' }}></div>
          <div className="stat-icon"><CheckCircle2 className="w-4 h-4 inline-block" /></div>
          <div className="stat-label">Có mặt</div>
          <div className="stat-num">{countPresent}</div>
        </div>
        <div className="stat">
          <div className="stat-top" style={{ background: 'var(--amber)' }}></div>
          <div className="stat-label">Đi trễ</div>
          <div className="stat-num">{countLate}</div>
        </div>
        <div className="stat">
          <div className="stat-top" style={{ background: 'var(--red)' }}></div>
          <div className="stat-icon"><XCircle className="w-4 h-4 inline-block" /></div>
          <div className="stat-label">Vắng không phép</div>
          <div className="stat-num">{countAbsent}</div>
        </div>
        <div className="stat">
          <div className="stat-top" style={{ background: 'var(--blue-lt)' }}></div>
          <div className="stat-icon"><FileText className="w-4 h-4 inline-block" /></div>
          <div className="stat-label">Tổng sinh viên</div>
          <div className="stat-num">{records.length}</div>
        </div>
      </div>

      <div className="card">
        <table className="tbl">
          <thead>
            <tr>
              <th>MSSV</th>
              <th>Họ tên sinh viên</th>
              <th>Ngày</th>
              <th>Trạng thái</th>
              <th>Ghi chú</th>
              <th style={{ width: 140 }}>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            {records.map((r) => {
              const recId = r.attendanceId || r.attendance_id || r.id;
              return (
                <tr key={r.studentId}>
                  <td style={{ fontWeight: 700, color: 'var(--blue)' }}>{r.studentCode}</td>
                  <td>{r.fullName}</td>
                  <td>{date}</td>
                  <td>{renderStatusBadge(r.status)}</td>
                  <td>{r.note || '—'}</td>
                  <td>
                    <div style={{ display: 'flex', gap: 5 }}>
                      <button className="btn btn-outline btn-xs" onClick={() => openEditModal(r)} title="Sửa / Điểm danh">
                        <Pencil className="w-3 h-3 inline-block mr-1" /> Sửa
                      </button>
                      {recId && (
                        <button className="btn btn-danger btn-xs" onClick={() => handleDelete(r)} title="Xóa bản ghi">
                          <Trash2 className="w-3 h-3" />
                        </button>
                      )}
                    </div>
                  </td>
                </tr>
              );
            })}
            {records.length === 0 && (
              <tr>
                <td colSpan="6" style={{ textAlign: 'center', padding: 20 }}>Chưa có bản ghi điểm danh nào</td>
              </tr>
            )}
          </tbody>
        </table>
      </div>

      {modalOpen && (
        <div className="ov open">
          <div className="modal" style={{ width: 480 }}>
            <div className="modal-hd">
              <span className="modal-title">{editingRecord ? `Điều chỉnh điểm danh — ${editingRecord.studentCode}` : 'Điểm danh thủ công'}</span>
              <button className="close-btn" onClick={() => setModalOpen(false)}>×</button>
            </div>
            <div className="modal-body">
              {!editingRecord && (
                <div className="fg">
                  <label className="fl">Sinh viên (*)</label>
                  <select className="fc" value={form.studentId} onChange={(e) => setForm({ ...form, studentId: e.target.value })}>
                    <option value="">-- Chọn sinh viên --</option>
                    {students.map((s) => (
                      <option key={s.students_id || s.id} value={s.students_id || s.id}>
                        {s.student_code} — {s.user?.full_name || 'Chưa cập nhật'}
                      </option>
                    ))}
                  </select>
                </div>
              )}
              <div className="fg">
                <label className="fl">Trạng thái (*)</label>
                <select className="fc" value={form.status} onChange={(e) => setForm({ ...form, status: e.target.value })}>
                  <option value="PRESENT">Có mặt (PRESENT)</option>
                  <option value="LATE">Đi trễ (LATE)</option>
                  <option value="ABSENT">Vắng không phép (ABSENT)</option>
                  <option value="EXCUSED">Vắng có phép (EXCUSED)</option>
                </select>
              </div>
              <div className="fg">
                <label className="fl">Ghi chú</label>
                <input className="fc" value={form.note} onChange={(e) => setForm({ ...form, note: e.target.value })} placeholder="Lý do / ghi chú..." />
              </div>
            </div>
            <div className="modal-ft">
              <button className="btn btn-ghost" onClick={() => setModalOpen(false)}>Hủy</button>
              <button className="btn btn-blue" onClick={handleSave} disabled={saving}>
                <Save className="w-4 h-4 inline-block mr-1" /> {saving ? 'Đang lưu...' : 'Lưu điểm danh'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
