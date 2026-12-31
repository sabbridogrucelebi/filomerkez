import React from 'react';
import { View, Text, StyleSheet, TouchableOpacity } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import Icon from '@expo/vector-icons/MaterialCommunityIcons';

// Başlık + geri düğmesi olan sade koyu ekran. onAdd verilirse sağda artı, onReport verilirse rapor indirme düğmesi çıkar.
export default function PlainScreen({ title, subtitle, navigation, onAdd, addLabel, onReport, children }) {
    return (
        <SafeAreaView style={ui.screen} edges={['top']}>
            <View style={ui.header}>
                <TouchableOpacity style={ui.round} onPress={() => navigation.goBack()} accessibilityLabel="Geri"><Icon name="chevron-left" size={26} color="#F8FAFC" /></TouchableOpacity>
                <View style={{ flex: 1 }}>
                    <Text style={ui.title} numberOfLines={1}>{title}</Text>
                    {!!subtitle && <Text style={ui.muted} numberOfLines={1}>{subtitle}</Text>}
                </View>
                {!!onReport && <TouchableOpacity style={ui.round} onPress={onReport} accessibilityLabel="Rapor indir"><Icon name="download-outline" size={22} color="#F8FAFC" /></TouchableOpacity>}
                {!!onAdd && <TouchableOpacity style={[ui.round, { backgroundColor: '#2272C8' }]} onPress={onAdd} accessibilityLabel={addLabel || 'Ekle'}><Icon name="plus" size={24} color="#FFF" /></TouchableOpacity>}
            </View>
            {children}
        </SafeAreaView>
    );
}

export const money = (v) => `${Math.round(Number(v) || 0).toLocaleString('tr-TR')} ₺`;
export const km = (v) => `${Number(v || 0).toLocaleString('tr-TR')} km`;
export const day = (v) => (v ? String(v).slice(0, 10).split('-').reverse().join('.') : '');
export const today = () => {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};
export const apiError = (e, fallback) => {
    const data = e?.response?.data;
    return (data?.errors && Object.values(data.errors)[0]?.[0]) || data?.message || fallback;
};

export const ui = StyleSheet.create({
    screen: { flex: 1, backgroundColor: '#000000' },
    header: { flexDirection: 'row', alignItems: 'center', gap: 12, paddingHorizontal: 16, paddingVertical: 12 },
    round: { width: 44, height: 44, borderRadius: 22, alignItems: 'center', justifyContent: 'center', backgroundColor: 'rgba(118,118,128,0.24)' },
    title: { color: '#F8FAFC', fontSize: 20, fontWeight: '700' },
    list: { padding: 16, paddingBottom: 120, gap: 12 },
    card: { padding: 16, borderRadius: 22, backgroundColor: '#1C1C1E', borderWidth: StyleSheet.hairlineWidth, borderColor: 'rgba(255,255,255,0.12)' },
    row: { flexDirection: 'row', alignItems: 'center', gap: 12 },
    line: { flexDirection: 'row', justifyContent: 'space-between', gap: 12, paddingVertical: 9, borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: 'rgba(255,255,255,0.12)' },
    strong: { color: '#F8FAFC', fontSize: 16, fontWeight: '600' },
    value: { flexShrink: 1, color: '#F8FAFC', fontSize: 15, fontWeight: '600', textAlign: 'right' },
    muted: { color: '#98989F', fontSize: 14, marginTop: 2 },
    empty: { color: '#98989F', fontSize: 15, textAlign: 'center', paddingVertical: 50, paddingHorizontal: 24 },
    good: { color: '#4ADE80' },
    bad: { color: '#FCA5A5' },
    chip: { minHeight: 40, justifyContent: 'center', paddingHorizontal: 14, borderRadius: 20, backgroundColor: 'rgba(118,118,128,0.24)' },
    chipOn: { backgroundColor: '#2272C8' },
    chipText: { color: '#F8FAFC', fontSize: 14, fontWeight: '600' },
    button: { minHeight: 50, alignItems: 'center', justifyContent: 'center', borderRadius: 16, backgroundColor: '#2272C8', marginTop: 14 },
    danger: { backgroundColor: 'rgba(239,68,68,0.18)' },
    buttonText: { color: '#FFF', fontSize: 16, fontWeight: '600' },
    backdrop: { flex: 1, justifyContent: 'flex-end', backgroundColor: 'rgba(0,0,0,0.6)' },
    sheet: { maxHeight: '90%', padding: 20, paddingBottom: 34, borderTopLeftRadius: 28, borderTopRightRadius: 28, backgroundColor: '#1C1C1E' },
    label: { color: '#98989F', fontSize: 14, fontWeight: '600', marginTop: 14, marginBottom: 7 },
    input: { minHeight: 48, paddingHorizontal: 14, borderRadius: 14, backgroundColor: 'rgba(118,118,128,0.24)', color: '#F8FAFC', fontSize: 16 },
});
