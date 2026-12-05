import React, { useEffect, useRef, useState } from 'react';
import axios from 'axios';
import { Bot, Send, Trash2, X } from 'lucide-react';
import { API_BASE_URL, getPortalRequestConfig } from '../config/apiConfig';

const PORTAL_CONFIG = {
  student: {
    endpoint: '/student/ai-chat',
    title: 'Trợ lý Học vụ AI',
    subtitle: 'Tra cứu lịch học, điểm số, chuyên cần',
    accent: '#2563eb',
    accentDark: '#1d4ed8',
    welcome: 'Xin chào! Mình là trợ lý AI của cổng Sinh viên. Bạn cần tra cứu lịch học, điểm số, chuyên cần hay thông báo?',
    placeholder: 'Hỏi lịch học, điểm số, điểm danh...',
    quickPrompts: [
      'Lịch học tuần này của tôi?',
      'Xem điểm các môn và GPA',
      'Thống kê chuyên cần của tôi',
      'Tôi có thông báo mới nào không?',
    ],
  },
  lecturer: {
    endpoint: '/lecturer/ai-chat',
    title: 'Trợ lý Giảng dạy AI',
    subtitle: 'Tra cứu lịch dạy, lớp HP, khai báo, lương',
    accent: '#6B4FA0',
    accentDark: '#4A3570',
    welcome: 'Xin chào Thầy/Cô! Mình hỗ trợ tra cứu lịch giảng dạy, lớp học phần phụ trách, khai báo giờ giảng, lương và đánh giá sinh viên.',
    placeholder: 'Hỏi lịch dạy, lớp học phần, lương...',
    quickPrompts: [
      'Lịch giảng dạy tuần này của tôi?',
      'Danh sách lớp đang phụ trách và sĩ số?',
      'Khai báo giờ giảng và lương gần nhất?',
      'Tổng hợp đánh giá từ sinh viên?',
    ],
  },
  admin: {
    endpoint: '/school-admin/ai-chat',
    title: 'Trợ lý Quản trị AI',
    subtitle: 'Tổng quan trường, lớp HP, xếp lịch TKB',
    accent: '#0d3a82',
    accentDark: '#092a60',
    welcome: 'Xin chào Quản trị viên! Mình hỗ trợ tra cứu số liệu tổng quan trường, tình hình mở lớp, tiến trình xếp lịch tự động và khai báo chờ duyệt.',
    placeholder: 'Hỏi tổng quan trường, lớp học, TKB...',
    quickPrompts: [
      'Thống kê tổng quan của trường hiện tại?',
      'Trạng thái các phiên xếp TKB tự động?',
      'Danh sách khai báo giờ giảng chờ duyệt?',
      'Các lớp học phần hiện tại của trường?',
    ],
  },
};

