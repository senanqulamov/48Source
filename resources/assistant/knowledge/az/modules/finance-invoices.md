# Hesab-fakturalar və qəbullar

Sifariş və qəbul edilənlə tutuşdurulan hesab-fakturalar və bütün mal qəbulları.

- **Modul:** Maliyyə
- **İcazə sahəsi:** Hesab-fakturalar və qəbullar

## Kim istifadə edə bilər

| Rol | Baxış | Yaratma | Redaktə | Təsdiq |
|---|---|---|---|---|
| İnzibatçı | bəli | bəli | bəli | bəli |
| Alıcı | bəli | bəli | bəli | bəli |
| Təchizatçı | bəli | bəli | xeyr | xeyr |
| Satıcı | xeyr | xeyr | xeyr | xeyr |
| Bazar işçisi | xeyr | xeyr | xeyr | xeyr |
| Təchizatçının sahə işçisi | xeyr | xeyr | xeyr | xeyr |

## Səhifələr

### Hesab-fakturalar və qəbullar

Invoices you sent and how they were checked. … Every invoice is checked against the order and what was received before it can be paid.

Sifariş və qəbul edilənlə tutuşdurulan hesab-fakturalar və bütün mal qəbulları.

**Burada nə edə bilərsiniz**

- Tutuşdurma statusuna baxın: "Uyğundur" və ya "Uyğun gəlmir", səbəbi ilə
- Alıcı: ödənişə təsdiqləyir, rədd edir, ödənilmiş kimi qeyd edir
- Təchizatçı: hesab-fakturalarınızı izləyin
- "Qəbullar" tabı: hər mal qəbulu

Sifariş və qəbul edilənlə tutuşdurulan hesab-fakturalar və bütün mal qəbulları.

- **Ünvan:** `/invoices`
- **Harada yerləşir:** İnzibatçı: Maliyyə > Hesab-fakturalar və qəbullar; Alıcı: Maliyyə > Hesab-fakturalar və qəbullar; Təchizatçı: Şirkət > Hesab-fakturalar
- **İcazə sahəsi:** Hesab-fakturalar və qəbullar (baxış)
- **Tablar:** "Hesab-fakturalar", "Mal qəbulları"
- **Yuxarıdakı göstəricilər:** "Ödənişə hazırdır", "Ödənilib", "Gözlənilən çatdırılmalar"
- **Cədvəl sütunları:** "İstinad", "Order / Supplier", "Uyğunluq", "Məbləğ", "Hesab-faktura tarixi", "Son tarix", "Qəbul", "Sifariş", "Qəbul tarixi", "Qeyd edən", "Sətirlər", "Qeyd"
- **Axtarış sahəsi:** "Hesab-faktura, sifariş və ya təchizatçı üzrə axtar"
- **Düymələr:** "Açıq satınalma sifarişləri"

**Göstəriləcək heç nə olmadıqda**

- No invoices yet: Send an invoice from a purchase order once goods are delivered. … Invoices appear here when suppliers send them on an order.
- No goods receipts yet: Receipts are recorded on a purchase order when goods arrive.

### Invoice 

- **Ünvan:** `/invoices/{number}`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** Hesab-fakturalar və qəbullar (baxış)
- **Cədvəl sütunları:** "Kredit-nota", "Səbəb", "Kredit", "Status", "Mal", "Sifariş edilib", "Qəbul edilib", "Əvvəl fakturalanıb", "Bu hesab-faktura", "Sifariş qiyməti", "Hesab-faktura qiyməti", "Sətir cəmi", "Yoxlama"
- **Düymələr:** "PDF", "Request credit note / Send credit note", "Yenidən tutuşdur", "Rədd et", "Ödənişə təsdiqlə", "Ödənilmiş kimi qeyd et", "Open …", "Hələ yox", "Saxla", "Hesab-fakturanı rədd et"
- **Səhifədəki bölmələr:** "Credit notes - To pay:", "Three-way match - Order, receipt and invoice side by side"
- **Sahələr:** "Qeyd", "Səbəb"

**Pəncərələr və yan panellər**

- Pəncərə "Ödənişə təsdiqlənsin?" - Açılır: "Ödənişə təsdiqlə" - Sahələr: "Qeyd" - Düymələr: "Hələ yox", "Ödənişə təsdiqlə"
- Pəncərə "Bu hesab-faktura rədd edilsin?" - Açılır: "Rədd et" - Sahələr: "Səbəb" - Düymələr: "Saxla", "Hesab-fakturanı rədd et"

**Əməliyyatdan əvvəl verilən suallar**

- Mark invoice … as paid?

**Səhifədəki qeydlər**

- Rejected by … on …. …
- Differences found by the three-way match ($inv->issues as $issue)…
- Approval note: …
- Bu hesab-faktura uyğun gəlmir. Buna baxmayaraq təsdiqləmək üçün səbəb lazımdır və o qeydə alınır.

## Necə etməli

### Hesab-fakturadan ödənişə qədər

