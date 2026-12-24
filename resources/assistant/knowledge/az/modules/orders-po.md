# Satınalma sifarişləri

Statusu və çatdırılma tarixi ilə bütün satınalma sifarişləri.

- **Modul:** Sifarişlər və çatdırılma
- **İcazə sahəsi:** Satınalma sifarişləri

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

### Satınalma sifarişləri

Orders you have won. Acknowledge them, dispatch, then invoice. … An award becomes a purchase order. Issue it, then follow it to delivery and invoice.

Statusu və çatdırılma tarixi ilə bütün satınalma sifarişləri.

**Burada nə edə bilərsiniz**

- Status və təchizatçı üzrə filtrləyin, çeşidləyin və ixrac edin
- Növbəti addıma keçirmək üçün sifarişi açın

**Məsləhət:** Təchizatçılar yalnız onlara göndərilmiş sifarişləri görür.

**Sifariş səhifəsi.** Bir sifariş: mallar, cəmlər, gediş xətti, qəbullar, hesab-fakturalar və tarixçə.

**Burada nə edə bilərsiniz**

- Alıcı: göndərir, mal qəbulunu qeyd edir, çatdırılmanı təsdiqləyir, səbəb göstərməklə ləğv edir
- Təchizatçı: təsdiqləyir, "Yoldadır" kimi qeyd edir, hesab-faktura göndərir
- Alıcı: "Vergi və hesablar" düyməsi ilə hər sətir üçün vergi kodu, xərc mərkəzi, layihə və hesab təyin edir
- Alıcı: sətri bir neçə çatdırılma tarixinə bölün
- Çap edin və ya PDF kimi saxlayın

**Məsləhət:** Vergi kodu təyin olunduqda cəmlər vergisiz məbləği, vergini və ödəniləcək cəmi göstərir.

Seçimlərdən yaranan satınalma sifarişləri. Hər birini verilmədən çatdırılmaya qədər izləyin, qəbul və hesab-fakturaları qeyd edin.

- **Ünvan:** `/orders`
- **Harada yerləşir:** İnzibatçı: Alış > Satınalma sifarişləri; Alıcı: Tədarük > Satınalma sifarişləri; Təchizatçı: Tədarük > Satınalma sifarişləri
- **İcazə sahəsi:** Satınalma sifarişləri (baxış)
- **Cədvəl sütunları:** "Sifariş", "Buyer / Supplier", "Əlaqəli RFQ", "Contact / Buyer", "Məbləğ", "Verilib", "Çatdırılma tarixi", "Status"
- **Axtarış sahəsi:** "Search order, request or …"
- **Düymələr:** "İxrac"

**Göstəriləcək heç nə olmadıqda**

- No purchase orders yet: When you win a request, the order appears here. … Award a request to create the first order.

### Orders Show

- **Ünvan:** `/orders/{number}`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** Satınalma sifarişləri (baxış)
- **Cədvəl sütunları:** "Mal", "Miqdar", "Qəbul edilib və fakturalanıb", "Vahid qiymət", "Vergi", "Net / Line total", "Son tarix", "Çatıb", "Vəziyyət", "Sifariş edilib", "Qəbul edilib", "Hələ gələcək", "Gedişat", "Qəbul edilib", "Rədd edilib", "Vergi kodu", "Xərc mərkəzi", "Layihə", "Mühasibat hesabı"
- **Düymələr:** "PDF", "Mesaj", "Müzakirə", "Müqavilə yarat", "Sifarişi ləğv et", "Open …", "Vergi və hesablar", "Çatdırılma obyektini dəyiş", "Change / Split into deliveries", "Bu çatdırılmanı sil", "Çatdırılma əlavə et", "Qrafiki sil", "Ləğv et", "Qrafiki yadda saxla", "Record acceptance / Report work done", "Qəbulu qeyd et", "Hesab-faktura göndər", "Göndər", "Sifarişi saxla", "Hər sətrə köçür", "Yadda saxla"
- **Səhifədəki bölmələr:** "Mallar", "Şərtlər", "Tarixçə", "Delivery schedule - One delivery on the delivery date", "Receipts and invoices - Goods received and the invoices checked against them"
- **Sahələr:** "Qəbul tarixi", "Qeyd", "Hesab-fakturanızın nömrəsi", "Hesab-faktura tarixi", "Ödəniş tarixi", "To  … To the buyer", "Səbəb"
- **Siyahılarda təklif olunan seçimlər:** "Saxla", "… - …", "Yoxdur"

