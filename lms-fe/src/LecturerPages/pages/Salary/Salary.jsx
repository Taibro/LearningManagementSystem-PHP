import React, { useState, useEffect, useCallback } from 'react';
import { Search } from 'lucide-react';
import { getSalaries } from '../../lecturerApi';

const Salary = () => {
  const [year, setYear] = useState('');
  const [month, setMonth] = useState('');
  const [sheets, setSheets] = useState([]);
  const [loading, setLoading] = useState(true);

  const formatMoney = (amount) => {
    if (amount === undefined || amount === null) return '0đ';
    return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(amount);
  };

  const fetchSalary = useCallback(async () => {
    setLoading(true);
    try {
      const items = await getSalaries({
        year: year ? Number(year) : undefined,
        month: month ? Number(month) : undefined,
      });
      setSheets(items);
    } catch (err) {
      console.error(err);
      setSheets([]);
    } finally {
      setLoading(false);
    }
  }, [year, month]);

  useEffect(() => {
    fetchSalary();
  }, [fetchSalary]);

  return (
    <div className="animate-fadeIn">
      <div className="mb-6">
        <h1 className="text-2xl font-bold text-gray-800">Thông tin lương giảng viên</h1>
        <p className="text-gray-400 text-sm mt-1">Tra cứu bảng lương và phụ cấp theo tháng/năm</p>
      </div>

      <div className="bg-white rounded-xl p-5 mb-5 shadow-sm border border-gray-100">
        <div className="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
          <div>
            <label className="block text-sm font-medium text-gray-600 mb-1.5">Năm</label>
            <select
              className="input-field text-sm"
              value={year}
              onChange={(e) => setYear(e.target.value)}
            >
              <option value="">Tất cả các năm</option>
              {[2026, 2025, 2024].map((y) => (
                <option key={y} value={y}>
                  {y}
                </option>
              ))}
            </select>
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-600 mb-1.5">Tháng</label>
            <select
              className="input-field text-sm"
              value={month}
              onChange={(e) => setMonth(e.target.value)}
            >
              <option value="">Tất cả các tháng</option>
              {[...Array(12).keys()].map((m) => (
                <option key={m + 1} value={m + 1}>
                  Tháng {m + 1}
                </option>
              ))}
            </select>
          </div>
          <button
            onClick={fetchSalary}
            disabled={loading}
            className="btn-primary flex items-center justify-center gap-2 py-2.5"
          >
            <Search className="w-4 h-4" />
            {loading ? 'Đang tra cứu...' : 'Tra cứu'}
          </button>
        </div>
      </div>

      <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="bg-gray-50 text-gray-600 border-b text-xs uppercase">
                <th className="px-4 py-3 text-left">Kỳ lương</th>
                <th className="px-4 py-3 text-center">Học kỳ</th>
                <th className="px-4 py-3 text-center">Số tiết</th>
                <th className="px-4 py-3 text-right">Thù lao giảng dạy</th>
                <th className="px-4 py-3 text-right">Thưởng NCKH + PC</th>
                <th className="px-4 py-3 text-right">Khấu trừ</th>
                <th className="px-4 py-3 text-right">Thực nhận</th>
                <th className="px-4 py-3 text-center">Trạng thái</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {sheets.map((s) => (
                <tr key={s.id} className="hover:bg-purple-50/30">
                  <td className="px-4 py-3 font-bold text-gray-800">
                    Tháng {s.month}/{s.year}
                  </td>
                  <td className="px-4 py-3 text-center text-gray-600">{s.semesterCode || '—'}</td>
                  <td className="px-4 py-3 text-center font-semibold">{s.totalPeriodsTaught ?? 0}</td>
                  <td className="px-4 py-3 text-right font-medium text-green-600">{formatMoney(s.teachingPay)}</td>
                  <td className="px-4 py-3 text-right text-blue-600">
                    {formatMoney(Number(s.researchBonus || 0) + Number(s.otherAllowance || 0))}
                  </td>
                  <td className="px-4 py-3 text-right text-red-500">{formatMoney(s.deductions)}</td>
                  <td className="px-4 py-3 text-right font-black text-purple-700">{formatMoney(s.totalNetSalary)}</td>
                  <td className="px-4 py-3 text-center">
                    <span
                      className={`px-2.5 py-0.5 text-xs font-bold rounded-full ${
                        s.status === 'PAID' ? 'bg-green-100 text-green-700' : 'bg-orange-100 text-orange-700'
                      }`}
                    >
                      {s.status}
                    </span>
                  </td>
                </tr>
              ))}
              {!loading && sheets.length === 0 && (
                <tr>
                  <td colSpan="8" className="px-4 py-8 text-center text-gray-400 italic">
                    Không có dữ liệu bảng lương trong kỳ đã chọn.
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
};

export default Salary;
