import React, { useState, useEffect } from 'react';
import { getProgressSchedule } from '../../lecturerApi';

const DAY_NAMES = {
  2: 'Thứ 2',
  3: 'Thứ 3',
  4: 'Thứ 4',
  5: 'Thứ 5',
  6: 'Thứ 6',
  7: 'Thứ 7',
  8: 'Chủ nhật',
};

const ProgressSchedule = () => {
  const [schedules, setSchedules] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    getProgressSchedule()
      .then((items) => setSchedules(items))
      .catch((err) => console.error('Lỗi lấy tiến độ:', err))
      .finally(() => setLoading(false));
  }, []);

  if (loading) {
    return <div className="text-center p-10 text-gray-500 font-bold">Đang tải lịch giảng dạy theo tiến độ...</div>;
  }

  return (
    <div className="animate-fadeIn pb-10">
      <div className="mb-6">
        <h1 className="text-2xl font-bold text-gray-800">Lịch giảng dạy theo tiến độ</h1>
        <p className="text-gray-400 text-sm mt-1">Chi tiết khung thời gian hiệu lực và phòng học từng lớp</p>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        {schedules.map((item, idx) => (
          <div
            key={item.scheduleId || idx}
            className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-shadow"
          >
            <div className="p-5 border-b border-gray-50">
              <div className="flex justify-between items-start mb-2">
                <span className="px-3 py-1 bg-purple-50 text-[#6B4FA0] text-[10px] font-bold rounded-full uppercase tracking-wider border border-purple-100">
                  {item.classCode}
                </span>
                <span className="text-xs font-bold text-gray-500">{item.sessionType}</span>
              </div>
              <h3 className="font-bold text-gray-800 text-base leading-snug">{item.courseName}</h3>
            </div>

            <div className="p-5 bg-gray-50/50 text-xs text-gray-600 space-y-2">
              <div className="flex justify-between">
                <span>Thời khóa biểu:</span>
                <strong className="text-gray-800">
                  {DAY_NAMES[item.dayOfWeek] || `Thứ ${item.dayOfWeek}`} • Tiết {item.startPeriod}–{item.endPeriod}
                </strong>
              </div>
              <div className="flex justify-between">
                <span>Giờ học:</span>
                <strong className="text-gray-800">{item.startTime} – {item.endTime}</strong>
              </div>
              <div className="flex justify-between">
                <span>Phòng học:</span>
                <strong className="text-purple-700">{item.roomCode}</strong>
              </div>
              <div className="flex justify-between">
                <span>Hiệu lực:</span>
                <strong className="text-gray-800">
                  {item.effectiveFrom} → {item.effectiveTo}
                </strong>
              </div>
            </div>
          </div>
        ))}

        {schedules.length === 0 && (
          <div className="col-span-full p-10 text-center text-gray-500 bg-white rounded-xl shadow-sm border border-gray-100">
            Chưa có dữ liệu lịch theo tiến độ cho các lớp đang dạy.
          </div>
        )}
      </div>
    </div>
  );
};

export default ProgressSchedule;
