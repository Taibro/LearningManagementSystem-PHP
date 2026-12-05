import React, { useState, useEffect, useCallback } from 'react';
import { View, Text, ScrollView, TouchableOpacity, StyleSheet, Alert } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { AppHeader } from '../../../components/common/AppHeader';
import { EmptyState } from '../../../components/ui/EmptyState';
import { AppModal, AppTextInput, AppButton } from '../../../components/ui';
import { Colors } from '../../../constants/colors';
import { Shadows } from '../../../constants/theme';
import { studentApi } from '../../../api/studentApi';
import { SurveyItem } from '../../../types/student.types';

interface Props {
  onBack: () => void;
}

const CRITERIA_LABELS = [
  '1. Mục tiêu và nội dung học phần rõ ràng',
  '2. Phương pháp truyền đạt dễ hiểu',
  '3. Tương tác và giải đáp kịp thời',
  '4. Tài liệu học tập đầy đủ, hữu ích',
  '5. Mức độ hài lòng chung',
];

export const SurveyScreen: React.FC<Props> = ({ onBack }) => {
  const [surveys, setSurveys] = useState<SurveyItem[]>([]);
  const [loading, setLoading] = useState(true);
  const [activeSurvey, setActiveSurvey] = useState<SurveyItem | null>(null);
  const [ratings, setRatings] = useState<number[]>([5, 5, 5, 5, 5]);
  const [comments, setComments] = useState('');
  const [submitting, setSubmitting] = useState(false);

  const loadSurveys = useCallback(() => {
    setLoading(true);
    studentApi
      .getSurveys()
      .then(setSurveys)
      .catch(() => {})
      .finally(() => setLoading(false));
  }, []);

  useEffect(() => {
    loadSurveys();
  }, [loadSurveys]);

  const handleOpenSurvey = (survey: SurveyItem) => {
    if (survey.isCompleted) {
      Alert.alert('Thông báo', 'Bạn đã hoàn thành phiếu đánh giá cho lớp này trước đó.');
      return;
    }
    setActiveSurvey(survey);
    setRatings([5, 5, 5, 5, 5]);
    setComments('');
  };

  const handleSubmitEvaluation = async () => {
    if (!activeSurvey) return;
    setSubmitting(true);
    try {
      await studentApi.submitEvaluation({
        classId: activeSurvey.classId || activeSurvey.id,
        criteria1: ratings[0],
        criteria2: ratings[1],
        criteria3: ratings[2],
        criteria4: ratings[3],
        criteria5: ratings[4],
        comments: comments.trim() || undefined,
      });
      setActiveSurvey(null);
      Alert.alert('Cảm ơn bạn!', 'Đánh giá giảng viên của bạn đã được ghi nhận.');
      loadSurveys();
    } catch (err: any) {
      Alert.alert('Lỗi', err?.message || 'Không thể gửi đánh giá lúc này.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <View style={styles.container}>
      <AppHeader title="Khảo sát giảng viên" onBack={onBack} />

      <ScrollView contentContainerStyle={styles.scrollContent} showsVerticalScrollIndicator={false}>
        <View style={styles.bannerBox}>
          <Text style={styles.bannerTitle}>Ý kiến phản hồi của sinh viên</Text>
          <Text style={styles.bannerSub}>
            Đóng góp ý kiến của bạn giúp Nhà trường và Giảng viên nâng cao chất lượng giảng dạy.
          </Text>
        </View>

        {!loading && surveys.length === 0 ? (
          <EmptyState
            icon="clipboard-outline"
            title="Chưa có khảo sát mới"
            description="Hiện tại bạn không có lớp học phần nào cần đánh giá."
          />
        ) : (
          surveys.map((item) => (
            <View key={item.id} style={[styles.card, Shadows.sm]}>
              <View style={styles.cardHeader}>
                <View style={[styles.statusBadge, item.isCompleted ? styles.statusDone : styles.statusPending]}>
                  <Ionicons
                    name={item.isCompleted ? 'checkmark-circle' : 'time-outline'}
                    size={14}
                    color={item.isCompleted ? Colors.success : Colors.warning}
                    style={{ marginRight: 4 }}
                  />
                  <Text style={[styles.statusText, item.isCompleted ? { color: Colors.success } : { color: Colors.warning }]}>
                    {item.isCompleted ? 'Đã hoàn thành' : 'Chưa thực hiện'}
                  </Text>
                </View>

                <Text style={styles.deadlineText}>{item.teacherName || 'Giảng viên'}</Text>
              </View>

              <Text style={styles.title}>{item.title}</Text>

              <View style={styles.divider} />

              <TouchableOpacity
                style={[styles.actionBtn, item.isCompleted ? styles.btnDisabled : styles.btnActive]}
                onPress={() => handleOpenSurvey(item)}
                activeOpacity={0.8}
              >
                <Text style={[styles.btnText, item.isCompleted ? styles.btnTextDisabled : styles.btnTextActive]}>
                  {item.isCompleted ? 'Đã gửi đánh giá' : 'Thực hiện đánh giá'}
                </Text>
              </TouchableOpacity>
            </View>
          ))
        )}
      </ScrollView>

      <AppModal
        visible={Boolean(activeSurvey)}
        title={activeSurvey?.courseName || 'Đánh giá học phần'}
        onClose={() => setActiveSurvey(null)}
      >
        <ScrollView style={{ maxHeight: 360 }}>
          {CRITERIA_LABELS.map((label, idx) => (
            <View key={label} style={styles.criteriaBlock}>
              <Text style={styles.criteriaLabel}>{label}</Text>
              <View style={styles.starRow}>
                {[1, 2, 3, 4, 5].map((star) => (
                  <TouchableOpacity
                    key={star}
                    onPress={() => {
                      const next = [...ratings];
                      next[idx] = star;
                      setRatings(next);
                    }}
                  >
                    <Ionicons
                      name={star <= ratings[idx] ? 'star' : 'star-outline'}
                      size={26}
                      color={star <= ratings[idx] ? '#F59E0B' : Colors.textMuted}
                    />
                  </TouchableOpacity>
                ))}
              </View>
            </View>
          ))}
          <AppTextInput
            label="Góp ý thêm (tùy chọn)"
            placeholder="Nhập nhận xét của bạn cho giảng viên..."
            value={comments}
            onChangeText={setComments}
            multiline
          />
        </ScrollView>

        <View style={{ flexDirection: 'row', gap: 10, marginTop: 12 }}>
          <AppButton
            title={submitting ? 'Đang gửi...' : 'Gửi đánh giá'}
            onPress={handleSubmitEvaluation}
            loading={submitting}
            variant="primary"
            style={{ flex: 1 }}
          />
          <AppButton
            title="Hủy"
            onPress={() => setActiveSurvey(null)}
            variant="outline"
            style={{ flex: 1 }}
          />
        </View>
      </AppModal>
    </View>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: Colors.bg },
  scrollContent: { padding: 16, paddingBottom: 40 },
  bannerBox: { backgroundColor: Colors.primary, borderRadius: 18, padding: 16, marginBottom: 16 },
  bannerTitle: { fontSize: 15, fontWeight: '800', color: '#FFFFFF', marginBottom: 4 },
  bannerSub: { fontSize: 12, color: 'rgba(255, 255, 255, 0.85)', lineHeight: 16 },
  card: {
    backgroundColor: Colors.card,
    borderRadius: 18,
    padding: 16,
    marginBottom: 12,
    borderWidth: 1,
    borderColor: Colors.borderLight,
  },
  cardHeader: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 8 },
  statusBadge: { flexDirection: 'row', alignItems: 'center', paddingHorizontal: 8, paddingVertical: 3, borderRadius: 8 },
  statusDone: { backgroundColor: Colors.successLight },
  statusPending: { backgroundColor: Colors.warningLight },
  statusText: { fontSize: 11, fontWeight: '700' },
  deadlineText: { fontSize: 11, color: Colors.textMuted },
  title: { fontSize: 14, fontWeight: '700', color: Colors.text, lineHeight: 20 },
  divider: { height: 1, backgroundColor: Colors.borderLight, marginVertical: 12 },
  actionBtn: { alignItems: 'center', justifyContent: 'center', borderRadius: 12, paddingVertical: 10 },
  btnActive: { backgroundColor: Colors.primary },
  btnDisabled: { backgroundColor: Colors.borderLight },
  btnText: { fontSize: 13, fontWeight: '700' },
  btnTextActive: { color: '#FFFFFF' },
  btnTextDisabled: { color: Colors.textSecondary },
  criteriaBlock: { marginBottom: 12 },
  criteriaLabel: { fontSize: 12, fontWeight: '700', color: Colors.text, marginBottom: 6 },
  starRow: { flexDirection: 'row', gap: 10 },
});
