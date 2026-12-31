import React, { useCallback, useContext, useState } from 'react';
import { ActivityIndicator, Alert, KeyboardAvoidingView, Linking, Modal, Platform, RefreshControl, ScrollView, Text, TextInput, TouchableOpacity, View } from 'react-native';
import { useFocusEffect } from '@react-navigation/native';
import * as DocumentPicker from 'expo-document-picker';
import api from '../api/axios';
import { askVehicleReport } from '../api/downloadVehicleList';
import { AuthContext } from '../context/AuthContext';
import DatePickerInput from '../components/DatePickerInput';
import PlainScreen, { apiError, day, km, money, today, ui } from '../components/PlainScreen';

// Lastik ve hasar kayıtları; route.params.type: tires | accidents. Alanlar web formuyla aynı.
const FORMS = {
    tires: {
        title: 'Lastikler', add: 'Lastik ekle', empty: 'Lastik kaydı yok.',
        fields: [['season', 'Mevsim', 'pick'], ['position', 'Yer', 'pick'], ['quantity', 'Adet', 'number'], ['brand', 'Marka'], ['size', 'Ebat'], ['price', 'Toplam tutar (₺)', 'number'], ['installed_at', 'Takılma tarihi', 'date'], ['installed_km', 'Takıldığı km', 'number'], ['lifetime_km', 'Beklenen ömür (km)', 'number'], ['removed_at', 'Sökülme tarihi', 'date'], ['removed_km', 'Söküldüğü km', 'number'], ['notes', 'Not']],
        blank: (current) => ({ season: 'Yaz', position: 'Hepsi', quantity: '4', installed_at: today(), installed_km: current ? String(current) : '' }),
        name: (r) => `${r.season} · ${r.position} · ${r.quantity} adet`,
        info: (r) => [[r.brand, r.size, r.price && money(r.price)], [day(r.installed_at), r.installed_km && km(r.installed_km), r.removed_at && `söküldü ${day(r.removed_at)}`], [r.notes]],
        state: (r) => (r.removed_at ? ['Söküldü'] : r.remaining_km === null ? ['Takılı', ui.good] : r.remaining_km <= 0 ? [`${km(-r.remaining_km)} geçti`, ui.bad] : [`${km(r.remaining_km)} kaldı`, r.remaining_km < 5000 ? ui.bad : ui.good]),
    },
    accidents: {
        title: 'Hasar ve kaza', add: 'Hasar ekle', empty: 'Hasar kaydı yok.',
        fields: [['happened_at', 'Tarih', 'date'], ['kind', 'Tür', 'pick'], ['status', 'Durum', 'pick'], ['fault', 'Kusur', 'pick'], ['location', 'Yer'], ['cost', 'Masraf (₺)', 'number'], ['insurance_paid', 'Sigortanın ödediği (₺)', 'number'], ['description', 'Ne oldu?']],
        blank: () => ({ happened_at: today(), kind: 'Kaza', status: 'Açık' }),
        name: (r) => `${r.kind} · ${day(r.happened_at)}`,
        info: (r) => [[r.driver?.full_name, r.location, r.fault && `Kusur: ${r.fault}`], [r.description], [r.cost && `Masraf ${money(r.cost)}`, r.insurance_paid && `sigorta ${money(r.insurance_paid)} ödedi`]],
        state: (r) => [r.status, r.status === 'Kapandı' ? ui.good : ui.bad],
    },
};

