import { useState, useEffect, useCallback, useRef } from 'react';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import {
  API_BASE_URL,
  isCookieAuthMode,
  isValidTokenString,
} from '../config/apiConfig';

if (typeof window !== 'undefined') {
  window.Pusher = Pusher;
}

function resolveReverbHost() {
  if (import.meta.env.VITE_REVERB_HOST) {
    return import.meta.env.VITE_REVERB_HOST;
  }
  try {
    return new URL(API_BASE_URL).hostname;
  } catch {
    return typeof window !== 'undefined' ? window.location.hostname : 'localhost';
  }
}

export function useClassChat({
  tokenKey = '',
  conversationId = null,
  schoolId = null,
  currentUser = null,
} = {}) {
  const [conversations, setConversations] = useState([]);
  const [messages, setMessages] = useState([]);
  const [onlineUsers, setOnlineUsers] = useState([]);
  const [typingUsers, setTypingUsers] = useState({});
  const [isLoadingMessages, setIsLoadingMessages] = useState(false);
  const [hasMoreOlder, setHasMoreOlder] = useState(false);
  const [resolvedActor, setResolvedActor] = useState(() =>
    currentUser && schoolId
      ? { userId: currentUser.userId ?? currentUser.id, fullName: currentUser.fullName, schoolId }
      : null
  );

  const channelRef = useRef(null);
  const lastTypingSentAtRef = useRef(0);
  const typingTimersRef = useRef({});
  const messagesRef = useRef([]);

  useEffect(() => {
    messagesRef.current = messages;
  }, [messages]);

  const buildRequestOptions = useCallback(
    (method = 'GET', body = undefined) => {
      const token = tokenKey ? localStorage.getItem(tokenKey) : null;
      const hasToken = isValidTokenString(token);
      const cookieMode = isCookieAuthMode();

      if (!hasToken && !cookieMode) {
        return null;
      }

      const headers = { Accept: 'application/json' };
      if (hasToken && !cookieMode) {
        headers.Authorization = `Bearer ${token}`;
      }
      if (body !== undefined) {
        headers['Content-Type'] = 'application/json';
      }

      return {
        method,
        credentials: 'include',
        headers,
        ...(body !== undefined ? { body: JSON.stringify(body) } : {}),
      };
    },
    [tokenKey]
  );

  const fetchConversations = useCallback(async () => {
    const options = buildRequestOptions('GET');
    if (!options) return [];

    const res = await fetch(`${API_BASE_URL}/chat/conversations`, options);
    if (!res.ok) return [];

    const data = await res.json();
    const items = Array.isArray(data) ? data : (data.items ?? []);
    setConversations(items);
    return items;
  }, [buildRequestOptions]);

  const loadInitialMessages = useCallback(
    async (limit = 30) => {
      if (!conversationId) return [];
      const options = buildRequestOptions('GET');
      if (!options) return [];

      setIsLoadingMessages(true);
      try {
        const res = await fetch(
          `${API_BASE_URL}/chat/conversations/${conversationId}/messages?limit=${limit}`,
          options
        );
        if (!res.ok) return [];

        const data = await res.json();
        const descItems = data.items ?? [];
        const chronological = [...descItems].reverse();
        setMessages(chronological);
        setHasMoreOlder(descItems.length >= limit);
        return chronological;
      } finally {
        setIsLoadingMessages(false);
      }
    },
    [buildRequestOptions, conversationId]
  );

  const loadOlderMessages = useCallback(
    async (limit = 30) => {
      if (!conversationId || isLoadingMessages) return [];
      const oldestId = messagesRef.current[0]?.id;
      if (!oldestId) return [];

      const options = buildRequestOptions('GET');
      if (!options) return [];

      setIsLoadingMessages(true);
      try {
        const res = await fetch(
          `${API_BASE_URL}/chat/conversations/${conversationId}/messages?beforeId=${oldestId}&limit=${limit}`,
          options
        );
        if (!res.ok) return [];

        const data = await res.json();
        const descItems = data.items ?? [];
        const chronological = [...descItems].reverse();
        setHasMoreOlder(descItems.length >= limit);

        if (chronological.length > 0) {
          setMessages((prev) => {
            const existingIds = new Set(prev.map((m) => m.id));
            const uniqueOlder = chronological.filter((m) => !existingIds.has(m.id));
            return [...uniqueOlder, ...prev];
          });
        }
        return chronological;
      } finally {
        setIsLoadingMessages(false);
      }
    },
    [buildRequestOptions, conversationId, isLoadingMessages]
  );

  const syncNewMessages = useCallback(
    async (limit = 50) => {
      if (!conversationId) return [];
      const currentList = messagesRef.current;
      const latestId = currentList[currentList.length - 1]?.id;
      if (!latestId) {
        return loadInitialMessages(limit);
      }

      const options = buildRequestOptions('GET');
      if (!options) return [];

      const res = await fetch(
        `${API_BASE_URL}/chat/conversations/${conversationId}/messages?afterId=${latestId}&limit=${limit}`,
        options
      );
      if (!res.ok) return [];

      const data = await res.json();
      const newItems = data.items ?? [];
      if (newItems.length > 0) {
        setMessages((prev) => {
          const existingIds = new Set(prev.map((m) => m.id));
          const uniqueNew = newItems.filter((m) => !existingIds.has(m.id));
          return [...prev, ...uniqueNew];
        });
      }
      return newItems;
    },
    [buildRequestOptions, conversationId, loadInitialMessages]
  );

  const uploadAttachment = useCallback(
    async (file) => {
      if (!conversationId) {
        throw new Error('Missing conversationId');
      }

      const presignOptions = buildRequestOptions('POST', {
        fileName: file.name,
        mimeType: file.type || 'application/octet-stream',
        fileSize: file.size,
      });
      if (!presignOptions) {
        throw new Error('Chưa xác thực phiên đăng nhập.');
      }

      const presignRes = await fetch(
        `${API_BASE_URL}/chat/conversations/${conversationId}/attachments/presign`,
        presignOptions
      );
      if (!presignRes.ok) {
        const err = await presignRes.json().catch(() => ({}));
        throw new Error(err.message || 'Không thể xin URL tải tệp lên R2.');
      }

      const presignData = await presignRes.json();
      const putRes = await fetch(presignData.uploadUrl, {
        method: presignData.method || 'PUT',
        headers: presignData.headers || {
          'Content-Type': file.type || 'application/octet-stream',
        },
        body: file,
      });
      if (!putRes.ok) {
        throw new Error(`Upload tệp lên R2 thất bại (HTTP ${putRes.status}).`);
      }

      const confirmOptions = buildRequestOptions('POST', {});
      const confirmRes = await fetch(
        `${API_BASE_URL}/chat/conversations/${conversationId}/attachments/${presignData.id}/confirm`,
        confirmOptions
      );
      if (!confirmRes.ok) {
        const err = await confirmRes.json().catch(() => ({}));
        throw new Error(err.message || 'Xác nhận tệp R2 thất bại.');
      }

      return confirmRes.json();
    },
    [buildRequestOptions, conversationId]
  );

  const getAttachmentDownloadUrl = useCallback(
    async (uploadId, disposition = 'inline') => {
      if (!conversationId) return null;
      const options = buildRequestOptions('GET');
      if (!options) return null;

      const res = await fetch(
        `${API_BASE_URL}/chat/conversations/${conversationId}/attachments/${uploadId}/download-url?disposition=${encodeURIComponent(disposition)}`,
        options
      );
      if (!res.ok) return null;
      return res.json();
    },
    [buildRequestOptions, conversationId]
  );

  const sendMessage = useCallback(
    async (
      content,
      { attachmentUploadIds = [], messageType = undefined, replyToMessageId = null } = {}
    ) => {
      if (!conversationId) {
        throw new Error('Missing conversationId');
      }

      const clientMessageId = crypto.randomUUID();
      const resolvedType = messageType ?? (attachmentUploadIds.length > 0 ? 'file' : 'text');
      const options = buildRequestOptions('POST', {
        clientMessageId,
        messageType: resolvedType,
        content,
        replyToMessageId,
        attachmentUploadIds,
      });
      if (!options) {
        throw new Error('Chưa xác thực phiên đăng nhập.');
      }

      const res = await fetch(
        `${API_BASE_URL}/chat/conversations/${conversationId}/messages`,
        options
      );
      if (!res.ok) {
        const err = await res.json().catch(() => ({}));
        throw new Error(err.message || 'Không thể gửi tin nhắn.');
      }

      const created = await res.json();
      setMessages((prev) => {
        if (prev.some((m) => m.id === created.id)) return prev;
        return [...prev, created];
      });
      return created;
    },
    [buildRequestOptions, conversationId]
  );

  const markAsRead = useCallback(
    async (lastReadMessageId) => {
      if (!conversationId) return;
      const options = buildRequestOptions('PUT', { lastReadMessageId });
      if (!options) return;

      const res = await fetch(`${API_BASE_URL}/chat/conversations/${conversationId}/read`, options);
      if (res.ok) {
        setConversations((prev) =>
          prev.map((conv) =>
            conv.id === Number(conversationId) || conv.conversationUuid === conversationId
              ? { ...conv, unreadCount: 0 }
              : conv
          )
        );
      }
    },
    [buildRequestOptions, conversationId]
  );

  const deleteMessage = useCallback(
    async (messageId) => {
      const options = buildRequestOptions('DELETE');
      if (!options) return null;

      const res = await fetch(`${API_BASE_URL}/chat/messages/${messageId}`, options);
      if (!res.ok) return null;

      const data = await res.json();
      setMessages((prev) =>
        prev.map((msg) =>
          msg.id === messageId
            ? { ...msg, content: null, attachments: [], deletedAt: data.deletedAt }
            : msg
        )
      );
      return data;
    },
    [buildRequestOptions]
  );

  const toggleMute = useCallback(
    async (isMuted) => {
      if (!conversationId) return null;
      const options = buildRequestOptions('PATCH', { isMuted });
      if (!options) return null;

      const res = await fetch(`${API_BASE_URL}/chat/conversations/${conversationId}/mute`, options);
      if (!res.ok) return null;

      setConversations((prev) =>
        prev.map((conv) =>
          conv.id === Number(conversationId) || conv.conversationUuid === conversationId
            ? { ...conv, isMuted }
            : conv
        )
      );
      return res.json();
    },
    [buildRequestOptions, conversationId]
  );

  const sendTyping = useCallback(() => {
    const now = Date.now();
    if (now - lastTypingSentAtRef.current < 1500 || !channelRef.current || !resolvedActor) {
      return;
    }
    lastTypingSentAtRef.current = now;
    channelRef.current.whisper('typing', {
      userId: resolvedActor.userId,
      fullName: resolvedActor.fullName,
    });
  }, [resolvedActor]);

  useEffect(() => {
    if (!conversationId) return undefined;
    loadInitialMessages();
    return undefined;
  }, [conversationId, loadInitialMessages]);

  useEffect(() => {
    const reverbKey = import.meta.env.VITE_REVERB_APP_KEY;
    const meOptions = buildRequestOptions('GET');
    if (!reverbKey || !conversationId || !meOptions) {
      return undefined;
    }

    let isCancelled = false;
    let echoInstance = null;
    let joinedChannelName = null;
    const typingTimers = typingTimersRef.current;

    (async () => {
      try {
        let activeSchoolId = schoolId;
        let actorUserId = currentUser?.userId ?? currentUser?.id ?? null;
        let actorName = currentUser?.fullName ?? '';

        if (!activeSchoolId || !actorUserId) {
          const meRes = await fetch(`${API_BASE_URL}/auth/me`, meOptions);
          if (!meRes.ok || isCancelled) return;
          const me = await meRes.json();
          activeSchoolId = activeSchoolId ?? me.schoolId;
          actorUserId = actorUserId ?? me.userId ?? me.id;
          actorName = actorName || me.fullName || 'Thành viên';
        }

        if (!activeSchoolId || !actorUserId || isCancelled) return;
        setResolvedActor({ userId: actorUserId, fullName: actorName, schoolId: activeSchoolId });

        const scheme = import.meta.env.VITE_REVERB_SCHEME || 'https';
        const port = Number(import.meta.env.VITE_REVERB_PORT || (scheme === 'https' ? 443 : 8084));

        echoInstance = new Echo({
          broadcaster: 'reverb',
          key: reverbKey,
          wsHost: resolveReverbHost(),
          wsPort: port,
          wssPort: port,
          forceTLS: scheme === 'https',
          enabledTransports: ['ws', 'wss'],
          authorizer: (channel) => ({
            authorize: async (socketId, callback) => {
              const authOptions = buildRequestOptions('POST', {
                socket_id: socketId,
                channel_name: channel.name,
              });
              if (!authOptions) {
                callback(new Error('Missing auth session'), null);
                return;
              }
              try {
                const authRes = await fetch(`${API_BASE_URL}/broadcasting/auth`, authOptions);
                if (!authRes.ok) {
                  callback(new Error(`Broadcast auth HTTP ${authRes.status}`), null);
                  return;
                }
                const authPayload = await authRes.json();
                callback(null, authPayload);
              } catch (err) {
                callback(err, null);
              }
            },
          }),
        });

        joinedChannelName = `school.${activeSchoolId}.conversation.${conversationId}`;
        const channel = echoInstance
          .join(joinedChannelName)
          .here((users) => setOnlineUsers(users))
          .joining((user) =>
            setOnlineUsers((prev) =>
              prev.some((u) => u.id === user.id) ? prev : [...prev, user]
            )
          )
          .leaving((user) =>
            setOnlineUsers((prev) => prev.filter((u) => u.id !== user.id))
          )
          .listen('.message.sent', (newMsg) => {
            setMessages((prev) => {
              if (prev.some((m) => m.id === newMsg.id)) return prev;
              return [...prev, newMsg];
            });
          })
          .listen('.message.deleted', ({ id, deletedAt }) => {
            setMessages((prev) =>
              prev.map((m) =>
                m.id === id ? { ...m, content: null, attachments: [], deletedAt } : m
              )
            );
          })
          .listenForWhisper('typing', ({ userId, fullName }) => {
            setTypingUsers((prev) => ({ ...prev, [userId]: fullName }));
            if (typingTimers[userId]) {
              clearTimeout(typingTimers[userId]);
            }
            typingTimers[userId] = setTimeout(() => {
              setTypingUsers((prev) => {
                const next = { ...prev };
                delete next[userId];
                return next;
              });
              delete typingTimers[userId];
            }, 2500);
          });

        channelRef.current = channel;
      } catch (err) {
        console.warn('Không thể kết nối phòng chat real-time:', err);
      }
    })();

    return () => {
      isCancelled = true;
      channelRef.current = null;
      Object.values(typingTimers).forEach((timerId) => clearTimeout(timerId));
      Object.keys(typingTimers).forEach((key) => delete typingTimers[key]);
      if (echoInstance) {
        if (joinedChannelName) echoInstance.leave(joinedChannelName);
        echoInstance.disconnect();
      }
    };
  }, [buildRequestOptions, conversationId, currentUser, schoolId]);

  return {
    conversations,
    messages,
    onlineUsers,
    typingUsers,
    isLoadingMessages,
    hasMoreOlder,
    fetchConversations,
    loadInitialMessages,
    loadOlderMessages,
    syncNewMessages,
    uploadAttachment,
    getAttachmentDownloadUrl,
    sendMessage,
    markAsRead,
    deleteMessage,
    toggleMute,
    sendTyping,
  };
}

export default useClassChat;
