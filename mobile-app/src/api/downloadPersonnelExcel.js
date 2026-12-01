import { Platform } from 'react-native';
import { Directory } from 'expo-file-system';
import api from './axios';

const mimeType = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

export async function downloadPersonnelExcel() {
    const { data } = await api.get('/v1/personnel/export/excel', { responseType: 'arraybuffer' });
    const stamp = new Date().toISOString().replace(/[:.]/g, '-');
    const filename = `Personel_Listesi_${stamp}.xlsx`;

    if (Platform.OS === 'web') {
        const url = URL.createObjectURL(new Blob([data], { type: mimeType }));
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
        return;
    }

    const directory = await Directory.pickDirectoryAsync();
    const file = directory.createFile(filename, mimeType);
    file.write(new Uint8Array(data));
    return file.name;
}