**Pəncərələr və yan panellər**

- Pəncərə "Çatdırılma qrafiki" - Düymələr: "Bu çatdırılmanı sil", "Çatdırılma əlavə et", "Qrafiki sil", "Ləğv et", "Qrafiki yadda saxla"
- Pəncərə "Mal qəbulunu qeyd edin" - Sahələr: "Qəbul tarixi", "Qeyd" - Düymələr: "Ləğv et", "Qəbulu qeyd et"
- Pəncərə "Hesab-faktura göndərin" - Sahələr: "Hesab-fakturanızın nömrəsi", "Hesab-faktura tarixi", "Ödəniş tarixi" - Düymələr: "Ləğv et", "Hesab-faktura göndər"
- Pəncərə "Message about …" - Açılır: "Mesaj" - Sahələr: "To  … To the buyer" - Düymələr: "Ləğv et", "Göndər"
- Pəncərə "Bu sifariş ləğv edilsin?" - Açılır: "Sifarişi ləğv et" - Sahələr: "Səbəb" - Düymələr: "Sifarişi saxla", "Sifarişi ləğv et"
- Pəncərə "Vergi və hesab təyinatı" - Düymələr: "Hər sətrə köçür", "Ləğv et", "Yadda saxla"
- Pəncərə "Şirkət və çatdırılma obyekti" - Düymələr: "Ləğv et", "Yadda saxla"

**Əməliyyatdan əvvəl verilən suallar**

- Start a draft framework contract with … from this order's items and prices?
- Bu sifarişin çatdırılma qrafiki silinsin?

**Səhifədəki qeydlər**

- Hesab-faktura sifariş qiymətləri və qəbul edilmiş miqdarlarla tutuşdurulur. Fərqlər alıcıya göstərilir.
- Hələ seçim üçün heç nə yoxdur. Administrator vergi kodlarını, xərc mərkəzlərini, layihələri və hesabları Maliyyə, Vergi və hesablar bölməsində əlavə edir.
- Cancelled. …
- A cost centre is required before this order can be issued. Missing on … line(s). Use "Tax and accounts" on the items card.
- Bu sifariş üzrə faktura alınıb, ona görə vergi kodu artıq dəyişə bilməz. Xərc mərkəzi, layihə və hesab dəyişə bilər.

## Necə etməli

### Satınalma sifarişindən çatdırılmaya qədər

Satınalma sifarişi sabit addımlarla irəliləyir. Hər addım bir tərəfə aiddir.

1. **Alıcı:** Qaralama sifarişi açın. Malları, çatdırılma tarixini və ödəniş şərtlərini yoxlayın. Şirkətiniz istifadə edirsə, "Vergi və hesablar" düyməsi ilə vergi və hesab təyinatını qoyun.
2. **Alıcı:** "Təchizatçıya göndər" seçin. O vaxta qədər təchizatçı sifarişi görmür.
3. **Təchizatçı:** Sifarişi qəbul etdiyinizi təsdiqləmək üçün "Sifarişi təsdiqlə" seçin. Bu çox uzanarsa, təchizatçıya xatırlatma göndərilir.
4. **Təchizatçı:** Mallar yola düşəndə "Yoldadır kimi qeyd et" seçin.
5. **Alıcı:** Faktiki gələn mallar üçün sətir-sətir mal qəbulu qeyd edin. Hissə-hissə çatdırılmaya icazə verilir. Sonra "Çatdırılmanı təsdiqlə" seçin.
6. **Təchizatçı:** Hesab-fakturanı sifarişdən göndərin, bundan sonra sifarişin statusu "Fakturalanıb" olur.

**Bilmək faydalıdır**

- Sifariş hələ çatdırılmayıbsa, onu səbəb göstərməklə ləğv etmək olar.
- Sifarişi öz səhifəsindən çap etmək və ya PDF kimi saxlamaq olar.
- Çatdırılma tarixi keçdikdə alıcıya və təchizatçıya dərhal məlumat verilir.
- Sətri "Çatdırılmalara böl" ilə bir neçə çatdırılma tarixinə bölmək olar. Təchizatçıya hər tarixdən üç gün əvvəl xatırladılır, tarix ötürüləndə isə alıcıya bildirilir.

