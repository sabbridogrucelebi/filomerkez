import React, { useCallback, useEffect, useState } from 'react';
import { ActivityIndicator, Alert, StyleSheet, Text, TextInput, TouchableOpacity, View } from 'react-native';
import Icon from '@expo/vector-icons/MaterialCommunityIcons';
import api from '../api/axios';
import DatePickerInput from './DatePickerInput';
import { toApiDate, toUiDate, todayUi } from '../utils/date';

const TYPES = [['paid', 'Ücretli'], ['unpaid', 'Ücretsiz'], ['sick', 'Raporlu']];
const EMPTY = { start_date: '', end_date: '', leave_type: 'paid', notes: '' };

// Web karşılığı: resources/views/drivers/partials/leaves-tab.blade.php
export default function LeavesPanel({ driverId, canEdit }) {
    const [items, setItems] = useState(null);
    const [error, setError] = useState('');
    const [form, setForm] = useState(null);
    const [saving, setSaving] = useState(false);

    const load = useCallback(async () => {
        try {
            const res = await api.get('/v1/leaves', { params: { driver_id: driverId } });
            setItems(Array.isArray(res.data) ? res.data : []);
            setError('');
        } catch (e) { setItems([]); setError('İzinler yüklenemedi.'); }
    }, [driverId]);
    useEffect(() => { load(); }, [load]);

    const save = async () => {
        if (!form.start_date || !form.end_date) { Alert.alert('Eksik bilgi', 'Başlangıç ve bitiş tarihini seçin.'); return; }
        setSaving(true);
        try {
            await api.post('/v1/leaves', { ...form, start_date: toApiDate(form.start_date), end_date: toApiDate(form.end_date), driver_id: driverId });
            setForm(null);
            load();
        } catch (e) { Alert.alert('Kaydedilemedi', e.response?.data?.message || 'Lütfen tekrar deneyin.'); } finally { setSaving(false); }
    };
    const remove = (id) => Alert.alert('İzin silinsin mi?', 'Bu izin kaydı listeden kaldırılır.', [
        { text: 'Vazgeç', style: 'cancel' },
        { text: 'Sil', style: 'destructive', onPress: async () => { try { await api.delete(`/v1/leaves/${id}`); load(); } catch (e) { Alert.alert('Hata', 'İzin silinemedi.'); } } },
    ]);

    if (items === null) return <ActivityIndicator color="#60A5FA" style={{ marginTop: 30 }} />;
    return (
        <View style={{ width: '100%' }}>
            {canEdit && !form && (
                <TouchableOpacity style={s.primary} onPress={() => setForm({ ...EMPTY, start_date: todayUi(), end_date: todayUi() })}>
                    <Text style={s.primaryText}>Yeni izin ekle</Text>
                </TouchableOpacity>
            )}
            {form && (
                <View style={s.card}>
                    <DatePickerInput label="Başlangıç" value={form.start_date} onChange={(v) => setForm({ ...form, start_date: v })} />
                    <DatePickerInput label="Bitiş" value={form.end_date} onChange={(v) => setForm({ ...form, end_date: v })} />
                    <View style={s.types}>
                        {TYPES.map(([key, label]) => (
                            <TouchableOpacity key={key} style={[s.type, form.leave_type === key && s.typeOn]} onPress={() => setForm({ ...form, leave_type: key })}>
                                <Text style={[s.typeText, form.leave_type === key && { color: '#fff' }]}>{label}</Text>
                            </TouchableOpacity>
                        ))}
                    </View>
                    <TextInput style={s.input} value={form.notes} onChangeText={(v) => setForm({ ...form, notes: v })} placeholder="Not (isteğe bağlı)" placeholderTextColor="#64748B" multiline maxLength={1000} />
                    <View style={s.types}>
                        <TouchableOpacity style={[s.primary, s.ghost]} onPress={() => setForm(null)}><Text style={s.primaryText}>Vazgeç</Text></TouchableOpacity>
                        <TouchableOpacity style={[s.primary, { flex: 1 }]} onPress={save} disabled={saving}>
                            {saving ? <ActivityIndicator color="#fff" /> : <Text style={s.primaryText}>Kaydet</Text>}
                        </TouchableOpacity>
                    </View>
                </View>
            )}
            {!!error && <Text style={s.empty}>{error}</Text>}
            {!error && items.length === 0 && <Text style={s.empty}>Henüz izin kaydı yok.</Text>}
            {items.map((l) => (
                <View key={l.id} style={[s.card, s.row]}>
                    <View style={{ flex: 1 }}>
                        <Text style={s.title}>{toUiDate(l.start_date)} – {toUiDate(l.end_date)}</Text>
                        <Text style={s.sub}>{(TYPES.find(([k]) => k === l.leave_type) || [])[1] || l.leave_type}{l.notes ? ` · ${l.notes}` : ''}</Text>
                    </View>
                    {canEdit && <TouchableOpacity onPress={() => remove(l.id)} hitSlop={12} accessibilityLabel="İzni sil"><Icon name="trash-can-outline" size={22} color="#F87171" /></TouchableOpacity>}
                </View>
            ))}
        </View>
    );
}

const s = StyleSheet.create({
    card: { padding: 16, marginBottom: 12, borderRadius: 18, backgroundColor: 'rgba(255,255,255,0.06)', borderWidth: 1, borderColor: 'rgba(255,255,255,0.1)' },
    row: { flexDirection: 'row', alignItems: 'center', gap: 12 },
    title: { color: '#F8FAFC', fontSize: 15, fontWeight: '700' },
    sub: { color: '#94A3B8', fontSize: 13, marginTop: 4 },
    empty: { color: '#94A3B8', textAlign: 'center', paddingVertical: 24 },
    types: { flexDirection: 'row', gap: 8, marginTop: 12 },
    type: { flex: 1, minHeight: 44, alignItems: 'center', justifyContent: 'center', borderRadius: 12, backgroundColor: 'rgba(255,255,255,0.07)' },
    typeOn: { backgroundColor: '#0E56A4' },
    typeText: { color: '#94A3B8', fontSize: 13, fontWeight: '700' },
    input: { minHeight: 70, marginTop: 12, padding: 12, borderRadius: 12, color: '#F8FAFC', backgroundColor: 'rgba(255,255,255,0.07)', textAlignVertical: 'top' },
    primary: { minHeight: 48, paddingHorizontal: 18, marginBottom: 12, alignItems: 'center', justifyContent: 'center', borderRadius: 14, backgroundColor: '#0E56A4' },
    ghost: { backgroundColor: 'rgba(255,255,255,0.08)' },
    primaryText: { color: '#fff', fontSize: 15, fontWeight: '700' },
});
