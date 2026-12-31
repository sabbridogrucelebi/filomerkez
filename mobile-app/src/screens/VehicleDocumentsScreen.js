import React, { useState, useEffect, useContext, useRef } from 'react';
import { KeyboardAvoidingView, View, Text, StyleSheet, FlatList, TouchableOpacity, ActivityIndicator, Alert, RefreshControl, Dimensions, Linking, Share, Platform, Modal, ScrollView, Image, Animated } from 'react-native';
import { BlurView } from 'expo-blur';
import { SafeAreaView } from 'react-native-safe-area-context';
import Icon from '@expo/vector-icons/MaterialCommunityIcons';
import api from '../api/axios';
import { AuthContext } from '../context/AuthContext';
import { EmptyState, FormField } from '../components';
import DatePickerInput from '../components/DatePickerInput';
import * as ImagePicker from 'expo-image-picker';
import * as FileSystem from 'expo-file-system/legacy';
import * as Sharing from 'expo-sharing';
import * as DocumentPicker from 'expo-document-picker';
import * as Print from 'expo-print';

const { width: W } = Dimensions.get('window');

// Tür: [hazır belge adı, bitiş tarihi zorunlu mu] (web ile aynı, app/Services/VehicleDocuments.php)
const TYPES = {
    'Ruhsat': ['RUHSAT BELGESİ', false],
    'Sigorta': ['SİGORTA POLİÇESİ', true],
    'Muayene': ['MUAYENE RAPORU', true],
    'Egzoz': ['EGZOZ MUAYENE RAPORU', true],
    'Koltuk Sigortası': ['KOLTUK SİGORTASI', true],
    'Güzergah Belgesi': ['GÜZERGAH BELGESİ', false],
    'Kasko': ['KASKO POLİÇESİ', true],
    'İMM Poliçesi': ['İMM POLİÇESİ', true],
    'Vergi / Harç': ['', false],
    'Diğer': ['', false],
};
const MIME = { pdf: 'application/pdf', jpg: 'image/jpeg', jpeg: 'image/jpeg', png: 'image/png', webp: 'image/webp' };
const extOf = (url) => (url || '').split('.').pop().toLowerCase();
const today = () => { const d = new Date(); return new Date(d - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10); };

// Taranan sayfalar → tek PDF. Birleşikse ön ve arka yüz tek A4'e alt alta gelir (web ile aynı)
const MAX_PAGES = 10;
const MAX_ON_ONE_SHEET = 4;
const buildPdf = async (pages, single) => {
    const images = [];
    for (const page of pages) images.push(await FileSystem.readAsStringAsync(page.uri, { encoding: 'base64' }));
    const sheets = single ? [images] : images.map(image => [image]);
    const html = `<html><head><meta charset="utf-8"><style>
        @page { size: A4; margin: 0 } * { box-sizing: border-box } body { margin: 0 }
        section { height: 141vw; padding: 5.7vw; text-align: center; overflow: hidden; page-break-inside: avoid }
        section + section { page-break-before: always }
        img { display: block; margin: 0 auto 3vw; max-width: 88.6vw }
    </style></head><body>${sheets.map(sheet => `<section>${sheet.map(image => `<img style="max-height:${(129 / sheet.length - 3).toFixed(1)}vw" src="data:image/jpeg;base64,${image}">`).join('')}</section>`).join('')}</body></html>`;
    const { uri } = await Print.printToFileAsync({ html, width: 595, height: 842, margins: { top: 0, right: 0, bottom: 0, left: 0 } });
    return { uri, name: 'tarama.pdf', mimeType: 'application/pdf' };
};

