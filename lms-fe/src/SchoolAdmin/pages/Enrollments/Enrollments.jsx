import React, { useState, useEffect, useMemo, useCallback } from 'react';
import { Users } from 'lucide-react';
import PaginationBar from '../../components/PaginationBar';
import StudentGroupCard from '../../components/StudentGroupedView';
import { groupRecordsByStudent, paginateStudentGroups } from '../../utils/studentGrouping';
import { getEnrollments } from '../../schoolAdminApi';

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
  const [search, setSearch] = useState('');
  const [statusFilter, setStatusFilter] = useState('');
  const [page, setPage] = useState(1);
  const [expandedMap, setExpandedMap] = useState({});
  const [loading, setLoading] = useState(true);

  const loadData = useCallback(() => {
    setLoading(true);
    getEnrollments()
      .then((enList) => {
        setEnrollments(Array.isArray(enList) ? enList : []);
      })
      .catch(() => setEnrollments([]))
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

  return (
    <div className="page" style={{ position: 'relative' }}>
      <div className="ph mb6">
        <div>
          <div className="ph-title">Quản lý Đăng ký học phần theo Sinh viên</div>
          <div className="ph-sub">
            Gom nhóm danh sách lớp học phần theo từng sinh viên ({enrollments.length} lượt ghi danh)
          </div>
        </div>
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
    </div>
  );
}
