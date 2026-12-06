import React, { useState, useEffect, useCallback, useRef } from 'react';
import {
  View,
  Text,
  ScrollView,
  TouchableOpacity,
  StyleSheet,
  Alert,
  Modal,
  ActivityIndicator,
} from 'react-native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { CameraView, useCameraPermissions, BarcodeScanningResult } from 'expo-camera';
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

function extractQrToken(raw: string): string {
  const trimmed = String(raw || '').trim();
  if (!trimmed) return '';

  if (trimmed.startsWith('{') && trimmed.endsWith('}')) {
    try {
      const parsed = JSON.parse(trimmed) as { qrToken?: unknown; token?: unknown };
      if (typeof parsed.qrToken === 'string' && parsed.qrToken.trim()) {
        return parsed.qrToken.trim();
      }
      if (typeof parsed.token === 'string' && parsed.token.trim()) {
        return parsed.token.trim();
      }
    } catch {
      // Fallback to raw trimmed string
    }
  }

  const queryMatch = /[?&](?:qrToken|token)=([^&]+)/i.exec(trimmed);
  if (queryMatch?.[1]) {
    try {
      return decodeURIComponent(queryMatch[1]).trim();
    } catch {
      return queryMatch[1].trim();
    }
  }

  return trimmed;
}

