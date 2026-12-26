# Müqavilələr

Sabit qiymətli çərçivə müqavilələri.

- **Modul:** Müqavilələr
- **İcazə sahəsi:** Müqavilələr

## Kim istifadə edə bilər

| Rol | Baxış | Yaratma | Redaktə | Təsdiq |
|---|---|---|---|---|
| İnzibatçı | bəli | bəli | bəli | bəli |
| Alıcı | bəli | bəli | bəli | xeyr |
| Təchizatçı | bəli | xeyr | bəli | xeyr |
| Satıcı | xeyr | xeyr | xeyr | xeyr |
| Bazar işçisi | xeyr | xeyr | xeyr | xeyr |
| Təchizatçının sahə işçisi | xeyr | xeyr | xeyr | xeyr |

## Səhifələr

### Müqavilələr

Framework agreements with fixed prices. Place release orders against them instead of running a new request each time. … Agreements your company holds, and the release orders placed on them.

Sabit qiymətli çərçivə müqavilələri.

**Burada nə edə bilərsiniz**

- Müqavilə yaradın və aktivləşdirin
- Onun əsasında çağırış sifarişləri verin
- Müqaviləni sifariş üzrə limitlə kataloqa açın
- Müqavilənin nə qədərinin istifadə olunduğuna və nə vaxt bitdiyinə baxın

Sabit qiymətli çərçivə müqavilələri. Onlar üzrə çağırış sifarişi verin.

- **Ünvan:** `/contracts`
- **Harada yerləşir:** İnzibatçı: Müqavilələr > Müqavilələr; Alıcı: Tədarük > Müqavilələr; Təchizatçı: Şirkət > Müqavilələr
- **İcazə sahəsi:** Müqavilələr (baxış)
- **Yuxarıdakı göstəricilər:** "Aktiv müqavilələr", "Expiring soon (end within 60 days)", "Expired (renew or close)", "Released so far (on active contracts)"
- **Cədvəl sütunları:** "İstinad", "Müqavilə", "Status", "Müddət", "İstifadə edilib"
- **Axtarış sahəsi:** "İstinad, başlıq və ya təchizatçı üzrə axtar"
- **Düymələr:** "Yeni müqavilə"

**Göstəriləcək heç nə olmadıqda**

- No contracts yet: Create a contract to agree prices once and order many times. … Contracts appear here when a buyer activates one with your company.

### Edit  … New contract

Qiymət siyahısını, müddəti və istəyə görə dəyər həddini razılaşdırın. Müqavilə qaralama kimi başlayır.

- **Ünvan:** `/contracts/create`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** Müqavilələr (baxış), Müqavilələr (yaratma)
- **Cədvəl sütunları:** "#", "Mal", "Vahid", "Vahid qiymət"
- **Düymələr:** "İmtina et", "Mal əlavə et", "Remove item …", "Qaralamanı yadda saxla"
- **Səhifədəki bölmələr:** "Razılaşma", "Price list - Fixed unit prices for the whole period"
- **Sahələr:** "Başlıq", "Təchizatçı", "Dəyər həddi", "Başlama tarixi", "Bitmə tarixi", "Valyuta", "Ödəniş şərtləri", "Şərtlər və qeydlər"
- **Siyahılarda təklif olunan seçimlər:** "Təchizatçı seçin"

### Müqavilə

