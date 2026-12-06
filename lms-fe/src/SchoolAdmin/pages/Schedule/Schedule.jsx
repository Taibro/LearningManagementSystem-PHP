import React, { useState, useEffect, useMemo, useCallback } from 'react';
import { Link } from 'react-router-dom';
import { CalendarDays, Plus, Trash2, Save } from 'lucide-react';
import {
  getAdminSchedules,
  getClasses,
  getCatalogSemesters,
  getRooms,
  createSchedule,
  updateSchedule,
  deleteSchedule,
} from '../../schoolAdminApi';

const DAYS = [2, 3, 4, 5, 6, 7, 8];
const DAY_LABELS = { 2: 'Thứ 2', 3: 'Thứ 3', 4: 'Thứ 4', 5: 'Thứ 5', 6: 'Thứ 6', 7: 'Thứ 7', 8: 'Chủ nhật' };

const PERIOD_PRESETS = [
  { key: '1-3', label: 'Tiết 1–3 (07:00 – 09:30)', startPeriod: 1, endPeriod: 3, startTime: '07:00', endTime: '09:30' },
  { key: '4-6', label: 'Tiết 4–6 (09:35 – 12:05)', startPeriod: 4, endPeriod: 6, startTime: '09:35', endTime: '12:05' },
  { key: '7-9', label: 'Tiết 7–9 (12:45 – 15:15)', startPeriod: 7, endPeriod: 9, startTime: '12:45', endTime: '15:15' },
  { key: '10-12', label: 'Tiết 10–12 (15:20 – 17:50)', startPeriod: 10, endPeriod: 12, startTime: '15:20', endTime: '17:50' },
  { key: '1-5', label: 'Tiết 1–5 (07:00 – 11:15)', startPeriod: 1, endPeriod: 5, startTime: '07:00', endTime: '11:15' },
  { key: '1-6', label: 'Tiết 1–6 (07:00 – 12:05)', startPeriod: 1, endPeriod: 6, startTime: '07:00', endTime: '12:05' },
  { key: '7-11', label: 'Tiết 7–11 (12:45 – 17:00)', startPeriod: 7, endPeriod: 11, startTime: '12:45', endTime: '17:00' },
  { key: '7-12', label: 'Tiết 7–12 (12:45 – 17:50)', startPeriod: 7, endPeriod: 12, startTime: '12:45', endTime: '17:50' },
];

