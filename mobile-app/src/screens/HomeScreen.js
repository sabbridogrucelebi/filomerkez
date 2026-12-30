import React, { useCallback, useContext, useRef, useState } from 'react';
import {
    ActivityIndicator,
    RefreshControl,
    ScrollView,
    StyleSheet,
    Text,
    TouchableOpacity,
    View,
} from 'react-native';
import { useFocusEffect } from '@react-navigation/native';
import { SafeAreaView } from 'react-native-safe-area-context';
import Icon from '@expo/vector-icons/MaterialCommunityIcons';
import dayjs from 'dayjs';
import 'dayjs/locale/tr';
import { AuthContext } from '../context/AuthContext';
import api from '../api/axios';

const currency = new Intl.NumberFormat('tr-TR', {
    style: 'currency',
    currency: 'TRY',
    maximumFractionDigits: 0,
    minimumFractionDigits: 0,
});

const quickActions = [
    { label: 'Yakıt', icon: 'gas-station', permission: 'fuels.view', tab: 'VehiclesTab', screen: 'Fuels' },
    { label: 'Puantaj', icon: 'calendar-check', permission: 'trips.view', tab: 'MenuTab', screen: 'Trips' },
    { label: 'Bakım', icon: 'wrench', permission: 'maintenances.view', tab: 'MenuTab', screen: 'Maintenances' },
    { label: 'Cezalar', icon: 'alarm-light-outline', permission: 'penalties.view', tab: 'MenuTab', screen: 'Penalties' },
    { label: 'Giderler', icon: 'receipt', permission: 'expenses.view', tab: 'MenuTab', screen: 'Expenses' },
    { label: 'Maaşlar', icon: 'cash-multiple', permission: 'payrolls.view', tab: 'MenuTab', screen: 'Payrolls' },
];
const kinds = {
    belge: ['Belge', 'file-document-outline'], bakim: ['Bakım', 'wrench'], puantaj: ['Puantaj', 'calendar-check'],
    ceza: ['Ceza', 'alarm-light-outline'], yakit: ['Yakıt', 'gas-station'], maas: ['Maaş', 'cash-multiple'],
};
const levels = [['late', 'Gecikenler', 5], ['soon', 'Yaklaşanlar', 5], ['check', 'Yakıt kontrolü', 3]];
const badgeColors = { late: ['#fde5e4', '#a81a17'], soon: ['#fff0d3', '#85460a'], check: ['#e8eef7', '#334159'] };

/** Yapılacaklar: web ana sayfasındaki listeyle aynı veri (WorkPanelService). */
function TaskList({ tasks, onOpen }) {
    const [kind, setKind] = useState('');
    const [open, setOpen] = useState({});
    const present = Object.keys(kinds).filter((k) => tasks.some((t) => t.kind === k));

    if (!tasks.length) return <Text style={styles.empty}>Geciken ya da yaklaşan iş yok.</Text>;
    return (
        <View style={styles.card}>
            {present.length > 1 && (
                <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.chips}>
                    {['', ...present].map((k) => (
                        <TouchableOpacity key={k} accessibilityRole="button" accessibilityState={{ selected: kind === k }} style={[styles.chip, kind === k && styles.chipOn]} onPress={() => setKind(k)}>
                            <Text style={[styles.chipText, kind === k && styles.chipTextOn]}>{k ? kinds[k][0] : 'Hepsi'} {k ? tasks.filter((t) => t.kind === k).length : tasks.length}</Text>
                        </TouchableOpacity>
                    ))}
                </ScrollView>
            )}
            {levels.map(([level, heading, first]) => {
                const rows = tasks.filter((t) => t.level === level && (!kind || t.kind === kind));
                if (!rows.length) return null;
                const visible = kind || open[level] ? rows : rows.slice(0, first);
                return (
                    <View key={level}>
                        <Text style={[styles.level, level === 'late' && styles.overdue]}>{heading}</Text>
                        {visible.map((task) => (
                            <TouchableOpacity key={task.key} accessibilityRole="button" accessibilityHint={task.action} activeOpacity={0.7} style={styles.task} onPress={() => onOpen(task)}>
                                <Icon name={kinds[task.kind]?.[1] || 'circle-outline'} size={22} color="#275ba7" />
                                <View style={styles.taskText}>
                                    <Text style={styles.taskTitle}>{task.title}</Text>
                                    <Text style={styles.note}>{task.text}</Text>
                                </View>
                                <Text style={[styles.badge, { backgroundColor: badgeColors[level][0], color: badgeColors[level][1] }]}>{task.badge}</Text>
                            </TouchableOpacity>
                        ))}
                        {visible.length < rows.length && (
                            <TouchableOpacity accessibilityRole="button" style={styles.more} onPress={() => setOpen({ ...open, [level]: true })}>
                                <Text style={styles.link}>{rows.length - visible.length} kayıt daha göster</Text>
                            </TouchableOpacity>
                        )}
                    </View>
                );
            })}
        </View>
    );
}

