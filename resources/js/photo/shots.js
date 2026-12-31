const cabinTitle = {
  otobus: "Yolcu salonu",
  midibus: "Yolcu salonu",
  minibus: "Yolcu salonu",
  panelvan: "Yük bölümü / arka kabin",
  otomobil: "Arka koltuklar"
};
const luggageTitle = {
  otobus: "Bagaj gözleri",
  midibus: "Bagaj bölümü",
  minibus: "Bagaj / arka kapak",
  panelvan: "Arka kapak açık",
  otomobil: "Bagaj"
};
/** Çekim sırası: önce aracın etrafında bir tur, sonra iç mekân. Türler VehicleImage::GUIDED ile aynıdır. */
export function shotsFor(type) {
  return [
    { kind: "front", title: "Ön görünüm", hint: "Aracın tam karşısına geçin, aracın önü çizgileri doldursun.", view: "front", exterior: true },
    { kind: "front_left", title: "Sol ön çapraz", hint: "Sol ön köşeye geçin: ön yüz ve sol yan birlikte görünsün.", view: "fl", exterior: true },
    { kind: "left_side", title: "Sol yan", hint: "Aracın sol yanına, ortasının karşısına geçin. Araç baştan sona görünsün.", view: "side-left", exterior: true },
    { kind: "rear_left", title: "Sol arka çapraz", hint: "Sol arka köşeye geçin: arka ve sol yan birlikte görünsün.", view: "rl", exterior: true },
    { kind: "rear", title: "Arka görünüm", hint: "Aracın tam arkasına geçin, arka yüz çizgileri doldursun.", view: "rear", exterior: true },
    { kind: "rear_right", title: "Sağ arka çapraz", hint: "Sağ arka köşeye geçin: arka ve sağ yan birlikte görünsün.", view: "rr", exterior: true },
    { kind: "right_side", title: "Sağ yan", hint: "Aracın sağ yanına, ortasının karşısına geçin. Kapılar görünsün.", view: "side-right", exterior: true },
    { kind: "front_right", title: "Sağ ön çapraz", hint: "Sağ ön köşeye geçin: ön yüz ve sağ yan birlikte görünsün.", view: "fr", exterior: true },
    { kind: "dashboard", title: "Gösterge paneli", hint: "Sürücü koltuğunun arkasından direksiyon ve göğüs paneli görünsün.", view: "dash", exterior: false },
    { kind: "odometer", title: "Kilometre göstergesi", hint: "Kontağı açın; kilometre yazısı daire içinde ve okunaklı olsun.", view: "odo", exterior: false },
    { kind: "seats", title: "Ön koltuklar", hint: "Sürücü ve ön yolcu koltukları görünsün.", view: "seats", exterior: false },
    { kind: "cabin", title: cabinTitle[type], hint: "En arkadan ya da kapıdan öne doğru, koltuk sıraları görünsün.", view: "cabin", exterior: false },
    { kind: "luggage", title: luggageTitle[type], hint: "Kapak açık, bagaj içi boş ve aydınlık olsun.", view: "luggage", exterior: false },
    { kind: "engine", title: "Motor bölmesi", hint: "Motor kapağı açık, motor çerçevenin içinde olsun.", view: "engine", exterior: false },
    { kind: "wheel", title: "Lastik ve jant", hint: "Bir ön lastiğe yaklaşın; lastik daireyi doldursun, diş derinliği görünsün.", view: "wheel", exterior: false }
  ];
}
