import React, { useState, useEffect, useCallback, useMemo } from 'react';
import {
  View,
  Text,
  FlatList,
  TouchableOpacity,
  TextInput,
  StyleSheet,
  RefreshControl,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { AppHeader } from '../../../components/common/AppHeader';
import { EmptyState } from '../../../components/ui/EmptyState';
import { Colors } from '../../../constants/colors';
import { Shadows } from '../../../constants/theme';
import { chatApi } from '../../../api/chatApi';
import { ClassChatConversation } from '../../../types/student.types';

interface Props {
  onBack: () => void;
  onSelectConversation: (conversation: ClassChatConversation) => void;
}

export const ChatListScreen: React.FC<Props> = ({ onBack, onSelectConversation }) => {
  const [conversations, setConversations] = useState<ClassChatConversation[]>([]);
  const [search, setSearch] = useState('');
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const loadConversations = useCallback(async () => {
    try {
      const items = await chatApi.listConversations();
      setConversations(items);
    } catch {
      // ignore transient error
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadConversations();
  }, [loadConversations]);

  const onRefresh = async () => {
    setRefreshing(true);
    await loadConversations();
    setRefreshing(false);
  };

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    if (!q) return conversations;
    return conversations.filter((c) =>
      `${c.name || ''} ${c.lastMessagePreview || ''}`.toLowerCase().includes(q)
    );
  }, [conversations, search]);

  const formatTime = (iso: string | null) => {
    if (!iso) return '';
    try {
      return new Date(iso).toLocaleDateString('vi-VN', { day: '2-digit', month: '2-digit' });
    } catch {
      return '';
    }
  };

  return (
    <View style={styles.container}>
      <AppHeader
        title="Nhóm chat lớp học"
        onBack={onBack}
        rightAction={
          <TouchableOpacity onPress={onRefresh} style={styles.refreshBtn}>
            <Ionicons name="refresh-outline" size={20} color={Colors.primary} />
          </TouchableOpacity>
        }
      />

      <View style={styles.searchWrap}>
        <Ionicons name="search-outline" size={18} color={Colors.textMuted} />
        <TextInput
          style={styles.searchInput}
          placeholder="Tìm nhóm lớp học phần..."
          placeholderTextColor={Colors.textMuted}
          value={search}
          onChangeText={setSearch}
        />
      </View>

      {!loading && filtered.length === 0 ? (
        <View style={styles.emptyWrap}>
          <EmptyState
            icon="chatbubbles-outline"
            title="Chưa có nhóm chat lớp học"
            description="Khi bạn đăng ký lớp học phần, hệ thống sẽ tự động thêm bạn vào nhóm chat cùng giảng viên."
          />
        </View>
      ) : (
        <FlatList
          data={filtered}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={styles.listContent}
          refreshControl={
            <RefreshControl refreshing={refreshing} onRefresh={onRefresh} colors={[Colors.primary]} />
          }
          renderItem={({ item }) => (
            <TouchableOpacity
              style={[styles.card, Shadows.sm]}
              activeOpacity={0.75}
              onPress={() => onSelectConversation(item)}
            >
              <View style={styles.avatar}>
                <Text style={styles.avatarText}>
                  {(item.name || 'LH').slice(0, 2).toUpperCase()}
                </Text>
              </View>
              <View style={styles.infoWrap}>
                <View style={styles.topRow}>
                  <Text style={styles.convName} numberOfLines={1}>
                    {item.name}
                  </Text>
                  <Text style={styles.timeText}>{formatTime(item.lastMessageAt)}</Text>
                </View>
                <View style={styles.bottomRow}>
                  <Text
                    style={[
                      styles.previewText,
                      item.unreadCount > 0 && { fontWeight: '700', color: Colors.text },
                    ]}
                    numberOfLines={1}
                  >
                    {item.lastMessagePreview || 'Chưa có tin nhắn nào'}
                  </Text>
                  <View style={styles.badgeRow}>
                    {item.isMuted && (
                      <Ionicons
                        name="notifications-off-outline"
                        size={14}
                        color={Colors.textMuted}
                        style={{ marginRight: 4 }}
                      />
                    )}
                    {item.unreadCount > 0 && (
                      <View style={styles.unreadBadge}>
                        <Text style={styles.unreadText}>{item.unreadCount}</Text>
                      </View>
                    )}
                  </View>
                </View>
              </View>
            </TouchableOpacity>
          )}
        />
      )}
    </View>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: Colors.bg },
  refreshBtn: {
    width: 36,
    height: 36,
    borderRadius: 18,
    backgroundColor: Colors.primaryLight,
    alignItems: 'center',
    justifyContent: 'center',
  },
  searchWrap: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: Colors.card,
    marginHorizontal: 16,
    marginTop: 8,
    marginBottom: 8,
    paddingHorizontal: 12,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: Colors.borderLight,
    height: 44,
    gap: 8,
  },
  searchInput: { flex: 1, fontSize: 14, color: Colors.text },
  listContent: { padding: 16, paddingBottom: 40 },
  emptyWrap: { flex: 1, justifyContent: 'center', paddingHorizontal: 16 },
  card: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: Colors.card,
    padding: 14,
    borderRadius: 16,
    marginBottom: 10,
    borderWidth: 1,
    borderColor: Colors.borderLight,
    gap: 12,
  },
  avatar: {
    width: 48,
    height: 48,
    borderRadius: 24,
    backgroundColor: Colors.primaryLight,
    alignItems: 'center',
    justifyContent: 'center',
  },
  avatarText: { fontSize: 15, fontWeight: '800', color: Colors.primary },
  infoWrap: { flex: 1 },
  topRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 4 },
  convName: { flex: 1, fontSize: 15, fontWeight: '700', color: Colors.text, marginRight: 8 },
  timeText: { fontSize: 11, color: Colors.textMuted },
  bottomRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  previewText: { flex: 1, fontSize: 13, color: Colors.textSecondary, marginRight: 8 },
  badgeRow: { flexDirection: 'row', alignItems: 'center' },
  unreadBadge: {
    backgroundColor: Colors.danger,
    borderRadius: 10,
    minWidth: 20,
    height: 20,
    paddingHorizontal: 6,
    alignItems: 'center',
    justifyContent: 'center',
  },
  unreadText: { color: '#FFFFFF', fontSize: 11, fontWeight: '800' },
});