function Money({ money }) {
    const peak = Math.max(1, ...money.months.flatMap((m) => [m.income, m.cost]));
    return (
        <View style={styles.card}>
            {[['Gelir', money.income, '#0e56a4'], ['Gider', money.cost, '#ef8c0c'], ['Fark', money.income - money.cost, null]].map(([label, value, color]) => (
                <View key={label} style={styles.moneyRow}>
                    <View style={styles.moneyLabel}>
                        {color && <View style={[styles.swatch, { backgroundColor: color }]} />}
                        <Text style={styles.rowLabel}>{label}</Text>
                    </View>
                    <Text style={styles.moneyValue}>{currency.format(value)}</Text>
                </View>
            ))}
            {money.notes.length > 0 && <Text style={styles.moneyNote}>{money.notes.join(' ')}</Text>}
            <View style={styles.bars}>
                {money.months.map((m) => (
                    <View key={m.name} style={styles.barMonth} accessible accessibilityLabel={`${m.name}: gelir ${currency.format(m.income)}, gider ${currency.format(m.cost)}`}>
                        <View style={styles.barPair}>
                            <View style={[styles.bar, { height: `${Math.max(1, (m.income / peak) * 100)}%`, backgroundColor: '#0e56a4' }]} />
                            <View style={[styles.bar, { height: `${Math.max(1, (m.cost / peak) * 100)}%`, backgroundColor: '#ef8c0c' }]} />
                        </View>
                        <Text style={styles.note}>{m.label}</Text>
                    </View>
                ))}
            </View>
        </View>
    );
}

export default function HomeScreen({ navigation }) {
    const { userInfo, hasPermission } = useContext(AuthContext);
    const [stats, setStats] = useState(null);
    const [refreshing, setRefreshing] = useState(false);
    const [failed, setFailed] = useState(false);
    const request = useRef(null);

    const loadOverview = useCallback(async (showRefresh = false) => {
        request.current?.abort();
        const controller = new AbortController();
        request.current = controller;
        setRefreshing(showRefresh);
        setFailed(false);

        try {
            const response = await api.get('/v1/dashboard', {
                params: { view: 'home' },
                signal: controller.signal,
            });
            if (request.current === controller) setStats(response.data.data);
        } catch {
            if (request.current === controller && !controller.signal.aborted) setFailed(true);
        } finally {
            if (request.current === controller) {
                request.current = null;
                setRefreshing(false);
            }
        }
    }, []);

    useFocusEffect(useCallback(() => {
        loadOverview();
        return () => {
            request.current?.abort();
            request.current = null;
        };
    }, [loadOverview]));

    const firstName = userInfo?.name?.trim().split(/\s+/)[0] || 'Kullanıcı';
    const currentDate = dayjs().locale('tr').format('D MMMM YYYY, dddd');
    const hour = dayjs().hour();
    const greeting = hour < 12 ? 'Günaydın' : hour < 18 ? 'İyi günler' : 'İyi akşamlar';
    const panel = stats?.panel;
    const summary = !panel ? '' : panel.late_count
        ? `${panel.late_count} iş gecikmiş${panel.soon_count ? `, ${panel.soon_count} iş yaklaşıyor.` : '.'}`
        : panel.soon_count ? `Geciken iş yok, ${panel.soon_count} iş yaklaşıyor.` : 'Bekleyen iş yok.';
    // initial: false, açılan ekranda geri tuşunun menüye dönmesini sağlar
    const go = ({ tab, screen, params }) => navigation.navigate(tab, { screen, params, initial: false });

    return (
        <SafeAreaView style={styles.container}>
            <ScrollView
                contentContainerStyle={styles.content}
                refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => loadOverview(true)} />}
            >
                <View>
                    <Text style={styles.date}>{currentDate}</Text>
                    <Text accessibilityRole="header" style={styles.greeting}>
                        {greeting}, {firstName}. <Text style={styles.name}>{summary}</Text>
                    </Text>
                </View>

                <TouchableOpacity accessibilityRole="search" style={[styles.action, { flexDirection: 'row', width: '100%', justifyContent: 'flex-start', gap: 10, minHeight: 54, paddingHorizontal: 16 }]} onPress={() => navigation.navigate('VehiclesTab', { screen: 'Search', initial: false })}>
                    <Icon name="magnify" size={22} color="#275ba7" />
                    <Text style={styles.actionLabel}>Plaka, şoför, müşteri, belge veya tarih ara</Text>
                </TouchableOpacity>

                <View style={styles.actions}>
                    {quickActions.filter((a) => hasPermission(a.permission)).map((action) => (
                        <TouchableOpacity key={action.screen} accessibilityRole="button" activeOpacity={0.75} style={styles.action} onPress={() => go(action)}>
                            <Icon name={action.icon} size={24} color="#275ba7" />
                            <Text style={styles.actionLabel}>{action.label}</Text>
                        </TouchableOpacity>
                    ))}
                </View>

                {failed && (
                    <TouchableOpacity style={styles.retry} accessibilityRole="button" onPress={() => loadOverview(true)}>
                        <Text style={styles.link}>Özet yüklenemedi. Yeniden dene.</Text>
                    </TouchableOpacity>
                )}
                {!stats && !failed && <ActivityIndicator color="#275ba7" />}
                {panel && (
                    <>
                        <View>
                            <Text accessibilityRole="header" style={styles.sectionTitle}>Yapılacaklar</Text>
                            <TaskList tasks={panel.tasks} onOpen={(task) => go(task.target)} />
                        </View>
                        {panel.money && (
                            <View>
                                <Text accessibilityRole="header" style={styles.sectionTitle}>{panel.money.month}</Text>
                                <Money money={panel.money} />
                            </View>
                        )}
                        {[['Bugün girilenler', panel.today.map((r) => [r.label, r.value])], ['İstasyon borçları', panel.station_debts.map((r) => [r.name, currency.format(r.debt)])]]
                            .filter(([, rows]) => rows.length > 0)
                            .map(([title, rows]) => (
                                <View key={title}>
                                    <Text accessibilityRole="header" style={styles.sectionTitle}>{title}</Text>
                                    <View style={styles.card}>
                                        {rows.map(([label, value]) => (
                                            <View key={label} style={styles.moneyRow}>
                                                <Text style={[styles.rowLabel, styles.taskText]}>{label}</Text>
                                                <Text style={styles.rowValue}>{value}</Text>
                                            </View>
                                        ))}
                                    </View>
                                </View>
                            ))}
                    </>
                )}
            </ScrollView>
        </SafeAreaView>
    );
}

