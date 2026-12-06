import React, { useState, useEffect, useCallback, useMemo } from 'react';
import { CalendarDays, CheckCircle2, Edit, Plus, Save, Search, Trash2 } from 'lucide-react';
import PaginationBar from '../../components/PaginationBar';
import { paginateStudentGroups } from '../../utils/studentGrouping';
import {
  getAcademicYears,
  getSemesters,
  createAcademicYear,
  updateAcademicYear,
  deleteAcademicYear,
  createSemester,
  updateSemester,
  deleteSemester,
} from '../../schoolAdminApi';

const fmtDate = (iso) => {
  if (!iso) return '—';
  const [y, m, d] = String(iso).slice(0, 10).split('-');
  return y && m && d ? `${d}/${m}/${y}` : iso;
};

const getTodayIso = () => {
  const now = new Date();
  const y = now.getFullYear();
  const m = String(now.getMonth() + 1).padStart(2, '0');
  const d = String(now.getDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
};

export default function Semesters() {
  const [academicYears, setAcademicYears] = useState([]);
  const [semesters, setSemesters] = useState([]);
  const [search, setSearch] = useState('');
  const [yearFilter, setYearFilter] = useState('');
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [toast, setToast] = useState(null);

  const [ayModalOpen, setAyModalOpen] = useState(false);
  const [semModalOpen, setSemModalOpen] = useState(false);

  const [currentAy, setCurrentAy] = useState({ id: null, name: '', startDate: '', endDate: '', isCurrent: true });
  const [currentSem, setCurrentSem] = useState({
    id: null,
    academicYearId: '',
    code: '',
    name: '',
    startDate: '',
    endDate: '',
    isCurrent: true,
  });

  const showToast = (msg, type = 'success') => {
    setToast({ msg, type });
    setTimeout(() => setToast(null), 3200);
  };

  const loadData = useCallback(async () => {
    setLoading(true);
    try {
      const [ayList, semList] = await Promise.all([getAcademicYears(), getSemesters()]);
      setAcademicYears(Array.isArray(ayList) ? ayList : []);
      setSemesters(Array.isArray(semList) ? semList : []);
    } catch {
      showToast('Lỗi khi tải năm học & học kỳ!', 'error');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadData();
  }, [loadData]);

  const yearNameByNumericId = useMemo(() => {
    const map = new Map();
    academicYears.forEach((ay) => map.set(Number(ay.numericId), ay.name));
    return map;
  }, [academicYears]);

  const semCountByYear = useMemo(() => {
    const map = new Map();
    semesters.forEach((s) => {
      const key = Number(s.academicYearId);
      map.set(key, (map.get(key) || 0) + 1);
    });
    return map;
  }, [semesters]);

  const filteredSemesters = useMemo(() => {
    const q = search.trim().toLowerCase();
    return semesters.filter((sem) => {
      if (yearFilter && Number(sem.academicYearId) !== Number(yearFilter)) return false;
      if (!q) return true;
      return (
        String(sem.code || '').toLowerCase().includes(q) ||
        String(sem.name || '').toLowerCase().includes(q)
      );
    });
  }, [semesters, yearFilter, search]);

  const { pagedGroups: pagedSemesters, meta: semMeta } = useMemo(
    () => paginateStudentGroups(filteredSemesters, page, 10),
    [filteredSemesters, page]
  );

  const handleSaveAy = async () => {
    try {
      if (currentAy.id) {
        await updateAcademicYear(currentAy.id, {
          name: currentAy.name,
          isCurrent: Boolean(currentAy.isCurrent),
        });
        showToast('Cập nhật năm học thành công!');
      } else {
        await createAcademicYear({
          name: currentAy.name,
          startDate: currentAy.startDate,
          endDate: currentAy.endDate,
          isCurrent: Boolean(currentAy.isCurrent),
        });
        showToast('Thêm năm học thành công!');
      }
      setAyModalOpen(false);
      window.dispatchEvent(new Event('lms-semester-updated'));
      loadData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Lỗi khi lưu năm học!', 'error');
    }
  };

  const handleDeleteAy = async (id) => {
    if (!window.confirm('Bạn có chắc muốn xóa năm học này?')) return;
    try {
      await deleteAcademicYear(id);
      showToast('Đã xóa năm học!');
      loadData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Lỗi khi xóa năm học!', 'error');
    }
  };

  const openAyModal = (ay = null) => {
    setCurrentAy(
      ay
        ? { ...ay }
        : { id: null, name: '', startDate: '', endDate: '', isCurrent: true }
    );
    setAyModalOpen(true);
  };

  const handleSaveSem = async () => {
    try {
      if (currentSem.id) {
        await updateSemester(currentSem.id, {
          name: currentSem.name,
          isCurrent: Boolean(currentSem.isCurrent),
        });
        showToast('Cập nhật học kỳ thành công!');
      } else {
        await createSemester({
          academicYearId: Number(currentSem.academicYearId),
          code: currentSem.code,
          name: currentSem.name,
          startDate: currentSem.startDate,
          endDate: currentSem.endDate,
          isCurrent: Boolean(currentSem.isCurrent),
        });
        showToast('Thêm học kỳ thành công!');
      }
      setSemModalOpen(false);
      window.dispatchEvent(new Event('lms-semester-updated'));
      loadData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Lỗi khi lưu học kỳ!', 'error');
    }
  };

  const handleDeleteSem = async (id) => {
    if (!window.confirm('Bạn có chắc muốn xóa học kỳ này?')) return;
    try {
      await deleteSemester(id);
      showToast('Đã xóa học kỳ!');
      window.dispatchEvent(new Event('lms-semester-updated'));
      loadData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Lỗi khi xóa học kỳ!', 'error');
    }
  };

  const handleSetCurrentSem = async (sem) => {
    try {
      await updateSemester(sem.id, { name: sem.name, isCurrent: true });
      showToast(`Đã đặt ${sem.name} làm học kỳ hiện hành.`);
      window.dispatchEvent(new Event('lms-semester-updated'));
      loadData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể đặt học kỳ hiện hành!', 'error');
    }
  };

  const openSemModal = (sem = null) => {
    setCurrentSem(
      sem
        ? { ...sem }
        : {
            id: null,
            academicYearId: academicYears[0]?.numericId || '',
            code: '',
            name: '',
            startDate: '',
            endDate: '',
            isCurrent: true,
          }
    );
    setSemModalOpen(true);
  };

  const todayIso = getTodayIso();

  return (
    <div className="page" style={{ position: 'relative', display: 'flex', flexDirection: 'column', gap: '18px' }}>
      {toast && <div className={`toast ${toast.type === 'error' ? 'toast-err' : 'toast-ok'}`}>{toast.msg}</div>}

      <div className="ph" style={{ marginBottom: 0 }}>
        <div>
          <div className="ph-title">Năm học &amp; Học kỳ</div>
          <div className="ph-sub">Quản lý cấu trúc thời gian đào tạo toàn trường</div>
        </div>
        <div style={{ display: 'flex', gap: '10px', flexWrap: 'wrap' }}>
          <button type="button" className="btn btn-ghost" onClick={() => openAyModal()}>
            <Plus className="w-4 h-4 inline-block mr-1" /> Thêm Năm học
          </button>
          <button type="button" className="btn btn-blue" onClick={() => openSemModal()} disabled={academicYears.length === 0}>
            <Plus className="w-4 h-4 inline-block mr-1" /> Thêm Học kỳ
          </button>
        </div>
      </div>

      {/* PHẦN 1: DANH SÁCH NĂM HỌC */}
      <div className="card">
        <div className="card-hd" style={{ flexWrap: 'wrap', gap: '8px' }}>
          <div className="card-title">
            <CalendarDays className="w-4 h-4 inline-block mr-2" /> Năm học ({academicYears.length})
          </div>
          {yearFilter && (
            <button type="button" className="btn btn-ghost btn-xs" onClick={() => { setYearFilter(''); setPage(1); }}>
              Xem tất cả năm học
            </button>
          )}
        </div>
        <div style={{ padding: '16px', display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(235px, 1fr))', gap: '12px' }}>
          {academicYears.map((ay) => {
            const isSelected = String(yearFilter) === String(ay.numericId);
            const ayEndPast = Boolean(ay.endDate && String(ay.endDate).slice(0, 10) < todayIso);
            const ayCount = semCountByYear.get(Number(ay.numericId)) || 0;
            return (
              <div
                key={ay.id}
                onClick={() => { setYearFilter(isSelected ? '' : String(ay.numericId)); setPage(1); }}
                style={{
                  cursor: 'pointer',
                  borderRadius: '12px',
                  padding: '14px 16px',
                  border: isSelected
                    ? '1.5px solid #2563eb'
                    : ay.isCurrent && !ayEndPast
                      ? '1.5px solid #86efac'
                      : '1px solid #e2e8f0',
                  background: ay.isCurrent && !ayEndPast
                    ? 'linear-gradient(135deg, #f0fdf4 0%, #ffffff 100%)'
                    : isSelected
                      ? '#eff6ff'
                      : '#f8fafc',
                  display: 'flex',
                  flexDirection: 'column',
                  gap: '10px',
                  transition: 'border-color 0.15s ease, box-shadow 0.15s ease',
                }}
              >
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '8px' }}>
                  <div style={{ fontWeight: 700, fontSize: '15px', color: '#0f172a', whiteSpace: 'nowrap' }}>
                    {ay.name}
                  </div>
                  {ay.isCurrent && !ayEndPast ? (
                    <span className="badge b-green" style={{ whiteSpace: 'nowrap' }}>
                      <span className="dot-on" /> Hiện hành
                    </span>
                  ) : ayEndPast ? (
                    <span className="badge b-gray" style={{ whiteSpace: 'nowrap' }}>
                      Đã kết thúc
                    </span>
                  ) : (
                    <span className="badge b-gray" style={{ whiteSpace: 'nowrap' }}>
                      Lưu trữ
                    </span>
                  )}
                </div>
                <div style={{ fontSize: '12px', color: '#64748b', whiteSpace: 'nowrap' }}>
                  {fmtDate(ay.startDate)} → {fmtDate(ay.endDate)} · {ayCount} học kỳ
                </div>
                <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '6px', paddingTop: '6px', borderTop: '1px solid rgba(148, 163, 184, 0.18)' }}>
                  <button
                    type="button"
                    className="btn btn-ghost btn-xs"
                    onClick={(e) => { e.stopPropagation(); openAyModal(ay); }}
                  >
                    <Edit className="w-3.5 h-3.5 inline-block mr-1" /> Sửa
                  </button>
                  <button
                    type="button"
                    className="btn btn-danger btn-xs"
                    onClick={(e) => { e.stopPropagation(); handleDeleteAy(ay.id); }}
                  >
                    <Trash2 className="w-3.5 h-3.5 inline-block mr-1" /> Xóa
                  </button>
                </div>
              </div>
            );
          })}
          {academicYears.length === 0 && (
            <div style={{ gridColumn: '1 / -1', textAlign: 'center', color: 'var(--muted)', padding: '20px' }}>
              {loading ? 'Đang tải...' : 'Chưa có năm học nào.'}
            </div>
          )}
        </div>
      </div>

      {/* PHẦN 2: BẢNG HỌC KỲ TOÀN CHIỀU RỘNG */}
      <div className="card">
        <div className="card-hd" style={{ flexWrap: 'wrap', gap: '10px' }}>
          <div className="card-title">Danh sách Học kỳ ({filteredSemesters.length})</div>
          <div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap', alignItems: 'center' }}>
            <div style={{ position: 'relative' }}>
              <Search className="w-3.5 h-3.5" style={{ position: 'absolute', left: '10px', top: '50%', transform: 'translateY(-50%)', color: '#94a3b8' }} />
              <input
                className="fc"
                style={{ width: '210px', padding: '6px 10px 6px 30px' }}
                placeholder="Tìm mã hoặc tên học kỳ..."
                value={search}
                onChange={(e) => {
                  setSearch(e.target.value);
                  setPage(1);
                }}
              />
            </div>
            <select
              className="fc"
              style={{ width: '175px', padding: '6px 10px' }}
              value={yearFilter}
              onChange={(e) => {
                setYearFilter(e.target.value);
                setPage(1);
              }}
            >
              <option value="">Tất cả năm học</option>
              {academicYears.map((ay) => (
                <option key={ay.id} value={ay.numericId}>{ay.name}</option>
              ))}
            </select>
          </div>
        </div>

        <div style={{ overflowX: 'auto' }}>
          <table className="tbl" style={{ minWidth: '820px' }}>
            <thead>
              <tr>
                <th>Học kỳ</th>
                <th>Năm học</th>
                <th>Thời gian học</th>
                <th>Trạng thái học kỳ</th>
                <th style={{ textAlign: 'right' }}>Thao tác</th>
              </tr>
            </thead>
            <tbody>
              {pagedSemesters.map((sem) => {
                const isPast = Boolean(sem.endDate && String(sem.endDate).slice(0, 10) < todayIso);
                return (
                  <tr key={sem.id} style={sem.isCurrent && !isPast ? { background: '#f8fbff' } : undefined}>
                    <td>
                      <div style={{ fontWeight: 700, color: '#0f172a', whiteSpace: 'nowrap' }}>{sem.name}</div>
                      <div style={{ fontSize: '12px', color: 'var(--blue)', fontWeight: 600, whiteSpace: 'nowrap', marginTop: '2px' }}>
                        {sem.code}
                      </div>
                    </td>
                    <td style={{ whiteSpace: 'nowrap', fontWeight: 500 }}>
                      {yearNameByNumericId.get(Number(sem.academicYearId)) || '—'}
                    </td>
                    <td style={{ whiteSpace: 'nowrap', fontSize: '13px', color: '#334155' }}>
                      {fmtDate(sem.startDate)} → {fmtDate(sem.endDate)}
                    </td>
                    <td style={{ whiteSpace: 'nowrap' }}>
                      {isPast ? (
                        <span className="badge b-gray">Đã kết thúc</span>
                      ) : sem.isCurrent ? (
                        <span className="badge b-blue"><span className="dot-on" /> Đang hiện hành</span>
                      ) : (
                        <span className="badge b-amber">Khác</span>
                      )}
                    </td>
                    <td style={{ whiteSpace: 'nowrap', textAlign: 'right' }}>
                      <div style={{ display: 'inline-flex', gap: '6px', alignItems: 'center', justifyContent: 'flex-end' }}>
                        {!sem.isCurrent && !isPast && (
                          <button
                            type="button"
                            className="btn btn-ghost btn-xs"
                            title="Đặt làm học kỳ hiện hành"
                            onClick={() => handleSetCurrentSem(sem)}
                          >
                            <CheckCircle2 className="w-3.5 h-3.5 inline-block mr-1" /> Đặt hiện hành
                          </button>
                        )}
                        <button type="button" className="btn btn-ghost btn-xs" onClick={() => openSemModal(sem)}>
                          Sửa
                        </button>
                        <button type="button" className="btn btn-danger btn-xs" onClick={() => handleDeleteSem(sem.id)}>
                          Xóa
                        </button>
                      </div>
                    </td>
                  </tr>
                );
              })}
              {pagedSemesters.length === 0 && (
                <tr>
                  <td colSpan="5" style={{ textAlign: 'center', color: 'var(--muted)', padding: '24px' }}>
                    {loading ? 'Đang tải...' : 'Không tìm thấy học kỳ phù hợp.'}
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
        <PaginationBar meta={semMeta} onPageChange={setPage} />
      </div>

      {ayModalOpen && (
        <div className="ov open">
          <div className="modal">
            <div className="modal-hd">
              <span className="modal-title">{currentAy.id ? 'Sửa Năm học' : 'Thêm Năm học'}</span>
              <button type="button" className="close-btn" onClick={() => setAyModalOpen(false)}>×</button>
            </div>
            <div className="modal-body">
              <div className="fg">
                <label className="fl">Tên năm học</label>
                <input
                  className="fc"
                  value={currentAy.name}
                  onChange={(e) => setCurrentAy({ ...currentAy, name: e.target.value })}
                  placeholder="VD: 2025-2026"
                />
              </div>
              {!currentAy.id && (
                <div className="grid2">
                  <div className="fg">
                    <label className="fl">Ngày bắt đầu</label>
                    <input
                      type="date"
                      className="fc"
                      value={currentAy.startDate}
                      onChange={(e) => setCurrentAy({ ...currentAy, startDate: e.target.value })}
                    />
                  </div>
                  <div className="fg">
                    <label className="fl">Ngày kết thúc</label>
                    <input
                      type="date"
                      className="fc"
                      value={currentAy.endDate}
                      onChange={(e) => setCurrentAy({ ...currentAy, endDate: e.target.value })}
                    />
                  </div>
                </div>
              )}
              <div className="fg" style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                <input
                  type="checkbox"
                  checked={Boolean(currentAy.isCurrent)}
                  onChange={(e) => setCurrentAy({ ...currentAy, isCurrent: e.target.checked })}
                />
                <label>Đặt làm năm học hiện tại</label>
              </div>
            </div>
            <div className="modal-ft">
              <button type="button" className="btn btn-ghost" onClick={() => setAyModalOpen(false)}>Hủy</button>
              <button type="button" className="btn btn-blue" onClick={handleSaveAy}>
                <Save className="w-4 h-4 inline-block mr-1" /> Lưu
              </button>
            </div>
          </div>
        </div>
      )}

      {semModalOpen && (
        <div className="ov open">
          <div className="modal">
            <div className="modal-hd">
              <span className="modal-title">{currentSem.id ? 'Sửa Học kỳ' : 'Thêm Học kỳ'}</span>
              <button type="button" className="close-btn" onClick={() => setSemModalOpen(false)}>×</button>
            </div>
            <div className="modal-body">
              {!currentSem.id && (
                <>
                  <div className="fg">
                    <label className="fl">Năm học</label>
                    <select
                      className="fc"
                      value={currentSem.academicYearId}
                      onChange={(e) => setCurrentSem({ ...currentSem, academicYearId: e.target.value })}
                    >
                      <option value="">-- Chọn năm học --</option>
                      {academicYears.map((ay) => (
                        <option key={ay.id} value={ay.numericId}>{ay.name}</option>
                      ))}
                    </select>
                  </div>
                  <div className="fg">
                    <label className="fl">Mã học kỳ (*)</label>
                    <input
                      className="fc"
                      value={currentSem.code}
                      onChange={(e) => setCurrentSem({ ...currentSem, code: e.target.value })}
                      placeholder="VD: HK2_2526"
                    />
                  </div>
                </>
              )}
              <div className="fg">
                <label className="fl">Tên học kỳ</label>
                <input
                  className="fc"
                  value={currentSem.name}
                  onChange={(e) => setCurrentSem({ ...currentSem, name: e.target.value })}
                  placeholder="VD: Học kỳ 2 (2025-2026)"
                />
              </div>
              {!currentSem.id && (
                <div className="grid2">
                  <div className="fg">
                    <label className="fl">Ngày bắt đầu</label>
                    <input
                      type="date"
                      className="fc"
                      value={currentSem.startDate}
                      onChange={(e) => setCurrentSem({ ...currentSem, startDate: e.target.value })}
                    />
                  </div>
                  <div className="fg">
                    <label className="fl">Ngày kết thúc</label>
                    <input
                      type="date"
                      className="fc"
                      value={currentSem.endDate}
                      onChange={(e) => setCurrentSem({ ...currentSem, endDate: e.target.value })}
                    />
                  </div>
                </div>
              )}
              <div className="fg" style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                <input
                  type="checkbox"
                  checked={Boolean(currentSem.isCurrent)}
                  onChange={(e) => setCurrentSem({ ...currentSem, isCurrent: e.target.checked })}
                />
                <label>Đặt làm học kỳ hiện tại</label>
              </div>
            </div>
            <div className="modal-ft">
              <button type="button" className="btn btn-ghost" onClick={() => setSemModalOpen(false)}>Hủy</button>
              <button type="button" className="btn btn-blue" onClick={handleSaveSem}>
                <Save className="w-4 h-4 inline-block mr-1" /> Lưu
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