export default function VehicleDocumentsScreen({ route, navigation }) {
    const { hasPermission } = useContext(AuthContext);
    const { vehicleId, vehicle } = route.params || {};
    const [documents, setDocuments] = useState([]);
    const [loading, setLoading] = useState(true);
    const [refreshing, setRefreshing] = useState(false);
    const [showArchive, setShowArchive] = useState(false);

    // Form
    const [modalVisible, setModalVisible] = useState(false);
    const [saving, setSaving] = useState(false);
    const [file, setFile] = useState(null);
    const [editingId, setEditingId] = useState(null);
    const [renewing, setRenewing] = useState(null);
    const [year, setYear] = useState(0);
    const [formData, setFormData] = useState({ document_type: '', document_name: '', start_date: '', end_date: '', notes: '' });

    // Tarama ve mail
    const [pages, setPages] = useState([]);
    const [single, setSingle] = useState(true);
    const [mail, setMail] = useState(null);
    const [sending, setSending] = useState(false);
    const canMail = hasPermission('documents.view') && (hasPermission('vehicles.create') || hasPermission('vehicles.edit'));
    const merged = single && pages.length > 1 && pages.length <= MAX_ON_ONE_SHEET;

    const fetchDocuments = async (isRefreshing = false) => {
        if (!vehicleId) return;
        if (!isRefreshing) setLoading(true);
        try {
            const r = await api.get(`/v1/vehicles/${vehicleId}/documents`);
            if (r.data.success) {
                // Sıralama sunucudan gelir
                setDocuments(r.data.data.documents || []);
            }
        } catch (e) { console.error(e); } 
        finally { setLoading(false); setRefreshing(false); }
    };

    useEffect(() => { fetchDocuments(); }, [vehicleId]);

    const archivedDocs = documents.filter(d => d.is_archived);
    const years = [...new Set(archivedDocs.map(d => d.archive_year))];
    const displayDocs = showArchive ? archivedDocs.filter(d => !year || d.archive_year === year) : documents.filter(d => !d.is_archived);

    // iOS'un hazır kesme ekranı yalnız kare keser; belge bozulmasın diye orada kesmeden alınır
    const addPage = async (fromCamera) => {
        if (pages.length >= MAX_PAGES) { Alert.alert('Bilgi', `En fazla ${MAX_PAGES} sayfa eklenebilir.`); return; }
        const options = { mediaTypes: ['images'], allowsEditing: Platform.OS === 'android', quality: 0.7 };
        try {
            if (fromCamera && !(await ImagePicker.requestCameraPermissionsAsync()).granted) {
                Alert.alert('İzin gerekli', 'Belge taramak için kamera izni verin.'); return;
            }
            const result = await (fromCamera ? ImagePicker.launchCameraAsync(options) : ImagePicker.launchImageLibraryAsync(options));
            if (result.canceled) return;
            setFile(null);
            setPages(list => [...list, result.assets[0]]);
        } catch (e) { Alert.alert('Hata', 'Fotoğraf alınamadı.'); }
    };
    const movePage = (i) => setPages(list => { const next = [...list]; [next[i - 1], next[i]] = [next[i], next[i - 1]]; return next; });

    const openMail = (item) => setMail({ ids: [item.id], to: '', subject: `${vehicle?.plate || ''} PLAKALI ARAÇ BELGELERİ`.trim(), message: `Merhaba,\n\n${vehicle?.plate || ''} plakalı aracımıza ait belgeler ektedir.` });
    const toggleMailDoc = (id) => setMail(m => ({ ...m, ids: m.ids.includes(id) ? m.ids.filter(x => x !== id) : [...m.ids, id] }));
    const sendMail = async () => {
        if (!mail.to.trim()) { Alert.alert('Eksik Bilgi', 'En az bir alıcı adresi girin.'); return; }
        if (!mail.subject.trim()) { Alert.alert('Eksik Bilgi', 'Konu zorunludur.'); return; }
        if (!mail.ids.length) { Alert.alert('Eksik Bilgi', 'En az bir belge seçin.'); return; }
        setSending(true);
        try {
            const r = await api.post(`/v1/vehicles/${vehicleId}/documents/mail`, mail, { timeout: 90000 });
            setMail(null);
            Alert.alert('Gönderildi', r.data.message);
        } catch (e) {
            const errors = e.response?.data?.errors;
            Alert.alert('Gönderilemedi', (errors && Object.values(errors)[0]?.[0]) || e.response?.data?.message || 'Bağlantı kurulamadı.');
        } finally { setSending(false); }
    };

    const pickFile = async () => {
        const result = await DocumentPicker.getDocumentAsync({ type: ['application/pdf', 'image/*'], copyToCacheDirectory: true });
        if (!result.canceled) { setPages([]); setFile(result.assets[0]); }
    };

    const pickType = (type) => setFormData(p => ({
        ...p, document_type: type,
        document_name: !p.document_name || Object.values(TYPES).some(t => t[0] === p.document_name) ? (TYPES[type]?.[0] || '') : p.document_name,
    }));

    const openRenew = (item) => {
        if (!hasPermission('documents.create')) { Alert.alert('Yetki Yok', 'Yeni belge ekleme yetkiniz yok.'); return; }
        setEditingId(null);
        setRenewing(item);
        setFormData({ document_type: item.type || '', document_name: item.title || '', start_date: today(), end_date: '', notes: '' });
        setFile(null); setPages([]);
        setModalVisible(true);
    };

    const handlePrint = async (item) => {
        const ext = extOf(item.file_url);
        if (!MIME[ext]) { Alert.alert('Bilgi', 'Bu dosya türü yazdırılamaz, paylaşarak açabilirsiniz.'); return; }
        try {
            if (ext === 'pdf') {
                const { uri, status } = await FileSystem.downloadAsync(encodeURI(item.file_url), `${FileSystem.cacheDirectory}yazdir_${item.id}.pdf`);
                if (status !== 200) throw new Error('Dosya indirilemedi');
                await Print.printAsync({ uri });
            } else {
                await Print.printAsync({ html: `<img src="${encodeURI(item.file_url)}" style="max-width:100%">` });
            }
        } catch (e) {
            if (!/cancel|did not complete/i.test(e.message || '')) Alert.alert('Hata', 'Yazdırma başlatılamadı.');
        }
    };

    const openEdit = (item) => {
        if (!hasPermission('documents.edit')) { Alert.alert('Yetki Yok', 'Belge düzenleme yetkiniz yok.'); return; }
        setEditingId(item.id);
        setRenewing(null);
        setFormData({
            document_type: item.type || '',
            document_name: item.title || '',
            start_date: item.start_date ? item.start_date.split('T')[0] : '',
            end_date: item.end_date ? item.end_date.split('T')[0] : '',
            notes: item.notes || ''
        });
        setFile(null); setPages([]);
        setModalVisible(true);
    };

    const handleSave = async () => {
        if (!formData.document_type || !formData.document_name) {
            Alert.alert('Eksik Bilgi', 'Belge Türü ve Belge Adı zorunludur.'); return;
        }
        if (TYPES[formData.document_type]?.[1] && !formData.end_date) {
            Alert.alert('Eksik Bilgi', 'Bu belge türünde bitiş tarihi zorunludur.'); return;
        }
        if (formData.start_date && formData.end_date && formData.end_date < formData.start_date) {
            Alert.alert('Tarih Hatası', 'Bitiş, başlangıçtan önce olamaz.'); return;
        }
        setSaving(true);
        try {
            const data = new FormData();
            data.append('owner_type', 'vehicle');
            data.append('owner_id', vehicleId);
            data.append('document_type', formData.document_type);
            data.append('document_name', formData.document_name);
            if (formData.start_date) data.append('start_date', formData.start_date);
            if (formData.end_date) data.append('end_date', formData.end_date);
            if (formData.notes) data.append('notes', formData.notes);
            if (renewing) data.append('replaces_id', renewing.id);
            
            const upload = pages.length ? await buildPdf(pages, merged) : file;
            if (upload) {
                const fName = upload.name || upload.uri.split('/').pop();
                const type = upload.mimeType || MIME[extOf(fName)] || 'image/jpeg';
                data.append('file', { uri: upload.uri, name: fName, type });
            }

            if (editingId) {
                await api.post(`/v1/documents/${editingId}`, data, { headers: { 'Content-Type': 'multipart/form-data' }});
            } else {
                await api.post('/v1/documents', data, { headers: { 'Content-Type': 'multipart/form-data' }});
            }
            
            setModalVisible(false);
            setFormData({ document_type: '', document_name: '', start_date: '', end_date: '', notes: '' });
            setFile(null); setPages([]);
            fetchDocuments();
            Alert.alert('Başarılı', editingId ? 'Belge güncellendi.' : 'Belge eklendi.');
        } catch (e) {
            Alert.alert('Hata', 'Kaydedilemedi: ' + (e.response?.data?.message || e.message));
        } finally { setSaving(false); }
    };

    const confirmDelete = (id) => {
        if (!hasPermission('documents.delete')) { Alert.alert('Yetki Yok', 'Silme yetkiniz yok.'); return; }
        Alert.alert('Silinecek', 'Bu belgeyi silmek istediğinize emin misiniz?', [
            { text: 'İptal', style: 'cancel' },
            { text: 'Sil', style: 'destructive', onPress: async () => {
                try { await api.delete(`/v1/documents/${id}`); fetchDocuments(); } catch(e) {}
            }}
        ]);
    };

    const handleView = (url) => {
        if (!url) { Alert.alert('Hata', 'Görüntülenecek dosya bulunamadı.'); return; }
        Linking.openURL(url).catch(() => Alert.alert('Hata', 'Dosya açılamadı.'));
    };

    const handleShare = async (doc) => {
        if (!doc.file_url) { Alert.alert('Hata', 'Paylaşılacak dosya bulunamadı.'); return; }
        try {
            setLoading(true);
            const rawUrl = doc.file_url;
            const fileUrl = encodeURI(rawUrl);
            
            const ext = doc.file_url.split('.').pop() || 'pdf';
            const safeName = (doc.title || `belge_${doc.id}`).replace(/[^a-zA-Z0-9]/g, '_').toLowerCase();
            const localUri = `${FileSystem.cacheDirectory}${safeName}.${ext}`;
            
            const { uri, status } = await FileSystem.downloadAsync(fileUrl, localUri);
            
            if (status !== 200) {
                Alert.alert('Hata', `Dosya sunucudan indirilemedi. (Durum Kodu: ${status})`);
                setLoading(false);
                return;
            }

            if (await Sharing.isAvailableAsync()) {
                await Sharing.shareAsync(uri, { 
                    mimeType: ext === 'pdf' ? 'application/pdf' : 'image/jpeg',
                    dialogTitle: 'Belgeyi Paylaş', 
                    UTI: 'public.item' 
                });
            } else {
                Alert.alert('Bilgi', 'Bu cihazda paylaşım özelliği desteklenmiyor.');
            }
        } catch (error) {
            console.error("Paylaşım hatası:", error);
            Alert.alert('Hata', 'Dosya paylaşılırken bir sorun oluştu. URL geçersiz veya erişilemiyor olabilir.');
        } finally {
            setLoading(false);
        }
    };

    const getStatusInfo = (item) => {
        if (item.is_archived) return { color: '#64748B', bg: '#F1F5F9', text: `Arşiv · ${item.archive_year}` };
        if (!item.end_date) return { color: '#64748B', bg: '#F1F5F9', text: 'Süresiz' };
        const diff = Math.round((new Date(item.end_date) - new Date(today())) / 86400000);
        if (diff < 0) return { color: '#EF4444', bg: '#FEF2F2', text: `${Math.abs(diff)} gün geçti` };
        if (diff <= 30) return { color: '#F59E0B', bg: '#FFFBEB', text: `${diff} gün kaldı` };
        return { color: '#10B981', bg: '#ECFDF5', text: `${diff} gün kaldı` };
    };

    const AnimatedDocRow = ({ item, index }) => {
        const slideAnim = useRef(new Animated.Value(50)).current;
        const opacityAnim = useRef(new Animated.Value(0)).current;

        useEffect(() => {
            Animated.parallel([
                Animated.timing(opacityAnim, { toValue: 1, duration: 400, delay: index * 100, useNativeDriver: true }),
                Animated.spring(slideAnim, { toValue: 0, friction: 6, tension: 40, delay: index * 100, useNativeDriver: true })
            ]).start();
        }, []);

        const status = getStatusInfo(item);
        
        return (
            <Animated.View style={{ opacity: opacityAnim, transform: [{ translateY: slideAnim }], marginBottom: 16 }}>
                <BlurView intensity={30} tint="dark" style={st.card}>
                    <View style={st.cardTop}>
                        <View style={st.iconBox}>
                            <Icon name="file-document-outline" size={26} color="#60A5FA" style={{ textShadowColor: '#60A5FA', textShadowRadius: 10 }} />
                        </View>
                        <View style={st.cardInfo}>
                            <Text style={st.docType}>{item.type || 'BELGE'}</Text>
                            <Text style={st.docName}>{item.title || 'İsimsiz Belge'}</Text>
                        </View>
                        <View style={{ flexDirection: 'row' }}>
                            {!item.is_archived && item.is_expired && (
                                <TouchableOpacity onPress={() => openRenew(item)} style={{ padding: 6 }} accessibilityLabel="Belgeyi yenile">
                                    <Icon name="refresh" size={20} color="#34D399" />
                                </TouchableOpacity>
                            )}
                            {!item.is_archived && (
                                <TouchableOpacity onPress={() => openEdit(item)} style={{ padding: 6 }} accessibilityLabel="Belgeyi düzenle">
                                    <Icon name="pencil-outline" size={20} color="#60A5FA" />
                                </TouchableOpacity>
                            )}
                            <TouchableOpacity onPress={() => confirmDelete(item.id)} style={{ padding: 6 }}>
                                <Icon name="trash-can-outline" size={20} color="#F87171" />
                            </TouchableOpacity>
                        </View>
                    </View>

                    <View style={{ alignItems: 'flex-start', marginTop: 4, marginBottom: 16 }}>
                        <View style={[st.statusBadge, { backgroundColor: status.bg }]}>
                            <Text style={[st.statusText, { color: status.color }]}>{status.text}</Text>
                        </View>
                    </View>

                    <View style={st.cardDates}>
                        <View style={st.dateGroup}>
                            <Icon name="calendar-start" size={14} color="#64748B" />
                            <View style={{ marginLeft: 6 }}>
                                <Text style={st.dateLabel}>Başlangıç</Text>
                                <Text style={st.dateValue}>{item.start_date ? new Date(item.start_date).toLocaleDateString('tr-TR') : '-'}</Text>
                            </View>
                        </View>
                        <View style={st.dateDivider} />
                        <View style={st.dateGroup}>
                            <Icon name="calendar-end" size={14} color="#64748B" />
                            <View style={{ marginLeft: 6 }}>
                                <Text style={st.dateLabel}>Bitiş</Text>
                                <Text style={st.dateValue}>{item.end_date ? new Date(item.end_date).toLocaleDateString('tr-TR') : '-'}</Text>
                            </View>
                        </View>
                    </View>

                    {!!item.notes && <Text style={[st.dateLabel, { marginTop: 10 }]}>{item.notes}</Text>}
                    {item.file_url ? <View style={st.actionRow}>
                        <TouchableOpacity style={[st.actionBtn, { backgroundColor: 'rgba(59, 130, 246, 0.15)' }]} onPress={() => handleView(item.file_url)}>
                            <Icon name="eye-outline" size={16} color="#60A5FA" />
                            <Text style={[st.actionText, { color: '#60A5FA' }]}>Görüntüle</Text>
                        </TouchableOpacity>
                        <TouchableOpacity style={[st.actionBtn, { backgroundColor: 'rgba(16, 185, 129, 0.15)' }]} onPress={() => handlePrint(item)}>
                            <Icon name="printer-outline" size={16} color="#34D399" />
                            <Text style={[st.actionText, { color: '#34D399' }]}>Yazdır</Text>
                        </TouchableOpacity>
                        <TouchableOpacity style={[st.actionBtn, { backgroundColor: 'rgba(245, 158, 11, 0.15)' }]} onPress={() => handleShare(item)}>
                            <Icon name="share-variant-outline" size={16} color="#FBBF24" />
                            <Text style={[st.actionText, { color: '#FBBF24' }]}>Paylaş</Text>
                        </TouchableOpacity>
                        {canMail && <TouchableOpacity style={[st.actionBtn, { backgroundColor: 'rgba(96, 165, 250, 0.15)' }]} onPress={() => openMail(item)}>
                            <Icon name="email-outline" size={16} color="#60A5FA" />
                            <Text style={[st.actionText, { color: '#60A5FA' }]}>Mail</Text>
                        </TouchableOpacity>}
                    </View> : <Text style={[st.dateLabel, { marginTop: 10 }]}>Dosya eklenmedi</Text>}
                </BlurView>
            </Animated.View>
        );
    };

    const renderItem = ({ item, index }) => <AnimatedDocRow item={item} index={index} />;

    return (
        <View style={st.container}>
            <View style={{ backgroundColor: 'transparent', zIndex: 10, paddingTop: Platform.OS === 'android' ? 44 : 54 }}>
                <View style={st.header}>
                    <TouchableOpacity onPress={() => navigation.goBack()} style={st.backBtn}>
                        <Icon name="chevron-left" size={26} color="#F8FAFC" />
                    </TouchableOpacity>
                    <View style={st.headerCenter}>
                        <Text style={st.headerTitle}>Belge ve Dökümanlar</Text>
                        <Text style={st.headerSubtitle}>{vehicle?.plate || 'Belge Yönetimi'}</Text>
                    </View>
                    <TouchableOpacity 
                        style={st.addHeaderBtn} 
                        onPress={() => {
                            if(!hasPermission('documents.create')) { Alert.alert('Yetki Yok', 'Yeni belge ekleme yetkiniz yok.'); return; }
                            setEditingId(null);
                            setRenewing(null);
                            setFormData({ document_type: '', document_name: '', start_date: '', end_date: '', notes: '' });
                            setFile(null); setPages([]);
                            setModalVisible(true);
                        }}
                    >
                        <Icon name="plus" size={24} color="#fff" style={{ textShadowColor: 'rgba(255,255,255,0.5)', textShadowRadius: 8 }} />
                    </TouchableOpacity>
                </View>
                
                <View style={st.tabsWrapper}>
                    <TouchableOpacity style={[st.tabBtn, !showArchive && st.tabBtnActive]} onPress={() => setShowArchive(false)}>
                        <Text style={[st.tabText, !showArchive && st.tabTextActive]}>Güncel Belgeler</Text>
                    </TouchableOpacity>
                    <TouchableOpacity style={[st.tabBtn, showArchive && st.tabBtnActive]} onPress={() => setShowArchive(true)}>
                        <Text style={[st.tabText, showArchive && st.tabTextActive]}>Arşiv Belgeler</Text>
                    </TouchableOpacity>
                </View>
                {showArchive && years.length > 1 && (
                    <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ paddingHorizontal: 16, paddingTop: 10 }}>
                        {[0, ...years].map(y => (
                            <TouchableOpacity key={y} style={[st.tabBtn, { flex: 0, paddingHorizontal: 16 }, year === y && st.tabBtnActive]} onPress={() => setYear(y)}>
                                <Text style={[st.tabText, year === y && st.tabTextActive]}>{y || 'Tümü'}</Text>
                            </TouchableOpacity>
                        ))}
                    </ScrollView>
                )}
            </View>

            {loading ? (
                <View style={st.loader}><ActivityIndicator size="large" color="#3B82F6" /></View>
            ) : (
                <FlatList
                    data={displayDocs}
                    renderItem={renderItem}
                    keyExtractor={item => item.id.toString()}
                    contentContainerStyle={st.listContent}
                    showsVerticalScrollIndicator={false}
                    refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => fetchDocuments(true)} tintColor="#3B82F6" />}
                    ListEmptyComponent={<EmptyState title={showArchive ? "Arşiv Boş" : "Belge Bulunamadı"} message="Kayıtlı belge bulunmuyor." icon="file-document-outline" />}
                />
            )}

            {/* Modal */}
            <Modal visible={modalVisible} animationType="slide" transparent>
                <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : 'height'} style={st.modalOverlay}>
                    <View style={st.modalContent}>
                        <View style={st.modalHeader}>
                            <Text style={st.modalTitle}>{renewing ? 'Belgeyi Yenile' : editingId ? 'Belgeyi Düzenle' : 'Yeni Belge Yükle'}</Text>
                            <TouchableOpacity onPress={() => setModalVisible(false)} style={st.modalClose}>
                                <Icon name="close" size={24} color="#64748B" />
                            </TouchableOpacity>
                        </View>
                        <ScrollView style={{ padding: 20 }}>
                            <Text style={st.inputLabel}>BELGE TÜRÜ</Text>
                            {renewing && <Text style={[st.inputLabel, { marginBottom: 10 }]}>{renewing.title} silinmez, arşivde saklanır.</Text>}
                            <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginBottom: 12 }}>
                                {Object.keys(TYPES).map(type => {
                                    const on = formData.document_type === type;
                                    return (
                                        <TouchableOpacity key={type} onPress={() => pickType(type)} style={{ paddingHorizontal: 14, paddingVertical: 10, borderRadius: 14, backgroundColor: on ? '#2272C8' : 'rgba(100,116,139,0.18)' }}>
                                            <Text style={{ fontSize: 13, fontWeight: '700', color: on ? '#fff' : '#64748B' }}>{type}</Text>
                                        </TouchableOpacity>
                                    );
                                })}
                            </View>
                            
                            <Text style={st.inputLabel}>BELGE ADI / NUMARASI</Text>
                            <FormField value={formData.document_name} onChangeText={t => setFormData({...formData, document_name: t})} placeholder="Belge adını girin" />

                            <View style={{ flexDirection: 'row', gap: 10 }}>
                                <View style={{ flex: 1 }}>
                                    <Text style={st.inputLabel}>BAŞLANGIÇ</Text>
                                    <DatePickerInput value={formData.start_date} onChange={d => setFormData({...formData, start_date: d})} />
                                </View>
                                <View style={{ flex: 1 }}>
                                    <Text style={st.inputLabel}>{TYPES[formData.document_type]?.[1] ? 'BİTİŞ *' : 'BİTİŞ'}</Text>
                                    <DatePickerInput value={formData.end_date} onChange={d => setFormData({...formData, end_date: d})} />
                                </View>
                            </View>

                            <Text style={st.inputLabel}>BELGE DOSYASI</Text>
                            <View style={{ flexDirection: 'row', gap: 10, marginBottom: 10 }}>
                                <TouchableOpacity style={[st.fileBtn, { flex: 1 }]} onPress={() => addPage(true)}>
                                    <Icon name="camera-plus" size={22} color="#2272C8" />
                                    <Text style={st.fileBtnText}>{pages.length ? 'Sayfa daha' : 'Belge Tara'}</Text>
                                </TouchableOpacity>
                                <TouchableOpacity style={[st.fileBtn, { flex: 1 }]} onPress={() => addPage(false)}>
                                    <Icon name="image-plus" size={22} color="#2272C8" />
                                    <Text style={st.fileBtnText}>Galeriden</Text>
                                </TouchableOpacity>
                            </View>
                            {pages.length > 0 && (
                                <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 10, paddingBottom: 10 }}>
                                    {pages.map((page, i) => (
                                        <View key={`${page.uri}-${i}`} style={st.page}>
                                            <Image source={{ uri: page.uri }} style={st.pageImage} resizeMode="contain" />
                                            <Text style={st.pageText}>{['Ön yüz / 1', 'Arka yüz / 2'][i] || `${i + 1}. sayfa`}</Text>
                                            <View style={{ flexDirection: 'row' }}>
                                                {i > 0 && <TouchableOpacity style={st.pageBtn} onPress={() => movePage(i)} accessibilityLabel="Öne al"><Icon name="chevron-left" size={22} color="#334155" /></TouchableOpacity>}
                                                <TouchableOpacity style={st.pageBtn} onPress={() => setPages(list => list.filter((_, n) => n !== i))} accessibilityLabel="Sayfayı kaldır"><Icon name="trash-can-outline" size={20} color="#DC2626" /></TouchableOpacity>
                                            </View>
                                        </View>
                                    ))}
                                </ScrollView>
                            )}
                            {pages.length > 1 && pages.length <= MAX_ON_ONE_SHEET && (
                                <View style={st.segment}>
                                    {[[true, 'Tek sayfada birleştir'], [false, 'Ayrı sayfalar']].map(([value, label]) => (
                                        <TouchableOpacity key={label} style={[st.segmentBtn, single === value && st.segmentOn]} onPress={() => setSingle(value)} accessibilityState={{ selected: single === value }}>
                                            <Text style={[st.pageText, { color: single === value ? '#fff' : '#334155' }]}>{label}</Text>
                                        </TouchableOpacity>
                                    ))}
                                </View>
                            )}
                            {pages.length > 0 && <Text style={[st.inputLabel, { marginTop: 0 }]}>{merged || pages.length === 1 ? '1 sayfalık PDF olarak kaydedilir' : `${pages.length} sayfalık PDF olarak kaydedilir`}</Text>}
                            <TouchableOpacity style={st.fileBtn} onPress={pickFile}>
                                <Icon name="file-upload-outline" size={24} color="#3B82F6" />
                                <Text style={st.fileBtnText}>PDF veya Dosya Seç</Text>
                            </TouchableOpacity>
                            {file && <Text style={[st.inputLabel, { marginBottom: 10 }]}>Seçilen: {file.name || file.fileName || 'fotoğraf'}</Text>}

                            <Text style={st.inputLabel}>NOTLAR</Text>
                            <FormField value={formData.notes} onChangeText={t => setFormData({...formData, notes: t})} placeholder="Açıklama..." multiline numberOfLines={3} style={{ height: 80, textAlignVertical: 'top' }} />
                            
                            <TouchableOpacity style={[st.saveBtn, saving && { opacity: 0.7 }]} onPress={handleSave} disabled={saving}>
                                {saving ? <ActivityIndicator color="#fff" /> : <Text style={st.saveBtnText}>Belgeyi Kaydet</Text>}
                            </TouchableOpacity>
                            <View style={{ height: 40 }} />
                        </ScrollView>
                    </View>
                </KeyboardAvoidingView>
            </Modal>

            <Modal visible={!!mail} animationType="slide" transparent onRequestClose={() => setMail(null)}>
                <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : 'height'} style={st.modalOverlay}>
                    <View style={st.modalContent}>
                        <View style={st.modalHeader}>
                            <Text style={st.modalTitle}>Belgeleri Mail Gönder</Text>
                            <TouchableOpacity onPress={() => setMail(null)} style={st.modalClose} accessibilityLabel="Kapat"><Icon name="close" size={24} color="#64748B" /></TouchableOpacity>
                        </View>
                        {mail && <ScrollView style={{ padding: 20 }} keyboardShouldPersistTaps="handled">
                            <Text style={st.inputLabel}>KİME</Text>
                            <FormField value={mail.to} onChangeText={to => setMail(m => ({ ...m, to }))} placeholder="Birden fazlaysa virgülle ayırın" keyboardType="email-address" />
                            <Text style={st.inputLabel}>KONU</Text>
                            <FormField value={mail.subject} onChangeText={subject => setMail(m => ({ ...m, subject }))} />
                            <Text style={st.inputLabel}>MESAJ</Text>
                            <FormField value={mail.message} onChangeText={message => setMail(m => ({ ...m, message }))} multiline />
                            <Text style={st.inputLabel}>EKLENECEK BELGELER ({mail.ids.length})</Text>
                            {documents.filter(d => d.file_url && (!d.is_archived || mail.ids.includes(d.id))).map(d => (
                                <TouchableOpacity key={d.id} style={st.mailDoc} onPress={() => toggleMailDoc(d.id)} accessibilityRole="checkbox" accessibilityState={{ checked: mail.ids.includes(d.id) }}>
                                    <Icon name={mail.ids.includes(d.id) ? 'checkbox-marked' : 'checkbox-blank-outline'} size={24} color="#2272C8" />
                                    <Text style={[st.pageText, { flex: 1, fontSize: 14 }]}>{d.title || d.type}</Text>
                                </TouchableOpacity>
                            ))}
                            <TouchableOpacity style={[st.saveBtn, sending && { opacity: 0.7 }]} onPress={sendMail} disabled={sending}>
                                {sending ? <ActivityIndicator color="#fff" /> : <Text style={st.saveBtnText}>Gönder</Text>}
                            </TouchableOpacity>
                            <View style={{ height: 40 }} />
                        </ScrollView>}
                    </View>
                </KeyboardAvoidingView>
            </Modal>
        </View>
    );
}