- **Ünvan:** `/contracts/{number}`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** Müqavilələr (baxış)
- **Tablar:** "İcmal", "Proses", "Qiymət siyahısı", "Çağırış sifarişləri", "Sənədlər", "Əlavə razılaşmalar", "Şərtlər", "Tarixçə"
- **Cədvəl sütunları:** "Mal", "Vahid", "Vahid qiymət", "Miqdar", "Cəmi", "Sənəd", "Növ", "Versiya", "Yüklənib", "Ölçü", "Nə dəyişir", "Before / Now", "Since / New", "İndiki qiymət", "Yeni qiymət"
- **Düymələr:** "Redaktə et", "Aktivləşdir", "In the catalogue / Open to the catalogue", "Xitam ver", "Çağırış sifarişi", "Order …", "Qəbul et", "Ləğv et", "Çatdırılmanı təsdiqlə", "Sənəd yüklə", "Yüklə", "Təsdiqlə", "Yeni versiya", "Versiyanı sil", "Müqaviləyə əlavə et", "Əlavə razılaşmanı ləğv et", "Qüvvəyə mindir", "Şablondan istifadə et", "Yadda saxla", "Çağırış sifarişini göndər", "Yüklə", "Qaralama kimi saxla", "Şablonları aç", "Bu mətndən istifadə et", "Saxla"
- **Sahələr:** "Bir nəfərin bir dəfəyə sifariş edə biləcəyi ən böyük məbləğ", "Lazım olan tarix", "Təchizatçıya qeyd", "Fayl", "Başlıq", "Növ", "Qeyd", "Müqaviləyə nə üçün əlavə edilir", "Bitmə tarixi", "Ödəniş şərtləri", "Hədd", "Şablon", "Parolunuz", "Səbəb"
- **Siyahılarda təklif olunan seçimlər:** "Şablon seçin"

**Pəncərələr və yan panellər**

- Pəncərə "Kataloq" - Sahələr: "Bir nəfərin bir dəfəyə sifariş edə biləcəyi ən böyük məbləğ" - Düymələr: "Ləğv et", "Yadda saxla"
- Pəncərə "Yeni çağırış sifarişi" - Açılır: "Çağırış sifarişi" - Sahələr: "Lazım olan tarix", "Təchizatçıya qeyd" - Düymələr: "Ləğv et", "Çağırış sifarişini göndər"
- Pəncərə "Upload a new version … Upload document" - Sahələr: "Fayl", "Başlıq", "Növ", "Qeyd" - Düymələr: "Ləğv et", "Yüklə"
- Pəncərə "Edit amendment … Amend contract" - Sahələr: "Müqaviləyə nə üçün əlavə edilir", "Bitmə tarixi", "Ödəniş şərtləri", "Hədd" - Düymələr: "Ləğv et", "Qaralama kimi saxla", "Qüvvəyə mindir"
- Pəncərə "Şablondan istifadə et" - Sahələr: "Şablon" - Düymələr: "Şablonları aç", "Ləğv et", "Bu mətndən istifadə et"
- Pəncərə "Bu sənədi təsdiqlə" - Sahələr: "Parolunuz" - Düymələr: "Ləğv et", "Təsdiqlə"
- Pəncərə "Bu müqaviləyə xitam verilsin?" - Açılır: "Xitam ver" - Sahələr: "Səbəb" - Düymələr: "Saxla", "Xitam ver"

**Göstəriləcək heç nə olmadıqda**

- No release orders yet: A release order calls off quantities at the contract prices.
- No documents yet: Upload the draft, the signed copy and annexes. Every new version is kept. … The buyer has not shared a signed copy or an annex yet.
- No amendments: An amendment changes the end date, the ceiling, the payment terms or prices of a contract in force, and keeps what it said before.
- No templates yet: Templates are built from clauses on the Contract documents page.

**Əməliyyatdan əvvəl verilən suallar**

- Bu müqavilə aktivləşdirilsin? Təchizatçıya məlumat verilir və qiymət siyahısı sabitlənir.
- Cancel …? Its value goes back to the contract.
- Sənədin bu versiyası silinsin?
- Bu əlavə ləğv edilsin? Müqavilə olduğu kimi qalır.
- Bu əlavə qüvvəyə minsin? Təchizatçıya məlumat verilir və çağırış sifarişləri yeni dəyərlərdən istifadə edir.

**Səhifədəki qeydlər**

- Bu templə hədd müqavilə bitməzdən əvvəl tükənəcək. Həddi əlavə razılaşma ilə artırın və ya yeni sorğu planlaşdırın.
- Müqavilə planlaşdırılandan xeyli az istifadə olunur. Sifarişlərin ondan kənar verilib-verilmədiyini yoxlayın.
- Terminated. …
- Ends …. Start the renewal or a new request in time.
- Təchizatçı imzalanmış nüsxələri və əlavələri görür. Qaralamalar və digər sənədlər sizdə qalır.
- Hər iki tərəf imzalanmış nüsxəni və ya əlavəni burada öz parolu ilə təsdiqləyə bilər. Təsdiq adı, vaxtı və faylın barmaq izini qeyd edir. Bu, gücləndirilmiş elektron imza deyil.
- Bu, 48Source daxilində təsdiqdir. Bu, gücləndirilmiş elektron imza deyil. Qanunun tələb etdiyi hallarda kağız və ya gücləndirilmiş imzalı nüsxəni saxlayın.

