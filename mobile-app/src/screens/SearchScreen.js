import React, { useEffect, useRef, useState } from 'react';
import { ActivityIndicator, Image, SectionList, Text, TextInput, TouchableOpacity, View } from 'react-native';
import api from '../api/axios';
import { emojiByName } from '../emoji';
import PlainScreen, { ui } from '../components/PlainScreen';

// Bütün bölümlerde arama. Sonuçlar web ile aynı servisten gelir; satırdaki "screen" açılacak ekrandır.
export default function SearchScreen({ navigation }) {
    const [text, setText] = useState('');
    const [groups, setGroups] = useState([]);
    const [busy, setBusy] = useState(false);
    const [failed, setFailed] = useState(false);
    const last = useRef(0);

    useEffect(() => {
        const q = text.trim();
        const turn = ++last.current;
        setFailed(false);
        if (q.length < 2) { setGroups([]); setBusy(false); return undefined; }
        setBusy(true);
        const timer = setTimeout(async () => {
            try {
                const { data } = (await api.get('/v1/search', { params: { q } })).data;
                if (turn === last.current) setGroups(data);
            } catch (e) {
                if (turn === last.current) { setGroups([]); setFailed(true); }
            } finally {
                if (turn === last.current) setBusy(false);
            }
        }, 250);
        return () => clearTimeout(timer);
    }, [text]);

    const open = ({ tab, name, params }) => navigation.navigate(tab, { screen: name, params, initial: false });
    const q = text.trim();

    return (
        <PlainScreen title="Ara" subtitle="Araç, personel, müşteri, belge, yakıt, bakım, ceza" navigation={navigation}>
            <View style={{ paddingHorizontal: 16 }}>
                <TextInput style={ui.input} value={text} onChangeText={setText} autoFocus autoCorrect={false} maxLength={100} returnKeyType="search" placeholder="Plaka, şoför, müşteri, belge, tarih…" placeholderTextColor="#98989F" />
            </View>
            <SectionList
                sections={groups.map((g) => ({ title: g.title, data: g.items }))}
                keyExtractor={(item, i) => `${item.url}-${i}`}
                keyboardShouldPersistTaps="handled"
                stickySectionHeadersEnabled={false}
                contentContainerStyle={{ padding: 16, paddingBottom: 120 }}
                renderSectionHeader={({ section }) => <Text style={[ui.muted, { marginTop: 14, marginBottom: 4, fontWeight: '600' }]}>{section.title}</Text>}
                renderItem={({ item }) => (
                    <TouchableOpacity style={[ui.row, { minHeight: 58, paddingVertical: 8 }]} onPress={() => open(item.screen)}>
                        <Image source={emojiByName(item.icon)} style={{ width: 34, height: 34 }} resizeMode="contain" />
                        <View style={{ flex: 1 }}>
                            <Text style={ui.strong} numberOfLines={1}>{item.title}</Text>
                            {!!item.sub && <Text style={ui.muted} numberOfLines={1}>{item.sub}</Text>}
                        </View>
                    </TouchableOpacity>
                )}
                ListEmptyComponent={busy ? <ActivityIndicator color="#60A5FA" style={{ marginTop: 40 }} />
                    : <Text style={ui.empty}>{failed ? 'Arama yapılamadı. Bağlantınızı kontrol edin.' : q.length < 2 ? 'Birkaç kelimeyi birlikte yazabilirsiniz: “0149 yağ”, “yakıt 42 C 0149”, “12.05.2026”.' : `“${q}” için sonuç yok.`}</Text>}
            />
        </PlainScreen>
    );
}