export default function AiChatbotWidget({ portal = 'student' }) {
  const cfg = PORTAL_CONFIG[portal] || PORTAL_CONFIG.student;
  const [open, setOpen] = useState(false);
  const [historyLoaded, setHistoryLoaded] = useState(false);
  const [input, setInput] = useState('');
  const [loading, setLoading] = useState(false);
  const [clearing, setClearing] = useState(false);
  const [messages, setMessages] = useState([
    { role: 'model', content: cfg.welcome },
  ]);
  const listEndRef = useRef(null);

  useEffect(() => {
    if (!open || historyLoaded) return;
    let active = true;

    axios
      .get(`${API_BASE_URL}${cfg.endpoint}/history`, getPortalRequestConfig(portal))
      .then((res) => {
        if (!active) return;
        const items = res.data?.items ?? [];
        if (items.length > 0) {
          setMessages(items.map((item) => ({
            id: item.id,
            role: item.role,
            content: item.content,
          })));
        }
        setHistoryLoaded(true);
      })
      .catch(() => {
        if (active) setHistoryLoaded(true);
      });

    return () => {
      active = false;
    };
  }, [open, historyLoaded, cfg.endpoint, portal]);

  useEffect(() => {
    if (open) {
      listEndRef.current?.scrollIntoView({ behavior: 'smooth' });
    }
  }, [messages, loading, open]);

  const sendMessage = async (rawText) => {
    const content = String(rawText || '').trim();
    if (!content || loading) return;

    setMessages((prev) => [...prev, { role: 'user', content }]);
    setInput('');
    setLoading(true);

    try {
      const res = await axios.post(
        `${API_BASE_URL}${cfg.endpoint}`,
        { message: content.slice(0, 500) },
        getPortalRequestConfig(portal)
      );
      setMessages((prev) => [
        ...prev,
        { role: 'model', content: res.data?.reply || 'Đã xử lý xong.' },
      ]);
    } catch (err) {
      const errMsg =
        err?.response?.data?.message ||
        'Không thể kết nối trợ lý AI lúc này, vui lòng thử lại sau.';
      setMessages((prev) => [
        ...prev,
        { role: 'model', content: errMsg, isError: true },
      ]);
    } finally {
      setLoading(false);
    }
  };

  const handleClearHistory = async () => {
    if (clearing || loading) return;
    setClearing(true);
    try {
      await axios.delete(
        `${API_BASE_URL}${cfg.endpoint}/history`,
        getPortalRequestConfig(portal)
      );
      setMessages([{ role: 'model', content: cfg.welcome }]);
    } catch {
      setMessages((prev) => [
        ...prev,
        { role: 'model', content: 'Không thể xóa lịch sử trò chuyện lúc này.', isError: true },
      ]);
    } finally {
      setClearing(false);
    }
  };

  if (!open) {
    return (
      <button
        type="button"
        onClick={() => setOpen(true)}
        aria-label={cfg.title}
        style={{
          position: 'fixed',
          bottom: 24,
          right: 24,
          zIndex: 1100,
          display: 'flex',
          alignItems: 'center',
          gap: 8,
          background: `linear-gradient(135deg, ${cfg.accent}, ${cfg.accentDark})`,
          color: '#ffffff',
          border: 'none',
          borderRadius: 9999,
          padding: '12px 18px',
          fontSize: 14,
          fontWeight: 700,
          cursor: 'pointer',
          boxShadow: '0 10px 25px rgba(15, 23, 42, 0.25)',
        }}
      >
        <Bot size={18} />
        <span>{cfg.title}</span>
      </button>
    );
  }

  return (
    <div
      style={{
        position: 'fixed',
        bottom: 24,
        right: 24,
        zIndex: 1100,
        width: 380,
        maxWidth: 'calc(100vw - 24px)',
        height: 520,
        maxHeight: 'calc(100vh - 48px)',
        display: 'flex',
        flexDirection: 'column',
        backgroundColor: '#ffffff',
        borderRadius: 16,
        border: '1px solid #e2e8f0',
        boxShadow: '0 20px 45px rgba(15, 23, 42, 0.22)',
        overflow: 'hidden',
        fontFamily: 'inherit',
      }}
    >
      <div
        style={{
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between',
          padding: '12px 16px',
          background: `linear-gradient(135deg, ${cfg.accent}, ${cfg.accentDark})`,
          color: '#ffffff',
        }}
      >
        <div style={{ display: 'flex', alignItems: 'center', gap: 10 }}>
          <Bot size={20} />
          <div>
            <div style={{ fontSize: 14, fontWeight: 700, lineHeight: 1.2 }}>{cfg.title}</div>
            <div style={{ fontSize: 11, opacity: 0.85, marginTop: 2 }}>{cfg.subtitle}</div>
          </div>
        </div>
        <div style={{ display: 'flex', alignItems: 'center', gap: 6 }}>
          <button
            type="button"
            title="Xóa lịch sử trò chuyện"
            onClick={handleClearHistory}
            disabled={clearing || loading}
            style={{
              background: 'rgba(255,255,255,0.16)',
              color: '#ffffff',
              border: 'none',
              borderRadius: 8,
              padding: 6,
              cursor: clearing || loading ? 'not-allowed' : 'pointer',
              display: 'flex',
              alignItems: 'center',
            }}
          >
            <Trash2 size={15} />
          </button>
          <button
            type="button"
            title="Đóng hộp thoại AI"
            onClick={() => setOpen(false)}
            style={{
              background: 'rgba(255,255,255,0.16)',
              color: '#ffffff',
              border: 'none',
              borderRadius: 8,
              padding: 6,
              cursor: 'pointer',
              display: 'flex',
              alignItems: 'center',
            }}
          >
            <X size={16} />
          </button>
        </div>
      </div>

      <div
        style={{
          flex: 1,
          overflowY: 'auto',
          padding: 14,
          display: 'flex',
          flexDirection: 'column',
          gap: 10,
          backgroundColor: '#f8fafc',
        }}
      >
        {messages.map((m, idx) => {
          const isUser = m.role === 'user';
          return (
            <div
              key={m.id || idx}
              style={{
                display: 'flex',
                justifyContent: isUser ? 'flex-end' : 'flex-start',
              }}
            >
              <div
                style={{
                  maxWidth: '82%',
                  whiteSpace: 'pre-wrap',
                  wordBreak: 'break-word',
                  borderRadius: 12,
                  padding: '9px 12px',
                  fontSize: 13,
                  lineHeight: 1.45,
                  backgroundColor: isUser
                    ? cfg.accent
                    : m.isError
                      ? '#fef2f2'
                      : '#ffffff',
                  color: isUser
                    ? '#ffffff'
                    : m.isError
                      ? '#b91c1c'
                      : '#1e293b',
                  border: isUser
                    ? 'none'
                    : m.isError
                      ? '1px solid #fecaca'
                      : '1px solid #e2e8f0',
                }}
              >
                {m.content}
              </div>
            </div>
          );
        })}

        {loading && (
          <div style={{ fontSize: 12, color: '#64748b', fontStyle: 'italic' }}>
            Đang tra cứu dữ liệu hệ thống...
          </div>
        )}
        <div ref={listEndRef} />
      </div>

      <div
        style={{
          display: 'flex',
          flexWrap: 'wrap',
          gap: 6,
          padding: '8px 12px',
          borderTop: '1px solid #e2e8f0',
          backgroundColor: '#ffffff',
        }}
      >
        {cfg.quickPrompts.map((prompt) => (
          <button
            key={prompt}
            type="button"
            disabled={loading}
            onClick={() => sendMessage(prompt)}
            style={{
              backgroundColor: '#f1f5f9',
              color: '#334155',
              border: '1px solid #e2e8f0',
              borderRadius: 9999,
              padding: '4px 10px',
              fontSize: 11,
              fontWeight: 500,
              cursor: loading ? 'not-allowed' : 'pointer',
            }}
          >
            {prompt}
          </button>
        ))}
      </div>

      <form
        onSubmit={(e) => {
          e.preventDefault();
          sendMessage(input);
        }}
        style={{
          display: 'flex',
          gap: 8,
          padding: 12,
          borderTop: '1px solid #e2e8f0',
          backgroundColor: '#ffffff',
        }}
      >
        <input
          value={input}
          onChange={(e) => setInput(e.target.value)}
          maxLength={500}
          placeholder={cfg.placeholder}
          style={{
            flex: 1,
            borderRadius: 8,
            border: '1px solid #cbd5e1',
            padding: '8px 12px',
            fontSize: 13,
            outline: 'none',
            color: '#0f172a',
          }}
        />
        <button
          type="submit"
          disabled={loading || !input.trim()}
          style={{
            backgroundColor: cfg.accent,
            color: '#ffffff',
            border: 'none',
            borderRadius: 8,
            padding: '8px 12px',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            cursor: loading || !input.trim() ? 'not-allowed' : 'pointer',
            opacity: loading || !input.trim() ? 0.55 : 1,
          }}
        >
          <Send size={16} />
        </button>
      </form>
    </div>
  );
}
