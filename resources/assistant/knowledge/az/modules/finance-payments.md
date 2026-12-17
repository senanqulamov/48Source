# Ödəniş paketləri

Bir gündə birlikdə ödənilən təsdiqlənmiş hesab-fakturalar.

- **Modul:** Maliyyə
- **İcazə sahəsi:** Hesab-fakturalar və qəbullar

## Kim istifadə edə bilər

| Rol | Baxış | Yaratma | Redaktə | Təsdiq |
|---|---|---|---|---|
| İnzibatçı | bəli | bəli | bəli | bəli |
| Alıcı | bəli | bəli | bəli | bəli |
| Təchizatçı | xeyr | xeyr | xeyr | xeyr |
| Satıcı | xeyr | xeyr | xeyr | xeyr |
| Bazar işçisi | xeyr | xeyr | xeyr | xeyr |
| Təchizatçının sahə işçisi | xeyr | xeyr | xeyr | xeyr |

## Səhifələr

### Ödəniş paketləri

Bir gündə birlikdə ödənilən təsdiqlənmiş hesab-fakturalar.

**Burada nə edə bilərsiniz**

- Vaxtı çatmış təsdiqlənmiş hesab-fakturalardan paket yığın
- Başqasının yaratdığı paketi təsdiqləyin
- Bank faylını ixrac edin və paketi ödənilmiş kimi qeyd edin
- Hər təchizatçının bank hesabını və erkən ödəniş endirimini saxlayın

**Məsləhət:** Bank faylı təchizatçı, hesab, məbləğ və istinad olan CSV faylıdır.

- **Ünvan:** `/payment-runs`
- **Harada yerləşir:** İnzibatçı: Maliyyə > Ödəniş paketləri; Alıcı: Maliyyə > Ödəniş paketləri
- **İcazə sahəsi:** Hesab-fakturalar və qəbullar (baxış)
- **Tablar:** "Paketlər", "Rekvizitlər və endirimlər"
- **Cədvəl sütunları:** "Paket", "Ödəniş günü", "Hesab-fakturalar", "Hesab-fakturaların cəmi", "Endirim", "Ödəniləcək", "Status", "Yaradan", "Təchizatçı", "Bank hesabı", "Erkən ödəniş endirimi", "Təchizatçı və hesab-faktura", "Məbləğ", "Hesab-faktura", "Son tarix", "Bu gün üçün endirim"
- **Düymələr:** "Yeni ödəniş paketi", "Redaktə et", "Təsdiqlə", "Bank faylı", "Ödənilmiş kimi qeyd et", "Ləğv et", "Paketi yarat", "Yadda saxla"
- **Səhifədəki bölmələr:** "Bank account and early-payment terms of each supplier - A discount is taken when the run is paid within the given number of days after the invoice date."
- **Sahələr:** "Ödəniş günü", "Bu tarixədək ödənilməli hesab-fakturalar", "Valyuta", "Bank hesabı", "Erkən ödəniş endirimi, %", "Bu gün ərzində ödənildikdə"

**Pəncərələr və yan panellər**

- Pəncərə "Yeni ödəniş paketi" - Sahələr: "Ödəniş günü", "Bu tarixədək ödənilməli hesab-fakturalar", "Valyuta" - Düymələr: "Ləğv et", "Paketi yarat"
- Pəncərə "Ödəniş rekvizitləri" - Sahələr: "Bank hesabı", "Erkən ödəniş endirimi, %", "Bu gün ərzində ödənildikdə" - Düymələr: "Ləğv et", "Yadda saxla"

**Göstəriləcək heç nə olmadıqda**

- No payment run yet: A payment run collects approved invoices that are due, so they are paid in one go.
- No approved invoice is due: Change the date or the currency, or approve invoices first.

**Əməliyyatdan əvvəl verilən suallar**

- Mark … as paid? Every invoice in it becomes Paid.
- Cancel …? Its invoices can go into another run.

## Necə etməli

### Hesab-fakturaların ödəniş paketində ödənilməsi

Təsdiqlənmiş hesab-fakturalar bir paketə yığılır, ikinci şəxs onu təsdiqləyir və bir bank faylı ilə hamısı birlikdə ödənilir.

1. **Alıcı:** "Ödəniş paketləri"ni açın və "Yeni ödəniş paketi" seçin. Ödəniş gününü və valyutanı seçin. Siyahıda vaxtı çatmış təsdiqlənmiş hesab-fakturalar görünür.
2. **Alıcı:** Ödəniləcək hesab-fakturaları işarələyin və "Paketi yarat" seçin. Təchizatçı erkən ödəniş endirimi təklif edirsə və ödəniş günü onun müddətinə düşürsə, endirim çıxılır.
3. **Təsdiqləyən:** Paketi açın və "Təsdiqlə" seçin. Paketi yaradan şəxs onu təsdiqləyə bilməz.
4. **Alıcı:** "Bank faylı" seçin və faylı bankınıza yükləyin. Sonra "Ödənilmiş kimi qeyd et" seçin: paketdəki hər hesab-faktura "Ödənilib" olur.

**Bilmək faydalıdır**

- Paket ödənilməyənə qədər ləğv edilə bilər. Bundan sonra onun hesab-fakturaları başqa paketə daxil edilə bilər.
- Təchizatçıların bank hesabları və erkən ödəniş şərtləri "Ödəniş paketləri"nin ikinci tabında saxlanılır.

### Yeni ödəniş paketi

1. Ödəniş paketləri səhifəsini açın (Maliyyə > Ödəniş paketləri).
2. Bu sahələri doldurun: Ödəniş günü, Bu tarixədək ödənilməli hesab-fakturalar, Valyuta.
3. Bitirmək üçün "Paketi yarat" düyməsini seçin.

