import React, { useCallback, useState } from 'react';
import { ActivityIndicator, Alert, FlatList, Image, Linking, Modal, RefreshControl, ScrollView, Text, TextInput, TouchableOpacity, View } from 'react-native';
import { useFocusEffect } from '@react-navigation/native';
import api from '../api/axios';
import PlainScreen, { apiError, ui } from '../components/PlainScreen';

// Geri dönüşüm kutusu: silinen kayıtlar, dokununca ne olduğu, geri getirme
export default function TrashScreen({ navigation, route }) {
    const [items, setItems] = useState([]);
    const [types, setTypes] = useState([]);
    const [type, setType] = useState(route.params?.type || null);
    const [search, setSearch] = useState('');
    const [page, setPage] = useState(1);
    const [more, setMore] = useState(false);
    const [loading, setLoading] = useState(true);
    const [open, setOpen] = useState(null);
    const [busy, setBusy] = useState(false);

    const load = async (next = 1, text = search) => {
        setLoading(true);
        try {
            const { data } = (await api.get('/v1/trash', { params: { page: next, type: type || undefined, search: text || undefined } })).data;
            setItems((old) => (next === 1 ? data.items : [...old, ...data.items]));
            setTypes(data.types);
            setMore(data.has_more);
            setPage(next);
        } catch (e) {
            Alert.alert('Açılamadı', apiError(e, 'Silinenler yüklenemedi. Bağlantınızı kontrol edin.'));
        } finally { setLoading(false); }
    };
    useFocusEffect(useCallback(() => { load(1); }, [type]));

    const show = async (item) => {
        setOpen(item);
        try {
            const { data } = (await api.get(`/v1/trash/${item.id}`)).data;
            setOpen((now) => (now?.id === item.id ? data : now));
        } catch (e) { setOpen(null); Alert.alert('Açılamadı', apiError(e, 'Kayıt bilgisi alınamadı.')); }
    };
    const restore = async () => {
        setBusy(true);
        try {
            const r = await api.post(`/v1/trash/${open.id}/restore`);
            setOpen(null);
            Alert.alert('Geri getirildi', r.data.message);
            load(1);
        } catch (e) { Alert.alert('Geri getirilemedi', apiError(e, 'Tekrar deneyin.')); }
        finally { setBusy(false); }
    };

    return (
        <PlainScreen title="Geri Dönüşüm Kutusu" subtitle="Silinen kayıtlar" navigation={navigation}>
            <View style={{ paddingHorizontal: 16 }}>
                <TextInput style={ui.input} value={search} onChangeText={setSearch} onSubmitEditing={() => load(1)} returnKeyType="search" placeholder="Plaka, ad veya tarih" placeholderTextColor="#8FA5C6" />
            </View>
            <View>
                <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8, padding: 16, paddingBottom: 0 }}>
                    {[{ key: null, label: 'Tümü' }, ...types].map((t) => (
                        <TouchableOpacity key={t.key || 'all'} style={[ui.chip, type === t.key && ui.chipOn]} onPress={() => setType(t.key)}><Text style={ui.chipText}>{t.label}{t.count ? ` ${t.count}` : ''}</Text></TouchableOpacity>
                    ))}
                </ScrollView>
            </View>
            <FlatList
                data={items}
                keyExtractor={(i) => String(i.id)}
                contentContainerStyle={ui.list}
                refreshControl={<RefreshControl refreshing={loading && page === 1} onRefresh={() => load(1)} tintColor="#FFF" />}
                onEndReached={() => more && !loading && load(page + 1)}
                ListEmptyComponent={loading ? null : <Text style={ui.empty}>Kutu boş. Sildiğiniz kayıtlar burada birikir.</Text>}
                renderItem={({ item }) => (
                    <TouchableOpacity style={[ui.card, ui.row]} onPress={() => show(item)}>
                        <Image source={{ uri: item.icon }} style={{ width: 36, height: 36 }} />
                        <View style={{ flex: 1 }}>
                            <Text style={ui.strong}>{item.title}</Text>
                            <Text style={ui.muted}>{[item.label, item.deleted_at, item.deleted_by].filter(Boolean).join(' · ')}</Text>
                        </View>
                    </TouchableOpacity>
                )}
            />
            <Modal visible={!!open} transparent animationType="slide" onRequestClose={() => setOpen(null)}>
                <View style={ui.backdrop}>
                    <View style={ui.sheet}>
                        <Text style={ui.title}>{open?.title}</Text>
                        <Text style={ui.muted}>{[open?.label, open?.deleted_at && `${open.deleted_at} tarihinde silindi`, open?.deleted_by].filter(Boolean).join(' · ')}</Text>
                        <ScrollView style={{ marginTop: 12 }}>
                            {!open?.lines && <ActivityIndicator color="#FFF" style={{ margin: 20 }} />}
                            {(open?.files || []).map((f) => (!f.exists
                                ? <Text key={f.url} style={ui.muted}>Bu kaydın dosyası sunucuda bulunamadı.</Text>
                                : f.is_image
                                    ? <Image key={f.url} source={{ uri: f.url }} style={{ height: 200, borderRadius: 16, marginBottom: 10 }} resizeMode="contain" />
                                    : <TouchableOpacity key={f.url} style={[ui.chip, { marginBottom: 10 }]} onPress={() => Linking.openURL(f.url)}><Text style={ui.chipText}>Dosyayı aç</Text></TouchableOpacity>))}
                            {Object.entries(open?.lines || {}).map(([label, value]) => <View key={label} style={ui.line}><Text style={ui.muted}>{label}</Text><Text style={ui.value}>{value}</Text></View>)}
                            {!!open?.with?.length && <Text style={[ui.muted, { marginTop: 10 }]}>Bağlı kayıtları: {open.with.join(', ')}</Text>}
                            {!!open?.note && <Text style={[ui.muted, { marginTop: 10 }]}>{open.note}</Text>}
                        </ScrollView>
                        <TouchableOpacity style={ui.button} onPress={restore} disabled={busy}>{busy ? <ActivityIndicator color="#FFF" /> : <Text style={ui.buttonText}>Geri getir</Text>}</TouchableOpacity>
                        <TouchableOpacity style={{ padding: 14, alignItems: 'center' }} onPress={() => setOpen(null)}><Text style={ui.muted}>Kapat</Text></TouchableOpacity>
                    </View>
                </View>
            </Modal>
        </PlainScreen>
    );
}
