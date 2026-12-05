import { apiClient } from './client';
import { API_ENDPOINTS } from '../constants';
import { ClassChatConversation, ClassChatMessage } from '../types/student.types';

function generateClientMessageId(): string {
  const s4 = () => Math.floor((1 + Math.random()) * 0x10000).toString(16).substring(1);
  return `${s4()}${s4()}-${s4()}-4${s4().substring(1)}-a${s4().substring(1)}-${s4()}${s4()}${s4()}`;
}

export const chatApi = {
  listConversations: async (limit: number = 50): Promise<ClassChatConversation[]> => {
    const res = await apiClient.get<{ items: ClassChatConversation[] }>(
      `${API_ENDPOINTS.CHAT.CONVERSATIONS}?limit=${limit}`
    );
    return res?.items ?? [];
  },

  getMessages: async (
    conversationId: number | string,
    { beforeId, afterId, limit = 30 }: { beforeId?: number; afterId?: number; limit?: number } = {}
  ): Promise<{ conversationId: number; conversationUuid: string; items: ClassChatMessage[] }> => {
    const params: string[] = [`limit=${limit}`];
    if (beforeId != null) params.push(`beforeId=${beforeId}`);
    if (afterId != null) params.push(`afterId=${afterId}`);
    return await apiClient.get(
      `${API_ENDPOINTS.CHAT.MESSAGES(conversationId)}?${params.join('&')}`
    );
  },

  sendMessage: async (
    conversationId: number | string,
    {
      content,
      replyToMessageId = null,
      attachmentUploadIds = [],
    }: {
      content?: string | null;
      replyToMessageId?: number | null;
      attachmentUploadIds?: number[];
    }
  ): Promise<ClassChatMessage> => {
    return await apiClient.post<ClassChatMessage>(API_ENDPOINTS.CHAT.MESSAGES(conversationId), {
      clientMessageId: generateClientMessageId(),
      messageType: attachmentUploadIds.length > 0 ? 'file' : 'text',
      content: content ?? null,
      replyToMessageId,
      attachmentUploadIds,
    });
  },

  markAsRead: async (conversationId: number | string, lastReadMessageId: number) => {
    return await apiClient.put(API_ENDPOINTS.CHAT.READ(conversationId), { lastReadMessageId });
  },

  toggleMute: async (conversationId: number | string, isMuted: boolean) => {
    return await apiClient.patch(API_ENDPOINTS.CHAT.MUTE(conversationId), { isMuted });
  },

  deleteMessage: async (messageId: number) => {
    return await apiClient.delete(API_ENDPOINTS.CHAT.DELETE_MESSAGE(messageId));
  },

  getAttachmentDownloadUrl: async (
    conversationId: number | string,
    uploadId: number,
    disposition: 'inline' | 'attachment' = 'inline'
  ): Promise<{ downloadUrl?: string }> => {
    return await apiClient.get(
      `${API_ENDPOINTS.CHAT.ATTACHMENT_DOWNLOAD(conversationId, uploadId)}?disposition=${disposition}`
    );
  },
};
