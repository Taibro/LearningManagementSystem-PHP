import React, { useState, useEffect, useCallback, useMemo } from 'react';
import { Info, Calculator, Pencil, Save, Award } from 'lucide-react';
import {
  getClasses,
  getClassGrades,
  getCatalogSemesters,
  getGradeSummaries,
  recalculateGrades,
  updateGradeSummary,
} from '../../schoolAdminApi';
import PaginationBar from '../../components/PaginationBar';
import { paginateStudentGroups } from '../../utils/studentGrouping';

export default function Grades() {
  const [activeTab, setActiveTab] = useState('class'); // 'class' | 'summary'
  const [classes, setClasses] = useState([]);
  const [semesters, setSemesters] = useState([]);
  const [selectedClassId, setSelectedClassId] = useState('');
  const [classStatus, setClassStatus] = useState('');
  const [grades, setGrades] = useState([]);
  const [loading, setLoading] = useState(false);

  const [selectedSemesterId, setSelectedSemesterId] = useState('');
  const [summaries, setSummaries] = useState([]);
  const [summarySearch, setSummarySearch] = useState('');
  const [summaryPage, setSummaryPage] = useState(1);
  const [recalcLoading, setRecalcLoading] = useState(false);

  const [editSummary, setEditSummary] = useState(null);
  const [summaryForm, setSummaryForm] = useState({
    conductScore: '',
    conductRank: 'Tốt',
    isEligibleScholarship: false,
    scholarshipType: '',
    scholarshipAmount: '',
  });
  const [toast, setToast] = useState(null);

  const showToast = (msg, type = 'success') => {
    setToast({ msg, type });
    setTimeout(() => setToast(null), 3500);
  };

  useEffect(() => {
    Promise.all([getClasses().catch(() => []), getCatalogSemesters().catch(() => [])]).then(([clsList, semList]) => {
      setClasses(clsList);
      setSemesters(semList);
      if (clsList.length > 0) setSelectedClassId(clsList[0].id);
      const cur = semList.find((s) => s.isCurrent) || semList[0];
      if (cur) setSelectedSemesterId(cur.id);
    });
  }, []);

  const fetchGrades = useCallback(async () => {
    if (!selectedClassId) return;
    setLoading(true);
    try {
      const res = await getClassGrades(selectedClassId);
      setClassStatus(res?.classStatus || '');
      setGrades(res?.items || []);
    } catch {
      setGrades([]);
    } finally {
      setLoading(false);
    }
  }, [selectedClassId]);

  const fetchSummaries = useCallback(async () => {
    setLoading(true);
    try {
      const items = await getGradeSummaries(selectedSemesterId ? { semesterId: selectedSemesterId } : {});
      setSummaries(Array.isArray(items) ? items : []);
    } catch {
      setSummaries([]);
    } finally {
      setLoading(false);
    }
  }, [selectedSemesterId]);

  useEffect(() => {
    if (activeTab === 'class' && selectedClassId) {
      fetchGrades();
    }
  }, [activeTab, selectedClassId, fetchGrades]);

  useEffect(() => {
    if (activeTab === 'summary') {
      fetchSummaries();
    }
  }, [activeTab, fetchSummaries]);

  const handleRecalculate = async () => {
    if (!selectedSemesterId) {
      showToast('Vui lòng chọn học kỳ cần tính lại GPA!', 'error');
      return;
    }
    setRecalcLoading(true);
    try {
      const res = await recalculateGrades(selectedSemesterId);
      showToast(`Đã tính lại GPA & xét học bổng cho ${res?.updatedCount ?? 0} sinh viên!`);
      fetchSummaries();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Lỗi khi tính lại GPA!', 'error');
    } finally {
      setRecalcLoading(false);
    }
  };

  const openEditSummary = (s) => {
    setEditSummary(s);
    setSummaryForm({
      conductScore: s.conduct_score ?? '',
      conductRank: s.conduct_rank || 'Tốt',
      isEligibleScholarship: Boolean(s.is_eligible_scholarship),
      scholarshipType: s.scholarship_type || '',
      scholarshipAmount: s.scholarship_amount ?? '',
    });
  };

  const handleSaveSummary = async () => {
    if (!editSummary) return;
    try {
      await updateGradeSummary(editSummary.student_semester_summaries_id || editSummary.id, {
        conductScore: summaryForm.conductScore === '' ? null : Number(summaryForm.conductScore),
        conductRank: summaryForm.conductRank || null,
        isEligibleScholarship: Boolean(summaryForm.isEligibleScholarship),
        scholarshipType: summaryForm.scholarshipType || null,
        scholarshipAmount: summaryForm.scholarshipAmount === '' ? null : Number(summaryForm.scholarshipAmount),
      });
      showToast('Cập nhật điểm rèn luyện & học bổng thành công!');
      setEditSummary(null);
      fetchSummaries();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Không thể cập nhật tổng kết!', 'error');
    }
  };

  const filteredSummaries = useMemo(() => {
    const q = summarySearch.trim().toLowerCase();
    if (!q) return summaries;
    return summaries.filter((s) => {
      const text = `${s.student?.student_code || ''} ${s.student?.user?.full_name || ''}`.toLowerCase();
      return text.includes(q);
    });
  }, [summaries, summarySearch]);

  const { pagedGroups: pagedSummaries, meta } = useMemo(
    () => paginateStudentGroups(filteredSummaries, summaryPage, 12),
    [filteredSummaries, summaryPage]
  );

  return (
    <div className="page" style={{ position: 'relative' }}>
      {toast && <div className={`toast ${toast.type === 'success' ? 'toast-ok' : 'toast-err'}`}>{toast.msg}</div>}

      <div className="ph">
        <div>
          <div className="ph-title">Quản lý Điểm &amp; Tổng kết Học bổng</div>
          <div className="ph-sub">Tra cứu bảng điểm lớp học phần và tính GPA, rèn luyện, học bổng theo học kỳ</div>
        </div>
        {classStatus && activeTab === 'class' && <span className="badge b-blue">Trạng thái lớp: {classStatus}</span>}
      </div>

      <div style={{ display: 'flex', gap: 8, marginBottom: 16 }}>
        <button
          className={`btn btn-sm ${activeTab === 'class' ? 'btn-blue' : 'btn-outline'}`}
          onClick={() => setActiveTab('class')}
        >
          Bảng điểm theo Lớp HP
        </button>
        <button
          className={`btn btn-sm ${activeTab === 'summary' ? 'btn-blue' : 'btn-outline'}`}
          onClick={() => setActiveTab('summary')}
        >
          <Award className="w-4 h-4 inline-block mr-1" /> Tổng kết GPA &amp; Học bổng
        </button>
      </div>

      {activeTab === 'class' ? (
        <>
          <div className="card mb4">
            <div className="filter-bar">
              <select className="fc" style={{ maxWidth: 340 }} value={selectedClassId} onChange={(e) => setSelectedClassId(e.target.value)}>
                {classes.length === 0 ? (
                  <option value="">Chưa có lớp học phần</option>
                ) : (
                  classes.map((c) => (
                    <option key={c.id} value={c.id}>{c.code} — {c.course?.name || c.name}</option>
                  ))
                )}
              </select>
              <button className="btn btn-blue btn-sm" onClick={fetchGrades} disabled={!selectedClassId}>
                {loading ? 'Đang tải...' : 'Xem bảng điểm'}
              </button>
            </div>
          </div>

          <div className="card">
            <table className="tbl">
              <thead>
                <tr>
                  <th>MSSV</th>
                  <th>Họ tên sinh viên</th>
                  <th>CC</th>
                  <th>TX1</th>
                  <th>GK</th>
                  <th>CK</th>
                  <th>Tổng</th>
                  <th>Điểm chữ</th>
                  <th>Kết quả</th>
                </tr>
              </thead>
              <tbody>
                {grades.map((g) => (
                  <tr key={g.enrollmentId || g.studentId}>
                    <td style={{ fontWeight: 700, color: 'var(--blue)' }}>{g.studentCode}</td>
                    <td>{g.fullName}</td>
                    <td>{g.attendanceScore ?? '—'}</td>
                    <td>{g.regularScore1 ?? '—'}</td>
                    <td>{g.midtermScore ?? '—'}</td>
                    <td>{g.finalScore ?? '—'}</td>
                    <td style={{ fontWeight: 700 }}>{g.totalScore ?? '—'}</td>
                    <td style={{ fontWeight: 700 }}>{g.gradeLetter || '—'}</td>
                    <td>
                      {g.isPassed === true ? (
                        <span className="badge b-green">Đạt</span>
                      ) : g.isPassed === false ? (
                        <span className="badge b-red">Chưa đạt</span>
                      ) : (
                        '—'
                      )}
                    </td>
                  </tr>
                ))}
                {grades.length === 0 && (
                  <tr>
                    <td colSpan="9" style={{ textAlign: 'center', padding: 20 }}>Chưa có dữ liệu bảng điểm</td>
                  </tr>
                )}
              </tbody>
            </table>
            <div style={{ padding: '14px 20px', background: '#eff6ff', fontSize: 12, color: 'var(--muted)', borderTop: '1px solid var(--border)' }}>
              <Info className="w-4 h-4 inline-block mr-2" /> Điểm chi tiết từng lớp được giảng viên cập nhật trực tiếp hoặc admin điều chỉnh tại mục Đăng ký học phần.
            </div>
          </div>
        </>
      ) : (
        <>
          <div className="card mb4">
            <div className="filter-bar">
              <select
                className="fc"
                style={{ maxWidth: 260 }}
                value={selectedSemesterId}
                onChange={(e) => {
                  setSelectedSemesterId(e.target.value);
                  setSummaryPage(1);
                }}
              >
                <option value="">Tất cả học kỳ</option>
                {semesters.map((s) => (
                  <option key={s.id} value={s.id}>{s.name} ({s.code})</option>
                ))}
              </select>
              <input
                className="fc"
                style={{ maxWidth: 240 }}
                placeholder="Tìm MSSV hoặc họ tên..."
                value={summarySearch}
                onChange={(e) => {
                  setSummarySearch(e.target.value);
                  setSummaryPage(1);
                }}
              />
              <button className="btn btn-blue btn-sm" onClick={handleRecalculate} disabled={!selectedSemesterId || recalcLoading}>
                <Calculator className="w-4 h-4 inline-block mr-1" />
                {recalcLoading ? 'Đang tính lại...' : 'Tính lại GPA & Học bổng'}
              </button>
            </div>
          </div>

          <div className="card">
            <table className="tbl">
              <thead>
                <tr>
                  <th>MSSV</th>
                  <th>Họ tên</th>
                  <th>Học kỳ</th>
                  <th>TC đạt</th>
                  <th>GPA (10)</th>
                  <th>GPA (4)</th>
                  <th>Rèn luyện</th>
                  <th>Học lực</th>
                  <th>Học bổng</th>
                  <th>Thao tác</th>
                </tr>
              </thead>
              <tbody>
                {pagedSummaries.length === 0 ? (
                  <tr><td colSpan="10" style={{ textAlign: 'center', padding: 20 }}>Chưa có bảng tổng kết GPA</td></tr>
                ) : (
                  pagedSummaries.map((s) => (
                    <tr key={s.student_semester_summaries_id || s.id}>
                      <td style={{ fontWeight: 700, color: 'var(--blue)' }}>{s.student?.student_code || '—'}</td>
                      <td>{s.student?.user?.full_name || '—'}</td>
                      <td>{s.semester?.code || s.semester?.name || '—'}</td>
                      <td>{s.credits_earned ?? 0}</td>
                      <td style={{ fontWeight: 700 }}>{s.gpa_10 ?? '—'}</td>
                      <td style={{ fontWeight: 700, color: 'var(--blue)' }}>{s.gpa_4 ?? '—'}</td>
                      <td>{s.conduct_score ?? '—'} ({s.conduct_rank || '—'})</td>
                      <td><span className="badge b-blue">{s.academic_rank || '—'}</span></td>
                      <td>
                        {s.is_eligible_scholarship ? (
                          <span className="badge b-green">
                            {s.scholarship_type || 'Đủ ĐK'} {s.scholarship_amount ? `(${Number(s.scholarship_amount).toLocaleString('vi-VN')}đ)` : ''}
                          </span>
                        ) : (
                          <span className="badge b-gray">Không</span>
                        )}
                      </td>
                      <td>
                        <button className="btn btn-outline btn-xs" onClick={() => openEditSummary(s)}>
                          <Pencil className="w-3 h-3 inline-block mr-1" /> Sửa
                        </button>
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
            <PaginationBar meta={meta} onPageChange={setSummaryPage} />
          </div>
        </>
      )}

      {editSummary && (
        <div className="ov open">
          <div className="modal" style={{ width: 480 }}>
            <div className="modal-hd">
              <span className="modal-title">Điều chỉnh Rèn luyện &amp; Học bổng ({editSummary.student?.student_code})</span>
              <button className="close-btn" onClick={() => setEditSummary(null)}>×</button>
            </div>
            <div className="modal-body">
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Điểm rèn luyện (0–100)</label>
                  <input type="number" min="0" max="100" className="fc" value={summaryForm.conductScore} onChange={(e) => setSummaryForm({ ...summaryForm, conductScore: e.target.value })} />
                </div>
                <div className="fg">
                  <label className="fl">Xếp loại rèn luyện</label>
                  <select className="fc" value={summaryForm.conductRank} onChange={(e) => setSummaryForm({ ...summaryForm, conductRank: e.target.value })}>
                    <option value="Xuất sắc">Xuất sắc</option>
                    <option value="Tốt">Tốt</option>
                    <option value="Khá">Khá</option>
                    <option value="Trung bình">Trung bình</option>
                    <option value="Yếu">Yếu</option>
                  </select>
                </div>
              </div>
              <div className="fg" style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                <input type="checkbox" checked={summaryForm.isEligibleScholarship} onChange={(e) => setSummaryForm({ ...summaryForm, isEligibleScholarship: e.target.checked })} />
                <label>Đủ điều kiện nhận học bổng học kỳ</label>
              </div>
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Loại học bổng</label>
                  <input className="fc" value={summaryForm.scholarshipType} onChange={(e) => setSummaryForm({ ...summaryForm, scholarshipType: e.target.value })} placeholder="VD: Khuyến khích học tập" />
                </div>
                <div className="fg">
                  <label className="fl">Mức tiền (VNĐ)</label>
                  <input type="number" min="0" className="fc" value={summaryForm.scholarshipAmount} onChange={(e) => setSummaryForm({ ...summaryForm, scholarshipAmount: e.target.value })} />
                </div>
              </div>
            </div>
            <div className="modal-ft">
              <button className="btn btn-ghost" onClick={() => setEditSummary(null)}>Hủy</button>
              <button className="btn btn-blue" onClick={handleSaveSummary}>
                <Save className="w-4 h-4 inline-block mr-1" /> Lưu cập nhật
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
