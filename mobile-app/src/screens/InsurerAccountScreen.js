import React, { useEffect, useState } from 'react';
import { Alert, Button, Pressable, ScrollView, StyleSheet, Switch, Text, TextInput, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import api from '../api/axios';

export default function InsurerAccountScreen({ navigation, route }) {
    const account = route.params?.account;
    const [name, setName] = useState(account?.name ?? '');
    const [username, setUsername] = useState(account?.username ?? '');
    const [password, setPassword] = useState('');
    const [active, setActive] = useState(account?.is_active ?? true);
    const [all, setAll] = useState(account?.all_vehicles ?? false);
    const [selected, setSelected] = useState(account?.vehicle_ids ?? []);
    const [vehicles, setVehicles] = useState([]);
    const [search, setSearch] = useState('');
    const [ready, setReady] = useState(false);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState('');

    useEffect(() => {
        let mounted = true;
        api.get('/v1/insurer-accounts/options').then(({ data }) => {
            if (mounted) {
                setVehicles(data.data);
                setReady(true);
            }
        }).catch(() => {
            if (mounted) setError('Araç listesi alınamadı.');
        });
        return () => { mounted = false; };
    }, []);

    async function save() {
        const vehicleIds = selected.filter(id => vehicles.some(vehicle => vehicle.id === id));
        if (!name.trim() || !/^[A-Za-z0-9@._-]{1,100}$/.test(username.trim())
            || ((!account || password) && (password.length < 8 || password.length > 72))
            || (!all && !vehicleIds.length)) {
            setError('Adı ve kullanıcı adını kontrol edin. Şifre 8–72 karakter olmalı. Araç kapsamını seçin.');
            return;
        }
        setSaving(true);
        setError('');
        const payload = { name: name.trim(), username: username.trim(), is_active: active,
            vehicle_scope: all ? 'all' : 'selected', vehicle_ids: all ? [] : vehicleIds };
        if (password) payload.password = password;
        try {
            if (account) await api.put('/v1/insurer-accounts/' + account.id, payload);
            else await api.post('/v1/insurer-accounts', payload);
            navigation.goBack();
        } catch (requestError) {
            const data = requestError.response?.data;
            setError(Object.values(data?.errors ?? {}).flat().join('\n') || data?.message || 'Hesap kaydedilemedi.');
        } finally {
            setSaving(false);
        }
    }

    function remove() {
        Alert.alert('Sigortacı hesabını sil', account.name, [
            { text: 'Vazgeç', style: 'cancel' },
            { text: 'Sil', style: 'destructive', onPress: async () => {
                try {
                    await api.delete('/v1/insurer-accounts/' + account.id);
                    navigation.goBack();
                } catch {
                    setError('Hesap silinemedi.');
                }
            } },
        ]);
    }

    const compact = value => value.replace(/\s/g, '').toLocaleLowerCase('tr');
    return (
        <SafeAreaView style={styles.screen}>
            <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
                <Button title="Geri" onPress={() => navigation.goBack()} />
                <Text style={styles.title}>{account ? 'Sigortacı hesabını düzenle' : 'Sigortacı hesabı oluştur'}</Text>
                <Text style={styles.text}>Ad soyad</Text>
                <TextInput style={styles.input} value={name} onChangeText={setName} maxLength={255} />
                <Text style={styles.text}>Kullanıcı adı</Text>
                <TextInput style={styles.input} value={username} onChangeText={setUsername} autoCapitalize="none" autoCorrect={false} maxLength={100} />
                <Text style={styles.text}>{account ? 'Yeni şifre (isteğe bağlı)' : 'Şifre'}</Text>
                <TextInput style={styles.input} value={password} onChangeText={setPassword} secureTextEntry maxLength={72} />
                <View style={styles.row}><Text style={styles.text}>Hesap aktif</Text><Switch value={active} onValueChange={setActive} /></View>
                <View style={styles.row}><Text style={styles.text}>Tüm araçlar (aktif ve pasif)</Text><Switch value={all} onValueChange={setAll} /></View>
                {!all && <>
                    <Text style={styles.text}>Görüntüleyebileceği plakalar</Text>
                    <TextInput accessibilityLabel="Plaka ara" placeholder="Plaka ara" placeholderTextColor="#94a3b8" style={styles.input} value={search} onChangeText={setSearch} />
                    {vehicles.filter(vehicle => compact(vehicle.plate).includes(compact(search))).map(vehicle => (
                        <Pressable key={vehicle.id} style={styles.row} accessibilityRole="checkbox"
                            accessibilityState={{ checked: selected.includes(vehicle.id) }}
                            onPress={() => setSelected(ids => ids.includes(vehicle.id) ? ids.filter(id => id !== vehicle.id) : [...ids, vehicle.id])}>
                            <Text style={styles.text}>{vehicle.plate} · {vehicle.is_active ? 'Aktif' : 'Pasif'}</Text>
                            <Text style={styles.text}>{selected.includes(vehicle.id) ? '✓' : '○'}</Text>
                        </Pressable>
                    ))}
                </>}
                {!!error && <Text accessibilityRole="alert" style={{ color: '#fda4af' }}>{error}</Text>}
                <Button title={saving ? 'Kaydediliyor…' : 'Kaydet'} onPress={save} disabled={!ready || saving} />
                {account && <Button title="Hesabı sil" color="#be123c" disabled={saving} onPress={remove} />}
            </ScrollView>
        </SafeAreaView>
    );
}

const styles = StyleSheet.create({
    screen: { flex: 1, backgroundColor: '#0f172a' },
    content: { padding: 20, gap: 12 },
    title: { color: '#fff', fontSize: 24, fontWeight: '700' },
    text: { color: '#e2e8f0', fontSize: 16 },
    input: { color: '#fff', borderWidth: 1, borderColor: '#475569', borderRadius: 12, padding: 12 },
    row: { minHeight: 44, flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 8 },
});
