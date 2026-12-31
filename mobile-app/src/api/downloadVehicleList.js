import { Alert, Platform } from 'react-native';
import * as FileSystem from 'expo-file-system/legacy';
import * as Sharing from 'expo-sharing';
import * as SecureStore from 'expo-secure-store';
import AsyncStorage from '@react-native-async-storage/async-storage';
import api from './axios';

// Raporu indirir ve paylaşma penceresini açar. format: excel | pdf
async function downloadReport(path, name, format) {
    try {
        const token = Platform.OS === 'web' ? await AsyncStorage.getItem('userToken') : await SecureStore.getItemAsync('userToken');
        const uri = `${FileSystem.documentDirectory}${name}_${Date.now()}.${format === 'excel' ? 'xlsx' : 'pdf'}`;
        const file = await FileSystem.downloadAsync(`${api.defaults.baseURL}${path}`, uri, { headers: { Authorization: `Bearer ${token}` } });
        if (file.status !== 200) throw new Error(file.status === 403 ? 'Bu raporu indirme yetkiniz yok.' : '');
        if (await Sharing.isAvailableAsync()) await Sharing.shareAsync(file.uri, { UTI: format === 'pdf' ? 'com.adobe.pdf' : 'org.openxmlformats.spreadsheetml.sheet' });
        else Alert.alert('İndirildi', file.uri);
    } catch (e) {
        Alert.alert('İndirilemedi', /yetkiniz/.test(e.message) ? e.message : 'Dosya hazırlanamadı. Bağlantınızı kontrol edip tekrar deneyin.');
    }
}

export const downloadVehicleList = (format) => downloadReport(`/v1/vehicles/export-${format}`, 'Araclar', format);
// Web'deki kurumsal yakıt raporunun aynısı, bütün aylar
export const downloadVehicleFuels = (id, plate, format) => downloadReport(`/v1/vehicles/${id}/fuels/${format}?fuel_month=all`, `${(plate || 'Arac').replace(/\s+/g, '_')}_Yakit_Raporu`, format);
// Web'deki kurumsal bakım raporunun aynısı
export const downloadVehicleCare = (id, plate, format) => downloadReport(`/v1/vehicles/${id}/maintenances/${format}`, `${(plate || 'Arac').replace(/\s+/g, '_')}_Bakim_Raporu`, format);
// Araç sekmelerinin kurumsal raporları; section web'deki sekme adıdır (tires, accidents, penalties, economy, reports). Biçimi sorar, indirir.
export const askVehicleReport = (id, plate, section, title, query = '') => Alert.alert(title, 'Hangi biçimde indirilsin?', [
    { text: 'Vazgeç', style: 'cancel' },
    ...['pdf', 'excel'].map((format) => ({ text: format === 'pdf' ? 'PDF' : 'Excel', onPress: () => downloadReport(`/v1/vehicles/${id}/${section}/${format}${query}`, `${(plate || 'Arac').replace(/\s+/g, '_')}_${section}`, format) })),
]);