const styles = StyleSheet.create({
    container: { flex: 1, backgroundColor: '#f2f4f8' },
    content: { width: '100%', maxWidth: 680, alignSelf: 'center', padding: 16, paddingBottom: 120, gap: 20 },
    date: { color: '#5f6f87', fontSize: 13 },
    greeting: { color: '#071936', fontSize: 25, lineHeight: 32, fontWeight: '700', letterSpacing: -0.5, marginTop: 4 },
    name: { color: '#5f6f87' },
    sectionTitle: { color: '#071936', fontWeight: '700', fontSize: 19, marginBottom: 9 },
    actions: { flexDirection: 'row', flexWrap: 'wrap', gap: 9 },
    action: { flexGrow: 1, flexBasis: '30%', minHeight: 82, gap: 7, alignItems: 'center', justifyContent: 'center', borderRadius: 18, backgroundColor: 'white' },
    actionLabel: { color: '#071936', fontWeight: '600', fontSize: 13.5 },
    card: { padding: 14, borderRadius: 22, backgroundColor: 'white' },
    chips: { gap: 6, paddingBottom: 4 },
    chip: { minHeight: 38, justifyContent: 'center', paddingHorizontal: 13, borderRadius: 19, backgroundColor: '#eaf0f8' },
    chipOn: { backgroundColor: '#0e56a4' },
    chipText: { color: '#33415a', fontSize: 13.5, fontWeight: '600' },
    chipTextOn: { color: 'white' },
    level: { color: '#5f6f87', fontSize: 13.5, fontWeight: '600', marginTop: 12, marginBottom: 2 },
    task: { flexDirection: 'row', alignItems: 'center', gap: 11, minHeight: 60, paddingVertical: 9, borderBottomWidth: StyleSheet.hairlineWidth, borderColor: '#d6deea' },
    taskText: { flex: 1 },
    taskTitle: { color: '#071936', fontSize: 14.5, fontWeight: '600' },
    badge: { overflow: 'hidden', paddingHorizontal: 9, paddingVertical: 5, borderRadius: 9, fontSize: 12.5, fontWeight: '600', fontVariant: ['tabular-nums'] },
    more: { minHeight: 44, alignItems: 'center', justifyContent: 'center' },
    moneyRow: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 12, minHeight: 40 },
    moneyLabel: { flexDirection: 'row', alignItems: 'center', gap: 8 },
    swatch: { width: 10, height: 10, borderRadius: 3 },
    rowLabel: { color: '#47566d', fontSize: 15 },
    rowValue: { color: '#071936', fontSize: 15, fontWeight: '600', fontVariant: ['tabular-nums'] },
    moneyValue: { color: '#071936', fontSize: 19, fontWeight: '700', fontVariant: ['tabular-nums'] },
    moneyNote: { marginTop: 8, padding: 11, borderRadius: 12, overflow: 'hidden', backgroundColor: '#fff7e8', color: '#33415a', fontSize: 13, lineHeight: 19 },
    bars: { flexDirection: 'row', height: 130, marginTop: 14 },
    barMonth: { flex: 1, alignItems: 'center', gap: 5 },
    barPair: { flex: 1, flexDirection: 'row', alignItems: 'flex-end', gap: 2 },
    bar: { width: 12, borderTopLeftRadius: 4, borderTopRightRadius: 4 },
    note: { color: '#5f6f87', fontSize: 12.5, marginTop: 2 },
    link: { color: '#275ba7', fontWeight: '600' },
    retry: { padding: 14, borderRadius: 14, backgroundColor: 'white' },
    overdue: { color: '#b81f1c' },
    empty: { padding: 16, borderRadius: 18, overflow: 'hidden', backgroundColor: 'white', color: '#47566d' },
});