export default function Schedule() {
  const [schedules, setSchedules] = useState([]);
  const [classes, setClasses] = useState([]);
  const [semesters, setSemesters] = useState([]);
  const [rooms, setRooms] = useState([]);
  const [semesterId, setSemesterId] = useState('');
  const [roomFilter, setRoomFilter] = useState('');
  const [loading, setLoading] = useState(true);
  const [toast, setToast] = useState(null);

  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState(null);
  const [saving, setSaving] = useState(false);
  const [form, setForm] = useState({
    classId: '',
    roomId: '',
    dayOfWeek: 2,
    presetKey: '1-3',
    startPeriod: 1,
    endPeriod: 3,
    startTime: '07:00',
    endTime: '09:30',
    effectiveFrom: new Date().toISOString().slice(0, 10),
    effectiveTo: '',
    sessionType: 'REGULAR',
    notes: '',
  });

  const showToast = (msg, type = 'success') => {
    setToast({ msg, type });
    setTimeout(() => setToast(null), 4000);
  };

  useEffect(() => {
    Promise.all([
      getCatalogSemesters().catch(() => []),
      getClasses().catch(() => []),
      getRooms().catch(() => []),
    ]).then(([sems, clsList, rmList]) => {
      setSemesters(sems);
      setClasses(clsList);
      setRooms(rmList.filter((r) => r.roomType !== 'HALL'));
      const cur = sems.find((s) => s.isCurrent) || sems[0];
      if (cur) setSemesterId(cur.id);
    });
  }, []);

  const fetchSchedules = useCallback(() => {
    setLoading(true);
    const params = {};
    if (semesterId) params.semesterId = semesterId;
    if (roomFilter) params.roomId = roomFilter;
    getAdminSchedules(params)
      .then((items) => setSchedules(Array.isArray(items) ? items : []))
      .catch(() => setSchedules([]))
      .finally(() => setLoading(false));
  }, [semesterId, roomFilter]);

  useEffect(() => {
    fetchSchedules();
  }, [fetchSchedules]);

  const slots = useMemo(
    () =>
      schedules.map((s) => ({
        id: s.schedules_id || s.id,
        numericId: s.id,
        classId: s.class?.classes_id || s.class_id,
        roomId: s.room?.rooms_id || s.room_id,
        classCode: s.class?.code || `Class#${s.class_id}`,
        courseName: s.class?.course?.name || s.class?.name || '—',
        teacherName: s.class?.teacher?.user?.full_name || '—',
        roomCode: s.room?.code || `P#${s.room_id}`,
        dayOfWeek: s.day_of_week,
        startPeriod: s.start_period,
        endPeriod: s.end_period,
        startTime: s.start_time ? String(s.start_time).slice(0, 5) : '07:00',
        endTime: s.end_time ? String(s.end_time).slice(0, 5) : '09:30',
        effectiveFrom: s.effective_from ? String(s.effective_from).slice(0, 10) : '',
        effectiveTo: s.effective_to ? String(s.effective_to).slice(0, 10) : '',
        sessionType: s.session_type || 'REGULAR',
        notes: s.notes || '',
      })),
    [schedules]
  );

  const openCreateModal = () => {
    setEditing(null);
    const p = PERIOD_PRESETS[0];
    setForm({
      classId: classes[0]?.id || '',
      roomId: rooms[0]?.id || '',
      dayOfWeek: 2,
      presetKey: p.key,
      startPeriod: p.startPeriod,
      endPeriod: p.endPeriod,
      startTime: p.startTime,
      endTime: p.endTime,
      effectiveFrom: new Date().toISOString().slice(0, 10),
      effectiveTo: '',
      sessionType: 'REGULAR',
      notes: '',
    });
    setModalOpen(true);
  };

  const openEditModal = (slot) => {
    setEditing(slot);
    const key = `${slot.startPeriod}-${slot.endPeriod}`;
    const matchedPreset = PERIOD_PRESETS.find((p) => p.key === key);
    setForm({
      classId: slot.classId || '',
      roomId: slot.roomId || '',
      dayOfWeek: Number(slot.dayOfWeek || 2),
      presetKey: matchedPreset ? matchedPreset.key : '1-3',
      startPeriod: Number(slot.startPeriod),
      endPeriod: Number(slot.endPeriod),
      startTime: slot.startTime || '07:00',
      endTime: slot.endTime || '09:30',
      effectiveFrom: slot.effectiveFrom || new Date().toISOString().slice(0, 10),
      effectiveTo: slot.effectiveTo || '',
      sessionType: slot.sessionType || 'REGULAR',
      notes: slot.notes || '',
    });
    setModalOpen(true);
  };

  const handlePresetChange = (key) => {
    const preset = PERIOD_PRESETS.find((p) => p.key === key);
    if (!preset) return;
    setForm((prev) => ({
      ...prev,
      presetKey: key,
      startPeriod: preset.startPeriod,
      endPeriod: preset.endPeriod,
      startTime: preset.startTime,
      endTime: preset.endTime,
    }));
  };

  const handleSave = async () => {
    if (!form.classId || !form.roomId || !form.effectiveFrom) {
      showToast('Vui lòng chọn lớp học phần, phòng học và ngày hiệu lực!', 'error');
      return;
    }
    setSaving(true);
    try {
      const payload = {
        classId: form.classId,
        roomId: form.roomId,
        dayOfWeek: Number(form.dayOfWeek),
        startPeriod: Number(form.startPeriod),
        endPeriod: Number(form.endPeriod),
        startTime: form.startTime,
        endTime: form.endTime,
        effectiveFrom: form.effectiveFrom,
        effectiveTo: form.effectiveTo || null,
        sessionType: form.sessionType,
        notes: form.notes || null,
        isActive: true,
      };
      if (editing) {
        await updateSchedule(editing.id, payload);
        showToast('Cập nhật buổi học thành công!');
      } else {
        await createSchedule(payload);
        showToast('Thêm buổi học mới thành công!');
      }
      setModalOpen(false);
      fetchSchedules();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Xung đột hoặc lỗi khi lưu lịch học!', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (slot) => {
    if (!window.confirm(`Xóa buổi học ${slot.classCode} (${DAY_LABELS[slot.dayOfWeek]}, T${slot.startPeriod}-${slot.endPeriod})?`)) {
      return;
    }
    try {
      await deleteSchedule(slot.id);
      showToast('Đã xóa buổi học!');
      setModalOpen(false);
      fetchSchedules();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể xóa buổi học!', 'error');
    }
  };

  const renderCell = (day, shift) => {
    const matches = slots.filter((sc) => {
      if (Number(sc.dayOfWeek) !== day) return false;
      const p = Number(sc.startPeriod || 1);
      if (shift === 'morning') return p <= 6;
      if (shift === 'afternoon') return p >= 7 && p <= 9;
      return p >= 10;
    });

    if (matches.length === 0) return <div key={`${day}-${shift}`} className="wk-cell"></div>;

    return (
      <div key={`${day}-${shift}`} className="wk-cell">
        {matches.map((item) => {
          const st = String(item.sessionType || '').toUpperCase();
          const cls = st === 'EXAM' ? 'sc-ex' : st === 'PRACTICE' || st === 'LAB' ? 'sc-lab' : 'sc-reg';
          return (
            <div
              key={item.id}
              className={`sc-card ${cls}`}
              style={{ marginBottom: 4, cursor: 'pointer' }}
              title="Nhấn để sửa hoặc xóa buổi học"
              onClick={() => openEditModal(item)}
            >
              <strong>{item.classCode}</strong>
              <br />
              <span style={{ fontSize: 11 }}>{item.courseName}</span>
              <br />
              Tiết {item.startPeriod}–{item.endPeriod} • Phòng {item.roomCode}
              <br />
              GV: {item.teacherName}
            </div>
          );
        })}
      </div>
    );
  };

  return (
    <div className="page" style={{ position: 'relative' }}>
      {toast && <div className={`toast ${toast.type === 'success' ? 'toast-ok' : 'toast-err'}`}>{toast.msg}</div>}

      <div className="ph">
        <div>
          <div className="ph-title" style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
            <CalendarDays size={20} /> Thời khóa biểu toàn trường
          </div>
          <div className="ph-sub">
            {slots.length} buổi học · Nhấn vào ô lịch bất kỳ để Sửa / Xóa hoặc thêm buổi học thủ công
          </div>
        </div>
        <div style={{ display: 'flex', gap: 8, alignItems: 'center', flexWrap: 'wrap' }}>
          <select className="fc" style={{ width: 190 }} value={semesterId} onChange={(e) => setSemesterId(e.target.value)}>
            <option value="">Tất cả học kỳ</option>
            {semesters.map((s) => (
              <option key={s.id} value={s.id}>{s.name} ({s.code})</option>
            ))}
          </select>
          <select className="fc" style={{ width: 170 }} value={roomFilter} onChange={(e) => setRoomFilter(e.target.value)}>
            <option value="">Tất cả phòng</option>
            {rooms.map((r) => (
              <option key={r.id} value={r.id}>{r.code} — {r.name}</option>
            ))}
          </select>
          <button className="btn btn-blue btn-sm" onClick={openCreateModal}>
            <Plus className="w-4 h-4 inline-block mr-1" /> Thêm buổi học
          </button>
          <Link to="/batch-scheduling" className="btn btn-outline btn-sm" style={{ textDecoration: 'none' }}>
            Xếp lịch tự động →
          </Link>
        </div>
      </div>

      <div className="card" style={{ overflowX: 'auto' }}>
        {loading ? (
          <div style={{ padding: 30, textAlign: 'center', color: 'var(--muted)' }}>Đang tải thời khóa biểu...</div>
        ) : (
          <div className="wk-grid">
            <div className="wk-head" style={{ fontSize: 10 }}>Ca học</div>
            {DAYS.map((dow) => (
              <div key={dow} className="wk-head">
                <div>{DAY_LABELS[dow]}</div>
              </div>
            ))}

            <div className="wk-cell ca">SÁNG</div>
            {DAYS.map((day) => renderCell(day, 'morning'))}

            <div className="wk-cell ca">CHIỀU</div>
            {DAYS.map((day) => renderCell(day, 'afternoon'))}

            <div className="wk-cell ca">TỐI</div>
            {DAYS.map((day) => renderCell(day, 'evening'))}
          </div>
        )}
        <div style={{ padding: '10px 14px', display: 'flex', gap: 16, fontSize: 12, borderTop: '1px solid var(--border)', background: '#f8fafc', flexWrap: 'wrap' }}>
          <span style={{ display: 'flex', alignItems: 'center', gap: 6 }}>
            <span style={{ width: 12, height: 12, background: '#dbeafe', borderLeft: '3px solid #2196f3', borderRadius: 2, display: 'inline-block' }} />
            Lý thuyết
          </span>
          <span style={{ display: 'flex', alignItems: 'center', gap: 6 }}>
            <span style={{ width: 12, height: 12, background: '#dcfce7', borderLeft: '3px solid #22c55e', borderRadius: 2, display: 'inline-block' }} />
            Thực hành
          </span>
          <span style={{ display: 'flex', alignItems: 'center', gap: 6 }}>
            <span style={{ width: 12, height: 12, background: '#fef3c7', borderLeft: '3px solid #f59e0b', borderRadius: 2, display: 'inline-block' }} />
            Lịch thi / Khác
          </span>
        </div>
      </div>

      {modalOpen && (
        <div className="ov open">
          <div className="modal" style={{ width: 560 }}>
            <div className="modal-hd">
              <span className="modal-title">{editing ? `Sửa buổi học — ${editing.classCode}` : 'Thêm buổi học mới'}</span>
              <button className="close-btn" onClick={() => setModalOpen(false)}>×</button>
            </div>
            <div className="modal-body">
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Lớp học phần (*)</label>
                  <select className="fc" value={form.classId} onChange={(e) => setForm({ ...form, classId: e.target.value })}>
                    <option value="">-- Chọn lớp --</option>
                    {classes.map((c) => (
                      <option key={c.id} value={c.id}>{c.code} — {c.course?.name || c.name}</option>
                    ))}
                  </select>
                </div>
                <div className="fg">
                  <label className="fl">Phòng học (*)</label>
                  <select className="fc" value={form.roomId} onChange={(e) => setForm({ ...form, roomId: e.target.value })}>
                    <option value="">-- Chọn phòng --</option>
                    {rooms.map((r) => (
                      <option key={r.id} value={r.id}>{r.code} — {r.name} ({r.capacity} chỗ)</option>
                    ))}
                  </select>
                </div>
              </div>

              <div className="grid2">
                <div className="fg">
                  <label className="fl">Thứ trong tuần (*)</label>
                  <select className="fc" value={form.dayOfWeek} onChange={(e) => setForm({ ...form, dayOfWeek: Number(e.target.value) })}>
                    {DAYS.map((d) => <option key={d} value={d}>{DAY_LABELS[d]}</option>)}
                  </select>
                </div>
                <div className="fg">
                  <label className="fl">Khung tiết quy chuẩn (*)</label>
                  <select className="fc" value={form.presetKey} onChange={(e) => handlePresetChange(e.target.value)}>
                    {PERIOD_PRESETS.map((p) => (
                      <option key={p.key} value={p.key}>{p.label}</option>
                    ))}
                  </select>
                </div>
              </div>

              <div className="grid3">
                <div className="fg">
                  <label className="fl">Loại buổi học</label>
                  <select className="fc" value={form.sessionType} onChange={(e) => setForm({ ...form, sessionType: e.target.value })}>
                    <option value="REGULAR">Lý thuyết (REGULAR)</option>
                    <option value="PRACTICE">Thực hành (PRACTICE)</option>
                    <option value="EXAM">Thi (EXAM)</option>
                  </select>
                </div>
                <div className="fg">
                  <label className="fl">Từ ngày (*)</label>
                  <input type="date" className="fc" value={form.effectiveFrom} onChange={(e) => setForm({ ...form, effectiveFrom: e.target.value })} />
                </div>
                <div className="fg">
                  <label className="fl">Đến ngày</label>
                  <input type="date" className="fc" value={form.effectiveTo} onChange={(e) => setForm({ ...form, effectiveTo: e.target.value })} />
                </div>
              </div>

              <div className="fg">
                <label className="fl">Ghi chú</label>
                <input className="fc" value={form.notes} onChange={(e) => setForm({ ...form, notes: e.target.value })} placeholder="Ghi chú buổi học..." />
              </div>
            </div>
            <div className="modal-ft" style={{ justifyContent: 'space-between' }}>
              <div>
                {editing && (
                  <button className="btn btn-danger" onClick={() => handleDelete(editing)}>
                    <Trash2 className="w-4 h-4 inline-block mr-1" /> Xóa buổi học
                  </button>
                )}
              </div>
              <div style={{ display: 'flex', gap: 8 }}>
                <button className="btn btn-ghost" onClick={() => setModalOpen(false)}>Hủy</button>
                <button className="btn btn-blue" onClick={handleSave} disabled={saving}>
                  <Save className="w-4 h-4 inline-block mr-1" /> {saving ? 'Đang lưu...' : 'Lưu lịch học'}
                </button>
              </div>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
