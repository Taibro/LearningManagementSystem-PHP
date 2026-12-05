import React, { useState, useEffect, useRef, useMemo } from 'react';
import {
  Search,
  Send,
  Paperclip,
  Users,
  Bell,
  BellOff,
  RefreshCw,
  Trash2,
  Reply,
  X,
  Download,
  ExternalLink,
  FileText,
  MessageSquare,
} from 'lucide-react';
import {
  PORTAL_STORAGE_KEYS,
  fetchCurrentUser,
  isCookieAuthMode,
  isValidTokenString,
} from '../config/apiConfig';
import { useClassChat } from '../hooks/useClassChat';
import { formatFileSize } from '../utils/r2Upload';

function readStoredUser(portal) {
  const keys = PORTAL_STORAGE_KEYS[portal];
  if (!keys?.userKey) return null;
  try {
    const raw = localStorage.getItem(keys.userKey);
    return raw ? JSON.parse(raw) : null;
  } catch {
    return null;
  }
}

function formatMessageTime(isoString) {
  if (!isoString) return '';
  try {
    const date = new Date(isoString);
    return date.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });
  } catch {
    return '';
  }
}

function formatConvDate(isoString) {
  if (!isoString) return '';
  try {
    const date = new Date(isoString);
    return date.toLocaleDateString('vi-VN', { day: '2-digit', month: '2-digit' });
  } catch {
    return '';
  }
}