**Hər sahədə nə olmalıdır**

- `file: required|file|mimes:`

### Edit  … New contract

Qiymət siyahısını, müddəti və istəyə görə dəyər həddini razılaşdırın. Müqavilə qaralama kimi başlayır.

- **Ünvan:** `/contracts/{number}/edit`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** Müqavilələr (baxış), Müqavilələr (redaktə)
- **Cədvəl sütunları:** "#", "Mal", "Vahid", "Vahid qiymət"
- **Düymələr:** "İmtina et", "Mal əlavə et", "Remove item …", "Qaralamanı yadda saxla"
- **Səhifədəki bölmələr:** "Razılaşma", "Price list - Fixed unit prices for the whole period"
- **Sahələr:** "Başlıq", "Təchizatçı", "Dəyər həddi", "Başlama tarixi", "Bitmə tarixi", "Valyuta", "Ödəniş şərtləri", "Şərtlər və qeydlər"
- **Siyahılarda təklif olunan seçimlər:** "Təchizatçı seçin"

## Necə etməli

### Müqavilələr və çağırış sifarişləri

Müqavilə bir təchizatçı ilə qiymətləri müəyyən müddətə sabitləyir. Sonra hər dəfə yeni sorğu açmadan onun əsasında sifariş verirsiniz.

1. **Alıcı:** "Müqavilələr"i açın və müqavilə yaradın: təchizatçı, başlama və bitmə tarixi, razılaşdırılmış qiymətləri ilə mallar.
2. **Alıcı:** Müqaviləni aktivləşdirin. Bundan sonra təchizatçı onu görür.
3. **Alıcı:** Mal lazım olanda müqavilə səhifəsində çağırış sifarişi verin: malları və miqdarları seçin. Qiymətlər müqavilədən gəlir.
4. **Təchizatçı:** Çağırış sifarişini müqavilə səhifəsində qəbul edin. O, satınalma sifarişinə çevrilir; onu hər hansı digər sifariş kimi göndərir və hesab-faktura yazırsınız.
5. **Alıcı:** Həmin satınalma sifarişində mal qəbulunu qeyd edin. Hər şey çatanda çağırış sifarişi "Çatdırılıb" göstərir, hesab-faktura isə adi qaydada yoxlanılır və ödənilir.

**Bilmək faydalıdır**

- Bitmə tarixinə çatan müqavilənin statusu "Müddəti bitib" olur. Onu vaxtından əvvəl də ləğv etmək olar.
- Kataloqa açılmış müqavilə həmkarlara onun mallarını müqavilə qiymətləri ilə özləri sifariş etməyə imkan verir.

### Kataloq

1. Müqavilə səhifəsini açın.
2. Bu sahələri doldurun: Bir nəfərin bir dəfəyə sifariş edə biləcəyi ən böyük məbləğ.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

### Yeni çağırış sifarişi

1. Müqavilə səhifəsini açın.
2. "Çağırış sifarişi" düyməsini seçin.
3. Bu sahələri doldurun: Lazım olan tarix, Təchizatçıya qeyd.
4. Bitirmək üçün "Çağırış sifarişini göndər" düyməsini seçin.

### Upload a new version … Upload document

1. Müqavilə səhifəsini açın.
2. Bu sahələri doldurun: Fayl, Başlıq, Növ, Qeyd.
3. Bitirmək üçün "Yüklə" düyməsini seçin.

### Edit amendment … Amend contract

1. Müqavilə səhifəsini açın.
2. Bu sahələri doldurun: Müqaviləyə nə üçün əlavə edilir, Bitmə tarixi, Ödəniş şərtləri, Hədd.
3. Bitirmək üçün "Qüvvəyə mindir" düyməsini seçin.

### Şablondan istifadə et

1. Müqavilə səhifəsini açın.
2. Bu sahələri doldurun: Şablon.
3. Bitirmək üçün "Bu mətndən istifadə et" düyməsini seçin.