### Ödəniş rekvizitləri

1. Ödəniş paketləri səhifəsini açın (Maliyyə > Ödəniş paketləri).
2. Bu sahələri doldurun: Bank hesabı, Erkən ödəniş endirimi, %, Bu gün ərzində ödənildikdə.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

## Statuslar

**Ödəniş paketi**

- **Qaralama**: Yığılıb və ikinci şəxsin təsdiqini gözləyir.
- **Təsdiqlənib**: Təsdiqlənib. Bank faylını ixrac edin və ödəyin.
- **Ödənilib**: Ödənilib. İçindəki hər hesab-faktura "Ödənilib" statusundadır.
- **Ləğv edilib**: Dayandırılıb. Onun hesab-fakturaları başqa paket üçün sərbəstdir.

Sistemdəki kod: `approved`, `draft`, `paid`

## Sistemin tətbiq etdiyi qaydalar

- Ödəniş paketləri ilə işləyə bilməzsiniz.
- Choose the day the run is paid.
- The payment day cannot be in the past.
- Choose at least one approved invoice.
- Only a draft run can be approved.
- A payment run is approved by someone other than the person who created it.
- A paid run cannot be cancelled.
- Approve the run before exporting the bank file.
- Only an approved run can be marked as paid.
- Həm endirimi, həm də günlərin sayını daxil edin, ya da heç birini.
- Endirim 0-dan böyük və ən çox 20 olan faizdir, məsələn 2.
- Günlərin sayı 1 ilə 120 arasındadır.
- Əsas valyuta kimi aktiv valyuta seçin.
- Əsas valyutaya məzənnə lazım deyil: o həmişə 1-dir.
- Aktiv valyuta seçin.
- Məzənnəni sıfırdan böyük, ən çox altı onluq rəqəmli ədəd kimi daxil edin, məsələn 1.7.

## Tez-tez verilən suallar

Q: Ödəniş paketləri harada yerləşir?
A: İnzibatçı: menyu Maliyyə > Ödəniş paketləri. Alıcı: menyu Maliyyə > Ödəniş paketləri.

Q: Ödəniş paketləri bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Ödəniş paketləri bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Ödəniş paketləri bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Ödəniş paketləri bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Ödəniş paketləri səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Yeni ödəniş paketi", "Redaktə et", "Təsdiqlə", "Bank faylı", "Ödənilmiş kimi qeyd et", "Ləğv et", "Paketi yarat", "Yadda saxla".

Q: Ödəniş paketləri siyahısı nəyi göstərir?
A: Sütunları: "Paket", "Ödəniş günü", "Hesab-fakturalar", "Hesab-fakturaların cəmi", "Endirim", "Ödəniləcək", "Status", "Yaradan", "Təchizatçı", "Bank hesabı", "Erkən ödəniş endirimi", "Təchizatçı və hesab-faktura", "Məbləğ", "Hesab-faktura", "Son tarix", "Bu gün üçün endirim".

Q: "Yeni ödəniş paketi" pəncərəsindən necə istifadə edim?
A: 1) Ödəniş paketləri səhifəsini açın (Maliyyə > Ödəniş paketləri). 2) Bu sahələri doldurun: Ödəniş günü, Bu tarixədək ödənilməli hesab-fakturalar, Valyuta. 3) Bitirmək üçün "Paketi yarat" düyməsini seçin.

Q: "Ödəniş rekvizitləri" pəncərəsindən necə istifadə edim?
A: 1) Ödəniş paketləri səhifəsini açın (Maliyyə > Ödəniş paketləri). 2) Bu sahələri doldurun: Bank hesabı, Erkən ödəniş endirimi, %, Bu gün ərzində ödənildikdə. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: ödəniş paketi üçün "Qaralama" statusu nə deməkdir?
A: Yığılıb və ikinci şəxsin təsdiqini gözləyir.

Q: ödəniş paketi üçün "Təsdiqlənib" statusu nə deməkdir?
A: Təsdiqlənib. Bank faylını ixrac edin və ödəyin.

Q: ödəniş paketi üçün "Ödənilib" statusu nə deməkdir?
A: Ödənilib. İçindəki hər hesab-faktura "Ödənilib" statusundadır.

Q: ödəniş paketi üçün "Ləğv edilib" statusu nə deməkdir?
A: Dayandırılıb. Onun hesab-fakturaları başqa paket üçün sərbəstdir.

Q: Bir neçə hesab-fakturanı birdəfəyə necə ödəyim?
A: "Ödəniş paketləri"ni açın, "Yeni ödəniş paketi" seçin, təsdiqlənmiş hesab-fakturaları işarələyin və paketi yaradın. Həmkarınız onu təsdiqləyir, sonra bank faylını ixrac edir və paketi ödənilmiş kimi qeyd edirsiniz.

Q: Ödəniş paketləri bölməsində sistem əməliyyatı niyə rədd edir?
A: Qayda pozulduqda rədd edir. Mesajlar: Ödəniş paketləri ilə işləyə bilməzsiniz. | Choose the day the run is paid. | The payment day cannot be in the past. | Choose at least one approved invoice. | Only a draft run can be approved. | A payment run is approved by someone other than the person who created it. | A paid run cannot be cancelled. | Approve the run before exporting the bank file. | Only an approved run can be marked as paid. | Həm endirimi, həm də günlərin sayını daxil edin, ya da heç birini. | Endirim 0-dan böyük və ən çox 20 olan faizdir, məsələn 2. | Günlərin sayı 1 ilə 120 arasındadır.
