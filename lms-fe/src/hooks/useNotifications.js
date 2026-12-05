import { useState, useEffect, useCallback } from 'react';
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

export default function useNotifications(tokenKey) {
  const [notifications, setNotifications] = useState([]);
  const [unreadCount, setUnreadCount] = useState(0);

  const buildRequestOptions = useCallback(
    (method = 'GET', body = undefined) => {
      const token = localStorage.getItem(tokenKey);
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

  const fetchNotifications = useCallback(async () => {
    const options = buildRequestOptions('GET');
    if (!options) return;

    try {
      const res = await fetch(`${API_BASE_URL}/notifications`, options);
      if (!res.ok) return;

      const data = await res.json();
      const items = Array.isArray(data) ? data : (data.items ?? []);
      const count = Array.isArray(data)
        ? data.filter((n) => !n.isRead).length
        : (data.unreadCount ?? items.filter((n) => !n.isRead).length);

      setNotifications(items);
      setUnreadCount(count);
    } catch (e) {
      console.error('Lỗi fetch thông báo', e);
    }
  }, [buildRequestOptions]);

  const markAsRead = useCallback(
    async (id) => {
      const options = buildRequestOptions('PATCH');
      if (!options) return;

      try {
        const res = await fetch(`${API_BASE_URL}/notifications/${id}/read`, options);
        if (res.ok) {
          setNotifications((prev) =>
            prev.map((item) => (item.id === id ? { ...item, isRead: true } : item))
          );
          setUnreadCount((count) => Math.max(0, count - 1));
        }
      } catch {
        /* ignore */
      }
    },
    [buildRequestOptions]
  );

  const markAllAsRead = useCallback(async () => {
    const options = buildRequestOptions('PATCH');
    if (!options) return;

    try {
      const res = await fetch(`${API_BASE_URL}/notifications/read-all`, options);
      if (res.ok) {
        setNotifications((prev) => prev.map((item) => ({ ...item, isRead: true })));
        setUnreadCount(0);
      }
    } catch {
      /* ignore */
    }
  }, [buildRequestOptions]);

  useEffect(() => {
    fetchNotifications();
  }, [fetchNotifications]);

  useEffect(() => {
    const reverbKey = import.meta.env.VITE_REVERB_APP_KEY;
    const meOptions = buildRequestOptions('GET');
    if (!reverbKey || !meOptions) {
      return undefined;
    }

    let isCancelled = false;
    let echoInstance = null;
    let userChannelName = null;
    let schoolChannelName = null;

    const handleIncomingNotification = (event) => {
      setNotifications((prev) => {
        if (event?.id && prev.some((item) => item.id === event.id)) {
          return prev;
        }
        return [event, ...prev];
      });
      setUnreadCount((count) => count + 1);
    };

    (async () => {
      try {
        const meRes = await fetch(`${API_BASE_URL}/auth/me`, meOptions);
        if (!meRes.ok || isCancelled) return;

        const me = await meRes.json();
        const userId = me.userId ?? me.id;
        const schoolId = me.schoolId;
        if (!userId || !schoolId || isCancelled) return;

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

        userChannelName = `school.${schoolId}.user.${userId}`;
        schoolChannelName = `school.${schoolId}.announcements`;

        echoInstance.private(userChannelName).listen('.notification.created', handleIncomingNotification);
        echoInstance.private(schoolChannelName).listen('.notification.created', handleIncomingNotification);
      } catch (err) {
        console.warn('Không thể khởi tạo kết nối thông báo real-time:', err);
      }
    })();

    return () => {
      isCancelled = true;
      if (echoInstance) {
        if (userChannelName) echoInstance.leave(userChannelName);
        if (schoolChannelName) echoInstance.leave(schoolChannelName);
        echoInstance.disconnect();
      }
    };
  }, [buildRequestOptions]);

  return {
    notifications,
    unreadCount,
    markAsRead,
    markAllAsRead,
    refetch: fetchNotifications,
  };
}
