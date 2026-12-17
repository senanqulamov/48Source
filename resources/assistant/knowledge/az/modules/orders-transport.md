# Nəqliyyat

Daxil olan sifarişlərdən qurulan, daşıyıcıya təyin edilən və çatdırılmaya qədər izlənilən göndərişlər, vaxtında icra və daşıma xərci ilə.

- **Modul:** Sifarişlər və çatdırılma
- **İcazə sahəsi:** Satınalma sifarişləri

## Kim istifadə edə bilər

| Rol | Baxış | Yaratma | Redaktə | Təsdiq |
|---|---|---|---|---|
| İnzibatçı | bəli | bəli | bəli | bəli |
| Alıcı | bəli | bəli | bəli | xeyr |
| Təchizatçı | xeyr | xeyr | xeyr | xeyr |
| Satıcı | xeyr | xeyr | xeyr | xeyr |
| Bazar işçisi | xeyr | xeyr | xeyr | xeyr |
| Təchizatçının sahə işçisi | xeyr | xeyr | xeyr | xeyr |

## Səhifələr

### Nəqliyyat

Daxil olan sifarişlərdən qurulan, daşıyıcıya təyin edilən və çatdırılmaya qədər izlənilən göndərişlər, vaxtında icra və daşıma xərci ilə.

**Burada nə edə bilərsiniz**

- Create a shipment from inbound orders and assign a carrier
- Göndərişi yolda, sonra çatdırılmış kimi işarələ
- Göndərişin daşıma xərcini qeyd et
- Daşıyıcı əlavə et
- Vaxtında çatdırılma və daşıma xərcini gör

Shipments from inbound orders, carriers and on-time delivery.

- **Ünvan:** `/transport`
- **Harada yerləşir:** İnzibatçı: Alış > Nəqliyyat; Alıcı: Tədarük > Nəqliyyat
- **İcazə sahəsi:** Satınalma sifarişləri (baxış)
- **Tablar:** "Göndərişlər", "Daşıyıcılar", "Yük planlaması"
- **Yuxarıdakı göstəricilər:** "Planned", "Yoldadır", "Çatdırılıb", "Vaxtında", "Yük xərci"
- **Cədvəl sütunları:** "Shipment", "Daşıyıcı", "Mode", "Sifarişlər", "Status", "Vaxtında", "Göndərişlər", "Freight", "Sifariş", "Təchizatçı", "Gözlənilir"
- **Düymələr:** "Yeni daşıyıcı", "Göndəriş yarat", "Mark in transit / Mark delivered", "Yadda saxla", "Bağla", "Ləğv et", "Daşıyıcı əlavə et"
- **Səhifədəki bölmələr:** "Inbound orders to ship - Issued but not yet on a shipment", "Bu göndərişdəki sifarişlər"
- **Sahələr:** "Yük dəyəri", "Ad", "Mode", "Kod"
- **Siyahılarda təklif olunan seçimlər:** "Carrier (optional)"

**Pəncərələr və yan panellər**

- Pəncərə "Yeni daşıyıcı" - Açılır: "Yeni daşıyıcı" - Sahələr: "Ad", "Mode", "Kod" - Düymələr: "Ləğv et", "Daşıyıcı əlavə et"

**Göstəriləcək heç nə olmadıqda**

- No shipments: Build a shipment from inbound orders on the Load planning tab.
- No carriers yet: Add a carrier to assign shipments and track performance.

## Necə etməli

### Yeni daşıyıcı

1. Nəqliyyat səhifəsini açın (Alış > Nəqliyyat).
2. "Yeni daşıyıcı" düyməsini seçin.
3. Bu sahələri doldurun: Ad, Mode, Kod.
4. Bitirmək üçün "Daşıyıcı əlavə et" düyməsini seçin.

## Statuslar

Sistemdəki kod: `delivered`, `in_transit`, `planned`

## Görə biləcəyiniz mesajlar

- Shipment updated.

## Tez-tez verilən suallar

Q: Nəqliyyat harada yerləşir?
A: İnzibatçı: menyu Alış > Nəqliyyat. Alıcı: menyu Tədarük > Nəqliyyat.

Q: Nəqliyyat bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Nəqliyyat bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Nəqliyyat bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Nəqliyyat bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı.

Q: Nəqliyyat səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Yeni daşıyıcı", "Göndəriş yarat", "Mark in transit / Mark delivered", "Yadda saxla", "Bağla", "Ləğv et", "Daşıyıcı əlavə et".

Q: Nəqliyyat siyahısı nəyi göstərir?
A: Sütunları: "Shipment", "Daşıyıcı", "Mode", "Sifarişlər", "Status", "Vaxtında", "Göndərişlər", "Freight", "Sifariş", "Təchizatçı", "Gözlənilir".

Q: "Yeni daşıyıcı" pəncərəsindən necə istifadə edim?
A: 1) Nəqliyyat səhifəsini açın (Alış > Nəqliyyat). 2) "Yeni daşıyıcı" düyməsini seçin. 3) Bu sahələri doldurun: Ad, Mode, Kod. 4) Bitirmək üçün "Daşıyıcı əlavə et" düyməsini seçin.
