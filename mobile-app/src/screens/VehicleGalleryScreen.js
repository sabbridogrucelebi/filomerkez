import React, { useState, useEffect, useRef } from 'react';
import { KeyboardAvoidingView, View, Text, StyleSheet, FlatList, TouchableOpacity, ActivityIndicator, Alert, Platform, Modal, TextInput, ScrollView, Linking, Share, Animated } from 'react-native';
import { Image } from 'expo-image';
import { BlurView } from 'expo-blur';
import { SafeAreaView } from 'react-native-safe-area-context';
import Icon from '@expo/vector-icons/MaterialCommunityIcons';
import { useNavigation, useRoute } from '@react-navigation/native';
import { LinearGradient } from 'expo-linear-gradient';
import { Picker } from '@react-native-picker/picker';
import api from '../api/axios';
import * as ImagePicker from 'expo-image-picker';
import * as Clipboard from 'expo-clipboard';
import { EmptyState } from '../components';
import { apiError, ui } from '../components/PlainScreen';

const LINK_STATE = { active: ['Açık', ui.good], expired: ['Süresi doldu', null], revoked: ['İptal edildi', ui.bad], full: ['Sınır doldu', ui.bad] };

export default function VehicleGalleryScreen() {
    const navigation = useNavigation();
    const route = useRoute();
    const { vehicleId, vehicle } = route.params || {};

    const [images, setImages] = useState([]);
    const [uploadLink, setUploadLink] = useState('');
    const [loading, setLoading] = useState(true);
    const [refreshing, setRefreshing] = useState(false);

    // Modal state
    const [uploadModalVisible, setUploadModalVisible] = useState(false);
    const [uploading, setUploading] = useState(false);
    const [selectedImage, setSelectedImage] = useState(null);
    const [imageTitle, setImageTitle] = useState('');
    const [imageType, setImageType] = useState('front');
    const [isFeatured, setIsFeatured] = useState(false);
    const [types, setTypes] = useState({ front: 'Ön görünüm', other: 'Diğer' });

    // Süreli çekim bağlantıları
    const [linksOpen, setLinksOpen] = useState(false);
    const [links, setLinks] = useState([]);
    const [days, setDays] = useState(7);
    const [note, setNote] = useState('');
    const [linkBusy, setLinkBusy] = useState(false);

    useEffect(() => {
        fetchGallery();
    }, []);

    const fetchGallery = async (isRefreshing = false) => {
        try {
            if (!isRefreshing) setLoading(true);
            const response = await api.get(`/v1/vehicles/${vehicleId}/gallery`);
            if (response.data && response.data.data) {
                setImages(response.data.data.images || []);
                setUploadLink(response.data.data.driver_upload_link || '');
                if (response.data.data.types) setTypes(response.data.data.types);
            }
        } catch (e) {
            console.error('Fetch gallery error:', e);
        } finally {
            setLoading(false);
            setRefreshing(false);
        }
    };

    const linkCall = async (method, path = '', body) => {
        setLinkBusy(true);
        try { setLinks((await api({ method, url: `/v1/vehicles/${vehicleId}/photo-links${path}`, data: body })).data.data); return true; }
        catch (e) { Alert.alert('Yapılamadı', apiError(e, 'Bağlantınızı kontrol edip tekrar deneyin.')); return false; }
        finally { setLinkBusy(false); }
    };
    const openLinks = () => { setLinksOpen(true); linkCall('get'); };
    const createLink = async () => { if (await linkCall('post', '', { days, note })) setNote(''); };
    const revokeLink = (link) => Alert.alert('Bağlantı iptal edilsin mi?', 'Hemen kapanır. Yüklenen fotoğraflar kalır.', [
        { text: 'Vazgeç', style: 'cancel' },
        { text: 'İptal et', style: 'destructive', onPress: () => linkCall('delete', `/${link.id}`) },
    ]);
    const copyLink = async (link) => { await Clipboard.setStringAsync(link.message); Alert.alert('Kopyalandı', 'Bağlantı mesajı panoya kopyalandı.'); };

    const setAsFeatured = async (imageId) => {
        try {
            setLoading(true);
            await api.post(`/v1/vehicles/${vehicleId}/gallery/${imageId}/featured`);
            fetchGallery();
        } catch (e) {
            Alert.alert('Hata', 'Vitrin resmi ayarlanamadı.');
            setLoading(false);
        }
    };

    const deleteImage = (imageId) => {
        Alert.alert('Emin misiniz?', 'Bu resmi silmek istediğinize emin misiniz?', [
            { text: 'İptal', style: 'cancel' },
            { 
                text: 'Sil', 
                style: 'destructive',
                onPress: async () => {
                    try {
                        setLoading(true);
                        await api.delete(`/v1/vehicles/${vehicleId}/gallery/${imageId}`);
                        fetchGallery();
                    } catch (e) {
                        Alert.alert('Hata', 'Resim silinemedi.');
                        setLoading(false);
                    }
                }
            }
        ]);
    };

    const pickImage = async () => {
        let result = await ImagePicker.launchImageLibraryAsync({
            mediaTypes: ImagePicker.MediaTypeOptions.Images,
            allowsEditing: false,
            quality: 0.8,
        });

        if (!result.canceled) {
            setSelectedImage(result.assets[0]);
        }
    };

    const handleUpload = async () => {
        if (!selectedImage) {
            Alert.alert('Uyarı', 'Lütfen bir resim seçin.');
            return;
        }

        try {
            setUploading(true);
            const formData = new FormData();
            
            let localUri = selectedImage.uri;
            let filename = localUri.split('/').pop();
            let match = /\.(\w+)$/.exec(filename);
            let type = match ? `image/${match[1]}` : `image`;

            formData.append('image', { uri: localUri, name: filename, type });
            formData.append('type', imageType);
            if (imageTitle) formData.append('title', imageTitle);
            formData.append('is_featured', isFeatured ? '1' : '0');

            await api.post(`/v1/vehicles/${vehicleId}/gallery`, formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });

            setUploadModalVisible(false);
            setSelectedImage(null);
            setImageTitle('');
            setIsFeatured(false);
            fetchGallery();
            Alert.alert('Başarılı', 'Resim başarıyla yüklendi.');
        } catch (e) {
            Alert.alert('Hata', 'Resim yüklenirken bir sorun oluştu.');
        } finally {
            setUploading(false);
        }
    };

    const AnimatedGalleryCard = ({ item, index }) => {
        const slideAnim = useRef(new Animated.Value(50)).current;
        const opacityAnim = useRef(new Animated.Value(0)).current;

        useEffect(() => {
            Animated.parallel([
                Animated.timing(opacityAnim, { toValue: 1, duration: 400, delay: index * 100, useNativeDriver: true }),
                Animated.spring(slideAnim, { toValue: 0, friction: 6, tension: 40, delay: index * 100, useNativeDriver: true })
            ]).start();
        }, []);

        return (
            <Animated.View style={{ opacity: opacityAnim, transform: [{ translateY: slideAnim }], marginBottom: 16 }}>
                <View style={s.card}>
                    <View style={s.imageBox}>
                        <Image source={{ uri: item.thumb_url || item.url }} style={s.image} contentFit="cover" transition={500} cachePolicy="disk" />
                        
                        <LinearGradient colors={['rgba(0,0,0,0)', 'rgba(0,0,0,0.9)']} style={StyleSheet.absoluteFillObject} />
                        
                        <View style={s.cardOverlayContent}>
                            <View style={s.overlayTop}>
                                {item.is_featured ? (
                                    <View style={s.featuredBadge}>
                                        <Icon name="star" size={12} color="#F59E0B" />
                                        <Text style={s.featuredTxt}>VİTRİN</Text>
                                    </View>
                                ) : <View/>}
                                <BlurView intensity={40} tint="dark" style={[s.sourceBadge, { overflow: 'hidden' }]}>
                                    <Icon name={item.source === 'driver' ? 'steering' : 'account-cog'} size={10} color={item.source === 'driver' ? '#60A5FA' : '#94A3B8'} />
                                    <Text style={[s.sourceTxt, { color: item.source === 'driver' ? '#60A5FA' : '#94A3B8' }]}>{item.source === 'driver' ? 'Bağlantı' : 'Manuel'}</Text>
                                </BlurView>
                            </View>
                            
                            <View style={s.overlayBottom}>
                                <Text style={s.imgTitleOverlay} numberOfLines={1}>{item.title || item.type}</Text>
                                <Text style={s.imgSubOverlay}>{new Date(item.created_at).toLocaleDateString('tr-TR')}</Text>
                            </View>
                        </View>
                    </View>
                    
                    <BlurView intensity={30} tint="dark" style={s.actionRow}>
                        {!item.is_featured && (
                            <TouchableOpacity style={s.actionBtn} onPress={() => setAsFeatured(item.id)}>
                                <Icon name="star-outline" size={16} color="#FBBF24" />
                                <Text style={[s.actionBtnText, { color: '#FCD34D' }]}>Vitrin Yap</Text>
                            </TouchableOpacity>
                        )}
                        <TouchableOpacity style={[s.actionBtn, item.is_featured && {marginLeft: 'auto'}]} onPress={() => Linking.openURL(item.url)}>
                            <Icon name="cloud-download-outline" size={16} color="#34D399" />
                            <Text style={[s.actionBtnText, {color: '#34D399'}]}>İndir</Text>
                        </TouchableOpacity>
                        <TouchableOpacity style={s.actionBtn} onPress={() => Share.share({ message: `Araç Görseli: ${item.url}` })}>
                            <Icon name="share-variant-outline" size={16} color="#38BDF8" />
                            <Text style={[s.actionBtnText, {color: '#38BDF8'}]}>Paylaş</Text>
                        </TouchableOpacity>
                        <TouchableOpacity style={[s.actionBtn, !item.is_featured && {marginLeft: 'auto'}]} onPress={() => deleteImage(item.id)}>
                            <Icon name="trash-can-outline" size={16} color="#F87171" />
                            <Text style={[s.actionBtnText, {color: '#F87171'}]}>Sil</Text>
                        </TouchableOpacity>
                    </BlurView>
                </View>
            </Animated.View>
        );
    };

    const renderImageCard = ({ item, index }) => <AnimatedGalleryCard item={item} index={index} />;

    const renderHeader = () => (
        <View style={s.listHeader}>
            {/* Rehberli çekim ve süreli bağlantı (web'deki Fotoğraflar sekmesiyle aynı) */}
            <View style={[ui.card, { marginBottom: 24 }]}>
                <Text style={ui.strong}>Fotoğraf çektir</Text>
                <Text style={ui.muted}>Ekrandaki araç çizgileri her açıyı sırayla gösterir, araç oturunca fotoğraf kendiliğinden çekilir.</Text>
                <View style={[ui.row, { marginTop: 14 }]}>
                    <TouchableOpacity style={[ui.button, { flex: 1, marginTop: 0 }]} disabled={!uploadLink} onPress={() => Linking.openURL(uploadLink)}><Text style={ui.buttonText}>Şimdi çek</Text></TouchableOpacity>
                    <TouchableOpacity style={[ui.button, { flex: 1, marginTop: 0, backgroundColor: 'rgba(118,118,128,0.24)' }]} onPress={openLinks}><Text style={ui.buttonText}>Bağlantı gönder</Text></TouchableOpacity>
                </View>
            </View>

            <View style={s.sectionHeader}>
                <Text style={s.sectionTitle}>Araç Resimleri</Text>
                <Text style={s.sectionSubtitle}>Toplam {images.length} görsel</Text>
            </View>
        </View>
    );

    return (
        <SafeAreaView style={s.container} edges={['top']}>
            <View style={{ backgroundColor: 'transparent', zIndex: 10, paddingBottom: 12 }}>
                <View style={s.header}>
                    <TouchableOpacity onPress={() => navigation.goBack()} style={s.backBtn}>
                        <Icon name="chevron-left" size={26} color="#F8FAFC" />
                    </TouchableOpacity>
                    <View style={s.headerCenter}>
                        <Text style={s.headerTitle}>Araç Galerisi</Text>
                        <Text style={s.headerSubtitle}>{vehicle?.plate || 'Görseller'}</Text>
                    </View>
                    <TouchableOpacity style={s.addHeaderBtn} onPress={() => setUploadModalVisible(true)}>
                        <Icon name="plus" size={24} color="#fff" style={{ textShadowColor: 'rgba(255,255,255,0.5)', textShadowRadius: 8 }} />
                    </TouchableOpacity>
                </View>
            </View>

            {loading && !refreshing ? (
                <View style={s.loader}><ActivityIndicator size="large" color="#4F46E5" /></View>
            ) : (
                <FlatList
                    data={images}
                    keyExtractor={(i) => i.id.toString()}
                    renderItem={renderImageCard}
                    ListHeaderComponent={renderHeader}
                    contentContainerStyle={s.listContent}
                    ListEmptyComponent={<EmptyState icon="image-off-outline" title="Görsel Bulunamadı" message="Bu araca ait henüz hiç resim yüklenmemiş." />}
                />
            )}

            <Modal visible={linksOpen} transparent animationType="slide" onRequestClose={() => setLinksOpen(false)}>
                <KeyboardAvoidingView style={ui.backdrop} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
                    <View style={ui.sheet}>
                        <Text style={ui.title}>Fotoğraf çektirme bağlantısı</Text>
                        <ScrollView keyboardShouldPersistTaps="handled">
                            <Text style={ui.muted}>Bağlantıyı şoföre gönderin, giriş yapması gerekmez. Fotoğraflar doğrudan bu araca yüklenir.</Text>
                            <Text style={ui.label}>Kaç gün geçerli olsun?</Text>
                            <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
                                {[1, 3, 7, 14, 30].map((d) => <TouchableOpacity key={d} style={[ui.chip, days === d && ui.chipOn]} onPress={() => setDays(d)}><Text style={ui.chipText}>{d} gün</Text></TouchableOpacity>)}
                            </View>
                            <Text style={ui.label}>Not (isteğe bağlı)</Text>
                            <TextInput style={ui.input} value={note} onChangeText={setNote} maxLength={160} placeholder="Gündüz ışığında çekin" placeholderTextColor="#98989F" />
                            <TouchableOpacity style={ui.button} onPress={createLink} disabled={linkBusy}>{linkBusy ? <ActivityIndicator color="#FFF" /> : <Text style={ui.buttonText}>Yeni bağlantı oluştur</Text>}</TouchableOpacity>
                            {links.map((link) => (
                                <View key={link.id} style={{ paddingVertical: 14 }}>
                                    <View style={ui.row}><Text style={[ui.strong, { flex: 1 }]}>{link.uploads} fotoğraf</Text><Text style={[ui.value, LINK_STATE[link.status]?.[1]]}>{LINK_STATE[link.status]?.[0]}</Text></View>
                                    <Text style={ui.muted}>{[`Son: ${link.expires_at}`, link.note].filter(Boolean).join(' · ')}</Text>
                                    {link.status === 'active' && (
                                        <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginTop: 10 }}>
                                            <TouchableOpacity style={[ui.chip, ui.chipOn]} onPress={() => Linking.openURL(`https://wa.me/?text=${encodeURIComponent(link.message)}`)}><Text style={ui.chipText}>WhatsApp</Text></TouchableOpacity>
                                            <TouchableOpacity style={ui.chip} onPress={() => Share.share({ message: link.message })}><Text style={ui.chipText}>Paylaş</Text></TouchableOpacity>
                                            <TouchableOpacity style={ui.chip} onPress={() => copyLink(link)}><Text style={ui.chipText}>Kopyala</Text></TouchableOpacity>
                                            <TouchableOpacity style={[ui.chip, ui.danger]} onPress={() => revokeLink(link)}><Text style={[ui.chipText, ui.bad]}>İptal et</Text></TouchableOpacity>
                                        </View>
                                    )}
                                </View>
                            ))}
                            <TouchableOpacity style={{ padding: 14, alignItems: 'center' }} onPress={() => setLinksOpen(false)}><Text style={ui.muted}>Kapat</Text></TouchableOpacity>
                        </ScrollView>
                    </View>
                </KeyboardAvoidingView>
            </Modal>

            {/* Upload Modal */}
            <Modal visible={uploadModalVisible} animationType="slide" transparent={true} onRequestClose={() => setUploadModalVisible(false)}>
                <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : 'height'} style={s.modalOverlay}>
                    <View style={s.modalContent}>
                        <View style={s.modalHeader}>
                            <Text style={s.modalTitle}>Yeni Resim Yükle</Text>
                            <TouchableOpacity onPress={() => setUploadModalVisible(false)} style={s.modalClose}>
                                <Icon name="close" size={24} color="#64748B" />
                            </TouchableOpacity>
                        </View>
                        
                        <ScrollView style={{ padding: 20 }}>
                            <Text style={s.inputLabel}>RESİM TİPİ *</Text>
                            <View style={s.pickerContainer}>
                                <Picker selectedValue={imageType} onValueChange={(itemValue) => setImageType(itemValue)} style={s.picker}>
                                    {Object.entries(types).map(([key, label]) => <Picker.Item key={key} label={label} value={key} />)}
                                </Picker>
                            </View>

                            <Text style={[s.inputLabel, { marginTop: 16 }]}>RESİM BAŞLIĞI / AÇIKLAMA</Text>
                            <TextInput 
                                value={imageTitle}
                                onChangeText={setImageTitle}
                                placeholder="Örn: Ön tamponda hafif çizik"
                                style={s.inputBox}
                            />

                            <Text style={[s.inputLabel, { marginTop: 16 }]}>RESİM DOSYASI *</Text>
                            <TouchableOpacity style={s.uploadArea} onPress={pickImage}>
                                {selectedImage ? (
                                    <Image source={{ uri: selectedImage.uri }} style={s.previewImage} contentFit="cover" />
                                ) : (
                                    <View style={s.uploadAreaPlaceholder}>
                                        <Icon name="image-plus" size={40} color="#94A3B8" />
                                        <Text style={s.uploadAreaText}>Kameradan veya Galeriden Seç</Text>
                                    </View>
                                )}
                            </TouchableOpacity>

                            <TouchableOpacity 
                                style={[s.checkboxRow, {marginTop: 16}]} 
                                onPress={() => setIsFeatured(!isFeatured)}
                                activeOpacity={0.7}
                            >
                                <View style={[s.checkbox, isFeatured && s.checkboxActive]}>
                                    {isFeatured && <Icon name="check" size={14} color="#fff" />}
                                </View>
                                <Text style={s.checkboxText}>Bu resmi vitrin (ana) resim yap</Text>
                            </TouchableOpacity>

                            <TouchableOpacity style={[s.saveBtn, uploading && { opacity: 0.7 }]} onPress={handleUpload} disabled={uploading}>
                                {uploading ? <ActivityIndicator color="#fff" /> : <Text style={s.saveBtnText}>Resmi Yükle</Text>}
                            </TouchableOpacity>
                            <View style={{ height: 40 }} />
                        </ScrollView>
                    </View>
                </KeyboardAvoidingView>
            </Modal>
        </SafeAreaView>
    );
}

