import React, { useState, useEffect, useCallback, useMemo } from 'react';
import { Play, RefreshCw, CheckCircle2, Trash2, Edit, Calendar } from 'lucide-react';
import {
  getCatalogSemesters,
  getCatalogCourses,
  getCatalogTeachers,
  getCatalogRooms,
  batchGenerateTimetable,
  getTimetableJob,
  getTimetableDrafts,
  updateTimetableDraftItem,
  publishTimetableJob,
  discardTimetableJob,
} from '../../schoolAdminApi';

const LAST_JOB_KEY = 'admin_last_timetable_job_id';

const DAY_NAMES = {
  2: 'Thứ 2',
  3: 'Thứ 3',
  4: 'Thứ 4',
  5: 'Thứ 5',
  6: 'Thứ 6',
  7: 'Thứ 7',
  8: 'Chủ nhật',
};

export default function BatchScheduling() {
  const [semesters, setSemesters] = useState([]);
  const [courses, setCourses] = useState([]);
  const [teachers, setTeachers] = useState([]);
  const [rooms, setRooms] = useState([]);

  const [semesterId, setSemesterId] = useState('');
  const [effectiveFrom, setEffectiveFrom] = useState(() => new Date().toISOString().slice(0, 10));
  const [timeLimitSeconds, setTimeLimitSeconds] = useState(60);
  const [requestItems, setRequestItems] = useState([
    { courseId: '', classCount: 2, maxStudents: 60, periodsPerSession: 3 },
  ]);

  const [jobLookupId, setJobLookupId] = useState(() => localStorage.getItem(LAST_JOB_KEY) || '');
  const [jobInfo, setJobInfo] = useState(null);
  const [drafts, setDrafts] = useState([]);
  const [statusFilter, setStatusFilter] = useState('');

  const [submitting, setSubmitting] = useState(false);
  const [publishing, setPublishing] = useState(false);
  const [toast, setToast] = useState(null);

  const [editItem, setEditItem] = useState(null);
  const [editForm, setEditForm] = useState({
    teacherId: '',
    roomId: '',
    dayOfWeek: 2,
    startPeriod: 1,
    endPeriod: 3,
  });

  const showToast = (msg, type = 'success') => {
    setToast({ msg, type });
    setTimeout(() => setToast(null), 4000);
  };

  useEffect(() => {
    Promise.all([
      getCatalogSemesters().catch(() => []),
      getCatalogCourses().catch(() => []),
      getCatalogTeachers().catch(() => []),
      getCatalogRooms().catch(() => []),
    ]).then(([semList, crsList, tchList, roomList]) => {
      setSemesters(semList);
      setCourses(crsList);
      setTeachers(tchList);
      setRooms(roomList);
      if (semList.length > 0) {
        const cur = semList.find((s) => s.isCurrent) || semList[0];
        setSemesterId(cur.id);
      }
      if (crsList.length > 0) {
        setRequestItems((prev) =>
          prev.map((row, i) => (i === 0 && !row.courseId ? { ...row, courseId: crsList[0].id } : row))
        );
      }
    });
  }, []);

  const courseByNumericId = useMemo(() => {
    const map = new Map();
    courses.forEach((c) => map.set(Number(c.numericId), c));
    return map;
  }, [courses]);

  const teacherByNumericId = useMemo(() => {
    const map = new Map();
    teachers.forEach((t) => map.set(Number(t.numericId), t));
    return map;
  }, [teachers]);

  const roomByNumericId = useMemo(() => {
    const map = new Map();
    rooms.forEach((r) => map.set(Number(r.numericId), r));
    return map;
  }, [rooms]);

  const fetchJobAndDrafts = useCallback(
    async (targetJobId, filterStatus = statusFilter) => {
      if (!targetJobId) return;
      try {
        const job = await getTimetableJob(targetJobId);
        setJobInfo(job);
        if (['COMPLETED', 'PUBLISHED', 'FAILED'].includes(job.status)) {
          const draftRes = await getTimetableDrafts(targetJobId, filterStatus);
          setDrafts(draftRes?.items ?? []);
        }
      } catch (err) {
        showToast(err?.response?.data?.message || 'Không tìm thấy tiến trình xếp lịch.', 'error');
      }
    },
    [statusFilter]
  );

  useEffect(() => {
    if (jobLookupId) {
      fetchJobAndDrafts(jobLookupId);
    }
  }, [fetchJobAndDrafts, jobLookupId]);

  useEffect(() => {
    if (!jobInfo?.jobId || !['QUEUED', 'PROCESSING'].includes(jobInfo.status)) {
      return undefined;
    }
    const timer = setInterval(() => {
      fetchJobAndDrafts(jobInfo.jobId);
    }, 3000);
    return () => clearInterval(timer);
  }, [jobInfo?.jobId, jobInfo?.status, fetchJobAndDrafts]);

  const handleAddRow = () => {
    setRequestItems((prev) => [
      ...prev,
      { courseId: courses[0]?.id || '', classCount: 1, maxStudents: 60, periodsPerSession: 3 },
    ]);
  };

  const handleUpdateRow = (idx, field, val) => {
    setRequestItems((prev) =>
      prev.map((row, i) => (i === idx ? { ...row, [field]: val } : row))
    );
  };

  const handleRemoveRow = (idx) => {
    setRequestItems((prev) => prev.filter((_, i) => i !== idx));
  };

  const handleBatchGenerate = async (e) => {
    e.preventDefault();
    const validItems = requestItems
      .filter((r) => r.courseId)
      .map((r) => ({
        courseId: r.courseId,
        classCount: Number(r.classCount),
        maxStudents: Number(r.maxStudents),
        periodsPerSession: Number(r.periodsPerSession || 3),
      }));

    if (!semesterId || !effectiveFrom || validItems.length === 0) {
      showToast('Vui lòng chọn học kỳ, ngày hiệu lực và ít nhất 1 môn học.', 'error');
      return;
    }

    setSubmitting(true);
    try {
      const res = await batchGenerateTimetable(semesterId, {
        effectiveFrom,
        timeLimitSeconds: Number(timeLimitSeconds || 60),
        items: validItems,
      });
      const newJobId = String(res.jobId);
      setJobLookupId(newJobId);
      localStorage.setItem(LAST_JOB_KEY, newJobId);
      setDrafts([]);
      showToast(`Đã đẩy Job #${newJobId} vào hàng đợi Solver!`);
      await fetchJobAndDrafts(newJobId);
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể khởi tạo xếp lịch tự động.', 'error');
    } finally {
      setSubmitting(false);
    }
  };

  const openEditModal = (item) => {
    setEditItem(item);
    const matchedTeacher = teacherByNumericId.get(Number(item.teacher_id));
    const matchedRoom = roomByNumericId.get(Number(item.room_id));
    setEditForm({
      teacherId: matchedTeacher?.id || teachers[0]?.id || '',
      roomId: matchedRoom?.id || rooms[0]?.id || '',
      dayOfWeek: item.day_of_week || 2,
      startPeriod: item.start_period || 1,
      endPeriod: item.end_period || 3,
    });
  };

  const handleSaveDraftEdit = async (e) => {
    e.preventDefault();
    if (!editItem || !jobInfo?.jobId) return;
    try {
      await updateTimetableDraftItem(jobInfo.jobId, editItem.id, {
        teacherId: editForm.teacherId,
        roomId: editForm.roomId,
        dayOfWeek: Number(editForm.dayOfWeek),
        startPeriod: Number(editForm.startPeriod),
        endPeriod: Number(editForm.endPeriod),
      });
      showToast(`Đã cập nhật bản nháp lớp ${editItem.class_code}!`);
      setEditItem(null);
      await fetchJobAndDrafts(jobInfo.jobId);
    } catch (err) {
      showToast(err?.response?.data?.message || 'Lỗi khi cập nhật lớp nháp.', 'error');
    }
  };

  const handlePublish = async () => {
    if (!jobInfo?.jobId) return;
    if (!window.confirm('Công bố chính thức bản nháp này thành Lớp học phần & Thời khóa biểu thật?')) return;
    setPublishing(true);
    try {
      const res = await publishTimetableJob(jobInfo.jobId);
      showToast(
        `Đã công bố ${res.publishedClasses ?? 0} lớp và ${res.publishedSchedules ?? 0} lịch học!`
      );
      await fetchJobAndDrafts(jobInfo.jobId);
    } catch (err) {
      showToast(err?.response?.data?.message || 'Công bố thất bại.', 'error');
    } finally {
      setPublishing(false);
    }
  };

  const handleDiscard = async () => {
    if (!jobInfo?.jobId) return;
    if (!window.confirm('Bạn có chắc chắn muốn hủy bản nháp xếp lịch này?')) return;
    try {
      await discardTimetableJob(jobInfo.jobId);
      showToast('Đã hủy bản nháp xếp lịch.');
      await fetchJobAndDrafts(jobInfo.jobId);
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể hủy bản nháp.', 'error');
    }
  };

  const renderStatusBadge = (status) => {
    if (status === 'COMPLETED' || status === 'ASSIGNED') return <span className="badge b-green">{status}</span>;
    if (status === 'PUBLISHED') return <span className="badge b-blue">{status}</span>;
    if (status === 'UNSCHEDULED' || status === 'FAILED') return <span className="badge b-red">{status}</span>;
    if (status === 'PROCESSING' || status === 'QUEUED') return <span className="badge b-amber">{status}</span>;
    return <span className="badge b-gray">{status}</span>;
  };

  return (
    <div className="page" style={{ position: 'relative' }}>
      {toast && (
        <div
          style={{
            position: 'fixed',
            top: 20,
            right: 20,
            zIndex: 9999,
            padding: '12px 20px',
            borderRadius: 6,
            color: '#fff',
            fontWeight: 600,
            boxShadow: '0 4px 12px rgba(0,0,0,0.2)',
            background: toast.type === 'success' ? '#16a34a' : '#dc2626',
          }}
        >
          {toast.msg}
        </div>
      )}

      <div className="ph">
        <div>
          <div className="ph-title" style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
            <Calendar size={20} /> Xếp lịch tự động toàn học kỳ (CP-SAT Solver)
          </div>
          <div className="ph-sub">Khởi tạo Job giải bài toán xếp lịch → Rà soát &amp; chỉnh sửa bản nháp → Công bố chính thức</div>
        </div>
      </div>

      {/* Form khởi tạo Batch Generate */}
      <form onSubmit={handleBatchGenerate} className="card mb4" style={{ padding: 20 }}>
        <div style={{ fontWeight: 700, fontSize: 15, marginBottom: 14, color: 'var(--blue)' }}>
          1. Cấu hình đợt xếp lịch học kỳ
        </div>
        <div className="grid3" style={{ marginBottom: 16 }}>
          <div className="fg">
            <label className="fl">Học kỳ</label>
            <select className="fc" value={semesterId} onChange={(e) => setSemesterId(e.target.value)}>
              {semesters.map((s) => (
                <option key={s.id} value={s.id}>
                  {s.name} ({s.code})
                </option>
              ))}
            </select>
          </div>
          <div className="fg">
            <label className="fl">Ngày bắt đầu áp dụng (effectiveFrom)</label>
            <input type="date" className="fc" value={effectiveFrom} onChange={(e) => setEffectiveFrom(e.target.value)} />
          </div>
          <div className="fg">
            <label className="fl">Giới hạn thời gian Solver (10–120s)</label>
            <input
              type="number"
              min="10"
              max="120"
              className="fc"
              value={timeLimitSeconds}
              onChange={(e) => setTimeLimitSeconds(e.target.value)}
            />
          </div>
        </div>

        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 10 }}>
          <strong style={{ fontSize: 13 }}>Danh sách môn học cần mở lớp</strong>
          <button type="button" className="btn btn-ghost btn-sm" style={{ border: '1px solid #cbd5e1' }} onClick={handleAddRow}>
            + Thêm môn học
          </button>
        </div>

        <div style={{ display: 'flex', flexDirection: 'column', gap: 8, marginBottom: 16 }}>
          {requestItems.map((row, idx) => (
            <div key={idx} style={{ display: 'grid', gridTemplateColumns: '2fr 1fr 1fr 1fr auto', gap: 10, alignItems: 'center' }}>
              <select className="fc" value={row.courseId} onChange={(e) => handleUpdateRow(idx, 'courseId', e.target.value)}>
                <option value="">-- Chọn môn học --</option>
                {courses.map((c) => (
                  <option key={c.id} value={c.id}>
                    {c.code} - {c.name} ({c.credits} TC)
                  </option>
                ))}
              </select>
              <input
                type="number"
                className="fc"
                min="1"
                max="50"
                title="Số lớp"
                placeholder="Số lớp"
                value={row.classCount}
                onChange={(e) => handleUpdateRow(idx, 'classCount', e.target.value)}
              />
              <input
                type="number"
                className="fc"
                min="10"
                max="300"
                title="Sĩ số tối đa"
                placeholder="Sĩ số"
                value={row.maxStudents}
                onChange={(e) => handleUpdateRow(idx, 'maxStudents', e.target.value)}
              />
              <input
                type="number"
                className="fc"
                min="1"
                max="5"
                title="Số tiết/buổi"
                placeholder="Tiết/buổi"
                value={row.periodsPerSession}
                onChange={(e) => handleUpdateRow(idx, 'periodsPerSession', e.target.value)}
              />
              {requestItems.length > 1 && (
                <button type="button" className="btn btn-danger btn-xs" onClick={() => handleRemoveRow(idx)}>
                  Xóa
                </button>
              )}
            </div>
          ))}
        </div>

        <button type="submit" className="btn btn-blue" disabled={submitting} style={{ display: 'inline-flex', alignItems: 'center', gap: 6 }}>
          <Play size={15} /> {submitting ? 'Đang gửi lên Solver...' : 'Chạy xếp lịch tự động'}
        </button>
      </form>

      {/* Tracker & Drafts */}
      <div className="card" style={{ padding: 20 }}>
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 12, marginBottom: 16 }}>
          <div style={{ fontWeight: 700, fontSize: 15, color: 'var(--blue)' }}>
            2. Theo dõi tiến trình &amp; Bảng bản nháp lịch học
          </div>
          <div style={{ display: 'flex', gap: 8, alignItems: 'center' }}>
            <input
              type="text"
              className="fc"
              style={{ width: 160 }}
              placeholder="Nhập Job ID hoặc UUID"
              value={jobLookupId}
              onChange={(e) => setJobLookupId(e.target.value)}
            />
            <button
              type="button"
              className="btn btn-ghost btn-sm"
              style={{ border: '1px solid #cbd5e1' }}
              onClick={() => fetchJobAndDrafts(jobLookupId)}
            >
              <RefreshCw size={14} style={{ display: 'inline', marginRight: 4 }} /> Tải Job
            </button>
          </div>
        </div>

        {jobInfo && (
          <div style={{ background: '#f8fafc', border: '1px solid #e2e8f0', borderRadius: 8, padding: 14, marginBottom: 16, display: 'flex', justifyContent: 'space-between', flexWrap: 'wrap', gap: 12, alignItems: 'center' }}>
            <div style={{ display: 'flex', gap: 16, flexWrap: 'wrap', alignItems: 'center', fontSize: 13 }}>
              <span><strong>Job #{jobInfo.jobId}</strong></span>
              {renderStatusBadge(jobInfo.status)}
              {jobInfo.stats && (
                <span>
                  Đã xếp: <strong>{jobInfo.stats.assigned ?? 0}</strong> | Chưa xếp được: <strong>{jobInfo.stats.unscheduled ?? 0}</strong>
                </span>
              )}
              {jobInfo.errorMessage && <span style={{ color: '#dc2626', fontWeight: 600 }}>Lỗi: {jobInfo.errorMessage}</span>}
            </div>

            {jobInfo.status === 'COMPLETED' && (
              <div style={{ display: 'flex', gap: 8 }}>
                <button type="button" className="btn btn-blue btn-sm" onClick={handlePublish} disabled={publishing}>
                  <CheckCircle2 size={14} style={{ display: 'inline', marginRight: 5 }} />
                  {publishing ? 'Đang công bố...' : 'Công bố chính thức (Publish)'}
                </button>
                <button type="button" className="btn btn-danger btn-sm" onClick={handleDiscard}>
                  <Trash2 size={14} style={{ display: 'inline', marginRight: 5 }} /> Hủy bản nháp
                </button>
              </div>
            )}
          </div>
        )}

        <div className="filter-bar" style={{ marginBottom: 12 }}>
          <button
            type="button"
            className={`btn btn-sm ${statusFilter === '' ? 'btn-blue' : 'btn-ghost'}`}
            onClick={() => {
              setStatusFilter('');
              if (jobInfo?.jobId) fetchJobAndDrafts(jobInfo.jobId, '');
            }}
          >
            Tất cả
          </button>
          <button
            type="button"
            className={`btn btn-sm ${statusFilter === 'UNSCHEDULED' ? 'btn-blue' : 'btn-ghost'}`}
            onClick={() => {
              setStatusFilter('UNSCHEDULED');
              if (jobInfo?.jobId) fetchJobAndDrafts(jobInfo.jobId, 'UNSCHEDULED');
            }}
          >
            Chưa xếp được (UNSCHEDULED)
          </button>
          <button
            type="button"
            className={`btn btn-sm ${statusFilter === 'ASSIGNED' ? 'btn-blue' : 'btn-ghost'}`}
            onClick={() => {
              setStatusFilter('ASSIGNED');
              if (jobInfo?.jobId) fetchJobAndDrafts(jobInfo.jobId, 'ASSIGNED');
            }}
          >
            Đã xếp (ASSIGNED)
          </button>
        </div>

        <table className="tbl">
          <thead>
            <tr>
              <th>Mã lớp nháp</th>
              <th>Môn học</th>
              <th>Giảng viên</th>
              <th>Phòng</th>
              <th>Thứ &amp; Tiết</th>
              <th>Trạng thái</th>
              <th>Lý do / Ghi chú</th>
              <th>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            {drafts.map((item) => {
              const crs = courseByNumericId.get(Number(item.course_id));
              const tch = teacherByNumericId.get(Number(item.teacher_id));
              const rm = roomByNumericId.get(Number(item.room_id));
              return (
                <tr key={item.id}>
                  <td style={{ fontWeight: 700, color: 'var(--blue)' }}>{item.class_code}</td>
                  <td>{crs ? `${crs.code} - ${crs.name}` : item.class_name}</td>
                  <td>{tch ? tch.fullName : item.teacher_id || '—'}</td>
                  <td>{rm ? rm.code : item.room_id || '—'}</td>
                  <td>
                    {item.day_of_week
                      ? `${DAY_NAMES[item.day_of_week] || `Thứ ${item.day_of_week}`} (T${item.start_period}–T${item.end_period})`
                      : '—'}
                  </td>
                  <td>{renderStatusBadge(item.status)}</td>
                  <td style={{ fontSize: 12, color: '#dc2626' }}>{item.conflict_reason || '—'}</td>
                  <td>
                    <button
                      type="button"
                      className="btn btn-ghost btn-xs"
                      disabled={jobInfo?.status !== 'COMPLETED'}
                      onClick={() => openEditModal(item)}
                    >
                      <Edit size={12} style={{ display: 'inline', marginRight: 4 }} /> Chỉnh sửa
                    </button>
                  </td>
                </tr>
              );
            })}
            {drafts.length === 0 && (
              <tr>
                <td colSpan="8" style={{ textAlign: 'center', color: 'var(--muted)' }}>
                  Chưa có bản nháp nào để hiển thị.
                </td>
              </tr>
            )}
          </tbody>
        </table>
      </div>

      {editItem && (
        <div className="ov open">
          <div className="modal">
            <div className="modal-hd">
              <span className="modal-title">Chỉnh sửa lớp nháp {editItem.class_code}</span>
              <button className="close-btn" onClick={() => setEditItem(null)}>×</button>
            </div>
            <form onSubmit={handleSaveDraftEdit}>
              <div className="modal-body">
                <div className="fg">
                  <label className="fl">Giảng viên</label>
                  <select
                    className="fc"
                    value={editForm.teacherId}
                    onChange={(e) => setEditForm({ ...editForm, teacherId: e.target.value })}
                  >
                    {teachers.map((t) => (
                      <option key={t.id} value={t.id}>
                        {t.teacherCode} - {t.fullName}
                      </option>
                    ))}
                  </select>
                </div>
                <div className="fg">
                  <label className="fl">Phòng học</label>
                  <select
                    className="fc"
                    value={editForm.roomId}
                    onChange={(e) => setEditForm({ ...editForm, roomId: e.target.value })}
                  >
                    {rooms.map((r) => (
                      <option key={r.id} value={r.id}>
                        {r.code} ({r.capacity} chỗ - {r.roomType})
                      </option>
                    ))}
                  </select>
                </div>
                <div className="grid3">
                  <div className="fg">
                    <label className="fl">Thứ (2–8)</label>
                    <select
                      className="fc"
                      value={editForm.dayOfWeek}
                      onChange={(e) => setEditForm({ ...editForm, dayOfWeek: Number(e.target.value) })}
                    >
                      {[2, 3, 4, 5, 6, 7, 8].map((d) => (
                        <option key={d} value={d}>
                          {DAY_NAMES[d]}
                        </option>
                      ))}
                    </select>
                  </div>
                  <div className="fg">
                    <label className="fl">Tiết bắt đầu</label>
                    <input
                      type="number"
                      min="1"
                      max="15"
                      className="fc"
                      value={editForm.startPeriod}
                      onChange={(e) => setEditForm({ ...editForm, startPeriod: Number(e.target.value) })}
                    />
                  </div>
                  <div className="fg">
                    <label className="fl">Tiết kết thúc</label>
                    <input
                      type="number"
                      min="1"
                      max="15"
                      className="fc"
                      value={editForm.endPeriod}
                      onChange={(e) => setEditForm({ ...editForm, endPeriod: Number(e.target.value) })}
                    />
                  </div>
                </div>
              </div>
              <div className="modal-ft">
                <button type="button" className="btn btn-ghost" onClick={() => setEditItem(null)}>Hủy</button>
                <button type="submit" className="btn btn-blue">Lưu điều chỉnh</button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