Hesab-faktura avtomatik olaraq sifarişlə və qəbul edilmiş malla tutuşdurulur. Bu, üçtərəfli tutuşdurmadır.

1. **Təchizatçı:** Çatdırılmış sifarişi açın və hesab-faktura göndərməyi seçin. Hesab-fakturanızın nömrəsini, tarixini, hər sətir üçün miqdar və qiyməti daxil edin.
2. **Sistem:** Hesab-faktura sifariş qiyməti və qəbul edilmiş miqdarla müqayisə olunur. Hər şey üst-üstə düşürsə, status "Uyğundur" olur. Düşmürsə, status "Uyğun gəlmir" olur və fərqli sətirlər sadalanır.
3. **Alıcı:** Hesab-fakturanı açın. Onu ödənişə təsdiqləyin və ya səbəb göstərməklə rədd edin ki, təchizatçı düzəldilmişini göndərə bilsin.
4. **Alıcı:** Pul göndərildikdən sonra "Ödənilmiş kimi qeyd et" seçin.
5. **İnzibatçı:** Təsdiqlənmiş hesab-fakturaları və sifarişləri "Mühasibat ixracı" səhifəsindən mühasibat sisteminiz üçün ixrac edin.

**Bilmək faydalıdır**

- Təsdiqlənmiş hesab-fakturaları ödəniş paketində birlikdə ödəmək olar.
- Hesab-faktura sətrindəki vergi sifariş sətrindən gəlir. Təchizatçı onu daxil etmir.
- Təsdiqlənmiş hesab-faktura ödəniş tarixindən 3 gün əvvəl işarələnir.
- Hesab-fakturalar və qəbullar eyni səhifədə, iki tabdadır.

### Ödənişə təsdiqlənsin?

1. Invoice  səhifəsini açın.
2. "Ödənişə təsdiqlə" düyməsini seçin.
3. Bu sahələri doldurun: Qeyd.
4. Bitirmək üçün "Ödənişə təsdiqlə" düyməsini seçin.

### Bu hesab-faktura rədd edilsin?

1. Invoice  səhifəsini açın.
2. "Rədd et" düyməsini seçin.
3. Bu sahələri doldurun: Səbəb.
4. Bitirmək üçün "Hesab-fakturanı rədd et" düyməsini seçin.

## Statuslar

**Hesab-faktura**

- **Göndərilib**: Alınıb, yoxlanılır.
- **Uyğundur**: Sifarişə və qəbula uyğundur.
- **Uyğun gəlmir**: Qiymət və ya miqdar fərqlidir.
- **Ödənişə təsdiqlənib**: Alıcı tərəfindən qəbul edilib.
- **Ödənilib**: Ödəniş qeydə alınıb.
- **Rədd edilib**: Səbəb göstərilməklə rədd edilib.

Sistemdəki kod: `approved`, `paid`, `requested`

## Sistemin tətbiq etdiyi qaydalar

- Bu sifariş üçün hesab-fakturanı yalnız onun təchizatçısı göndərə bilər.
- Hesab-faktura sifariş təsdiqləndikdən sonra göndərilə bilər.
- Hesab-faktura nömrənizi daxil edin.
- Invoice number … was already sent. Each invoice number can be used once.
- Hesab-fakturanın tarixi bu gün və ya daha əvvəl olmalıdır.
- Ödəniş tarixi hesab-fakturanın tarixindən əvvəl ola bilməz.
- The quantity or price for "…" is not a number.
- "…" needs a quantity and a unit price above zero.
- Ən azı bir mal üçün hesab-faktura kəsin.
- Yalnız hələ yoxlanılan hesab-faktura yenidən tutuşdurula bilər.
- Bu hesab-faktura üzrə artıq qərar verilib.
- Bu hesab-faktura uyğun gəlmir. Buna baxmayaraq təsdiqləmək üçün səbəbini ən azı 15 simvolla izah edin.
- Səbəbini təchizatçıya ən azı 10 simvolla yazın.
- Only an approved invoice can be marked as paid.
- Bu sifarişin hesab-fakturaları üzrə qərarı yalnız onun alıcısı verə bilər.
- Kredit-notanı yalnız bu hesab-fakturanın alıcısı və ya təchizatçısı yarada bilər.
- Rolunuz kredit-nota yarada bilməz.
- Rədd edilmiş hesab-faktura ödənilmir, ona görə kredit ediləcək heç nə yoxdur.
- Kredit-notanın nə üçün olduğunu ən azı 10 simvolla yazın.
- Kredit-notanızın nömrəsini yazın.
- A quantity or price for "…" is not a number.
- "…": credit between 0 and
- "…": the price to credit is above zero and not above
- "…": together with earlier credit notes this is more than the line was invoiced for.
- Ən azı bir sətirdə kredit ediləcək miqdarı daxil edin.
- Kredit-notasını yalnız təchizatçı göndərə bilər.
- Bu kredit-nota artıq göndərilib.
- Kredit-notanın tarixi gələcəkdə ola bilməz.
- Kredit-notanı yalnız bu sifarişin alıcısı tətbiq edə bilər.
- Bu kredit-notanı ləğv edə bilməzsiniz.
- Bu kredit-nota üzrə artıq qərar verilib.
- Ləğv etmək üçün qısa səbəb yazın.