### Bu sənədi təsdiqlə

1. Müqavilə səhifəsini açın.
2. Bu sahələri doldurun: Parolunuz.
3. Bitirmək üçün "Təsdiqlə" düyməsini seçin.

### Bu müqaviləyə xitam verilsin?

1. Müqavilə səhifəsini açın.
2. "Xitam ver" düyməsini seçin.
3. Bu sahələri doldurun: Səbəb.
4. Bitirmək üçün "Xitam ver" düyməsini seçin.

## Statuslar

**Müqavilə**

- **Qaralama**: Hazırlanır.
- **Aktiv**: Qüvvədədir. Çağırış sifarişləri vermək olar.
- **Müddəti bitib**: Bitmə tarixi keçib.
- **Xitam verilib**: Vaxtından əvvəl bitirilib.

Sistemdəki kod: `active`, `delivered`, `draft`, `expired`

## Sistemin tətbiq etdiyi qaydalar

- Yalnız qaralama müqavilə redaktə edilə bilər.
- Təchizatçı seçin.
- Yalnız aktiv təchizatçının müqaviləsi ola bilər.
- Müqaviləyə başlıq verin.
- Bitmə tarixi başlama tarixi ilə eyni və ya ondan sonra olmalıdır.
- Dəyər həddi düzgün məbləğ deyil.
- Dəyər həddi sıfırdan böyük olmalı və ya hədsiz üçün boş saxlanmalıdır.
- The price of item … is not a valid amount.
- Item … needs a name and a price above zero.
- Ən azı bir qiymətli mal əlavə edin.
- Yalnız qaralama müqavilə aktivləşdirilə bilər.
- Bitmə tarixi artıq keçmişdədir.
- Yalnız aktiv müqaviləyə xitam verilə bilər.
- Ən azı 10 simvoldan ibarət səbəb yazın.
- Çağırış sifarişləri yalnız aktiv müqavilə üzrə verilə bilər.
- Bu gün müqavilə müddətindən kənardır.
- The quantity for "…" is not a number.
- The quantity for "…" cannot be negative.
- Ən azı bir mal üçün miqdar daxil edin.
- This release of
- Bu çağırış sifarişini həmin addıma siz keçirə bilməzsiniz.
- Bu sifariş artıq bir müqaviləyə aiddir.
- A contract can be started from an order once it is delivered.
- The supplier of this order is not active.

## Görə biləcəyiniz mesajlar

- Release order … sent to the supplier.
- Şablon seçin.

## Tez-tez verilən suallar

Q: Müqavilələr harada yerləşir?
A: İnzibatçı: menyu Müqavilələr > Müqavilələr. Alıcı: menyu Tədarük > Müqavilələr. Təchizatçı: menyu Şirkət > Müqavilələr.

Q: Müqavilələr bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı, Alıcı, Təchizatçı.

Q: Müqavilələr bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Müqavilələr bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı, Alıcı, Təchizatçı.

Q: Müqavilələr bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı.

Q: Müqavilələr səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Yeni müqavilə".

Q: Müqavilələr siyahısı nəyi göstərir?
A: Sütunları: "İstinad", "Müqavilə", "Status", "Müddət", "İstifadə edilib".

Q: Edit  … New contract səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "İmtina et", "Mal əlavə et", "Remove item …", "Qaralamanı yadda saxla".

Q: Edit  … New contract siyahısı nəyi göstərir?
A: Sütunları: "#", "Mal", "Vahid", "Vahid qiymət".

Q: Müqavilə səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Redaktə et", "Aktivləşdir", "In the catalogue / Open to the catalogue", "Xitam ver", "Çağırış sifarişi", "Order …", "Qəbul et", "Ləğv et", "Çatdırılmanı təsdiqlə", "Sənəd yüklə", "Yüklə", "Təsdiqlə", "Yeni versiya", "Versiyanı sil", "Müqaviləyə əlavə et", "Əlavə razılaşmanı ləğv et", "Qüvvəyə mindir", "Şablondan istifadə et", "Yadda saxla", "Çağırış sifarişini göndər", "Yüklə", "Qaralama kimi saxla", "Şablonları aç", "Bu mətndən istifadə et", "Saxla".