### Mal qəbulunu qeyd edin

1. Orders Show səhifəsini açın.
2. Bu sahələri doldurun: Qəbul tarixi, Qeyd.
3. Bitirmək üçün "Qəbulu qeyd et" düyməsini seçin.

### Hesab-faktura göndərin

1. Orders Show səhifəsini açın.
2. Bu sahələri doldurun: Hesab-fakturanızın nömrəsi, Hesab-faktura tarixi, Ödəniş tarixi.
3. Bitirmək üçün "Hesab-faktura göndər" düyməsini seçin.

### Message about …

1. Orders Show səhifəsini açın.
2. "Mesaj" düyməsini seçin.
3. Bu sahələri doldurun: To  … To the buyer.
4. Bitirmək üçün "Göndər" düyməsini seçin.

### Bu sifariş ləğv edilsin?

1. Orders Show səhifəsini açın.
2. "Sifarişi ləğv et" düyməsini seçin.
3. Bu sahələri doldurun: Səbəb.
4. Bitirmək üçün "Sifarişi ləğv et" düyməsini seçin.

## Statuslar

**Satınalma sifarişi**

- **Qaralama**: Qalib seçilərkən yaradılıb. Yalnız alıcı görür.
- **Verilib**: Təchizatçıya göndərilib.
- **Təsdiqlənib**: Təchizatçı tərəfindən qəbul edilib.
- **Yoldadır**: Mallar yoldadır.
- **Çatdırılıb**: Çatdırılma alıcı tərəfindən təsdiqlənib.
- **Fakturalanıb**: Təchizatçı hesab-faktura göndərib.
- **Ləğv edilib**: Səbəb göstərilməklə dayandırılıb.

Sistemdəki kod: `acknowledged`, `delivered`, `draft`, `in_transit`, `invoiced`, `issued`

## Sistemin tətbiq etdiyi qaydalar

- Bu sifarişi növbəti addıma keçirə bilməzsiniz.
- Choose a cost centre before issuing the order. Missing on:
- Bu sifarişi ləğv edə bilməzsiniz.
- Sifariş yalnız təchizatçı onu təsdiqləməzdən əvvəl ləğv edilə bilər.
- Ləğv etmək üçün qısa səbəb yazın.
- Mallar təchizatçı sifarişi təsdiqlədikdən sonra və ona hesab-faktura kəsilməzdən əvvəl qəbul edilə bilər.
- Qəbulu yalnız bu sifarişin alıcısı və ya obyektin anbardarı qeyd edə bilər.
- Qəbul tarixi gələcəkdə ola bilməz.
- A quantity for "…" is not a number.
- Quantities for "…" cannot be negative.
- "…" is a service. It is accepted with an acceptance act, not received as goods.
- "…": only
- Ən azı bir mal üçün qəbul və ya rədd edilmiş miqdarı daxil edin.
- Bu sifarişin çatdırılma qrafikini dəyişə bilməzsiniz.
- Give every delivery of "…" a date and a quantity.
- Give every delivery of "…" a quantity above zero.
- The deliveries of "…" add up to

## Görə biləcəyiniz mesajlar

- Receipt … recorded.

## Tez-tez verilən suallar

Q: Satınalma sifarişləri harada yerləşir?
A: İnzibatçı: menyu Alış > Satınalma sifarişləri. Alıcı: menyu Tədarük > Satınalma sifarişləri. Təchizatçı: menyu Tədarük > Satınalma sifarişləri.

Q: Satınalma sifarişləri bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı, Alıcı, Təchizatçı.

Q: Satınalma sifarişləri bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Satınalma sifarişləri bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı, Alıcı, Təchizatçı.

Q: Satınalma sifarişləri bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı.

Q: Satınalma sifarişləri səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "İxrac".

Q: Satınalma sifarişləri siyahısı nəyi göstərir?
A: Sütunları: "Sifariş", "Buyer / Supplier", "Əlaqəli RFQ", "Contact / Buyer", "Məbləğ", "Verilib", "Çatdırılma tarixi", "Status".

