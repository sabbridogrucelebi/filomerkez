import { Alert, Platform } from 'react-native';
import * as FileSystem from 'expo-file-system/legacy';
import * as Sharing from 'expo-sharing';
import * as SecureStore from 'expo-secure-store';
import AsyncStorage from '@react-native-async-storage/async-storage';
import api from './axios';

// Araç listesini indirir ve paylaşma penceresini açar. format: excel | pdf
export async function downloadVehicleList(format) {
    try {
        const token = Platform.OS === 'web' ? await AsyncStorage.getItem('userToken') : await SecureStore.getItemAsync('userToken');
        const uri = `${FileSystem.documentDirectory}Araclar_${Date.now()}.${format === 'excel' ? 'xlsx' : 'pdf'}`;
        const file = await FileSystem.downloadAsync(`${api.defaults.baseURL}/v1/vehicles/export-${format}`, uri, { headers: { Authorization: `Bearer ${token}` } });
        if (file.status !== 200) throw new Error(String(file.status));
        if (await Sharing.isAvailableAsync()) await Sharing.shareAsync(file.uri, { UTI: format === 'pdf' ? 'com.adobe.pdf' : 'org.openxmlformats.spreadsheetml.sheet' });
        else Alert.alert('İndirildi', file.uri);
    } catch (e) {
        Alert.alert('İndirilemedi', 'Araç listesi hazırlanamadı. Bağlantınızı kontrol edip tekrar deneyin.');
    }
}