Q: Müqavilə siyahısı nəyi göstərir?
A: Sütunları: "Mal", "Vahid", "Vahid qiymət", "Miqdar", "Cəmi", "Sənəd", "Növ", "Versiya", "Yüklənib", "Ölçü", "Nə dəyişir", "Before / Now", "Since / New", "İndiki qiymət", "Yeni qiymət".

Q: "Kataloq" pəncərəsindən necə istifadə edim?
A: 1) Müqavilə səhifəsini açın. 2) Bu sahələri doldurun: Bir nəfərin bir dəfəyə sifariş edə biləcəyi ən böyük məbləğ. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: "Yeni çağırış sifarişi" pəncərəsindən necə istifadə edim?
A: 1) Müqavilə səhifəsini açın. 2) "Çağırış sifarişi" düyməsini seçin. 3) Bu sahələri doldurun: Lazım olan tarix, Təchizatçıya qeyd. 4) Bitirmək üçün "Çağırış sifarişini göndər" düyməsini seçin.

Q: "Upload a new version … Upload document" pəncərəsindən necə istifadə edim?
A: 1) Müqavilə səhifəsini açın. 2) Bu sahələri doldurun: Fayl, Başlıq, Növ, Qeyd. 3) Bitirmək üçün "Yüklə" düyməsini seçin.

Q: "Edit amendment … Amend contract" pəncərəsindən necə istifadə edim?
A: 1) Müqavilə səhifəsini açın. 2) Bu sahələri doldurun: Müqaviləyə nə üçün əlavə edilir, Bitmə tarixi, Ödəniş şərtləri, Hədd. 3) Bitirmək üçün "Qüvvəyə mindir" düyməsini seçin.

Q: "Şablondan istifadə et" pəncərəsindən necə istifadə edim?
A: 1) Müqavilə səhifəsini açın. 2) Bu sahələri doldurun: Şablon. 3) Bitirmək üçün "Bu mətndən istifadə et" düyməsini seçin.

Q: "Bu sənədi təsdiqlə" pəncərəsindən necə istifadə edim?
A: 1) Müqavilə səhifəsini açın. 2) Bu sahələri doldurun: Parolunuz. 3) Bitirmək üçün "Təsdiqlə" düyməsini seçin.

Q: "Bu müqaviləyə xitam verilsin?" pəncərəsindən necə istifadə edim?
A: 1) Müqavilə səhifəsini açın. 2) "Xitam ver" düyməsini seçin. 3) Bu sahələri doldurun: Səbəb. 4) Bitirmək üçün "Xitam ver" düyməsini seçin.

Q: Edit  … New contract səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "İmtina et", "Mal əlavə et", "Remove item …", "Qaralamanı yadda saxla".

Q: Edit  … New contract siyahısı nəyi göstərir?
A: Sütunları: "#", "Mal", "Vahid", "Vahid qiymət".

Q: müqavilə üçün "Qaralama" statusu nə deməkdir?
A: Hazırlanır.

Q: müqavilə üçün "Aktiv" statusu nə deməkdir?
A: Qüvvədədir. Çağırış sifarişləri vermək olar.

Q: müqavilə üçün "Müddəti bitib" statusu nə deməkdir?
A: Bitmə tarixi keçib.

Q: müqavilə üçün "Xitam verilib" statusu nə deməkdir?
A: Vaxtından əvvəl bitirilib.

Q: Müqavilələr bölməsində sistem əməliyyatı niyə rədd edir?
A: Qayda pozulduqda rədd edir. Mesajlar: Yalnız qaralama müqavilə redaktə edilə bilər. | Təchizatçı seçin. | Yalnız aktiv təchizatçının müqaviləsi ola bilər. | Müqaviləyə başlıq verin. | Bitmə tarixi başlama tarixi ilə eyni və ya ondan sonra olmalıdır. | Dəyər həddi düzgün məbləğ deyil. | Dəyər həddi sıfırdan böyük olmalı və ya hədsiz üçün boş saxlanmalıdır. | The price of item … is not a valid amount. | Item … needs a name and a price above zero. | Ən azı bir qiymətli mal əlavə edin. | Yalnız qaralama müqavilə aktivləşdirilə bilər. | Bitmə tarixi artıq keçmişdədir.
