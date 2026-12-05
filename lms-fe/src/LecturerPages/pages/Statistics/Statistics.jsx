import React, { useState, useEffect } from 'react';
import { getDashboardStats, getClasses, getAttendanceSummary, getDeclarations } from '../../lecturerApi';

const Statistics = () => {
  const [stats, setStats] = useState(null);
  const [classes, setClasses] = useState([]);
  const [attendanceSummary, setAttendanceSummary] = useState([]);
  const [declarations, setDeclarations] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    Promise.all([
      getDashboardStats().catch(() => null),
      getClasses().catch(() => []),
      getAttendanceSummary().catch(() => []),
      getDeclarations().catch(() => []),
    ])
      .then(([s, c, a, d]) => {
        setStats(s);
        setClasses(c);
        setAttendanceSummary(a);
        setDeclarations(d);
      })
      .finally(() => setLoading(false));
  }, []);

  if (loading) {
    return (
      <div className="flex items-center justify-center h-[60vh]">
        <div className="text-gray-400 font-bold uppercase tracking-widest text-sm flex items-center gap-3">
          <div className="w-5 h-5 border-2 border-purple-500 border-t-transparent rounded-full animate-spin"></div>
          Đang tải số liệu thống kê...
        </div>
      </div>
    );
  }

  const totalClaimedHours = declarations.reduce((sum, d) => sum + Number(d.claimedHours || 0), 0);
  const totalPresent = attendanceSummary.reduce((sum, a) => sum + Number(a.present || 0), 0);
  const totalRecorded = attendanceSummary.reduce((sum, a) => sum + Number(a.totalRecorded || 0), 0);
  const presentRate = totalRecorded > 0 ? Math.round((totalPresent / totalRecorded) * 100) : 100;

  return (
    <div className="animate-fadeIn pb-10">
      <div className="mb-6">
        <h1 className="text-2xl font-bold text-gray-800">Thống kê thực giảng &amp; Chuyên cần</h1>
        <p className="text-gray-400 text-sm mt-1 font-medium">Số liệu thời gian thực từ các lớp học phần và khai báo</p>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        {[
          {
            label: 'Tổng lớp phụ trách',
            val: stats?.totalClasses ?? classes.length,
            color: 'from-[#6B4FA0] to-[#8B6BBF]',
            sub: `${stats?.activeClasses ?? 0} lớp đang hoạt động`,
          },
          {
            label: 'Tổng SV đang học',
            val: stats?.totalEnrolledStudents ?? 0,
            color: 'from-[#4CAF50] to-[#66BB6A]',
            sub: 'Theo danh sách ghi danh',
          },
          {
            label: 'Tỷ lệ có mặt SV',
            val: `${presentRate}%`,
            color: 'from-[#5C6BC0] to-[#7986CB]',
            sub: `${totalRecorded} lượt điểm danh`,
          },
          {
            label: 'Giờ kê khai',
            val: totalClaimedHours,
            color: 'from-[#F5A623] to-[#FFB74D]',
            sub: `${stats?.pendingDeclarations ?? 0} phiếu chờ duyệt`,
          },
        ].map((s, i) => (
          <div key={i} className={`p-5 bg-gradient-to-br ${s.color} rounded-xl shadow-lg hover:translate-y-[-2px] transition-all duration-300`}>
            <div className="text-white/80 text-[10px] font-black uppercase tracking-widest">{s.label}</div>
            <div className="text-white text-3xl font-black mt-2">{s.val}</div>
            <div className="text-white/80 text-[11px] mt-2 font-medium bg-black/10 px-2 py-1 rounded w-fit">{s.sub}</div>
          </div>
        ))}
      </div>

      <div className="bg-white rounded-xl shadow-sm border border-purple-50 overflow-hidden">
        <div className="p-5 border-b border-purple-50 bg-gray-50/50">
          <h3 className="font-bold text-gray-700 text-sm uppercase">Thống kê chuyên cần theo lớp học phần</h3>
        </div>
        <table className="w-full text-[13px]">
          <thead>
            <tr className="bg-gray-50/50 text-gray-500 border-b border-purple-50 uppercase text-[11px] font-black">
              <th className="px-6 py-4 text-left">Mã lớp</th>
              <th className="px-6 py-4 text-left">Môn học</th>
              <th className="px-6 py-4 text-center">Có mặt</th>
              <th className="px-6 py-4 text-center">Đi trễ</th>
              <th className="px-6 py-4 text-center">Có phép</th>
              <th className="px-6 py-4 text-center">Không phép</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-purple-50">
            {attendanceSummary.length > 0 ? (
              attendanceSummary.map((row) => (
                <tr key={row.classId} className="hover:bg-purple-50/40 transition-colors">
                  <td className="px-6 py-4 font-bold text-[#6B4FA0]">{row.classCode}</td>
                  <td className="px-6 py-4 font-medium text-gray-700">{row.courseName}</td>
                  <td className="px-6 py-4 text-center font-bold text-green-600">{row.present}</td>
                  <td className="px-6 py-4 text-center font-bold text-orange-500">{row.late}</td>
                  <td className="px-6 py-4 text-center text-gray-600">{row.excused}</td>
                  <td className="px-6 py-4 text-center font-bold text-red-500">{row.absent}</td>
                </tr>
              ))
            ) : (
              <tr>
                <td colSpan="6" className="px-6 py-8 text-center text-gray-400 italic font-medium">
                  Chưa có dữ liệu điểm danh nào được ghi nhận.
                </td>
              </tr>
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
};

export default Statistics;