Q: Orders Show səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "PDF", "Mesaj", "Müzakirə", "Müqavilə yarat", "Sifarişi ləğv et", "Open …", "Vergi və hesablar", "Çatdırılma obyektini dəyiş", "Change / Split into deliveries", "Bu çatdırılmanı sil", "Çatdırılma əlavə et", "Qrafiki sil", "Ləğv et", "Qrafiki yadda saxla", "Record acceptance / Report work done", "Qəbulu qeyd et", "Hesab-faktura göndər", "Göndər", "Sifarişi saxla", "Hər sətrə köçür", "Yadda saxla".

Q: Orders Show siyahısı nəyi göstərir?
A: Sütunları: "Mal", "Miqdar", "Qəbul edilib və fakturalanıb", "Vahid qiymət", "Vergi", "Net / Line total", "Son tarix", "Çatıb", "Vəziyyət", "Sifariş edilib", "Qəbul edilib", "Hələ gələcək", "Gedişat", "Qəbul edilib", "Rədd edilib", "Vergi kodu", "Xərc mərkəzi", "Layihə", "Mühasibat hesabı".

Q: "Mal qəbulunu qeyd edin" pəncərəsindən necə istifadə edim?
A: 1) Orders Show səhifəsini açın. 2) Bu sahələri doldurun: Qəbul tarixi, Qeyd. 3) Bitirmək üçün "Qəbulu qeyd et" düyməsini seçin.

Q: "Hesab-faktura göndərin" pəncərəsindən necə istifadə edim?
A: 1) Orders Show səhifəsini açın. 2) Bu sahələri doldurun: Hesab-fakturanızın nömrəsi, Hesab-faktura tarixi, Ödəniş tarixi. 3) Bitirmək üçün "Hesab-faktura göndər" düyməsini seçin.

Q: "Message about …" pəncərəsindən necə istifadə edim?
A: 1) Orders Show səhifəsini açın. 2) "Mesaj" düyməsini seçin. 3) Bu sahələri doldurun: To  … To the buyer. 4) Bitirmək üçün "Göndər" düyməsini seçin.

Q: "Bu sifariş ləğv edilsin?" pəncərəsindən necə istifadə edim?
A: 1) Orders Show səhifəsini açın. 2) "Sifarişi ləğv et" düyməsini seçin. 3) Bu sahələri doldurun: Səbəb. 4) Bitirmək üçün "Sifarişi ləğv et" düyməsini seçin.

Q: satınalma sifarişi üçün "Qaralama" statusu nə deməkdir?
A: Qalib seçilərkən yaradılıb. Yalnız alıcı görür.

Q: satınalma sifarişi üçün "Verilib" statusu nə deməkdir?
A: Təchizatçıya göndərilib.

Q: satınalma sifarişi üçün "Təsdiqlənib" statusu nə deməkdir?
A: Təchizatçı tərəfindən qəbul edilib.

Q: satınalma sifarişi üçün "Yoldadır" statusu nə deməkdir?
A: Mallar yoldadır.

Q: satınalma sifarişi üçün "Çatdırılıb" statusu nə deməkdir?
A: Çatdırılma alıcı tərəfindən təsdiqlənib.

Q: satınalma sifarişi üçün "Fakturalanıb" statusu nə deməkdir?
A: Təchizatçı hesab-faktura göndərib.

Q: satınalma sifarişi üçün "Ləğv edilib" statusu nə deməkdir?
A: Səbəb göstərilməklə dayandırılıb.

Q: Təchizatçı sifarişi görmədiyini deyir.
A: Qaralama sifarişi yalnız alıcı görür. Onu açın və "Təchizatçıya göndər" seçin.

Q: Sifarişdə vergi kodunu dəyişə bilmirəm.
A: Sifariş üzrə hesab-faktura gəldikdən sonra vergi kodu kilidlənir. Xərc mərkəzi, layihə və hesabı hələ də dəyişmək olar.

Q: Sifarişi təchizatçıya göndərmək olmur: xərc mərkəzi çatışmır.
A: Şirkətiniz hər sətirdə xərc mərkəzi tələb edir. Sifarişi açın, "Vergi və hesablar" seçin və onu təyin edin. "Bütün sətirlərə tətbiq et" hər sətri birdən doldurur.

