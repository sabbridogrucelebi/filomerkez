import React, { useEffect, useState } from 'react';
import { ActivityIndicator, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import Icon from '@expo/vector-icons/MaterialCommunityIcons';
import api from '../api/axios';

const money = (v) => `${Number(v || 0).toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ₺`;

// Web karşılığı: resources/views/customers/partials/statement-tab.blade.php
export default function StatementPanel({ customerId }) {
    const [month, setMonth] = useState(() => { const d = new Date(); return new Date(d.getFullYear(), d.getMonth(), 1); });
    const [data, setData] = useState(null);
    const [error, setError] = useState('');

    useEffect(() => {
        let live = true;
        setData(null); setError('');
        const period = `${month.getFullYear()}-${String(month.getMonth() + 1).padStart(2, '0')}`;
        api.get(`/v1/customers/${customerId}/statement`, { params: { period } })
            .then((r) => live && setData(r.data))
            .catch(() => live && setError('Ekstre yüklenemedi.'));
        return () => { live = false; };
    }, [customerId, month]);

    const move = (n) => setMonth(new Date(month.getFullYear(), month.getMonth() + n, 1));
    return (
        <View>
            <View style={[s.card, s.row]}>
                <TouchableOpacity onPress={() => move(-1)} hitSlop={12} accessibilityLabel="Önceki ay"><Icon name="chevron-left" size={28} color="#F8FAFC" /></TouchableOpacity>
                <Text style={s.title}>{month.toLocaleDateString('tr-TR', { month: 'long', year: 'numeric' })}</Text>
                <TouchableOpacity onPress={() => move(1)} hitSlop={12} accessibilityLabel="Sonraki ay"><Icon name="chevron-right" size={28} color="#F8FAFC" /></TouchableOpacity>
            </View>
            {!data && !error && <ActivityIndicator color="#38BDF8" style={{ marginTop: 24 }} />}
            {!!error && <Text style={s.empty}>{error}</Text>}
            {data && (
                <>
                    <View style={s.card}><Text style={s.sub}>Toplam tutar</Text><Text style={s.total}>{money(data.total_cost)}</Text></View>
                    {data.details.length === 0 && <Text style={s.empty}>Bu ay sefer kaydı yok.</Text>}
                    {data.details.map((t) => (
                        <View key={t.id} style={[s.card, s.row]}>
                            <View style={{ flex: 1 }}>
                                <Text style={s.title}>{t.route_name}</Text>
                                <Text style={s.sub}>{t.date} · {t.vehicle_plate}</Text>
                                <Text style={s.sub}>Sabah: {t.morning_driver} · Akşam: {t.evening_driver}</Text>
                            </View>
                            <Text style={s.title}>{money(t.cost)}</Text>
                        </View>
                    ))}
                </>
            )}
        </View>
    );
}

const s = StyleSheet.create({
    card: { padding: 16, marginBottom: 12, borderRadius: 18, backgroundColor: 'rgba(255,255,255,0.06)', borderWidth: 1, borderColor: 'rgba(255,255,255,0.1)' },
    row: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 12 },
    title: { color: '#F8FAFC', fontSize: 15, fontWeight: '700' },
    total: { color: '#F8FAFC', fontSize: 26, fontWeight: '700', marginTop: 4 },
    sub: { color: '#94A3B8', fontSize: 13, marginTop: 4 },
    empty: { color: '#94A3B8', textAlign: 'center', paddingVertical: 24 },
});
