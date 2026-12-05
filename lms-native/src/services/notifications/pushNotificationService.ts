import AsyncStorage from '@react-native-async-storage/async-storage';
import * as Device from 'expo-device';
import * as Notifications from 'expo-notifications';
import { AndroidImportance } from 'expo-notifications';
import { Platform } from 'react-native';
import { apiClient } from '../../api/client';
import { ENV } from '../../config/env';
import { API_ENDPOINTS } from '../../constants/apiEndpoints';

const DEVICE_ID_STORAGE_KEY = '@lms_device_id';

Notifications.setNotificationHandler({
  handleNotification: async () => ({
    shouldShowAlert: true,
    shouldShowBanner: true,
    shouldShowList: true,
    shouldPlaySound: true,
    shouldSetBadge: true,
  }),
});

async function getOrCreateDeviceId(): Promise<string> {
  const existing = await AsyncStorage.getItem(DEVICE_ID_STORAGE_KEY);
  if (existing) {
    return existing;
  }

  const generated = `${Platform.OS}-${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 10)}`;
  await AsyncStorage.setItem(DEVICE_ID_STORAGE_KEY, generated);
  return generated;
}

export async function registerDevicePushToken(): Promise<string | null> {
  if (ENV.USE_MOCK_DATA || Platform.OS === 'web' || !Device.isDevice) {
    return null;
  }

  const { status: existingStatus } = await Notifications.getPermissionsAsync();
  let finalStatus = existingStatus;
  if (existingStatus !== 'granted') {
    const { status } = await Notifications.requestPermissionsAsync();
    finalStatus = status;
  }

  if (finalStatus !== 'granted') {
    return null;
  }

  if (Platform.OS === 'android') {
    await Notifications.setNotificationChannelAsync('default', {
      name: 'default',
      importance: AndroidImportance.MAX,
    });
  }

  const tokenData = await Notifications.getExpoPushTokenAsync();
  const deviceId = await getOrCreateDeviceId();

  await apiClient.post(API_ENDPOINTS.DEVICES.REGISTER, {
    deviceId,
    platform: Platform.OS.toUpperCase(),
    pushToken: tokenData.data,
  });

  return tokenData.data;
}

export async function unregisterDevicePushToken(): Promise<void> {
  if (ENV.USE_MOCK_DATA || Platform.OS === 'web') {
    return;
  }

  const deviceId = await AsyncStorage.getItem(DEVICE_ID_STORAGE_KEY);
  if (!deviceId) {
    return;
  }

  await apiClient.delete(API_ENDPOINTS.DEVICES.UNREGISTER(deviceId));
}