export default function ClassChatWorkspace({
  portal = 'student',
  title = 'Nhóm chat lớp học phần',
}) {
  const storageKeys = PORTAL_STORAGE_KEYS[portal] || PORTAL_STORAGE_KEYS.student;
  const tokenKey = storageKeys.tokenKey;

  const [currentUser, setCurrentUser] = useState(() => readStoredUser(portal));
  const [schoolId, setSchoolId] = useState(() => {
    const stored = readStoredUser(portal);
    if (stored?.schoolId != null) return Number(stored.schoolId);
    const sid = localStorage.getItem('schoolId');
    return sid ? Number(sid) : null;
  });

  const [selectedConvId, setSelectedConvId] = useState(null);
  const [searchTerm, setSearchTerm] = useState('');
  const [draftText, setDraftText] = useState('');
  const [replyTo, setReplyTo] = useState(null);
  const [stagedAttachments, setStagedAttachments] = useState([]);
  const [isUploading, setIsUploading] = useState(false);
  const [isSending, setIsSending] = useState(false);
  const [errorMsg, setErrorMsg] = useState('');

  const fileInputRef = useRef(null);
  const messagesEndRef = useRef(null);

  useEffect(() => {
    if (currentUser?.userId || currentUser?.id) return;
    const token = isCookieAuthMode() ? null : localStorage.getItem(tokenKey);
    if (!isCookieAuthMode() && !isValidTokenString(token)) return;
    fetchCurrentUser(token)
      .then((me) => {
        setCurrentUser(me);
        if (me?.schoolId != null) setSchoolId(Number(me.schoolId));
      })
      .catch(() => {});
  }, [currentUser, tokenKey]);

  const {
    conversations,
    messages,
    onlineUsers,
    typingUsers,
    isLoadingMessages,
    hasMoreOlder,
    fetchConversations,
    loadOlderMessages,
    syncNewMessages,
    uploadAttachment,
    getAttachmentDownloadUrl,
    sendMessage,
    markAsRead,
    deleteMessage,
    toggleMute,
    sendTyping,
  } = useClassChat({
    tokenKey,
    conversationId: selectedConvId,
    schoolId,
    currentUser,
  });

  useEffect(() => {
    fetchConversations()
      .then((items) => {
        if (items.length > 0) {
          setSelectedConvId((prev) => prev ?? items[0].id);
        }
      })
      .catch(() => {});
  }, [fetchConversations]);

  useEffect(() => {
    if (!selectedConvId) return undefined;
    const interval = setInterval(() => {
      syncNewMessages().catch(() => {});
    }, 10000);
    return () => clearInterval(interval);
  }, [selectedConvId, syncNewMessages]);

  const activeConv = useMemo(
    () => conversations.find((c) => c.id === selectedConvId) || null,
    [conversations, selectedConvId]
  );

  const myUserId = Number(currentUser?.userId ?? currentUser?.id ?? 0);

  const lastMessageId = messages.length > 0 ? messages[messages.length - 1]?.id : null;
  useEffect(() => {
    if (!selectedConvId || !lastMessageId) return;
    if (activeConv?.unreadCount > 0 || messages[messages.length - 1]?.senderId !== myUserId) {
      markAsRead(lastMessageId).catch(() => {});
    }
    messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
  }, [selectedConvId, lastMessageId, activeConv?.unreadCount, messages, myUserId, markAsRead]);

  const filteredConversations = useMemo(() => {
    const term = searchTerm.trim().toLowerCase();
    if (!term) return conversations;
    return conversations.filter((c) =>
      `${c.name || ''} ${c.lastMessagePreview || ''}`.toLowerCase().includes(term)
    );
  }, [conversations, searchTerm]);

  const messageById = useMemo(() => {
    const map = new Map();
    messages.forEach((m) => map.set(m.id, m));
    return map;
  }, [messages]);

  const activeTypingNames = useMemo(() => {
    return Object.entries(typingUsers)
      .filter(([uid]) => Number(uid) !== myUserId)
      .map(([, fullName]) => fullName)
      .filter(Boolean);
  }, [typingUsers, myUserId]);

  const handleSelectFiles = async (event) => {
    const files = Array.from(event.target.files || []);
    event.target.value = '';
    if (files.length === 0) return;

    setErrorMsg('');
    setIsUploading(true);
    try {
      const uploaded = [];
      for (const file of files) {
        const res = await uploadAttachment(file);
        uploaded.push({
          uploadId: res.id,
          originalName: res.originalName || file.name,
          mimeType: res.mimeType || file.type,
          fileSize: res.fileSize || file.size,
        });
      }
      setStagedAttachments((prev) => [...prev, ...uploaded]);
    } catch (err) {
      setErrorMsg(err?.message || 'Không thể tải tệp lên Cloudflare R2.');
    } finally {
      setIsUploading(false);
    }
  };

  const handleSend = async (e) => {
    e?.preventDefault();
    if (!selectedConvId || isSending || isUploading) return;
    const trimmed = draftText.trim();
    if (!trimmed && stagedAttachments.length === 0) return;

    setErrorMsg('');
    setIsSending(true);
    try {
      const uploadIds = stagedAttachments.map((a) => a.uploadId);
      const hasOnlyImages =
        stagedAttachments.length > 0 &&
        stagedAttachments.every((a) => String(a.mimeType || '').startsWith('image/'));
      const messageType =
        uploadIds.length === 0 ? 'text' : hasOnlyImages ? 'image' : 'file';

      await sendMessage(trimmed || null, {
        attachmentUploadIds: uploadIds,
        messageType,
        replyToMessageId: replyTo?.id ?? null,
      });

      setDraftText('');
      setReplyTo(null);
      setStagedAttachments([]);
      fetchConversations().catch(() => {});
    } catch (err) {
      setErrorMsg(err?.message || 'Không thể gửi tin nhắn.');
    } finally {
      setIsSending(false);
    }
  };

  const handleOpenAttachment = async (att, disposition) => {
    try {
      const res = await getAttachmentDownloadUrl(att.uploadId, disposition);
      const url = res?.downloadUrl || att.downloadUrl;
      if (url) {
        window.open(url, '_blank', 'noopener,noreferrer');
      }
    } catch {
      if (att.downloadUrl) {
        window.open(att.downloadUrl, '_blank', 'noopener,noreferrer');
      }
    }
  };

  const handleDeleteMessage = async (msgId) => {
    if (!window.confirm('Thu hồi tin nhắn này cho mọi người?')) return;
    await deleteMessage(msgId);
    fetchConversations().catch(() => {});
  };

  return (
    <div style={{ padding: '16px', height: 'calc(100vh - 90px)', display: 'flex', flexDirection: 'column', gap: '12px' }}>
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
        <div>
          <h1 style={{ fontSize: '20px', fontWeight: 700, color: '#1e293b', margin: 0, display: 'flex', alignItems: 'center', gap: '8px' }}>
            <MessageSquare size={20} color="#2563eb" />
            {title}
          </h1>
          <div style={{ fontSize: '12px', color: '#64748b', marginTop: '2px' }}>
            Trao đổi trực tiếp giữa Giảng viên và Sinh viên theo từng lớp học phần (hỗ trợ đính kèm R2)
          </div>
        </div>
        <button
          type="button"
          onClick={() => {
            fetchConversations().catch(() => {});
            if (selectedConvId) syncNewMessages().catch(() => {});
          }}
          style={{
            display: 'flex',
            alignItems: 'center',
            gap: '6px',
            padding: '8px 14px',
            borderRadius: '8px',
            border: '1px solid #cbd5e1',
            background: '#ffffff',
            color: '#334155',
            fontSize: '13px',
            fontWeight: 600,
            cursor: 'pointer',
          }}
        >
          <RefreshCw size={14} /> Làm mới
        </button>
      </div>

      <div
        style={{
          flex: 1,
          minHeight: 0,
          display: 'grid',
          gridTemplateColumns: '320px 1fr',
          background: '#ffffff',
          borderRadius: '14px',
          border: '1px solid #e2e8f0',
          overflow: 'hidden',
          boxShadow: '0 4px 16px rgba(15, 23, 42, 0.05)',
        }}
      >
        {/* Left Conversation Sidebar */}
        <div style={{ borderRight: '1px solid #e2e8f0', display: 'flex', flexDirection: 'column', minHeight: 0, background: '#f8fafc' }}>
          <div style={{ padding: '12px', borderBottom: '1px solid #e2e8f0' }}>
            <div style={{ position: 'relative', display: 'flex', alignItems: 'center' }}>
              <Search size={15} color="#94a3b8" style={{ position: 'absolute', left: '10px' }} />
              <input
                type="text"
                value={searchTerm}
                onChange={(e) => setSearchTerm(e.target.value)}
                placeholder="Tìm nhóm lớp..."
                style={{
                  width: '100%',
                  padding: '8px 10px 8px 32px',
                  borderRadius: '8px',
                  border: '1px solid #cbd5e1',
                  fontSize: '13px',
                  background: '#ffffff',
                  outline: 'none',
                }}
              />
            </div>
          </div>

          <div style={{ flex: 1, overflowY: 'auto' }}>
            {filteredConversations.length === 0 ? (
              <div style={{ padding: '28px 16px', textAlign: 'center', color: '#94a3b8', fontSize: '13px' }}>
                Chưa có nhóm chat lớp học phần nào.
              </div>
            ) : (
              filteredConversations.map((conv) => {
                const isSelected = conv.id === selectedConvId;
                return (
                  <button
                    key={conv.id}
                    type="button"
                    onClick={() => {
                      setSelectedConvId(conv.id);
                      setReplyTo(null);
                      setStagedAttachments([]);
                      setErrorMsg('');
                    }}
                    style={{
                      width: '100%',
                      textAlign: 'left',
                      padding: '12px 14px',
                      border: 'none',
                      borderBottom: '1px solid #e2e8f0',
                      background: isSelected ? '#eff6ff' : 'transparent',
                      borderLeft: isSelected ? '3px solid #2563eb' : '3px solid transparent',
                      cursor: 'pointer',
                      display: 'flex',
                      justifyContent: 'space-between',
                      alignItems: 'flex-start',
                      gap: '8px',
                    }}
                  >
                    <div style={{ minWidth: 0, flex: 1 }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                        <span
                          style={{
                            fontWeight: 700,
                            fontSize: '13px',
                            color: isSelected ? '#1d4ed8' : '#1e293b',
                            whiteSpace: 'nowrap',
                            overflow: 'hidden',
                            textOverflow: 'ellipsis',
                          }}
                        >
                          {conv.name || `Lớp #${conv.id}`}
                        </span>
                        {conv.isMuted && <BellOff size={12} color="#94a3b8" />}
                      </div>
                      <div
                        style={{
                          fontSize: '12px',
                          color: conv.unreadCount > 0 ? '#0f172a' : '#64748b',
                          fontWeight: conv.unreadCount > 0 ? 600 : 400,
                          marginTop: '4px',
                          whiteSpace: 'nowrap',
                          overflow: 'hidden',
                          textOverflow: 'ellipsis',
                        }}
                      >
                        {conv.lastMessagePreview || 'Chưa có tin nhắn nào'}
                      </div>
                    </div>
                    <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'flex-end', gap: '4px' }}>
                      <span style={{ fontSize: '11px', color: '#94a3b8' }}>
                        {formatConvDate(conv.lastMessageAt)}
                      </span>
                      {conv.unreadCount > 0 && (
                        <span
                          style={{
                            background: '#ef4444',
                            color: '#ffffff',
                            borderRadius: '999px',
                            padding: '1px 7px',
                            fontSize: '11px',
                            fontWeight: 700,
                          }}
                        >
                          {conv.unreadCount}
                        </span>
                      )}
                    </div>
                  </button>
                );
              })
            )}
          </div>
        </div>

        {/* Right Active Chat Window */}
        {!activeConv ? (
          <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', color: '#94a3b8', padding: '40px' }}>
            <MessageSquare size={44} color="#cbd5e1" />
            <p style={{ marginTop: '10px', fontSize: '14px' }}>Chọn một nhóm lớp học phần ở danh sách bên trái để bắt đầu trao đổi.</p>
          </div>
        ) : (
          <div style={{ display: 'flex', flexDirection: 'column', minHeight: 0, background: '#ffffff' }}>
            {/* Chat Header */}
            <div
              style={{
                padding: '12px 18px',
                borderBottom: '1px solid #e2e8f0',
                display: 'flex',
                justifyContent: 'space-between',
                alignItems: 'center',
                gap: '12px',
              }}
            >
              <div>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                  <h2 style={{ margin: 0, fontSize: '15px', fontWeight: 700, color: '#0f172a' }}>
                    {activeConv.name}
                  </h2>
                  <span
                    style={{
                      fontSize: '11px',
                      fontWeight: 700,
                      padding: '2px 8px',
                      borderRadius: '999px',
                      background: activeConv.myRole === 'teacher' ? '#f3e8ff' : '#e0f2fe',
                      color: activeConv.myRole === 'teacher' ? '#7e22ce' : '#0369a1',
                    }}
                  >
                    {activeConv.myRole === 'teacher' ? 'Giảng viên' : 'Sinh viên'}
                  </span>
                </div>
                <div style={{ fontSize: '12px', color: '#64748b', marginTop: '2px', display: 'flex', alignItems: 'center', gap: '6px' }}>
                  <Users size={13} color="#10b981" />
                  <span>
                    {onlineUsers.length > 0
                      ? `${onlineUsers.length} thành viên đang trực tuyến`
                      : 'Sẵn sàng trao đổi'}
                  </span>
                </div>
              </div>

              <button
                type="button"
                onClick={() => toggleMute(!activeConv.isMuted)}
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  gap: '6px',
                  padding: '6px 12px',
                  borderRadius: '8px',
                  border: '1px solid #cbd5e1',
                  background: activeConv.isMuted ? '#fef2f2' : '#f8fafc',
                  color: activeConv.isMuted ? '#dc2626' : '#475569',
                  fontSize: '12px',
                  fontWeight: 600,
                  cursor: 'pointer',
                }}
              >
                {activeConv.isMuted ? <BellOff size={14} /> : <Bell size={14} />}
                {activeConv.isMuted ? 'Đang tắt thông báo' : 'Đang bật thông báo'}
              </button>
            </div>

            {/* Message Feed */}
            <div style={{ flex: 1, overflowY: 'auto', padding: '16px 20px', display: 'flex', flexDirection: 'column', gap: '12px', background: '#f8fafc' }}>
              {hasMoreOlder && (
                <div style={{ textAlign: 'center' }}>
                  <button
                    type="button"
                    onClick={() => loadOlderMessages()}
                    disabled={isLoadingMessages}
                    style={{
                      padding: '6px 14px',
                      fontSize: '12px',
                      fontWeight: 600,
                      borderRadius: '999px',
                      border: '1px solid #cbd5e1',
                      background: '#ffffff',
                      color: '#334155',
                      cursor: 'pointer',
                    }}
                  >
                    {isLoadingMessages ? 'Đang tải...' : 'Tải tin nhắn cũ hơn'}
                  </button>
                </div>
              )}

              {!isLoadingMessages && messages.length === 0 && (
                <div style={{ textAlign: 'center', color: '#94a3b8', fontSize: '13px', marginTop: '40px' }}>
                  Chưa có tin nhắn nào trong nhóm lớp này. Hãy gửi lời chào đầu tiên!
                </div>
              )}

              {messages.map((msg) => {
                const isOwn = Number(msg.senderId) === myUserId && myUserId > 0;
                const isDeleted = Boolean(msg.deletedAt);
                const canDelete =
                  !isDeleted &&
                  (isOwn || activeConv.myRole === 'teacher' || activeConv.myRole === 'admin');
                const quotedMsg = msg.replyToMessageId ? messageById.get(msg.replyToMessageId) : null;

                return (
                  <div
                    key={msg.id}
                    style={{
                      display: 'flex',
                      flexDirection: 'column',
                      alignItems: isOwn ? 'flex-end' : 'flex-start',
                    }}
                  >
                    <div style={{ fontSize: '11px', color: '#64748b', marginBottom: '3px', padding: '0 4px' }}>
                      {isOwn ? 'Bạn' : msg.senderName || 'Thành viên'} • {formatMessageTime(msg.createdAt)}
                    </div>

                    <div
                      style={{
                        maxWidth: '72%',
                        padding: '10px 14px',
                        borderRadius: '14px',
                        background: isDeleted
                          ? '#f1f5f9'
                          : isOwn
                            ? '#2563eb'
                            : '#ffffff',
                        color: isDeleted
                          ? '#94a3b8'
                          : isOwn
                            ? '#ffffff'
                            : '#1e293b',
                        border: isOwn ? 'none' : '1px solid #e2e8f0',
                        boxShadow: '0 1px 3px rgba(15, 23, 42, 0.05)',
                      }}
                    >
                      {quotedMsg && !isDeleted && (
                        <div
                          style={{
                            borderLeft: `3px solid ${isOwn ? '#93c5fd' : '#2563eb'}`,
                            paddingLeft: '8px',
                            marginBottom: '6px',
                            fontSize: '11px',
                            opacity: 0.9,
                          }}
                        >
                          <div style={{ fontWeight: 700 }}>{quotedMsg.senderName}</div>
                          <div style={{ whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }}>
                            {quotedMsg.deletedAt ? 'Tin nhắn đã bị thu hồi' : quotedMsg.content || '[Tệp đính kèm]'}
                          </div>
                        </div>
                      )}

                      {isDeleted ? (
                        <div style={{ fontStyle: 'italic', fontSize: '13px' }}>
                          Tin nhắn đã được thu hồi
                        </div>
                      ) : (
                        <>
                          {msg.content && (
                            <div style={{ fontSize: '13.5px', lineHeight: 1.5, whiteSpace: 'pre-wrap', wordBreak: 'break-word' }}>
                              {msg.content}
                            </div>
                          )}

                          {Array.isArray(msg.attachments) && msg.attachments.length > 0 && (
                            <div style={{ display: 'flex', flexDirection: 'column', gap: '8px', marginTop: msg.content ? '8px' : 0 }}>
                              {msg.attachments.map((att) => {
                                const isImage = String(att.mimeType || '').startsWith('image/');
                                return (
                                  <div
                                    key={att.uploadId}
                                    style={{
                                      background: isOwn ? 'rgba(255,255,255,0.14)' : '#f8fafc',
                                      border: `1px solid ${isOwn ? 'rgba(255,255,255,0.25)' : '#e2e8f0'}`,
                                      borderRadius: '10px',
                                      padding: '8px 10px',
                                    }}
                                  >
                                    {isImage && att.downloadUrl && (
                                      <img
                                        src={att.downloadUrl}
                                        alt={att.originalName}
                                        style={{ maxWidth: '240px', maxHeight: '180px', borderRadius: '8px', marginBottom: '6px', display: 'block', objectFit: 'cover' }}
                                      />
                                    )}
                                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '10px' }}>
                                      <div style={{ display: 'flex', alignItems: 'center', gap: '6px', minWidth: 0 }}>
                                        <FileText size={15} />
                                        <div style={{ minWidth: 0 }}>
                                          <div style={{ fontSize: '12px', fontWeight: 600, whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis', maxWidth: '200px' }}>
                                            {att.originalName}
                                          </div>
                                          <div style={{ fontSize: '11px', opacity: 0.8 }}>
                                            {formatFileSize(att.fileSize)}
                                          </div>
                                        </div>
                                      </div>
                                      <div style={{ display: 'flex', gap: '6px' }}>
                                        <button
                                          type="button"
                                          onClick={() => handleOpenAttachment(att, 'inline')}
                                          title="Xem tệp"
                                          style={{ background: 'transparent', border: 'none', color: 'inherit', cursor: 'pointer', padding: '2px' }}
                                        >
                                          <ExternalLink size={14} />
                                        </button>
                                        <button
                                          type="button"
                                          onClick={() => handleOpenAttachment(att, 'attachment')}
                                          title="Tải xuống"
                                          style={{ background: 'transparent', border: 'none', color: 'inherit', cursor: 'pointer', padding: '2px' }}
                                        >
                                          <Download size={14} />
                                        </button>
                                      </div>
                                    </div>
                                  </div>
                                );
                              })}
                            </div>
                          )}
                        </>
                      )}
                    </div>

                    {!isDeleted && (
                      <div style={{ display: 'flex', gap: '8px', marginTop: '3px', padding: '0 4px' }}>
                        <button
                          type="button"
                          onClick={() => setReplyTo(msg)}
                          style={{ background: 'none', border: 'none', fontSize: '11px', color: '#64748b', cursor: 'pointer', display: 'flex', alignItems: 'center', gap: '3px' }}
                        >
                          <Reply size={11} /> Trả lời
                        </button>
                        {canDelete && (
                          <button
                            type="button"
                            onClick={() => handleDeleteMessage(msg.id)}
                            style={{ background: 'none', border: 'none', fontSize: '11px', color: '#ef4444', cursor: 'pointer', display: 'flex', alignItems: 'center', gap: '3px' }}
                          >
                            <Trash2 size={11} /> Thu hồi
                          </button>
                        )}
                      </div>
                    )}
                  </div>
                );
              })}

              {activeTypingNames.length > 0 && (
                <div style={{ fontSize: '12px', color: '#64748b', fontStyle: 'italic' }}>
                  {activeTypingNames.join(', ')} đang nhập...
                </div>
              )}

              <div ref={messagesEndRef} />
            </div>

            {/* Composer */}
            <form onSubmit={handleSend} style={{ borderTop: '1px solid #e2e8f0', padding: '12px 16px', background: '#ffffff' }}>
              {errorMsg && (
                <div style={{ marginBottom: '8px', padding: '6px 10px', borderRadius: '6px', background: '#fef2f2', color: '#dc2626', fontSize: '12px' }}>
                  {errorMsg}
                </div>
              )}

              {replyTo && (
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', background: '#eff6ff', padding: '6px 10px', borderRadius: '8px', marginBottom: '8px', fontSize: '12px' }}>
                  <span>
                    Đang trả lời <strong>{replyTo.senderName}</strong>: {replyTo.content || '[Tệp đính kèm]'}
                  </span>
                  <button type="button" onClick={() => setReplyTo(null)} style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#475569' }}>
                    <X size={14} />
                  </button>
                </div>
              )}

              {stagedAttachments.length > 0 && (
                <div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px', marginBottom: '8px' }}>
                  {stagedAttachments.map((att) => (
                    <div
                      key={att.uploadId}
                      style={{
                        display: 'flex',
                        alignItems: 'center',
                        gap: '6px',
                        padding: '4px 10px',
                        background: '#f1f5f9',
                        borderRadius: '8px',
                        fontSize: '12px',
                        color: '#334155',
                      }}
                    >
                      <FileText size={13} />
                      <span>{att.originalName} ({formatFileSize(att.fileSize)})</span>
                      <button
                        type="button"
                        onClick={() => setStagedAttachments((prev) => prev.filter((item) => item.uploadId !== att.uploadId))}
                        style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#64748b' }}
                      >
                        <X size={13} />
                      </button>
                    </div>
                  ))}
                </div>
              )}

              <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                <input
                  ref={fileInputRef}
                  type="file"
                  multiple
                  style={{ display: 'none' }}
                  onChange={handleSelectFiles}
                />
                <button
                  type="button"
                  onClick={() => fileInputRef.current?.click()}
                  disabled={isUploading}
                  title="Đính kèm tệp lên R2"
                  style={{
                    padding: '10px',
                    borderRadius: '10px',
                    border: '1px solid #cbd5e1',
                    background: '#f8fafc',
                    color: '#475569',
                    cursor: isUploading ? 'not-allowed' : 'pointer',
                  }}
                >
                  <Paperclip size={18} />
                </button>

                <input
                  type="text"
                  value={draftText}
                  onChange={(e) => {
                    setDraftText(e.target.value);
                    sendTyping();
                  }}
                  placeholder={isUploading ? 'Đang tải tệp lên R2...' : 'Nhập tin nhắn cho lớp học...'}
                  style={{
                    flex: 1,
                    padding: '10px 14px',
                    borderRadius: '10px',
                    border: '1px solid #cbd5e1',
                    fontSize: '13.5px',
                    outline: 'none',
                  }}
                />

                <button
                  type="submit"
                  disabled={isSending || isUploading || (!draftText.trim() && stagedAttachments.length === 0)}
                  style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: '6px',
                    padding: '10px 18px',
                    borderRadius: '10px',
                    border: 'none',
                    background: '#2563eb',
                    color: '#ffffff',
                    fontSize: '13px',
                    fontWeight: 700,
                    cursor: 'pointer',
                    opacity: isSending || isUploading || (!draftText.trim() && stagedAttachments.length === 0) ? 0.6 : 1,
                  }}
                >
                  <Send size={15} /> {isSending ? 'Đang gửi...' : 'Gửi'}
                </button>
              </div>
            </form>
          </div>
        )}
      </div>
    </div>
  );
}
