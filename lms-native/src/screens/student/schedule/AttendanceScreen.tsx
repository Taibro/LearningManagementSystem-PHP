import React, { useState, useEffect, useCallback } from 'react';
import { View, Text, ScrollView, TouchableOpacity, StyleSheet, Alert } from 'react-native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { Ionicons } from '@expo/vector-icons';
import { AppHeader } from '../../../components/common/AppHeader';
import { Colors } from '../../../constants/colors';
import { Shadows } from '../../../constants/theme';
import { AppModal, AppTextInput, AppButton } from '../../../components/ui';
import { studentApi } from '../../../api/studentApi';
import { AttendanceCourseStat } from '../../../types/student.types';

interface Props {
  onBack?: () => void;
  onGoToStats?: () => void;
}

const DEVICE_FP_KEY = 'lms_attendance_device_fp';

async function getOrCreateDeviceFingerprint(): Promise<string> {
  const existing = await AsyncStorage.getItem(DEVICE_FP_KEY);
  if (existing && existing.length >= 6) {
    return existing;
  }
  const generated = `mob-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`;
  await AsyncStorage.setItem(DEVICE_FP_KEY, generated);
  return generated;
}

export const AttendanceScreen: React.FC<Props> = ({ onBack, onGoToStats }) => {
  const [courses, setCourses] = useState<AttendanceCourseStat[]>([]);
  const [showCodeModal, setShowCodeModal] = useState(false);
  const [attendanceCode, setAttendanceCode] = useState('');
  const [codeError, setCodeError] = useState('');
  const [submitting, setSubmitting] = useState(false);

  const loadCourses = useCallback(() => {
    studentApi.getAttendanceCourses().then(setCourses).catch(() => {});
  }, []);

  useEffect(() => {
    loadCourses();
  }, [loadCourses]);

  const totalSessions = courses.reduce((acc, c) => acc + c.total, 0);
  const totalAttended = courses.reduce((acc, c) => acc + c.attended, 0);
  const totalExcused = courses.reduce((acc, c) => acc + c.excused, 0);
  const totalAbsent = courses.reduce((acc, c) => acc + c.absent, 0);
  const overallRate = totalSessions > 0 ? ((totalAttended / totalSessions) * 100).toFixed(1) : '100';

  const handleScanQR = () => {
    setShowCodeModal(true);
  };

  const handleConfirmCode = async () => {
    const token = attendanceCode.trim();
    if (!token || token.length < 6) {
      setCodeError('Vui lòng dán hoặc nhập mã QR Token hợp lệ (từ 6 ký tự).');
      return;
    }

    setSubmitting(true);
    try {
      const deviceFingerprint = await getOrCreateDeviceFingerprint();
      const res = await studentApi.checkInAttendance({
        qrToken: token,
        deviceFingerprint,
      });
      setShowCodeModal(false);
      setAttendanceCode('');
      setCodeError('');
      Alert.alert(
        'Điểm danh thành công',
        res?.message || `Trạng thái: ${res?.status || 'PRESENT'}`
      );
      loadCourses();
    } catch (err: any) {
      setCodeError(err?.message || 'Mã QR không hợp lệ hoặc đã hết hạn.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <View style={styles.container}>
      <AppHeader
        title="Thông tin điểm danh"
        onBack={onBack}
        rightAction={
          onGoToStats ? (
            <TouchableOpacity onPress={onGoToStats} style={styles.statsBtn}>
              <Ionicons name="bar-chart-outline" size={20} color={Colors.primary} />
            </TouchableOpacity>
          ) : null
        }
      />

      <ScrollView contentContainerStyle={styles.scrollContent} showsVerticalScrollIndicator={false}>
        <View style={[styles.qrCard, Shadows.md]}>
          <View style={styles.qrIconWrap}>
            <Ionicons name="qr-code" size={36} color="#FFFFFF" />
          </View>
          <Text style={styles.qrTitle}>Điểm danh lớp học hôm nay</Text>
          <Text style={styles.qrSub}>
            Dán mã QR Token động do giảng viên cung cấp trên lớp để ghi nhận chuyên cần tức thì.
          </Text>

          <View style={styles.qrActionRow}>
            <TouchableOpacity style={styles.scanBtn} onPress={handleScanQR} activeOpacity={0.8}>
              <Ionicons name="qr-code-outline" size={18} color="#FFFFFF" style={{ marginRight: 6 }} />
              <Text style={styles.scanBtnText}>Điểm danh QR</Text>
            </TouchableOpacity>

            <TouchableOpacity
              style={styles.inputCodeBtn}
              onPress={() => setShowCodeModal(true)}
              activeOpacity={0.8}
            >
              <Text style={styles.inputCodeText}>Nhập QR Token</Text>
            </TouchableOpacity>
          </View>
        </View>

        <Text style={styles.sectionTitle}>Tổng quan chuyên cần học kỳ</Text>
        <View style={styles.statsRow}>
          <View style={[styles.statBox, { backgroundColor: Colors.successLight }]}>
            <Text style={[styles.statNum, { color: Colors.success }]}>{totalAttended}</Text>
            <Text style={styles.statLabel}>Có mặt ({overallRate}%)</Text>
          </View>
          <View style={[styles.statBox, { backgroundColor: Colors.warningLight }]}>
            <Text style={[styles.statNum, { color: Colors.warning }]}>{totalExcused}</Text>
            <Text style={styles.statLabel}>Có phép</Text>
          </View>
          <View style={[styles.statBox, { backgroundColor: Colors.dangerLight }]}>
            <Text style={[styles.statNum, { color: Colors.danger }]}>{totalAbsent}</Text>
            <Text style={styles.statLabel}>Vắng</Text>
          </View>
        </View>

        <Text style={styles.sectionTitle}>Chi tiết theo môn học ({courses.length})</Text>
        {courses.map((item) => (
          <View key={item.code} style={[styles.courseCard, Shadows.sm]}>
            <View style={styles.courseHeader}>
              <View style={styles.courseLeft}>
                <Text style={styles.courseCode}>{item.code}</Text>
                <Text style={styles.courseName}>{item.name}</Text>
              </View>
              <Text style={[styles.percentBadge, item.percent >= 80 ? styles.percentHigh : styles.percentMedium]}>
                {item.percent}%
              </Text>
            </View>

            <View style={styles.progressBarBg}>
              <View
                style={[
                  styles.progressBarFill,
                  { width: `${item.percent}%`, backgroundColor: item.percent >= 80 ? Colors.success : Colors.warning },
                ]}
              />
            </View>

            <View style={styles.courseFooter}>
              <Text style={styles.footerText}>Đã điểm danh: {item.total} buổi</Text>
              <Text style={styles.footerText}>• Có mặt: {item.attended}</Text>
              {item.excused > 0 && (
                <Text style={[styles.footerText, { color: Colors.warning }]}>• Phép: {item.excused}</Text>
              )}
              <Text style={[styles.footerText, item.absent > 0 && { color: Colors.danger, fontWeight: '700' }]}>
                • Vắng: {item.absent}
              </Text>
            </View>
          </View>
        ))}
      </ScrollView>

      <AppModal
        visible={showCodeModal}
        title="Nhập QR Token điểm danh"
        onClose={() => {
          setShowCodeModal(false);
          setCodeError('');
        }}
      >
        <Text style={styles.modalSub}>
          Dán chuỗi mã QR Token được giảng viên cấp trong phiên điểm danh hiện tại:
        </Text>
        <AppTextInput
          placeholder="Dán mã QR Token..."
          value={attendanceCode}
          onChangeText={(txt) => {
            setAttendanceCode(txt);
            if (codeError) setCodeError('');
          }}
          autoFocus
          error={codeError}
        />
        <View style={styles.modalActions}>
          <AppButton
            title={submitting ? 'Đang gửi...' : 'Xác nhận'}
            onPress={handleConfirmCode}
            loading={submitting}
            variant="primary"
            size="md"
            style={{ flex: 1 }}
          />
          <AppButton
            title="Đóng"
            onPress={() => {
              setShowCodeModal(false);
              setCodeError('');
            }}
            variant="outline"
            size="md"
            style={{ flex: 1 }}
          />
        </View>
      </AppModal>
    </View>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: Colors.bg },
  statsBtn: {
    width: 36,
    height: 36,
    borderRadius: 18,
    backgroundColor: Colors.primaryLight,
    alignItems: 'center',
    justifyContent: 'center',
  },
  scrollContent: { padding: 16, paddingBottom: 100 },
  qrCard: {
    backgroundColor: Colors.primary,
    borderRadius: 20,
    padding: 20,
    alignItems: 'center',
    marginBottom: 20,
  },
  qrIconWrap: {
    width: 64,
    height: 64,
    borderRadius: 32,
    backgroundColor: 'rgba(255,255,255,0.2)',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 12,
  },
  qrTitle: { fontSize: 18, fontWeight: '800', color: '#FFFFFF', marginBottom: 6, textAlign: 'center' },
  qrSub: { fontSize: 13, color: 'rgba(255,255,255,0.85)', textAlign: 'center', lineHeight: 18, marginBottom: 16 },
  qrActionRow: { flexDirection: 'row', gap: 12, width: '100%' },
  scanBtn: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: 'rgba(255,255,255,0.25)',
    paddingVertical: 12,
    borderRadius: 12,
  },
  scanBtnText: { fontSize: 14, fontWeight: '700', color: '#FFFFFF' },
  inputCodeBtn: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: '#FFFFFF',
    paddingVertical: 12,
    borderRadius: 12,
  },
  inputCodeText: { fontSize: 14, fontWeight: '700', color: Colors.primary },
  sectionTitle: { fontSize: 15, fontWeight: '800', color: Colors.text, marginBottom: 12 },
  statsRow: { flexDirection: 'row', gap: 10, marginBottom: 20 },
  statBox: { flex: 1, paddingVertical: 14, paddingHorizontal: 10, borderRadius: 14, alignItems: 'center' },
  statNum: { fontSize: 20, fontWeight: '800', marginBottom: 2 },
  statLabel: { fontSize: 11, color: Colors.textSecondary, fontWeight: '600' },
  courseCard: {
    backgroundColor: Colors.card,
    borderRadius: 16,
    padding: 16,
    marginBottom: 12,
    borderWidth: 1,
    borderColor: Colors.borderLight,
  },
  courseHeader: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: 10 },
  courseLeft: { flex: 1, paddingRight: 10 },
  courseCode: { fontSize: 11, color: Colors.textMuted, fontWeight: '600', marginBottom: 2 },
  courseName: { fontSize: 14, fontWeight: '700', color: Colors.text },
  percentBadge: { fontSize: 13, fontWeight: '800', paddingHorizontal: 8, paddingVertical: 4, borderRadius: 8 },
  percentHigh: { backgroundColor: Colors.successLight, color: Colors.success },
  percentMedium: { backgroundColor: Colors.warningLight, color: Colors.warning },
  progressBarBg: { height: 6, backgroundColor: Colors.borderLight, borderRadius: 3, overflow: 'hidden', marginBottom: 12 },
  progressBarFill: { height: '100%', borderRadius: 3 },
  courseFooter: { flexDirection: 'row', flexWrap: 'wrap', gap: 4 },
  footerText: { fontSize: 11, color: Colors.textMuted, fontWeight: '500' },
  modalSub: { fontSize: 13, color: Colors.textSecondary, lineHeight: 18, marginBottom: 12 },
  modalActions: { flexDirection: 'row', gap: 10, marginTop: 8 },
});
