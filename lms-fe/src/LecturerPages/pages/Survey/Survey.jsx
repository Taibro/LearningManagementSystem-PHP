import React, { useState, useEffect } from 'react';
import { getEvaluationDashboard } from '../../lecturerApi';

const Survey = () => {
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    getEvaluationDashboard()
      .then((res) => setData(res))
      .catch((err) => console.error('Lỗi tải khảo sát', err))
      .finally(() => setLoading(false));
  }, []);

  if (loading) {
    return (
      <div className="flex items-center justify-center h-[60vh]">
        <div className="text-gray-400 font-bold uppercase tracking-widest text-sm">
          Đang tải kết quả đánh giá giảng viên...
        </div>
      </div>
    );
  }

  if (!data) {
    return (
      <div className="flex items-center justify-center h-[60vh] text-red-400 font-bold">
        Không thể tải kết quả đánh giá. Vui lòng thử lại sau.
      </div>
    );
  }

  const classes = data.classes || [];
  const allComments = classes.flatMap((c) =>
    (c.comments || []).map((content) => ({ classCode: c.classCode, courseName: c.courseName, content }))
  );

  return (
    <div className="animate-fadeIn space-y-6">
      <div>
        <h1 className="text-2xl font-bold text-gray-800">Kết quả đánh giá từ sinh viên</h1>
        <p className="text-gray-400 text-sm mt-1">Tổng hợp điểm đánh giá giảng dạy theo từng lớp học phần</p>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div className="card p-5 text-center shadow-sm border-b-4 border-purple-500">
          <div className="text-4xl font-black text-purple-700">{Number(data.overallAverage || 0).toFixed(2)}</div>
          <div className="text-xs font-bold text-gray-400 mt-1 uppercase">Điểm trung bình (/ 5.0)</div>
        </div>
        <div className="card p-5 text-center shadow-sm border-b-4 border-blue-500">
          <div className="text-4xl font-black text-blue-600">{classes.length}</div>
          <div className="text-xs font-bold text-gray-400 mt-1 uppercase">Lớp có phản hồi</div>
        </div>
        <div className="card p-5 text-center shadow-sm border-b-4 border-orange-500">
          <div className="text-4xl font-black text-orange-500">{data.totalResponses || 0}</div>
          <div className="text-xs font-bold text-gray-400 mt-1 uppercase">Tổng lượt đánh giá</div>
        </div>
      </div>

      <div className="card p-6 shadow-sm border border-gray-100">
        <h3 className="font-bold text-gray-700 mb-4 uppercase text-xs tracking-wider border-b pb-2">
          Chi tiết theo lớp học phần
        </h3>
        {classes.length > 0 ? (
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            {classes.map((cls) => (
              <div key={cls.classId} className="p-4 border border-gray-100 rounded-xl bg-gray-50/50">
                <div className="flex justify-between items-center">
                  <div>
                    <div className="font-bold text-purple-700 text-sm">{cls.classCode}</div>
                    <div className="text-xs text-gray-600">{cls.courseName}</div>
                  </div>
                  <div className="text-right">
                    <div className="text-xl font-black text-orange-500">{Number(cls.averageRating || 0).toFixed(2)} ★</div>
                    <div className="text-[11px] text-gray-400">{cls.totalResponses} lượt</div>
                  </div>
                </div>
              </div>
            ))}
          </div>
        ) : (
          <div className="text-center text-gray-400 italic py-6">Chưa có lớp nào được đánh giá.</div>
        )}
      </div>

      <div className="card p-6 shadow-sm border border-gray-100">
        <h3 className="font-bold text-gray-700 mb-4 uppercase text-xs tracking-wider border-b pb-2">
          Góp ý ẩn danh từ sinh viên
        </h3>
        {allComments.length > 0 ? (
          <div className="space-y-3">
            {allComments.map((cmt, idx) => (
              <div key={idx} className="p-4 border border-purple-100 rounded-xl bg-purple-50/40">
                <p className="text-sm text-gray-700 italic">&ldquo;{cmt.content}&rdquo;</p>
                <div className="text-[11px] text-gray-500 mt-1 font-semibold">
                  {cmt.classCode} • {cmt.courseName}
                </div>
              </div>
            ))}
          </div>
        ) : (
          <div className="text-center text-gray-400 italic py-6">Chưa có góp ý nào từ sinh viên.</div>
        )}
      </div>
    </div>
  );
};

export default Survey;
