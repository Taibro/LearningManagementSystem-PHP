import React, { useState, useEffect, useCallback, useMemo } from 'react';
import { Save } from 'lucide-react';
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

export default function Semesters() {
  const [academicYears, setAcademicYears] = useState([]);
  const [semesters, setSemesters] = useState([]);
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
    setTimeout(() => setToast(null), 3000);
  };

  const loadData = useCallback(async () => {
    try {
      const [ayList, semList] = await Promise.all([getAcademicYears(), getSemesters()]);
      setAcademicYears(ayList);
      setSemesters(semList);
    } catch {
      showToast('Lỗi khi tải năm học & học kỳ!', 'error');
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
      loadData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Lỗi khi xóa học kỳ!', 'error');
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

  return (
    <div className="page" style={{ position: 'relative' }}>
      {toast && (
        <div
          style={{
            position: 'fixed',
            top: '20px',
            right: '20px',
            zIndex: 9999,
            padding: '12px 20px',
            borderRadius: '4px',
            color: '#fff',
            boxShadow: '0 4px 12px rgba(0,0,0,0.15)',
            background: toast.type === 'success' ? '#4caf50' : '#f44336',
          }}
        >
          {toast.msg}
        </div>
      )}

      <div className="ph" style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
        <div>
          <div className="ph-title">Năm học &amp; Học kỳ</div>
          <div className="ph-sub">Quản lý cấu trúc thời gian đào tạo</div>
        </div>
        <div style={{ display: 'flex', gap: '10px' }}>
          <button className="btn btn-ghost" style={{ border: '1px solid #ccc' }} onClick={() => openAyModal()}>
            + Thêm Năm học
          </button>
          <button className="btn btn-blue" onClick={() => openSemModal()}>
            + Thêm Học kỳ
          </button>
        </div>
      </div>

      <div className="grid2">
        <div className="card">
          <div className="card-hd"><div className="card-title">Danh sách Năm học</div></div>
          <table className="tbl">
            <thead>
              <tr>
                <th>Tên năm học</th>
                <th>Thời gian</th>
                <th>Hiện tại</th>
                <th>Thao tác</th>
              </tr>
            </thead>
            <tbody>
              {academicYears.map((ay) => (
                <tr key={ay.id}>
                  <td style={{ fontWeight: 700 }}>{ay.name}</td>
                  <td style={{ fontSize: '12px' }}>{ay.startDate} → {ay.endDate}</td>
                  <td>
                    {ay.isCurrent ? (
                      <span className="badge b-green">Hiện tại</span>
                    ) : (
                      <span className="badge b-gray">Khác</span>
                    )}
                  </td>
                  <td>
                    <div style={{ display: 'flex', gap: '4px' }}>
                      <button className="btn btn-ghost btn-xs" onClick={() => openAyModal(ay)}>Sửa</button>
                      <button className="btn btn-danger btn-xs" onClick={() => handleDeleteAy(ay.id)}>Xóa</button>
                    </div>
                  </td>
                </tr>
              ))}
              {academicYears.length === 0 && (
                <tr><td colSpan="4" style={{ textAlign: 'center' }}>Chưa có dữ liệu</td></tr>
              )}
            </tbody>
          </table>
        </div>

        <div className="card">
          <div className="card-hd"><div className="card-title">Danh sách Học kỳ</div></div>
          <table className="tbl">
            <thead>
              <tr>
                <th>Mã</th>
                <th>Tên HK</th>
                <th>Năm học</th>
                <th>Thời gian</th>
                <th>Hiện tại</th>
                <th>Thao tác</th>
              </tr>
            </thead>
            <tbody>
              {semesters.map((sem) => (
                <tr key={sem.id}>
                  <td style={{ fontWeight: 700, color: 'var(--blue)' }}>{sem.code}</td>
                  <td style={{ fontWeight: 600 }}>{sem.name}</td>
                  <td>{yearNameByNumericId.get(Number(sem.academicYearId)) || '—'}</td>
                  <td style={{ fontSize: '12px' }}>{sem.startDate} → {sem.endDate}</td>
                  <td>
                    {sem.isCurrent ? (
                      <span className="badge b-blue">Hiện tại</span>
                    ) : (
                      <span className="badge b-gray">Khác</span>
                    )}
                  </td>
                  <td>
                    <div style={{ display: 'flex', gap: '4px' }}>
                      <button className="btn btn-ghost btn-xs" onClick={() => openSemModal(sem)}>Sửa</button>
                      <button className="btn btn-danger btn-xs" onClick={() => handleDeleteSem(sem.id)}>Xóa</button>
                    </div>
                  </td>
                </tr>
              ))}
              {semesters.length === 0 && (
                <tr><td colSpan="6" style={{ textAlign: 'center' }}>Chưa có dữ liệu</td></tr>
              )}
            </tbody>
          </table>
        </div>
      </div>

      {ayModalOpen && (
        <div className="ov open">
          <div className="modal">
            <div className="modal-hd">
              <span className="modal-title">{currentAy.id ? 'Sửa Năm học' : 'Thêm Năm học'}</span>
              <button className="close-btn" onClick={() => setAyModalOpen(false)}>×</button>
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
              <button className="btn btn-ghost" onClick={() => setAyModalOpen(false)}>Hủy</button>
              <button className="btn btn-blue" onClick={handleSaveAy}>
                <Save className="w-4 h-4 inline-block mr-2" /> Lưu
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
              <button className="close-btn" onClick={() => setSemModalOpen(false)}>×</button>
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
              <button className="btn btn-ghost" onClick={() => setSemModalOpen(false)}>Hủy</button>
              <button className="btn btn-blue" onClick={handleSaveSem}>
                <Save className="w-4 h-4 inline-block mr-2" /> Lưu
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
