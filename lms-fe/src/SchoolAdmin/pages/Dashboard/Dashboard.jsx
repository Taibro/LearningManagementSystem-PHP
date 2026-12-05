import React, { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import { ClipboardList, GraduationCap, School, User, Library, CalendarDays, DoorOpen } from 'lucide-react';
import { getDashboardStats } from '../../schoolAdminApi';

export default function Dashboard() {
  const [stats, setStats] = useState({
    totalStudents: 0,
    totalTeachers: 0,
    totalCourses: 0,
    totalClasses: 0,
    activeEnrollments: 0,
    totalRooms: 0,
  });

  useEffect(() => {
    getDashboardStats()
      .then((data) => setStats(data))
      .catch((err) => console.error('Lỗi tải Dashboard:', err));
  }, []);

  const schoolName = localStorage.getItem('schoolName') || 'Hệ thống quản trị trường';

  return (
    <div className="page">
      <div className="ph mb6">
        <div>
          <div className="ph-title">Tổng quan · {schoolName}</div>
          <div className="ph-sub">
            Cập nhật lúc: {new Date().toLocaleTimeString('vi-VN')} · Thống kê thời gian thực
          </div>
        </div>
        <Link to="/batch-scheduling" className="btn btn-blue" style={{ textDecoration: 'none' }}>
          <CalendarDays className="w-4 h-4 inline-block mr-2" /> Xếp lịch tự động
        </Link>
      </div>

      <div className="grid5 mb4">
        <Link to="/students" className="stat" style={{ textDecoration: 'none' }}>
          <div className="stat-top" style={{ background: 'linear-gradient(90deg,#1976d2,#42a5f5)' }}></div>
          <div className="stat-icon"><User className="w-4 h-4 inline-block mr-1" /></div>
          <div className="stat-label">Sinh viên</div>
          <div className="stat-num">{stats.totalStudents ?? 0}</div>
          <div className="stat-foot up">Hồ sơ đang quản lý</div>
        </Link>
        <Link to="/teachers" className="stat" style={{ textDecoration: 'none' }}>
          <div className="stat-top" style={{ background: 'linear-gradient(90deg,#00897b,#4db6ac)' }}></div>
          <div className="stat-icon"><School className="w-4 h-4 inline-block mr-1" /></div>
          <div className="stat-label">Giảng viên</div>
          <div className="stat-num">{stats.totalTeachers ?? 0}</div>
          <div className="stat-foot">Đang hoạt động</div>
        </Link>
        <Link to="/courses" className="stat" style={{ textDecoration: 'none' }}>
          <div className="stat-top" style={{ background: 'linear-gradient(90deg,#0284c7,#38bdf8)' }}></div>
          <div className="stat-icon"><Library className="w-4 h-4 inline-block mr-1" /></div>
          <div className="stat-label">Môn học</div>
          <div className="stat-num">{stats.totalCourses ?? 0}</div>
          <div className="stat-foot">Chương trình đào tạo</div>
        </Link>
        <Link to="/classes" className="stat" style={{ textDecoration: 'none' }}>
          <div className="stat-top" style={{ background: 'linear-gradient(90deg,#e65100,#ffb74d)' }}></div>
          <div className="stat-icon"><GraduationCap className="w-4 h-4 inline-block mr-1" /></div>
          <div className="stat-label">Lớp học phần</div>
          <div className="stat-num">{stats.totalClasses ?? 0}</div>
          <div className="stat-foot">Đang quản lý</div>
        </Link>
        <Link to="/enrollments" className="stat" style={{ textDecoration: 'none' }}>
          <div className="stat-top" style={{ background: 'linear-gradient(90deg,#6a1b9a,#ce93d8)' }}></div>
          <div className="stat-icon"><ClipboardList className="w-4 h-4 inline-block mr-1" /></div>
          <div className="stat-label">Lượt ghi danh</div>
          <div className="stat-num">{stats.activeEnrollments ?? 0}</div>
          <div className="stat-foot up">Trạng thái ENROLLED</div>
        </Link>
      </div>

      <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px' }}>
        <div className="card">
          <div className="card-hd">
            <div>
              <div className="card-title">Cơ sở vật chất &amp; Phòng học</div>
              <div className="card-sub">Sẵn sàng phục vụ xếp lịch học kỳ</div>
            </div>
            <Link to="/branches" className="btn btn-ghost btn-sm" style={{ textDecoration: 'none' }}>
              Quản lý →
            </Link>
          </div>
          <div className="card-body" style={{ display: 'flex', alignItems: 'center', gap: 16 }}>
            <DoorOpen size={36} color="#2563eb" />
            <div>
              <div style={{ fontSize: 28, fontWeight: 800, color: 'var(--blue)' }}>{stats.totalRooms ?? 0}</div>
              <div style={{ fontSize: 13, color: 'var(--muted)' }}>Phòng học đang hoạt động trong trường</div>
            </div>
          </div>
        </div>

        <div className="card">
          <div className="card-hd">
            <div className="card-title">Điều hướng nhanh Học vụ</div>
            <Link to="/classes" className="btn btn-ghost btn-sm" style={{ textDecoration: 'none' }}>
              Lớp học →
            </Link>
          </div>
          <div className="card-body" style={{ display: 'flex', gap: 10, flexWrap: 'wrap' }}>
            <Link to="/batch-scheduling" className="btn btn-blue btn-sm" style={{ textDecoration: 'none' }}>
              Xếp lịch tự động
            </Link>
            <Link to="/semesters" className="btn btn-ghost btn-sm" style={{ border: '1px solid #cbd5e1', textDecoration: 'none' }}>
              Năm học &amp; Học kỳ
            </Link>
            <Link to="/notifications" className="btn btn-ghost btn-sm" style={{ border: '1px solid #cbd5e1', textDecoration: 'none' }}>
              Thông báo toàn trường
            </Link>
          </div>
        </div>
      </div>
    </div>
  );
}