## Tez-tez verilən suallar

Q: Hesab-fakturalar və qəbullar harada yerləşir?
A: İnzibatçı: menyu Maliyyə > Hesab-fakturalar və qəbullar. Alıcı: menyu Maliyyə > Hesab-fakturalar və qəbullar. Təchizatçı: menyu Şirkət > Hesab-fakturalar.

Q: Hesab-fakturalar və qəbullar bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı, Alıcı, Təchizatçı.

Q: Hesab-fakturalar və qəbullar bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı, Alıcı, Təchizatçı.

Q: Hesab-fakturalar və qəbullar bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Hesab-fakturalar və qəbullar bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Hesab-fakturalar və qəbullar səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Açıq satınalma sifarişləri".

Q: Hesab-fakturalar və qəbullar siyahısı nəyi göstərir?
A: Sütunları: "İstinad", "Order / Supplier", "Uyğunluq", "Məbləğ", "Hesab-faktura tarixi", "Son tarix", "Qəbul", "Sifariş", "Qəbul tarixi", "Qeyd edən", "Sətirlər", "Qeyd".

Q: Invoice  səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "PDF", "Request credit note / Send credit note", "Yenidən tutuşdur", "Rədd et", "Ödənişə təsdiqlə", "Ödənilmiş kimi qeyd et", "Open …", "Hələ yox", "Saxla", "Hesab-fakturanı rədd et".

Q: Invoice  siyahısı nəyi göstərir?
A: Sütunları: "Kredit-nota", "Səbəb", "Kredit", "Status", "Mal", "Sifariş edilib", "Qəbul edilib", "Əvvəl fakturalanıb", "Bu hesab-faktura", "Sifariş qiyməti", "Hesab-faktura qiyməti", "Sətir cəmi", "Yoxlama".

Q: "Ödənişə təsdiqlənsin?" pəncərəsindən necə istifadə edim?
A: 1) Invoice  səhifəsini açın. 2) "Ödənişə təsdiqlə" düyməsini seçin. 3) Bu sahələri doldurun: Qeyd. 4) Bitirmək üçün "Ödənişə təsdiqlə" düyməsini seçin.

Q: "Bu hesab-faktura rədd edilsin?" pəncərəsindən necə istifadə edim?
A: 1) Invoice  səhifəsini açın. 2) "Rədd et" düyməsini seçin. 3) Bu sahələri doldurun: Səbəb. 4) Bitirmək üçün "Hesab-fakturanı rədd et" düyməsini seçin.

Q: hesab-faktura üçün "Göndərilib" statusu nə deməkdir?
A: Alınıb, yoxlanılır.

Q: hesab-faktura üçün "Uyğundur" statusu nə deməkdir?
A: Sifarişə və qəbula uyğundur.

Q: hesab-faktura üçün "Uyğun gəlmir" statusu nə deməkdir?
A: Qiymət və ya miqdar fərqlidir.

Q: hesab-faktura üçün "Ödənişə təsdiqlənib" statusu nə deməkdir?
A: Alıcı tərəfindən qəbul edilib.

Q: hesab-faktura üçün "Ödənilib" statusu nə deməkdir?
A: Ödəniş qeydə alınıb.

Q: hesab-faktura üçün "Rədd edilib" statusu nə deməkdir?
A: Səbəb göstərilməklə rədd edilib.

Q: Hesab-fakturada "Uyğun gəlmir" yazılıb.
A: Hesab-fakturadakı qiymət sifariş qiymətindən fərqlidir və ya fakturalanmış miqdar qəbul ediləndən çoxdur. Hesab-faktura səhifəsində bu sətirlər sadalanır. Alıcı onu rədd edə bilər ki, təchizatçı düzəldilmiş hesab-faktura göndərsin.

Q: Hesab-fakturalar və qəbullar bölməsində sistem əməliyyatı niyə rədd edir?
A: Qayda pozulduqda rədd edir. Mesajlar: Bu sifariş üçün hesab-fakturanı yalnız onun təchizatçısı göndərə bilər. | Hesab-faktura sifariş təsdiqləndikdən sonra göndərilə bilər. | Hesab-faktura nömrənizi daxil edin. | Invoice number … was already sent. Each invoice number can be used once. | Hesab-fakturanın tarixi bu gün və ya daha əvvəl olmalıdır. | Ödəniş tarixi hesab-fakturanın tarixindən əvvəl ola bilməz. | The quantity or price for "…" is not a number. | "…" needs a quantity and a unit price above zero. | Ən azı bir mal üçün hesab-faktura kəsin. | Yalnız hələ yoxlanılan hesab-faktura yenidən tutuşdurula bilər. | Bu hesab-faktura üzrə artıq qərar verilib. | Bu hesab-faktura uyğun gəlmir. Buna baxmayaraq təsdiqləmək üçün səbəbini ən azı 15 simvolla izah edin.
