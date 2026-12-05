import React, { useState, useEffect, useCallback } from 'react';
import {
  View,
  Text,
  ScrollView,
  TouchableOpacity,
  StyleSheet,
  Alert,
  RefreshControl,
} from 'react-native';
import { AppHeader } from '../../../components/common/AppHeader';
import { EmptyState } from '../../../components/ui/EmptyState';
import { Colors } from '../../../constants/colors';
import { Shadows } from '../../../constants/theme';
import { studentApi } from '../../../api/studentApi';
import {
  SemesterOption,
  AvailableClassItem,
  EnrolledClassItem,
} from '../../../types/student.types';

interface Props {
  onBack: () => void;
}

const DAY_LABELS: Record<number, string> = {
  2: 'Thứ 2',
  3: 'Thứ 3',
  4: 'Thứ 4',
  5: 'Thứ 5',
  6: 'Thứ 6',
  7: 'Thứ 7',
  8: 'Chủ nhật',
};

export const CourseRegistrationScreen: React.FC<Props> = ({ onBack }) => {
  const [semesters, setSemesters] = useState<SemesterOption[]>([]);
  const [selectedSemId, setSelectedSemId] = useState<string>('');
  const [enrollmentType, setEnrollmentType] = useState<'NORMAL' | 'RETAKE' | 'IMPROVE'>('NORMAL');
  const [tab, setTab] = useState<'AVAILABLE' | 'ENROLLED'>('AVAILABLE');

  const [availableClasses, setAvailableClasses] = useState<AvailableClassItem[]>([]);
  const [enrolledClasses, setEnrolledClasses] = useState<EnrolledClassItem[]>([]);
  const [creditsMeta, setCreditsMeta] = useState({ current: 0, max: 24 });
  const [waitlistedIds, setWaitlistedIds] = useState<string[]>([]);
  const [refreshing, setRefreshing] = useState(false);
  const [busyId, setBusyId] = useState<string | null>(null);

  useEffect(() => {
    studentApi
      .getSemesters()
      .then((list) => {
        setSemesters(list);
        if (list.length > 0) {
          const cur = list.find((s) => s.isCurrent) || list[0];
          setSelectedSemId(cur.id);
        }
      })
      .catch(() => {});
  }, []);

  const loadRegistrationData = useCallback(async () => {
    if (!selectedSemId) return;
    try {
      const [availRes, enrolledRes] = await Promise.all([
        studentApi.getAvailableCourseRegistrations(selectedSemId, enrollmentType),
        studentApi.getEnrolledCourses(selectedSemId),
      ]);
      setAvailableClasses(availRes?.classes ?? []);
      setCreditsMeta({
        current: availRes?.currentCredits ?? 0,
        max: availRes?.maxCredits ?? 24,
      });
      setEnrolledClasses(enrolledRes ?? []);
    } catch {
      // ignore
    }
  }, [selectedSemId, enrollmentType]);

  useEffect(() => {
    loadRegistrationData();
  }, [loadRegistrationData]);

  const onRefresh = async () => {
    setRefreshing(true);
    await loadRegistrationData();
    setRefreshing(false);
  };

  const handleEnroll = async (cls: AvailableClassItem) => {
    setBusyId(cls.id);
    try {
      await studentApi.enrollCourse(cls.id, enrollmentType);
      Alert.alert('Thành công', `Đã đăng ký lớp ${cls.code} (${cls.course.name})!`);
      await loadRegistrationData();
    } catch (err: any) {
      Alert.alert('Không thể đăng ký', err?.message || 'Đăng ký học phần thất bại.');
    } finally {
      setBusyId(null);
    }
  };

  const handleDrop = (cls: EnrolledClassItem) => {
    Alert.alert('Hủy đăng ký', `Bạn chắc chắn muốn hủy lớp ${cls.classCode}?`, [
      { text: 'Không', style: 'cancel' },
      {
        text: 'Hủy lớp',
        style: 'destructive',
        onPress: async () => {
          setBusyId(cls.classId);
          try {
            await studentApi.dropCourse(cls.classId);
            await loadRegistrationData();
          } catch (err: any) {
            Alert.alert('Lỗi', err?.message || 'Không thể hủy đăng ký.');
          } finally {
            setBusyId(null);
          }
        },
      },
    ]);
  };

  const handleWaitlistToggle = async (cls: AvailableClassItem) => {
    setBusyId(cls.id);
    const inWaitlist = waitlistedIds.includes(cls.id);
    try {
      if (inWaitlist) {
        await studentApi.leaveWaitlist(cls.id);
        setWaitlistedIds((prev) => prev.filter((id) => id !== cls.id));
        Alert.alert('Thông báo', `Đã rời hàng chờ lớp ${cls.code}.`);
      } else {
        await studentApi.joinWaitlist(cls.id);
        setWaitlistedIds((prev) => [...prev, cls.id]);
        Alert.alert('Thành công', `Đã vào hàng chờ lớp ${cls.code}. Hệ thống sẽ báo ngay khi có chỗ trống!`);
      }
    } catch (err: any) {
      Alert.alert('Lỗi', err?.message || 'Không thể cập nhật hàng chờ.');
    } finally {
      setBusyId(null);
    }
  };

  return (
    <View style={styles.container}>
      <AppHeader title="Đăng ký học phần" onBack={onBack} />

      <ScrollView
        contentContainerStyle={styles.scrollContent}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={onRefresh} colors={[Colors.primary]} />
        }
      >
        {/* Semester Selector */}
        <ScrollView horizontal showsHorizontalScrollIndicator={false} style={styles.semStrip}>
          {semesters.map((sem) => (
            <TouchableOpacity
              key={sem.id}
              style={[styles.semPill, selectedSemId === sem.id && styles.semPillActive]}
              onPress={() => setSelectedSemId(sem.id)}
            >
              <Text style={[styles.semText, selectedSemId === sem.id && styles.semTextActive]}>
                {sem.name}
              </Text>
            </TouchableOpacity>
          ))}
        </ScrollView>

        {/* Credits Banner */}
        <View style={[styles.creditsCard, Shadows.sm]}>
          <View>
            <Text style={styles.creditsTitle}>Tín chỉ đã đăng ký</Text>
            <Text style={styles.creditsSub}>Giới hạn tối đa trong học kỳ</Text>
          </View>
          <Text style={styles.creditsValue}>
            {creditsMeta.current} / {creditsMeta.max} TC
          </Text>
        </View>

        {/* Registration Type Filter */}
        <View style={styles.typeRow}>
          {[
            { key: 'NORMAL' as const, label: 'Học mới' },
            { key: 'RETAKE' as const, label: 'Học lại' },
            { key: 'IMPROVE' as const, label: 'Cải thiện' },
          ].map((opt) => (
            <TouchableOpacity
              key={opt.key}
              style={[styles.typeChip, enrollmentType === opt.key && styles.typeChipActive]}
              onPress={() => setEnrollmentType(opt.key)}
            >
              <Text style={[styles.typeLabel, enrollmentType === opt.key && styles.typeLabelActive]}>
                {opt.label}
              </Text>
            </TouchableOpacity>
          ))}
        </View>

        {/* Segmented Tabs */}
        <View style={styles.tabRow}>
          <TouchableOpacity
            style={[styles.tabBtn, tab === 'AVAILABLE' && styles.tabBtnActive]}
            onPress={() => setTab('AVAILABLE')}
          >
            <Text style={[styles.tabText, tab === 'AVAILABLE' && styles.tabTextActive]}>
              Lớp mở ({availableClasses.length})
            </Text>
          </TouchableOpacity>
          <TouchableOpacity
            style={[styles.tabBtn, tab === 'ENROLLED' && styles.tabBtnActive]}
            onPress={() => setTab('ENROLLED')}
          >
            <Text style={[styles.tabText, tab === 'ENROLLED' && styles.tabTextActive]}>
              Đã đăng ký ({enrolledClasses.length})
            </Text>
          </TouchableOpacity>
        </View>

        {tab === 'AVAILABLE' ? (
          availableClasses.length === 0 ? (
            <EmptyState
              icon="book-outline"
              title="Chưa có lớp học phần đang mở"
              description="Vui lòng chọn học kỳ khác hoặc kéo xuống để làm mới."
            />
          ) : (
            availableClasses.map((cls) => {
              const isFull = cls.availableSlots <= 0 && !cls.isEnrolled;
              const inWaitlist = waitlistedIds.includes(cls.id);
              return (
                <View key={cls.id} style={[styles.classCard, Shadows.sm]}>
                  <View style={styles.classTop}>
                    <Text style={styles.classCode}>{cls.code}</Text>
                    <Text style={styles.slotText}>
                      {cls.enrolledCount}/{cls.maxStudents} SV (Còn {cls.availableSlots})
                    </Text>
                  </View>
                  <Text style={styles.courseName}>
                    {cls.course.name} ({cls.course.credits} TC)
                  </Text>
                  <Text style={styles.metaText}>
                    GV: {cls.teacher.fullName || 'Chưa phân công'}
                  </Text>
                  {cls.schedules.map((sch) => (
                    <Text key={sch.id} style={styles.metaText}>
                      • {DAY_LABELS[sch.dayOfWeek] || `Thứ ${sch.dayOfWeek}`} (T{sch.startPeriod}–T{sch.endPeriod}) • Phòng {sch.roomCode}
                    </Text>
                  ))}
                  {Boolean(cls.ineligibleReason) && !cls.isEnrolled && (
                    <Text style={styles.warnText}>{cls.ineligibleReason}</Text>
                  )}

                  <View style={styles.cardFooter}>
                    {cls.isEnrolled ? (
                      <View style={styles.enrolledTag}>
                        <Text style={styles.enrolledTagText}>Đã đăng ký</Text>
                      </View>
                    ) : isFull ? (
                      <TouchableOpacity
                        style={[styles.actionBtn, { backgroundColor: inWaitlist ? Colors.textSecondary : '#7C3AED' }]}
                        onPress={() => handleWaitlistToggle(cls)}
                        disabled={busyId === cls.id}
                      >
                        <Text style={styles.actionBtnText}>
                          {inWaitlist ? 'Rời hàng chờ' : 'Đăng ký hàng chờ (Waitlist)'}
                        </Text>
                      </TouchableOpacity>
                    ) : (
                      <TouchableOpacity
                        style={[styles.actionBtn, !cls.canEnroll && { opacity: 0.5 }]}
                        onPress={() => handleEnroll(cls)}
                        disabled={!cls.canEnroll || busyId === cls.id}
                      >
                        <Text style={styles.actionBtnText}>
                          {busyId === cls.id ? 'Đang xử lý...' : 'Đăng ký lớp này'}
                        </Text>
                      </TouchableOpacity>
                    )}
                  </View>
                </View>
              );
            })
          )
        ) : enrolledClasses.length === 0 ? (
          <EmptyState
            icon="school-outline"
            title="Chưa đăng ký lớp nào"
            description="Bạn chưa ghi danh lớp học phần nào trong học kỳ đang chọn."
          />
        ) : (
          enrolledClasses.map((en) => (
            <View key={en.enrollmentId} style={[styles.classCard, Shadows.sm]}>
              <View style={styles.classTop}>
                <Text style={styles.classCode}>{en.classCode}</Text>
                <Text style={styles.slotText}>{en.course.credits} TC</Text>
              </View>
              <Text style={styles.courseName}>{en.course.name}</Text>
              <Text style={styles.metaText}>GV: {en.teacherName || '—'}</Text>
              {en.schedules.map((sch) => (
                <Text key={sch.id} style={styles.metaText}>
                  • {DAY_LABELS[sch.dayOfWeek] || `Thứ ${sch.dayOfWeek}`} (T{sch.startPeriod}–T{sch.endPeriod}) • Phòng {sch.roomCode}
                </Text>
              ))}
              <View style={styles.cardFooter}>
                <TouchableOpacity
                  style={[styles.actionBtn, { backgroundColor: Colors.danger }]}
                  onPress={() => handleDrop(en)}
                  disabled={busyId === en.classId}
                >
                  <Text style={styles.actionBtnText}>Hủy đăng ký</Text>
                </TouchableOpacity>
              </View>
            </View>
          ))
        )}
      </ScrollView>
    </View>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: Colors.bg },
  scrollContent: { padding: 16, paddingBottom: 60 },
  semStrip: { marginBottom: 12 },
  semPill: {
    paddingHorizontal: 14,
    paddingVertical: 8,
    borderRadius: 16,
    backgroundColor: Colors.card,
    borderWidth: 1,
    borderColor: Colors.borderLight,
    marginRight: 8,
  },
  semPillActive: { backgroundColor: Colors.primary, borderColor: Colors.primary },
  semText: { fontSize: 12, fontWeight: '700', color: Colors.textSecondary },
  semTextActive: { color: '#FFFFFF' },
  creditsCard: {
    backgroundColor: Colors.card,
    borderRadius: 16,
    padding: 14,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 12,
    borderWidth: 1,
    borderColor: Colors.borderLight,
  },
  creditsTitle: { fontSize: 13, fontWeight: '700', color: Colors.text },
  creditsSub: { fontSize: 11, color: Colors.textMuted },
  creditsValue: { fontSize: 18, fontWeight: '800', color: Colors.primary },
  typeRow: { flexDirection: 'row', gap: 8, marginBottom: 12 },
  typeChip: {
    flex: 1,
    paddingVertical: 8,
    borderRadius: 10,
    backgroundColor: Colors.card,
    alignItems: 'center',
    borderWidth: 1,
    borderColor: Colors.borderLight,
  },
  typeChipActive: { backgroundColor: Colors.primaryLight, borderColor: Colors.primary },
  typeLabel: { fontSize: 12, fontWeight: '600', color: Colors.textSecondary },
  typeLabelActive: { color: Colors.primary, fontWeight: '700' },
  tabRow: {
    flexDirection: 'row',
    backgroundColor: Colors.borderLight,
    borderRadius: 12,
    padding: 4,
    marginBottom: 14,
  },
  tabBtn: { flex: 1, paddingVertical: 8, borderRadius: 10, alignItems: 'center' },
  tabBtnActive: { backgroundColor: Colors.card },
  tabText: { fontSize: 13, fontWeight: '600', color: Colors.textSecondary },
  tabTextActive: { color: Colors.primary, fontWeight: '700' },
  classCard: {
    backgroundColor: Colors.card,
    borderRadius: 16,
    padding: 14,
    marginBottom: 12,
    borderWidth: 1,
    borderColor: Colors.borderLight,
  },
  classTop: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 4 },
  classCode: { fontSize: 13, fontWeight: '800', color: Colors.primary },
  slotText: { fontSize: 11, fontWeight: '700', color: Colors.textMuted },
  courseName: { fontSize: 15, fontWeight: '700', color: Colors.text, marginBottom: 6 },
  metaText: { fontSize: 12, color: Colors.textSecondary, marginBottom: 2 },
  warnText: { fontSize: 11, color: Colors.danger, marginTop: 4, fontWeight: '600' },
  cardFooter: { marginTop: 10, alignItems: 'flex-end' },
  actionBtn: {
    backgroundColor: Colors.primary,
    paddingHorizontal: 16,
    paddingVertical: 9,
    borderRadius: 10,
  },
  actionBtnText: { color: '#FFFFFF', fontSize: 12, fontWeight: '700' },
  enrolledTag: {
    backgroundColor: Colors.successLight,
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 8,
  },
  enrolledTagText: { fontSize: 12, fontWeight: '700', color: Colors.success },
});