export const AttendanceScreen: React.FC<Props> = ({ onBack, onGoToStats }) => {
  const [courses, setCourses] = useState<AttendanceCourseStat[]>([]);
  const [showScannerModal, setShowScannerModal] = useState(false);
  const [torchOn, setTorchOn] = useState(false);
  const [scanLocked, setScanLocked] = useState(false);
  const [showCodeModal, setShowCodeModal] = useState(false);
  const [attendanceCode, setAttendanceCode] = useState('');
  const [codeError, setCodeError] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const scanLockRef = useRef(false);
  const [permission, requestPermission] = useCameraPermissions();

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

  const submitCheckInToken = async (rawToken: string, source: 'camera' | 'manual') => {
    const token = extractQrToken(rawToken);
    if (!token || token.length < 6) {
      if (source === 'manual') {
        setCodeError('Vui lòng dán hoặc nhập mã QR Token hợp lệ (từ 6 ký tự).');
      } else {
        Alert.alert('Mã QR không hợp lệ', 'Không đọc được QR Token hợp lệ từ mã vừa quét.', [
          {
            text: 'Quét lại',
            onPress: () => {
              scanLockRef.current = false;
              setScanLocked(false);
            },
          },
        ]);
      }
      return;
    }

    setSubmitting(true);
    try {
      const deviceFingerprint = await getOrCreateDeviceFingerprint();
      const res = await studentApi.checkInAttendance({
        qrToken: token,
        deviceFingerprint,
      });
      setShowScannerModal(false);
      setShowCodeModal(false);
      setTorchOn(false);
      setAttendanceCode('');
      setCodeError('');
      scanLockRef.current = false;
      setScanLocked(false);
      Alert.alert(
        'Điểm danh thành công',
        res?.message || `Trạng thái: ${res?.status || 'PRESENT'}`
      );
      loadCourses();
    } catch (err: unknown) {
      const message =
        err instanceof Error && err.message
          ? err.message
          : 'Mã QR không hợp lệ hoặc đã hết hạn.';
      if (source === 'manual') {
        setCodeError(message);
      } else {
        Alert.alert('Điểm danh thất bại', message, [
          {
            text: 'Quét lại',
            onPress: () => {
              scanLockRef.current = false;
              setScanLocked(false);
            },
          },
          {
            text: 'Đóng',
            style: 'cancel',
            onPress: () => {
              setShowScannerModal(false);
              setTorchOn(false);
              scanLockRef.current = false;
              setScanLocked(false);
            },
          },
        ]);
      }
    } finally {
      setSubmitting(false);
    }
  };

  const handleScanQR = async () => {
    if (!permission?.granted) {
      const res = await requestPermission();
      if (!res.granted) {
        Alert.alert(
          'Cần quyền Camera',
          'Vui lòng cấp quyền Camera cho ứng dụng LMS để quét mã QR, hoặc nhập mã QR Token thủ công.',
          [
            { text: 'Nhập thủ công', onPress: () => setShowCodeModal(true) },
            { text: 'Đóng', style: 'cancel' },
          ]
        );
        return;
      }
    }

    scanLockRef.current = false;
    setScanLocked(false);
    setTorchOn(false);
    setShowScannerModal(true);
  };

  const handleBarcodeScanned = (result: BarcodeScanningResult) => {
    if (scanLockRef.current || submitting) {
      return;
    }
    scanLockRef.current = true;
    setScanLocked(true);
    submitCheckInToken(result.data, 'camera');
  };

  const handleConfirmCode = () => {
    submitCheckInToken(attendanceCode, 'manual');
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
            Mở camera quét mã QR động trên màn hình giảng viên hoặc nhập QR Token để điểm danh tức thì.
          </Text>

          <View style={styles.qrActionRow}>
            <TouchableOpacity style={styles.scanBtn} onPress={handleScanQR} activeOpacity={0.8}>
              <Ionicons name="camera-outline" size={18} color="#FFFFFF" style={{ marginRight: 6 }} />
              <Text style={styles.scanBtnText}>Quét mã QR</Text>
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

      <Modal
        visible={showScannerModal}
        animationType="slide"
        onRequestClose={() => {
          setShowScannerModal(false);
          setTorchOn(false);
          scanLockRef.current = false;
          setScanLocked(false);
        }}
      >
        <View style={styles.scannerContainer}>
          <CameraView
            style={StyleSheet.absoluteFill}
            facing="back"
            enableTorch={torchOn}
            barcodeScannerSettings={{ barcodeTypes: ['qr'] }}
            onBarcodeScanned={scanLocked ? undefined : handleBarcodeScanned}
          />

          <View style={styles.scannerOverlay}>
            <View style={styles.scannerTopBar}>
              <TouchableOpacity
                style={styles.scannerIconBtn}
                onPress={() => setTorchOn((prev) => !prev)}
                accessibilityLabel="Bật tắt đèn flash"
              >
                <Ionicons name={torchOn ? 'flashlight' : 'flashlight-outline'} size={22} color="#FFFFFF" />
              </TouchableOpacity>

              <Text style={styles.scannerHeaderTitle}>Quét mã QR điểm danh</Text>

              <TouchableOpacity
                style={styles.scannerIconBtn}
                onPress={() => {
                  setShowScannerModal(false);
                  setTorchOn(false);
                  scanLockRef.current = false;
                  setScanLocked(false);
                }}
                accessibilityLabel="Đóng camera"
              >
                <Ionicons name="close" size={24} color="#FFFFFF" />
              </TouchableOpacity>
            </View>

            <View style={styles.scannerCenter}>
              <View style={styles.scanFrame}>
                <View style={[styles.corner, styles.cornerTL]} />
                <View style={[styles.corner, styles.cornerTR]} />
                <View style={[styles.corner, styles.cornerBL]} />
                <View style={[styles.corner, styles.cornerBR]} />
                {submitting && (
                  <View style={styles.submittingMask}>
                    <ActivityIndicator size="large" color="#FFFFFF" />
                    <Text style={styles.submittingText}>Đang xác thực điểm danh...</Text>
                  </View>
                )}
              </View>
              <Text style={styles.scannerHint}>
                Đưa mã QR trên màn hình giảng viên vào giữa khung hình
              </Text>
            </View>

            <View style={styles.scannerBottomBar}>
              <TouchableOpacity
                style={styles.scannerFallbackBtn}
                onPress={() => {
                  setShowScannerModal(false);
                  setTorchOn(false);
                  scanLockRef.current = false;
                  setScanLocked(false);
                  setShowCodeModal(true);
                }}
              >
                <Ionicons name="keypad-outline" size={18} color="#FFFFFF" style={{ marginRight: 8 }} />
                <Text style={styles.scannerFallbackText}>Nhập QR Token thủ công</Text>
              </TouchableOpacity>
            </View>
          </View>
        </View>
      </Modal>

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
  scannerContainer: { flex: 1, backgroundColor: '#000000' },
  scannerOverlay: {
    flex: 1,
    justifyContent: 'space-between',
    backgroundColor: 'rgba(0,0,0,0.35)',
    paddingTop: 48,
    paddingBottom: 36,
    paddingHorizontal: 20,
  },
  scannerTopBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  scannerHeaderTitle: { fontSize: 16, fontWeight: '700', color: '#FFFFFF' },
  scannerIconBtn: {
    width: 42,
    height: 42,
    borderRadius: 21,
    backgroundColor: 'rgba(0,0,0,0.5)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  scannerCenter: { alignItems: 'center', justifyContent: 'center' },
  scanFrame: {
    width: 240,
    height: 240,
    borderRadius: 16,
    backgroundColor: 'transparent',
    position: 'relative',
    alignItems: 'center',
    justifyContent: 'center',
  },
  corner: {
    position: 'absolute',
    width: 32,
    height: 32,
    borderColor: '#38BDF8',
    borderWidth: 4,
  },
  cornerTL: { top: 0, left: 0, borderRightWidth: 0, borderBottomWidth: 0, borderTopLeftRadius: 12 },
  cornerTR: { top: 0, right: 0, borderLeftWidth: 0, borderBottomWidth: 0, borderTopRightRadius: 12 },
  cornerBL: { bottom: 0, left: 0, borderRightWidth: 0, borderTopWidth: 0, borderBottomLeftRadius: 12 },
  cornerBR: { bottom: 0, right: 0, borderLeftWidth: 0, borderTopWidth: 0, borderBottomRightRadius: 12 },
  submittingMask: {
    position: 'absolute',
    top: 0,
    right: 0,
    bottom: 0,
    left: 0,
    backgroundColor: 'rgba(15,23,42,0.75)',
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
    padding: 16,
  },
  submittingText: { color: '#FFFFFF', fontSize: 13, fontWeight: '600', marginTop: 10, textAlign: 'center' },
  scannerHint: {
    marginTop: 18,
    color: '#FFFFFF',
    fontSize: 13,
    fontWeight: '600',
    textAlign: 'center',
    backgroundColor: 'rgba(0,0,0,0.55)',
    paddingHorizontal: 14,
    paddingVertical: 8,
    borderRadius: 999,
  },
  scannerBottomBar: { alignItems: 'center' },
  scannerFallbackBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(15,23,42,0.8)',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.25)',
    paddingHorizontal: 18,
    paddingVertical: 12,
    borderRadius: 999,
  },
  scannerFallbackText: { color: '#FFFFFF', fontSize: 14, fontWeight: '600' },
});
