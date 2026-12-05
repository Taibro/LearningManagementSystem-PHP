import React, { useState, useEffect, useRef, useCallback, useMemo } from 'react';
import {
  View,
  Text,
  FlatList,
  TextInput,
  TouchableOpacity,
  StyleSheet,
  KeyboardAvoidingView,
  Platform,
  Alert,
  Linking,
  ActivityIndicator,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { AppHeader } from '../../../components/common/AppHeader';
import { Colors } from '../../../constants/colors';
import { chatApi } from '../../../api/chatApi';
import { studentApi } from '../../../api/studentApi';
import { ClassChatConversation, ClassChatMessage } from '../../../types/student.types';

interface Props {
  conversation: ClassChatConversation;
  onBack: () => void;
}

export const ChatRoomScreen: React.FC<Props> = ({ conversation, onBack }) => {
  const [myUserId, setMyUserId] = useState<number | null>(null);
  const [messages, setMessages] = useState<ClassChatMessage[]>([]);
  const [isMuted, setIsMuted] = useState<boolean>(Boolean(conversation.isMuted));
  const [hasMoreOlder, setHasMoreOlder] = useState<boolean>(false);
  const [loading, setLoading] = useState<boolean>(true);
  const [loadingOlder, setLoadingOlder] = useState<boolean>(false);
  const [sending, setSending] = useState<boolean>(false);
  const [draft, setDraft] = useState<string>('');
  const [replyTo, setReplyTo] = useState<ClassChatMessage | null>(null);

  const flatListRef = useRef<FlatList<ClassChatMessage>>(null);
  const messagesRef = useRef<ClassChatMessage[]>([]);
  useEffect(() => {
    messagesRef.current = messages;
  }, [messages]);

  useEffect(() => {
    studentApi
      .getMe()
      .then((me) => setMyUserId(Number(me.userId ?? me.id)))
      .catch(() => {});
  }, []);

  const loadInitial = useCallback(async () => {
    setLoading(true);
    try {
      const res = await chatApi.getMessages(conversation.id, { limit: 30 });
      const descItems = res?.items ?? [];
      const chronological = [...descItems].reverse();
      setMessages(chronological);
      setHasMoreOlder(descItems.length >= 30);
      if (chronological.length > 0) {
        const lastId = chronological[chronological.length - 1].id;
        chatApi.markAsRead(conversation.id, lastId).catch(() => {});
      }
    } catch {
      setMessages([]);
    } finally {
      setLoading(false);
    }
  }, [conversation.id]);

  const syncNew = useCallback(async () => {
    const current = messagesRef.current;
    const latestId = current.length > 0 ? current[current.length - 1].id : undefined;
    if (!latestId) return;
    try {
      const res = await chatApi.getMessages(conversation.id, { afterId: latestId, limit: 50 });
      const newItems = res?.items ?? [];
      if (newItems.length > 0) {
        setMessages((prev) => {
          const existingIds = new Set(prev.map((m) => m.id));
          const uniqueNew = newItems.filter((m) => !existingIds.has(m.id));
          return uniqueNew.length > 0 ? [...prev, ...uniqueNew] : prev;
        });
        chatApi.markAsRead(conversation.id, newItems[newItems.length - 1].id).catch(() => {});
      }
    } catch {
      // ignore background poll errors
    }
  }, [conversation.id]);

  useEffect(() => {
    loadInitial();
  }, [loadInitial]);

  useEffect(() => {
    const timer = setInterval(() => {
      syncNew();
    }, 4000);
    return () => clearInterval(timer);
  }, [syncNew]);

  const handleLoadOlder = async () => {
    if (loadingOlder || messages.length === 0) return;
    const oldestId = messages[0].id;
    setLoadingOlder(true);
    try {
      const res = await chatApi.getMessages(conversation.id, { beforeId: oldestId, limit: 30 });
      const descItems = res?.items ?? [];
      setHasMoreOlder(descItems.length >= 30);
      if (descItems.length > 0) {
        const chronological = [...descItems].reverse();
        setMessages((prev) => {
          const existingIds = new Set(prev.map((m) => m.id));
          const uniqueOlder = chronological.filter((m) => !existingIds.has(m.id));
          return [...uniqueOlder, ...prev];
        });
      }
    } finally {
      setLoadingOlder(false);
    }
  };

  const handleSend = async () => {
    const text = draft.trim();
    if (!text || sending) return;
    setSending(true);
    try {
      const created = await chatApi.sendMessage(conversation.id, {
        content: text,
        replyToMessageId: replyTo?.id ?? null,
      });
      setMessages((prev) => (prev.some((m) => m.id === created.id) ? prev : [...prev, created]));
      setDraft('');
      setReplyTo(null);
      setTimeout(() => flatListRef.current?.scrollToEnd({ animated: true }), 100);
    } catch (err: any) {
      Alert.alert('Lỗi gửi tin nhắn', err?.message || 'Không thể gửi tin nhắn.');
    } finally {
      setSending(false);
    }
  };

  const handleToggleMute = async () => {
    const nextMuted = !isMuted;
    setIsMuted(nextMuted);
    try {
      await chatApi.toggleMute(conversation.id, nextMuted);
    } catch {
      setIsMuted(!nextMuted);
    }
  };

  const handleDeleteMessage = (msgId: number) => {
    Alert.alert('Thu hồi tin nhắn', 'Bạn có muốn thu hồi tin nhắn này cho mọi người?', [
      { text: 'Hủy', style: 'cancel' },
      {
        text: 'Thu hồi',
        style: 'destructive',
        onPress: async () => {
          try {
            const res: any = await chatApi.deleteMessage(msgId);
            setMessages((prev) =>
              prev.map((m) =>
                m.id === msgId
                  ? { ...m, content: null, attachments: [], deletedAt: res?.deletedAt || new Date().toISOString() }
                  : m
              )
            );
          } catch (err: any) {
            Alert.alert('Lỗi', err?.message || 'Không thể thu hồi tin nhắn.');
          }
        },
      },
    ]);
  };

  const handleOpenAttachment = async (uploadId: number, fallbackUrl: string | null) => {
    try {
      const res = await chatApi.getAttachmentDownloadUrl(conversation.id, uploadId, 'inline');
      const targetUrl = res?.downloadUrl || fallbackUrl;
      if (targetUrl) {
        await Linking.openURL(targetUrl);
      }
    } catch {
      if (fallbackUrl) {
        await Linking.openURL(fallbackUrl).catch(() => {});
      }
    }
  };

  const messageMap = useMemo(() => {
    const map = new Map<number, ClassChatMessage>();
    messages.forEach((m) => map.set(m.id, m));
    return map;
  }, [messages]);

  const formatTime = (iso: string) => {
    try {
      return new Date(iso).toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });
    } catch {
      return '';
    }
  };

  return (
    <View style={styles.container}>
      <AppHeader
        title={conversation.name}
        onBack={onBack}
        rightAction={
          <TouchableOpacity onPress={handleToggleMute} style={styles.headerActionBtn}>
            <Ionicons
              name={isMuted ? 'notifications-off-outline' : 'notifications-outline'}
              size={20}
              color={isMuted ? Colors.danger : Colors.primary}
            />
          </TouchableOpacity>
        }
      />

      <KeyboardAvoidingView
        style={{ flex: 1 }}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        {loading ? (
          <View style={styles.loadingWrap}>
            <ActivityIndicator size="large" color={Colors.primary} />
          </View>
        ) : (
          <FlatList
            ref={flatListRef}
            data={messages}
            keyExtractor={(item) => String(item.id)}
            contentContainerStyle={styles.listContent}
            onContentSizeChange={() => flatListRef.current?.scrollToEnd({ animated: false })}
            ListHeaderComponent={
              hasMoreOlder ? (
                <TouchableOpacity onPress={handleLoadOlder} style={styles.loadOlderBtn} disabled={loadingOlder}>
                  <Text style={styles.loadOlderText}>
                    {loadingOlder ? 'Đang tải...' : 'Tải tin nhắn cũ hơn'}
                  </Text>
                </TouchableOpacity>
              ) : undefined
            }
            ListEmptyComponent={
              <View style={styles.emptyWrap}>
                <Text style={styles.emptyText}>Chưa có tin nhắn nào trong nhóm lớp.</Text>
              </View>
            }
            renderItem={({ item }) => {
              const isOwn = myUserId != null && Number(item.senderId) === myUserId;
              const isDeleted = Boolean(item.deletedAt);
              const quoted = item.replyToMessageId ? messageMap.get(item.replyToMessageId) : undefined;

              return (
                <View style={[styles.msgWrapper, isOwn ? styles.msgOwnAlign : styles.msgOtherAlign]}>
                  <Text style={styles.senderMeta}>
                    {isOwn ? 'Bạn' : item.senderName} • {formatTime(item.createdAt)}
                  </Text>
                  <TouchableOpacity
                    activeOpacity={0.9}
                    onLongPress={() => {
                      if (isDeleted) return;
                      setReplyTo(item);
                    }}
                    style={[
                      styles.bubble,
                      isDeleted ? styles.bubbleDeleted : isOwn ? styles.bubbleOwn : styles.bubbleOther,
                    ]}
                  >
                    {quoted && !isDeleted && (
                      <View style={[styles.quoteBox, isOwn && styles.quoteBoxOwn]}>
                        <Text style={[styles.quoteSender, isOwn && { color: '#DBEAFE' }]}>
                          {quoted.senderName}
                        </Text>
                        <Text style={[styles.quoteContent, isOwn && { color: '#EFF6FF' }]} numberOfLines={1}>
                          {quoted.deletedAt ? 'Tin nhắn đã thu hồi' : quoted.content || '[Tệp đính kèm]'}
                        </Text>
                      </View>
                    )}

                    {isDeleted ? (
                      <Text style={styles.deletedText}>Tin nhắn đã được thu hồi</Text>
                    ) : (
                      <>
                        {Boolean(item.content) && (
                          <Text style={[styles.msgText, isOwn && { color: '#FFFFFF' }]}>
                            {item.content}
                          </Text>
                        )}
                        {item.attachments?.map((att) => (
                          <TouchableOpacity
                            key={att.uploadId}
                            style={[styles.attChip, isOwn && styles.attChipOwn]}
                            onPress={() => handleOpenAttachment(att.uploadId, att.downloadUrl)}
                          >
                            <Ionicons name="document-attach-outline" size={16} color={isOwn ? '#FFFFFF' : Colors.primary} />
                            <Text style={[styles.attName, isOwn && { color: '#FFFFFF' }]} numberOfLines={1}>
                              {att.originalName}
                            </Text>
                          </TouchableOpacity>
                        ))}
                      </>
                    )}
                  </TouchableOpacity>

                  {!isDeleted && (
                    <View style={styles.actionsRow}>
                      <TouchableOpacity onPress={() => setReplyTo(item)}>
                        <Text style={styles.actionText}>Trả lời</Text>
                      </TouchableOpacity>
                      {isOwn && (
                        <TouchableOpacity onPress={() => handleDeleteMessage(item.id)}>
                          <Text style={[styles.actionText, { color: Colors.danger }]}>Thu hồi</Text>
                        </TouchableOpacity>
                      )}
                    </View>
                  )}
                </View>
              );
            }}
          />
        )}

        <View style={styles.composerContainer}>
          {replyTo && (
            <View style={styles.replyBanner}>
              <Text style={styles.replyBannerText} numberOfLines={1}>
                Trả lời {replyTo.senderName}: {replyTo.content || '[Tệp đính kèm]'}
              </Text>
              <TouchableOpacity onPress={() => setReplyTo(null)}>
                <Ionicons name="close-circle" size={18} color={Colors.textMuted} />
              </TouchableOpacity>
            </View>
          )}
          <View style={styles.composerRow}>
            <TextInput
              style={styles.input}
              placeholder="Nhập tin nhắn trao đổi với lớp..."
              placeholderTextColor={Colors.textMuted}
              value={draft}
              onChangeText={setDraft}
              multiline
            />
            <TouchableOpacity
              style={[styles.sendBtn, (!draft.trim() || sending) && { opacity: 0.5 }]}
              onPress={handleSend}
              disabled={!draft.trim() || sending}
            >
              <Ionicons name="send" size={18} color="#FFFFFF" />
            </TouchableOpacity>
          </View>
        </View>
      </KeyboardAvoidingView>
    </View>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: Colors.bg },
  headerActionBtn: {
    width: 36,
    height: 36,
    borderRadius: 18,
    backgroundColor: Colors.primaryLight,
    alignItems: 'center',
    justifyContent: 'center',
  },
  loadingWrap: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  listContent: { padding: 16, paddingBottom: 20 },
  loadOlderBtn: {
    alignSelf: 'center',
    paddingHorizontal: 14,
    paddingVertical: 6,
    borderRadius: 14,
    backgroundColor: Colors.card,
    borderWidth: 1,
    borderColor: Colors.borderLight,
    marginBottom: 12,
  },
  loadOlderText: { fontSize: 12, fontWeight: '600', color: Colors.primary },
  emptyWrap: { paddingVertical: 40, alignItems: 'center' },
  emptyText: { fontSize: 13, color: Colors.textMuted },
  msgWrapper: { marginBottom: 12, maxWidth: '82%' },
  msgOwnAlign: { alignSelf: 'flex-end', alignItems: 'flex-end' },
  msgOtherAlign: { alignSelf: 'flex-start', alignItems: 'flex-start' },
  senderMeta: { fontSize: 10, color: Colors.textMuted, marginBottom: 3 },
  bubble: { borderRadius: 16, paddingHorizontal: 14, paddingVertical: 10 },
  bubbleOwn: { backgroundColor: Colors.primary, borderBottomRightRadius: 4 },
  bubbleOther: {
    backgroundColor: Colors.card,
    borderWidth: 1,
    borderColor: Colors.borderLight,
    borderBottomLeftRadius: 4,
  },
  bubbleDeleted: { backgroundColor: '#F1F5F9' },
  msgText: { fontSize: 14, color: Colors.text, lineHeight: 20 },
  deletedText: { fontSize: 13, color: Colors.textMuted, fontStyle: 'italic' },
  quoteBox: {
    borderLeftWidth: 3,
    borderLeftColor: Colors.primary,
    paddingLeft: 8,
    marginBottom: 6,
  },
  quoteBoxOwn: { borderLeftColor: '#93C5FD' },
  quoteSender: { fontSize: 11, fontWeight: '700', color: Colors.primary },
  quoteContent: { fontSize: 11, color: Colors.textSecondary },
  attChip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    marginTop: 6,
    padding: 8,
    borderRadius: 10,
    backgroundColor: Colors.primaryLight,
  },
  attChipOwn: { backgroundColor: 'rgba(255,255,255,0.2)' },
  attName: { fontSize: 12, fontWeight: '600', color: Colors.primary, maxWidth: 190 },
  actionsRow: { flexDirection: 'row', gap: 12, marginTop: 3 },
  actionText: { fontSize: 11, color: Colors.textMuted, fontWeight: '600' },
  composerContainer: {
    backgroundColor: Colors.card,
    borderTopWidth: 1,
    borderTopColor: Colors.borderLight,
    paddingHorizontal: 14,
    paddingVertical: 10,
  },
  replyBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    backgroundColor: Colors.primaryLight,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 10,
    marginBottom: 8,
  },
  replyBannerText: { flex: 1, fontSize: 12, color: Colors.primary, marginRight: 8 },
  composerRow: { flexDirection: 'row', alignItems: 'flex-end', gap: 8 },
  input: {
    flex: 1,
    minHeight: 42,
    maxHeight: 110,
    backgroundColor: Colors.bg,
    borderRadius: 20,
    paddingHorizontal: 14,
    paddingVertical: 10,
    fontSize: 14,
    color: Colors.text,
  },
  sendBtn: {
    width: 42,
    height: 42,
    borderRadius: 21,
    backgroundColor: Colors.primary,
    alignItems: 'center',
    justifyContent: 'center',
  },
});
