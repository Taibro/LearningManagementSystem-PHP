import React, { useState, useEffect, useCallback } from 'react';
import {
  View,
  Text,
  FlatList,
  TouchableOpacity,
  StyleSheet,
  RefreshControl,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { AppHeader } from '../../../components/common/AppHeader';
import { EmptyState } from '../../../components/ui/EmptyState';
import { Colors } from '../../../constants/colors';
import { Shadows } from '../../../constants/theme';
import { studentApi } from '../../../api/studentApi';
import { NotificationItem } from '../../../types/student.types';

interface Props {
  onBack: () => void;
}

export const NotificationsScreen: React.FC<Props> = ({ onBack }) => {
  const [items, setItems] = useState<NotificationItem[]>([]);
  const [unreadCount, setUnreadCount] = useState(0);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const loadNotifications = useCallback(async () => {
    try {
      const res = await studentApi.getNotifications();
      setItems(res?.items ?? []);
      setUnreadCount(res?.unreadCount ?? 0);
    } catch {
      setItems([]);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadNotifications();
  }, [loadNotifications]);

  const onRefresh = async () => {
    setRefreshing(true);
    await loadNotifications();
    setRefreshing(false);
  };

  const handleMarkRead = async (item: NotificationItem) => {
    if (item.isRead) return;
    setItems((prev) => prev.map((n) => (n.id === item.id ? { ...n, isRead: true } : n)));
    setUnreadCount((c) => Math.max(0, c - 1));
    await studentApi.markNotificationRead(item.id).catch(() => {});
  };

  const handleMarkAllRead = async () => {
    if (unreadCount === 0) return;
    setItems((prev) => prev.map((n) => ({ ...n, isRead: true })));
    setUnreadCount(0);
    await studentApi.markAllNotificationsRead().catch(() => {});
  };

  const formatTime = (iso: string) => {
    try {
      return new Date(iso).toLocaleString('vi-VN', {
        day: '2-digit',
        month: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
      });
    } catch {
      return '';
    }
  };

  return (
    <View style={styles.container}>
      <AppHeader
        title={`Thông báo (${unreadCount})`}
        onBack={onBack}
        rightAction={
          unreadCount > 0 ? (
            <TouchableOpacity onPress={handleMarkAllRead} style={styles.readAllBtn}>
              <Ionicons name="checkmark-done-outline" size={18} color={Colors.primary} />
            </TouchableOpacity>
          ) : null
        }
      />

      {!loading && items.length === 0 ? (
        <View style={styles.emptyWrap}>
          <EmptyState
            icon="notifications-off-outline"
            title="Không có thông báo mới"
            description="Thông báo điểm danh, lịch học, điểm số và tin nhắn lớp học sẽ hiển thị tại đây."
          />
        </View>
      ) : (
        <FlatList
          data={items}
          keyExtractor={(item) => item.id}
          contentContainerStyle={styles.listContent}
          refreshControl={
            <RefreshControl refreshing={refreshing} onRefresh={onRefresh} colors={[Colors.primary]} />
          }
          renderItem={({ item }) => (
            <TouchableOpacity
              style={[
                styles.card,
                Shadows.sm,
                !item.isRead && styles.cardUnread,
              ]}
              activeOpacity={0.8}
              onPress={() => handleMarkRead(item)}
            >
              <View style={styles.rowHeader}>
                <View style={styles.typePill}>
                  <Text style={styles.typeText}>{item.type}</Text>
                </View>
                <Text style={styles.timeText}>{formatTime(item.createdAt)}</Text>
              </View>
              <View style={styles.titleRow}>
                {!item.isRead && <View style={styles.unreadDot} />}
                <Text style={styles.title}>{item.title}</Text>
              </View>
              <Text style={styles.message}>{item.message}</Text>
            </TouchableOpacity>
          )}
        />
      )}
    </View>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: Colors.bg },
  readAllBtn: {
    width: 36,
    height: 36,
    borderRadius: 18,
    backgroundColor: Colors.primaryLight,
    alignItems: 'center',
    justifyContent: 'center',
  },
  listContent: { padding: 16, paddingBottom: 40 },
  emptyWrap: { flex: 1, justifyContent: 'center', paddingHorizontal: 16 },
  card: {
    backgroundColor: Colors.card,
    borderRadius: 16,
    padding: 14,
    marginBottom: 10,
    borderWidth: 1,
    borderColor: Colors.borderLight,
  },
  cardUnread: {
    backgroundColor: '#EFF6FF',
    borderColor: '#BFDBFE',
  },
  rowHeader: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 6 },
  typePill: {
    backgroundColor: Colors.primaryLight,
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: 6,
  },
  typeText: { fontSize: 10, fontWeight: '700', color: Colors.primary },
  timeText: { fontSize: 11, color: Colors.textMuted },
  titleRow: { flexDirection: 'row', alignItems: 'center', gap: 6, marginBottom: 4 },
  unreadDot: { width: 8, height: 8, borderRadius: 4, backgroundColor: Colors.danger },
  title: { flex: 1, fontSize: 14, fontWeight: '700', color: Colors.text },
  message: { fontSize: 13, color: Colors.textSecondary, lineHeight: 18 },
});
