import React, { useCallback, useState } from 'react';
import { Alert, RefreshControl, ScrollView, Text, TouchableOpacity, View } from 'react-native';
import { useFocusEffect } from '@react-navigation/native';
import api from '../api/axios';
import { askVehicleReport } from '../api/downloadVehicleList';
import PlainScreen, { apiError, km, money, ui } from '../components/PlainScreen';

const MONTHS = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
const perKm = (v) => (v ? `${Number(v).toFixed(2).replace('.', ',')} ₺` : '–');

// Aracın son 12 aylık kazancı ve km maliyeti (web'deki Kazanç sekmesi)
export default function VehicleEconomyScreen({ navigation, route }) {
    const { vehicleId, vehicle } = route.params || {};
    const [data, setData] = useState(null);
    const [open, setOpen] = useState(null);
    const [loading, setLoading] = useState(true);

    const load = async () => {
        setLoading(true);
        try { setData((await api.get(`/v1/vehicles/${vehicleId}/economy`)).data.data); }
        catch (e) { Alert.alert('Açılamadı', apiError(e, 'Kazanç bilgisi alınamadı.')); }
        finally { setLoading(false); }
    };
    useFocusEffect(useCallback(() => { load(); }, [vehicleId]));

    const months = (data?.months || []).filter((m) => m.income || m.cost || m.km);
    const line = (label, value, tone) => <View key={label} style={ui.line}><Text style={ui.muted}>{label}</Text><Text style={[ui.value, tone]}>{value}</Text></View>;

    return (
        <PlainScreen title="Kazanç" subtitle={vehicle?.plate} navigation={navigation} onReport={months.length ? () => askVehicleReport(vehicleId, vehicle?.plate, 'economy', 'Kazanç raporu') : null}>
            <ScrollView contentContainerStyle={ui.list} refreshControl={<RefreshControl refreshing={loading} onRefresh={load} tintColor="#FFF" />}>
                {!!data && (
                    <View style={ui.card}>
                        <Text style={[ui.strong, { marginBottom: 8 }]}>Son 12 ay</Text>
                        {line('Sefer geliri', money(data.total.income))}
                        {line('Toplam gider', money(data.total.cost))}
                        {line(data.total.net < 0 ? 'Zarar' : 'Kâr', money(data.total.net), data.total.net < 0 ? ui.bad : ui.good)}
                        {line('Km başına gider', perKm(data.total.per_km))}
                    </View>
                )}
                {!!data && !months.length && <Text style={ui.empty}>Son 12 ayda kayıt yok. Sefer, yakıt ve bakım girildikçe hesap burada oluşur.</Text>}
                {months.map((m) => (
                    <TouchableOpacity key={m.month} style={ui.card} onPress={() => setOpen(open === m.month ? null : m.month)}>
                        <View style={ui.row}>
                            <View style={{ flex: 1 }}>
                                <Text style={ui.strong}>{MONTHS[Number(m.month.slice(5)) - 1]} {m.month.slice(0, 4)}</Text>
                                <Text style={ui.muted}>{m.km ? `${km(m.km)} · km başına ${perKm(m.per_km)}` : 'Km okunamadı'}</Text>
                            </View>
                            <Text style={[ui.value, m.net < 0 ? ui.bad : ui.good]}>{money(m.net)}</Text>
                        </View>
                        {open === m.month && (
                            <View style={{ marginTop: 10 }}>
                                {line('Sefer geliri', money(m.income))}
                                {Object.entries(data.labels).filter(([key]) => m[key]).map(([key, label]) => line(label, `−${money(m[key])}`))}
                            </View>
                        )}
                    </TouchableOpacity>
                ))}
            </ScrollView>
        </PlainScreen>
    );
}