export default function VehicleRecordsScreen({ navigation, route }) {
    const { vehicleId, vehicle, type } = route.params || {};
    const form = FORMS[type];
    const { hasPermission } = useContext(AuthContext);
    const [data, setData] = useState({ rows: [], options: {} });
    const [edit, setEdit] = useState(null);
    const [file, setFile] = useState(null);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const base = `/v1/vehicles/${vehicleId}/records/${type}`;

    const load = async () => {
        setLoading(true);
        try { setData((await api.get(base)).data.data); }
        catch (e) { Alert.alert('Açılamadı', apiError(e, 'Kayıtlar alınamadı.')); }
        finally { setLoading(false); }
    };
    useFocusEffect(useCallback(() => { load(); }, [vehicleId, type]));

    const start = (row) => {
        setFile(null);
        setEdit(row
            ? Object.fromEntries([['id', row.id], ['driver_id', row.driver_id ?? ''], ...form.fields.map(([key]) => [key, row[key] === null || row[key] === undefined ? '' : String(row[key])])])
            : form.blank(data.current_km));
    };
    const pickFile = async () => {
        const r = await DocumentPicker.getDocumentAsync({ type: ['application/pdf', 'image/*'], copyToCacheDirectory: true });
        if (!r.canceled) setFile(r.assets[0]);
    };
    const save = async () => {
        setSaving(true);
        try {
            const body = new FormData();
            Object.entries(edit).forEach(([key, value]) => key !== 'id' && body.append(key, String(value ?? '').replace(form.fields.find((f) => f[0] === key)?.[2] === 'number' ? ',' : /$^/, '.')));
            if (edit.id) body.append('_method', 'PUT');
            if (file) body.append('file', { uri: file.uri, name: file.name, type: file.mimeType || 'application/octet-stream' });
            await api.post(edit.id ? `${base}/${edit.id}` : base, body, { headers: { 'Content-Type': 'multipart/form-data' } });
            setEdit(null);
            load();
        } catch (e) { Alert.alert('Kaydedilemedi', apiError(e, 'Bilgileri kontrol edip tekrar deneyin.')); }
        finally { setSaving(false); }
    };
    const remove = () => Alert.alert('Silinsin mi?', 'Kayıt geri dönüşüm kutusuna taşınır.', [
        { text: 'Vazgeç', style: 'cancel' },
        { text: 'Sil', style: 'destructive', onPress: async () => {
            try { await api.delete(`${base}/${edit.id}`); setEdit(null); load(); }
            catch (e) { Alert.alert('Silinemedi', apiError(e, 'Tekrar deneyin.')); }
        } },
    ]);

    return (
        <PlainScreen title={form.title} subtitle={vehicle?.plate} navigation={navigation} onAdd={hasPermission('maintenances.create') ? () => start(null) : null} addLabel={form.add} onReport={data.rows.length ? () => askVehicleReport(vehicleId, vehicle?.plate, type, `${form.title} raporu`) : null}>
            <ScrollView contentContainerStyle={ui.list} refreshControl={<RefreshControl refreshing={loading} onRefresh={load} tintColor="#FFF" />}>
                {!loading && !data.rows.length && <Text style={ui.empty}>{form.empty}</Text>}
                {data.rows.map((row) => {
                    const [state, tone] = form.state(row);
                    return (
                        <TouchableOpacity key={row.id} style={ui.card} disabled={!hasPermission('maintenances.edit')} onPress={() => start(row)}>
                            <View style={ui.row}><Text style={[ui.strong, { flex: 1 }]}>{form.name(row)}</Text><Text style={[ui.value, tone]}>{state}</Text></View>
                            {form.info(row).map((parts, i) => { const text = parts.filter(Boolean).join(' · '); return text ? <Text key={i} style={ui.muted}>{text}</Text> : null; })}
                            {!!row.file_url && <TouchableOpacity style={{ paddingTop: 10 }} onPress={() => Linking.openURL(row.file_url)}><Text style={{ color: '#60A5FA', fontSize: 15, fontWeight: '600' }}>Dosyayı aç</Text></TouchableOpacity>}
                        </TouchableOpacity>
                    );
                })}
            </ScrollView>

            <Modal visible={!!edit} transparent animationType="slide" onRequestClose={() => setEdit(null)}>
                <KeyboardAvoidingView style={ui.backdrop} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
                    <View style={ui.sheet}>
                        <Text style={ui.title}>{edit?.id ? 'Kaydı düzenle' : form.add}</Text>
                        <ScrollView keyboardShouldPersistTaps="handled">
                            {!!edit && form.fields.map(([key, label, kind]) => (
                                <View key={key}>
                                    {kind !== 'date' && <Text style={ui.label}>{label}</Text>}
                                    {kind === 'pick' ? (
                                        <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
                                            {(data.options[key] || []).map((option) => <TouchableOpacity key={option} style={[ui.chip, edit[key] === option && ui.chipOn]} onPress={() => setEdit({ ...edit, [key]: option })}><Text style={ui.chipText}>{option}</Text></TouchableOpacity>)}
                                        </View>
                                    ) : kind === 'date' ? (
                                        <View style={{ marginTop: 14 }}><DatePickerInput label={label} value={edit[key] || ''} onChange={(value) => setEdit({ ...edit, [key]: value })} /></View>
                                    ) : (
                                        <TextInput style={ui.input} value={edit[key] || ''} onChangeText={(value) => setEdit({ ...edit, [key]: value })} keyboardType={kind === 'number' ? 'decimal-pad' : 'default'} />
                                    )}
                                </View>
                            ))}
                            {type === 'accidents' && <TouchableOpacity style={[ui.chip, { marginTop: 14 }]} onPress={pickFile}><Text style={ui.chipText}>{file ? file.name : 'Tutanak veya fotoğraf seç'}</Text></TouchableOpacity>}
                            <TouchableOpacity style={ui.button} onPress={save} disabled={saving}>{saving ? <ActivityIndicator color="#FFF" /> : <Text style={ui.buttonText}>Kaydet</Text>}</TouchableOpacity>
                            {!!edit?.id && hasPermission('maintenances.delete') && <TouchableOpacity style={[ui.button, ui.danger]} onPress={remove}><Text style={[ui.buttonText, ui.bad]}>Sil</Text></TouchableOpacity>}
                            <TouchableOpacity style={{ padding: 14, alignItems: 'center' }} onPress={() => setEdit(null)}><Text style={ui.muted}>Vazgeç</Text></TouchableOpacity>
                        </ScrollView>
                    </View>
                </KeyboardAvoidingView>
            </Modal>
        </PlainScreen>
    );
}