const st = StyleSheet.create({
    container: { flex: 1, backgroundColor: '#000000' },
    loader: { flex: 1, justifyContent: 'center', alignItems: 'center' },
    header: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', paddingHorizontal: 16, paddingBottom: 12 },
    backBtn: { width: 40, height: 40, borderRadius: 20, backgroundColor: 'rgba(255,255,255,0.1)', alignItems: 'center', justifyContent: 'center' },
    headerCenter: { flex: 1, alignItems: 'center' },
    headerTitle: { fontSize: 18, fontWeight: '800', color: '#F8FAFC', marginTop: 8, textShadowColor: 'rgba(255,255,255,0.2)', textShadowRadius: 10 },
    headerSubtitle: { fontSize: 12, fontWeight: '600', color: '#94A3B8', marginTop: 2 },
    addHeaderBtn: { width: 40, height: 40, borderRadius: 20, backgroundColor: 'rgba(59, 130, 246, 0.2)', borderWidth: 1, borderColor: '#3B82F6', alignItems: 'center', justifyContent: 'center', shadowColor: '#3B82F6', shadowOffset: { width: 0, height: 4 }, shadowOpacity: 0.8, shadowRadius: 10, elevation: 8 },
    tabsWrapper: { flexDirection: 'row', paddingHorizontal: 16, paddingBottom: 12, borderBottomWidth: 1, borderBottomColor: 'rgba(255,255,255,0.05)', marginTop: 8 },
    tabBtn: { flex: 1, alignItems: 'center', paddingVertical: 10, borderRadius: 12, backgroundColor: 'rgba(255,255,255,0.05)', marginHorizontal: 4 },
    tabBtnActive: { backgroundColor: 'rgba(59, 130, 246, 0.2)', borderWidth: 1, borderColor: 'rgba(59, 130, 246, 0.4)' },
    tabText: { fontSize: 13, fontWeight: '700', color: '#64748B' },
    tabTextActive: { color: '#60A5FA', textShadowColor: 'rgba(96, 165, 250, 0.5)', textShadowRadius: 8 },
    listContent: { padding: 16, paddingBottom: 120 },
    card: { borderRadius: 20, padding: 16, borderWidth: 1, borderColor: 'rgba(255,255,255,0.05)', overflow: 'hidden' },
    cardTop: { flexDirection: 'row', alignItems: 'flex-start', marginBottom: 12 },
    iconBox: { width: 44, height: 44, borderRadius: 12, backgroundColor: 'rgba(59, 130, 246, 0.1)', borderWidth: 1, borderColor: 'rgba(59, 130, 246, 0.3)', alignItems: 'center', justifyContent: 'center' },
    cardInfo: { flex: 1, marginLeft: 12, justifyContent: 'center' },
    docType: { fontSize: 11, fontWeight: '800', color: '#60A5FA', textTransform: 'uppercase', letterSpacing: 0.5, marginBottom: 2 },
    docName: { fontSize: 15, fontWeight: '800', color: '#F8FAFC', letterSpacing: -0.2 },
    cardDates: { flexDirection: 'row', alignItems: 'center', marginTop: 4, padding: 12, backgroundColor: 'rgba(0,0,0,0.2)', borderRadius: 12, borderWidth: 1, borderColor: 'rgba(255,255,255,0.03)' },
    dateGroup: { flex: 1, flexDirection: 'row', alignItems: 'center' },
    dateDivider: { width: 1, height: 24, backgroundColor: 'rgba(255,255,255,0.1)', marginHorizontal: 12 },
    dateLabel: { fontSize: 10, fontWeight: '700', color: '#64748B', textTransform: 'uppercase', letterSpacing: 0.5, marginBottom: 2 },
    dateValue: { fontSize: 13, fontWeight: '800', color: '#E2E8F0' },
    statusBadge: { paddingHorizontal: 10, paddingVertical: 4, borderRadius: 8 },
    statusText: { fontSize: 11, fontWeight: '800' },
    actionRow: { flexDirection: 'row', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'space-between', marginTop: 16, borderTopWidth: 1, borderTopColor: 'rgba(255,255,255,0.05)', paddingTop: 16, gap: 8 },
    actionBtn: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', flexGrow: 1, flexBasis: '45%', gap: 6, paddingVertical: 10, borderRadius: 12, borderWidth: 1, borderColor: 'rgba(255,255,255,0.05)' },
    actionText: { fontSize: 12, fontWeight: '800' },

    // Modal
    modalOverlay: { flex: 1, backgroundColor: 'rgba(15,23,42,0.6)', justifyContent: 'flex-end' },
    modalContent: { backgroundColor: '#fff', borderTopLeftRadius: 24, borderTopRightRadius: 24, maxHeight: '90%' },
    modalHeader: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', padding: 20, borderBottomWidth: 1, borderBottomColor: '#F1F5F9' },
    modalTitle: { fontSize: 18, fontWeight: '800', color: '#0F172A' },
    modalClose: { width: 36, height: 36, borderRadius: 18, backgroundColor: '#F1F5F9', alignItems: 'center', justifyContent: 'center' },
    inputLabel: { fontSize: 11, fontWeight: '800', color: '#64748B', marginTop: 16, marginBottom: 8, marginLeft: 4, letterSpacing: 0.5 },
    fileBtn: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', padding: 16, backgroundColor: '#EFF6FF', borderRadius: 12, borderWidth: 1, borderColor: '#BFDBFE', borderStyle: 'dashed', gap: 10 },
    fileBtnText: { fontSize: 14, fontWeight: '700', color: '#3B82F6' },
    page: { width: 140, padding: 8, borderRadius: 14, backgroundColor: '#F1F5F9', alignItems: 'center' },
    pageImage: { width: 124, height: 96, borderRadius: 8, backgroundColor: '#fff', marginBottom: 6 },
    pageText: { fontSize: 13, fontWeight: '700', color: '#334155' },
    pageBtn: { width: 44, height: 40, alignItems: 'center', justifyContent: 'center' },
    segment: { flexDirection: 'row', padding: 4, borderRadius: 14, backgroundColor: '#F1F5F9', marginBottom: 10 },
    segmentBtn: { flex: 1, minHeight: 42, borderRadius: 11, alignItems: 'center', justifyContent: 'center' },
    segmentOn: { backgroundColor: '#0E56A4' },
    mailDoc: { flexDirection: 'row', alignItems: 'center', gap: 10, minHeight: 46 },
    saveBtn: { backgroundColor: '#2563EB', borderRadius: 12, paddingVertical: 16, alignItems: 'center', marginTop: 24 },
    saveBtnText: { color: '#fff', fontSize: 15, fontWeight: '800' },

    // Dummy Tab
    dummyTabBar: { position: 'absolute', bottom: 0, left: 0, right: 0, backgroundColor: '#fff', borderTopWidth: 1, borderTopColor: '#E2E8F0', paddingBottom: Platform.OS === 'ios' ? 20 : 0, flexDirection: 'row', height: Platform.OS === 'ios' ? 85 : 65, alignItems: 'center', justifyContent: 'space-between', paddingHorizontal: 10 },
    dummyTab: { flex: 1, alignItems: 'center', justifyContent: 'center', height: '100%' },
    dummyTabLabel: { fontSize: 10, fontWeight: '600', marginTop: 4, color: '#94A3B8' },
    dummyTabCenter: { flex: 1, alignItems: 'center' },
    dummyTabCenterInner: { width: 56, height: 56, borderRadius: 28, backgroundColor: '#2563EB', alignItems: 'center', justifyContent: 'center', marginTop: -35, shadowColor: '#2563EB', shadowOffset: {width:0, height:4}, shadowOpacity:0.3, shadowRadius:8, elevation: 5 },
});
