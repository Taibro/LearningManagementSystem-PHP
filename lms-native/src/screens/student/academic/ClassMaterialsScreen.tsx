import React, { useState, useEffect, useCallback } from 'react';
import {
  View,
  Text,
  ScrollView,
  TouchableOpacity,
  StyleSheet,
  Linking,
  RefreshControl,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { AppHeader } from '../../../components/common/AppHeader';
import { EmptyState } from '../../../components/ui/EmptyState';
import { Colors } from '../../../constants/colors';
import { Shadows } from '../../../constants/theme';
import { studentApi } from '../../../api/studentApi';
import { EnrolledClassItem, ClassMaterialItem } from '../../../types/student.types';

interface Props {
  onBack: () => void;
}

export const ClassMaterialsScreen: React.FC<Props> = ({ onBack }) => {
  const [classes, setClasses] = useState<EnrolledClassItem[]>([]);
  const [selectedClassId, setSelectedClassId] = useState<string>('');
  const [materials, setMaterials] = useState<ClassMaterialItem[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  useEffect(() => {
    studentApi
      .getEnrolledCourses()
      .then((items) => {
        setClasses(items);
        if (items.length > 0) {
          setSelectedClassId(items[0].classId);
        } else {
          setLoading(false);
        }
      })
      .catch(() => setLoading(false));
  }, []);

  const loadMaterials = useCallback(async () => {
    if (!selectedClassId) return;
    setLoading(true);
    try {
      const items = await studentApi.getClassMaterials(selectedClassId);
      setMaterials(items);
    } catch {
      setMaterials([]);
    } finally {
      setLoading(false);
    }
  }, [selectedClassId]);

  useEffect(() => {
    if (selectedClassId) {
      loadMaterials();
    }
  }, [selectedClassId, loadMaterials]);

  const onRefresh = async () => {
    setRefreshing(true);
    await loadMaterials();
    setRefreshing(false);
  };

  const formatSize = (bytes: number) => {
    if (!bytes) return '0 B';
    const kb = bytes / 1024;
    if (kb < 1024) return `${kb.toFixed(1)} KB`;
    return `${(kb / 1024).toFixed(2)} MB`;
  };

  return (
    <View style={styles.container}>
      <AppHeader title="Học liệu & Bài giảng" onBack={onBack} />

      <ScrollView
        contentContainerStyle={styles.scrollContent}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={onRefresh} colors={[Colors.primary]} />
        }
      >
        {classes.length > 0 && (
          <ScrollView horizontal showsHorizontalScrollIndicator={false} style={styles.pillRow}>
            {classes.map((cls) => (
              <TouchableOpacity
                key={cls.classId}
                style={[styles.pill, selectedClassId === cls.classId && styles.pillActive]}
                onPress={() => setSelectedClassId(cls.classId)}
              >
                <Text style={[styles.pillText, selectedClassId === cls.classId && styles.pillTextActive]}>
                  {cls.classCode}
                </Text>
              </TouchableOpacity>
            ))}
          </ScrollView>
        )}

        {!loading && materials.length === 0 ? (
          <EmptyState
            icon="folder-open-outline"
            title="Chưa có học liệu"
            description="Giảng viên chưa tải tài liệu bài giảng nào lên cho lớp này."
          />
        ) : (
          materials.map((mat) => (
            <View key={mat.id} style={[styles.card, Shadows.sm]}>
              <View style={styles.rowTop}>
                <View style={styles.iconBox}>
                  <Ionicons name="document-text-outline" size={22} color={Colors.primary} />
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={styles.title}>{mat.title}</Text>
                  <Text style={styles.meta}>
                    {formatSize(mat.fileSize)} •{' '}
                    {mat.createdAt ? new Date(mat.createdAt).toLocaleDateString('vi-VN') : ''}
                  </Text>
                </View>
              </View>
              {Boolean(mat.description) && <Text style={styles.desc}>{mat.description}</Text>}
              {mat.downloadUrl && (
                <TouchableOpacity
                  style={styles.downloadBtn}
                  onPress={() => Linking.openURL(mat.downloadUrl!)}
                >
                  <Ionicons name="download-outline" size={16} color="#FFFFFF" />
                  <Text style={styles.downloadText}>Xem / Tải học liệu</Text>
                </TouchableOpacity>
              )}
            </View>
          ))
        )}
      </ScrollView>
    </View>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: Colors.bg },
  scrollContent: { padding: 16, paddingBottom: 40 },
  pillRow: { marginBottom: 14 },
  pill: {
    paddingHorizontal: 14,
    paddingVertical: 8,
    borderRadius: 16,
    backgroundColor: Colors.card,
    borderWidth: 1,
    borderColor: Colors.borderLight,
    marginRight: 8,
  },
  pillActive: { backgroundColor: Colors.primary, borderColor: Colors.primary },
  pillText: { fontSize: 12, fontWeight: '700', color: Colors.textSecondary },
  pillTextActive: { color: '#FFFFFF' },
  card: {
    backgroundColor: Colors.card,
    borderRadius: 16,
    padding: 14,
    marginBottom: 12,
    borderWidth: 1,
    borderColor: Colors.borderLight,
  },
  rowTop: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  iconBox: {
    width: 44,
    height: 44,
    borderRadius: 12,
    backgroundColor: Colors.primaryLight,
    alignItems: 'center',
    justifyContent: 'center',
  },
  title: { fontSize: 14, fontWeight: '700', color: Colors.text },
  meta: { fontSize: 12, color: Colors.textMuted, marginTop: 2 },
  desc: { fontSize: 12, color: Colors.textSecondary, marginTop: 8, lineHeight: 17 },
  downloadBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    backgroundColor: Colors.primary,
    borderRadius: 10,
    paddingVertical: 9,
    marginTop: 12,
  },
  downloadText: { color: '#FFFFFF', fontSize: 12, fontWeight: '700' },
});
