import React, { useState, useEffect } from 'react';
import { Bell, Users, BookOpen, Clock, FileCheck } from 'lucide-react';
import { getDashboardStats, getClasses, getNotifications, getAttendanceSummary } from '../../lecturerApi';

const Dashboard = () => {
  const [stats, setStats] = useState(null);
  const [classes, setClasses] = useState([]);
  const [attendanceSummary, setAttendanceSummary] = useState([]);
  const [notifications, setNotifications] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    Promise.all([
      getDashboardStats().catch(() => null),
      getClasses().catch(() => []),
      getAttendanceSummary().catch(() => []),
      getNotifications().catch(() => ({ items: [], unreadCount: 0 })),
    ])
      .then(([statsData, classItems, summaryItems, notifRes]) => {
        setStats(statsData);
        setClasses(classItems);
        setAttendanceSummary(summaryItems);
        setNotifications(notifRes?.items || []);
      })
      .finally(() => setLoading(false));
  }, []);

  if (loading) {
    return <div className="p-10 text-center text-gray-500">Đang tải dữ liệu tổng quan...</div>;
  }

  const summaryByClassId = new Map(attendanceSummary.map((s) => [s.classId, s]));
  const totalClasses = stats?.totalClasses ?? classes.length;
  const activeClasses = stats?.activeClasses ?? classes.filter((c) => c.status !== 'CANCELLED').length;
  const totalStudents = stats?.totalEnrolledStudents ?? 0;
  const pendingDeclarations = stats?.pendingDeclarations ?? 0;

  return (
    <div className="animate-fadeIn">
      <div className="mb-6 flex justify-between items-end">
        <div>
          <h1 className="text-2xl font-bold text-gray-800">Tổng quan giảng dạy</h1>
          <p className="text-gray-400 text-sm mt-1">
            Tổng hợp số liệu lớp học phần, sinh viên và khai báo giờ giảng
          </p>
        </div>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div className="stat-card shadow-sm" style={{ background: 'linear-gradient(135deg,#6B4FA0,#8B6BBF)' }}>
          <div className="text-white text-xs opacity-85 font-semibold tracking-wider flex items-center gap-1.5">
            <BookOpen className="w-4 h-4" /> TỔNG LỚP PHỤ TRÁCH
          </div>
          <div className="text-white text-3xl font-bold mt-2">{totalClasses}</div>
        </div>
        <div className="stat-card shadow-sm" style={{ background: 'linear-gradient(135deg,#4CAF50,#66BB6A)' }}>
          <div className="text-white text-xs opacity-85 font-semibold tracking-wider flex items-center gap-1.5">
            <Clock className="w-4 h-4" /> LỚP ĐANG HOẠT ĐỘNG
          </div>
          <div className="text-white text-3xl font-bold mt-2">{activeClasses}</div>
        </div>
        <div className="stat-card shadow-sm" style={{ background: 'linear-gradient(135deg,#2196F3,#42A5F5)' }}>
          <div className="text-white text-xs opacity-85 font-semibold tracking-wider flex items-center gap-1.5">
            <Users className="w-4 h-4" /> SINH VIÊN ĐANG HỌC
          </div>
          <div className="text-white text-3xl font-bold mt-2">{totalStudents}</div>
        </div>
        <div className="stat-card shadow-sm" style={{ background: 'linear-gradient(135deg,#F5A623,#FFB74D)' }}>
          <div className="text-white text-xs opacity-85 font-semibold tracking-wider flex items-center gap-1.5">
            <FileCheck className="w-4 h-4" /> KHAI BÁO CHỜ DUYỆT
          </div>
          <div className="text-white text-3xl font-bold mt-2">{pendingDeclarations}</div>
        </div>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div className="card p-5 lg:col-span-2 shadow-sm">
          <h3 className="font-bold text-gray-700 mb-4 border-b pb-2">Danh sách lớp học phần phụ trách</h3>
          {classes.length > 0 ? (
            <div className="overflow-x-auto">
              <table className="w-full text-left text-sm">
                <thead>
                  <tr className="text-gray-500 border-b">
                    <th className="pb-2 font-medium">Mã lớp</th>
                    <th className="pb-2 font-medium">Môn học</th>
                    <th className="pb-2 font-medium text-center">Sĩ số</th>
                    <th className="pb-2 font-medium text-center">Lượt điểm danh</th>
                    <th className="pb-2 font-medium text-center">Trạng thái</th>
                  </tr>
                </thead>
                <tbody>
                  {classes.map((cls) => {
                    const att = summaryByClassId.get(cls.id);
                    return (
                      <tr key={cls.id} className="border-b last:border-0 hover:bg-gray-50">
                        <td className="py-3 text-purple-700 font-bold">{cls.code}</td>
                        <td className="py-3 font-semibold text-gray-700">{cls.course?.name || cls.name}</td>
                        <td className="py-3 text-center text-gray-600">
                          {cls.enrolledCount} / {cls.maxStudents}
                        </td>
                        <td className="py-3 text-center text-gray-600">{att?.totalRecorded ?? 0}</td>
                        <td className="py-3 text-center">
                          <span className="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-purple-50 text-purple-700">
                            {cls.status}
                          </span>
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          ) : (
            <p className="text-sm text-gray-500 py-4 text-center italic">Chưa có lớp học phần nào được phân công.</p>
          )}
        </div>

        <div className="card p-5 shadow-sm">
          <h3 className="font-bold text-gray-700 mb-4 border-b pb-2 flex items-center gap-2">
            <Bell className="w-4 h-4 text-purple-600" /> Thông báo mới nhất
          </h3>
          {notifications.length > 0 ? (
            <ul className="space-y-3">
              {notifications.slice(0, 5).map((item) => (
                <li key={item.id} className="text-sm bg-orange-50/70 p-3 rounded-lg border border-orange-100">
                  <div className="font-semibold text-gray-800">{item.title}</div>
                  <div className="text-xs text-gray-600 mt-1">{item.message || item.body}</div>
                </li>
              ))}
            </ul>
          ) : (
            <p className="text-sm text-gray-500 italic text-center py-4">Không có thông báo mới.</p>
          )}
        </div>
      </div>
    </div>
  );
};

export default Dashboard;