const s = StyleSheet.create({
    container: { flex: 1, backgroundColor: '#000000' },
    loader: { flex: 1, justifyContent: 'center', alignItems: 'center' },
    
    header: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', paddingHorizontal: 16, paddingTop: Platform.OS === 'ios' ? 44 : 24 },
    backBtn: { width: 40, height: 40, borderRadius: 12, backgroundColor: 'rgba(255,255,255,0.1)', alignItems: 'center', justifyContent: 'center' },
    headerCenter: { flex: 1, alignItems: 'center' },
    headerTitle: { fontSize: 18, fontWeight: '800', color: '#F8FAFC', textShadowColor: 'rgba(255,255,255,0.2)', textShadowRadius: 10 },
    headerSubtitle: { fontSize: 13, color: '#94A3B8', marginTop: 2, fontWeight: '500' },
    addHeaderBtn: { width: 40, height: 40, borderRadius: 12, backgroundColor: 'rgba(139, 92, 246, 0.2)', borderWidth: 1, borderColor: '#8B5CF6', alignItems: 'center', justifyContent: 'center', shadowColor: '#8B5CF6', shadowOffset: { width: 0, height: 4 }, shadowOpacity: 0.8, shadowRadius: 10, elevation: 8 },

    listContent: { padding: 16, paddingBottom: 100 },
    listHeader: { marginBottom: 20 },


    sectionHeader: { marginBottom: 12 },
    sectionTitle: { fontSize: 18, fontWeight: '800', color: '#F8FAFC' },
    sectionSubtitle: { fontSize: 13, color: '#94A3B8', marginTop: 2 },

    card: { borderRadius: 24, overflow: 'hidden', marginBottom: 16, borderWidth: 1, borderColor: 'rgba(255,255,255,0.05)', shadowColor: '#000', shadowOffset: { width: 0, height: 10 }, shadowOpacity: 0.3, shadowRadius: 15, elevation: 5 },
    imageBox: { height: 200, width: '100%', position: 'relative' },
    image: { width: '100%', height: '100%' },
    cardOverlayContent: { position: 'absolute', inset: 0, padding: 16, justifyContent: 'space-between' },
    overlayTop: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'flex-start' },
    featuredBadge: { flexDirection: 'row', alignItems: 'center', backgroundColor: 'rgba(245, 158, 11, 0.2)', borderWidth: 1, borderColor: '#F59E0B', paddingHorizontal: 8, paddingVertical: 4, borderRadius: 8, gap: 4 },
    featuredTxt: { color: '#FCD34D', fontSize: 10, fontWeight: '800', letterSpacing: 0.5 },
    sourceBadge: { flexDirection: 'row', alignItems: 'center', paddingHorizontal: 8, paddingVertical: 4, borderRadius: 8, gap: 4, borderWidth: 1, borderColor: 'rgba(255,255,255,0.1)' },
    sourceTxt: { fontSize: 10, fontWeight: '700' },
    overlayBottom: { marginTop: 'auto' },
    imgTitleOverlay: { color: '#fff', fontSize: 18, fontWeight: '800', textShadowColor: 'rgba(0,0,0,0.8)', textShadowOffset: {width: 0, height: 2}, textShadowRadius: 6 },
    imgSubOverlay: { color: 'rgba(255,255,255,0.7)', fontSize: 12, fontWeight: '500', marginTop: 4 },
    
    actionRow: { flexDirection: 'row', padding: 12, borderTopWidth: 1, borderColor: 'rgba(255,255,255,0.05)' },
    actionBtn: { flexDirection: 'row', alignItems: 'center', paddingHorizontal: 12, paddingVertical: 6, borderRadius: 8, backgroundColor: 'rgba(255,255,255,0.05)', borderWidth: 1, borderColor: 'rgba(255,255,255,0.1)', gap: 6, marginRight: 6 },
    actionBtnText: { fontSize: 12, fontWeight: '700' },

    modalOverlay: { flex: 1, backgroundColor: 'rgba(15,23,42,0.8)', justifyContent: 'flex-end' },
    modalContent: { backgroundColor: '#fff', borderTopLeftRadius: 32, borderTopRightRadius: 32, height: '85%' },
    modalHeader: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', padding: 24, borderBottomWidth: 1, borderColor: '#F1F5F9' },
    modalTitle: { fontSize: 18, fontWeight: '800', color: '#0F172A' },
    modalClose: { width: 40, height: 40, borderRadius: 20, backgroundColor: '#F1F5F9', alignItems: 'center', justifyContent: 'center' },
    
    inputLabel: { fontSize: 12, fontWeight: '700', color: '#475569', marginBottom: 8, letterSpacing: 0.5 },
    pickerContainer: { borderWidth: 1, borderColor: '#E2E8F0', borderRadius: 12, backgroundColor: '#fff', overflow: 'hidden' },
    picker: { height: 50, width: '100%' },
    inputBox: { borderWidth: 1, borderColor: '#E2E8F0', borderRadius: 12, backgroundColor: '#fff', paddingHorizontal: 16, paddingVertical: 14, fontSize: 15, color: '#0F172A' },
    
    uploadArea: { height: 160, borderWidth: 2, borderColor: '#E2E8F0', borderStyle: 'dashed', borderRadius: 16, backgroundColor: '#F8FAFC', overflow: 'hidden' },
    uploadAreaPlaceholder: { flex: 1, alignItems: 'center', justifyContent: 'center', gap: 12 },
    uploadAreaText: { fontSize: 14, fontWeight: '600', color: '#64748B' },
    previewImage: { width: '100%', height: '100%', resizeMode: 'cover' },
    
    checkboxRow: { flexDirection: 'row', alignItems: 'center', gap: 10 },
    checkbox: { width: 20, height: 20, borderRadius: 6, borderWidth: 2, borderColor: '#CBD5E1', alignItems: 'center', justifyContent: 'center' },
    checkboxActive: { backgroundColor: '#8B5CF6', borderColor: '#8B5CF6' },
    checkboxText: { fontSize: 14, fontWeight: '500', color: '#475569' },
    
    saveBtn: { backgroundColor: '#8B5CF6', paddingVertical: 16, borderRadius: 16, alignItems: 'center', marginTop: 24, shadowColor: '#8B5CF6', shadowOffset: { width: 0, height: 6 }, shadowopacity: 1, shadowRadius: 10, elevation: 5 },
    saveBtnText: { color: '#fff', fontSize: 16, fontWeight: '800' }
});