Q: Sifarişi daşıyıcı ilə necə göndərim?
A: Nəqliyyatı açın, "Göndəriş yarat" seçin, daxil olan sifarişləri və daşıyıcını seçin, sonra mallar hərəkət etdikcə "Yolda" və "Çatdırıldı" işarələyin. Daşıma xərcini göndərişə qeyd edin. Vaxtında çatdırılma və daşıma xərci yuxarıda göstərilir.

Q: Satınalma sifarişləri bölməsində sistem əməliyyatı niyə rədd edir?
A: Qayda pozulduqda rədd edir. Mesajlar: Bu sifarişi növbəti addıma keçirə bilməzsiniz. | Choose a cost centre before issuing the order. Missing on: | Bu sifarişi ləğv edə bilməzsiniz. | Sifariş yalnız təchizatçı onu təsdiqləməzdən əvvəl ləğv edilə bilər. | Ləğv etmək üçün qısa səbəb yazın. | Mallar təchizatçı sifarişi təsdiqlədikdən sonra və ona hesab-faktura kəsilməzdən əvvəl qəbul edilə bilər. | Qəbulu yalnız bu sifarişin alıcısı və ya obyektin anbardarı qeyd edə bilər. | Qəbul tarixi gələcəkdə ola bilməz. | A quantity for "…" is not a number. | Quantities for "…" cannot be negative. | "…" is a service. It is accepted with an acceptance act, not received as goods. | "…": only

Q: Mallar qəbul edildikdən sonra nə baş verir?
A: Onlar çatdırıldıqları obyektdə gözləyir. Qəbuldan sonra iki addım gəlir: obyektin anbardarının malı tələbi yazan şəxsə verdiyi "Təhvil-təslim" və həmin şəxsin aldığını təsdiqlədiyi "Təsdiq". Hər ikisi hesab-faktura ilə paralel gedir, ona görə maliyyə onları gözləmir. Tələbsiz alınmış və ya yalnız xidmətlərdən ibarət sifarişdə təhvil-təslim olmur.

Q: Malı tələbi yazan şəxsə necə təhvil verim?
A: Sifarişi açın və "Təhvil ver" basın: Sənəd axınında adınızın yanında, "Proses" tabındakı "Təhvil-təslim" addımında və ya "Qəbullar, təhvil-təslimlər, hesab-fakturalar" tabında. Tələbi yazan şəxsi və ya eyni şöbədən əməkdaşı seçin, hər maldan indi nə qədər verdiyinizi yazın və yadda saxlayın. Qalanı obyektdə qalır. Bunu obyektin anbardarı, alıcı və inzibatçı edə bilər.

Q: Mənə təhvil verilmiş malı necə təsdiqləyim?
A: Sizə bildiriş gəlir və "Qəbulu təsdiqlə" addımı "İşim" səhifəsinə düşür. Onu açın və "Təsdiqlə" basın. Nəsə çatışmırsa və ya zədələnibsə, qeyddə yazın və "Düz deyil, geri qaytar" seçin: mal yenidən obyektdə sayılır və anbardara səbəb bildirilir.

Q: Obyektimdə gözləyən hər şeyi harada görürəm?
A: "Satınalma sifarişləri"ni açın və "Obyektdə" seçin. Siyahı malı qəbul edilib hələ təhvil verilməmiş və ya təhvil verilib təsdiqlənməmiş hər sifarişi göstərir: kim üçün, hansı obyektdə, nə qədəri təhvil verilib və təhvil gecikibmi. Yalnız bir obyekti görmək üçün "Obyekt" üzrə süzün.

Q: Tələb, təklif sorğusu və sifarişdəki faktlar sırası nədir?
A: Bu, satınalmanın bir baxışda görünüşüdür və onun hər səhifəsində eynidir: kim üçün, nə üçün, kim alır, təchizatçı, hara çatdırılır və cəm. İstənilən hissəni basın: təfərrüatları və dəqiq səhifəyə keçid düyməsi olan yan panel açılır. O, yalnız həmin mərhələdə mövcud olanı göstərir: qalib müəyyən edilənə qədər təchizatçı və sifarişin cəmi yoxdur, ona görə əvəzində təchizatçı seçimini və büdcəni göstərir.
