# Xidmətin qəbulu

Sifarişlərin xidmət sətirləri üçün təhvil-təslim aktları və hesab-fakturaları azaldan kredit-notalar.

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

### Xidmətin qəbulu və kredit-notalar

Xidmətlər qapıda sayılmır. Təchizatçı görülmüş işi bildirir, alıcı onu tam və ya qismən qəbul edir və yalnız qəbul edilmiş iş üçün hesab-faktura təqdim oluna bilər. Kredit-notalar həddən artıq yüksək hesab-fakturaları düzəldir.

**Xidmətlər və kredit-notalar.** Sifarişlərin xidmət sətirləri üçün təhvil-təslim aktları və hesab-fakturaları azaldan kredit-notalar.

**Burada nə edə bilərsiniz**

- Təchizatçı: görülmüş iş üçün təhvil-təslim aktı təqdim edin
- Alıcı: aktı qəbul və ya rədd edin
- Hesab-fakturaya qarşı kredit-nota qeydə alın
- Hər iki siyahını ixrac edin

**Məsləhət:** Qəbul edilmiş akt mal qəbulu kimi qəbul sayılır.

Xidmət sifarişləri üzrə görülmüş, tam və ya qismən qəbul edilmiş iş və hesab-fakturaları düzəldən kredit-notalar.

- **Ünvan:** `/services`
- **Harada yerləşir:** İnzibatçı: Maliyyə > Xidmətin qəbulu; Alıcı: Maliyyə > Xidmətin qəbulu; Təchizatçı: Şirkət > Xidmətin qəbulu
- **İcazə sahəsi:** Hesab-fakturalar və qəbullar (baxış)
- **Tablar:** "Təhvil-təslim aktları"
- **Yuxarıdakı göstəricilər:** "Qəbul gözləyir", "Bu ay qəbul edilib", "Open credit notes (not yet applied)", "Credited this year (taken off invoices)"
- **Cədvəl sütunları:** "Akt", "Xidmət", "Sifariş", "Müddət", "Bildirilib", "Qəbul edilib", "Status", "Kredit-nota", "Səbəb", "Düzəldilən hesab-faktura", "Məbləğ", "Tarix", "Sifariş edilib", "İndiyədək qəbul edilib", "Gözləyir", "Done now / Accept now", "Sətir", "Fakturalanıb", "Qiymət", "Kredit ediləcək miqdar", "Kredit ediləcək qiymət", "Miqdar", "Kredit"
- **Axtarış sahəsi:** "Akt, sifariş və ya təchizatçı axtar", "Nota, hesab-faktura və ya təchizatçı axtar"
- **Düymələr:** "Send credit note / Request credit note", "Report work done / Record acceptance", "Ləğv et", "Report / Record as accepted", "Rədd et", "Qəbul et", "Send to the buyer / Request from the supplier", "Alıcıya göndər", "Kredit-notanı ləğv et", "Hesab-fakturaya tətbiq et"
- **Sahələr:** "Sifariş", "Dövrün başlanğıcı", "Dövrün sonu", "Nə görülüb", "İmzalanmış akt və ya iş vaxtı cədvəli", "Təchizatçı üçün qeyd", "Düzəldiləcək hesab-faktura", "Səbəb", "Kredit-notanızın nömrəsi", "Tarix", "Ləğv etdikdə səbəb"
- **Siyahılarda təklif olunan seçimlər:** "Sifariş seçin", "… - …", "Hesab-faktura seçin", "… - … (…)"

**Pəncərələr və yan panellər**

- Pəncərə "Report work done … Record acceptance" - Sahələr: "Sifariş", "Dövrün başlanğıcı", "Dövrün sonu", "Nə görülüb", "İmzalanmış akt və ya iş vaxtı cədvəli" - Düymələr: "Ləğv et", "Report / Record as accepted"
- Pəncərə "Send credit note … Request credit note" - Sahələr: "Düzəldiləcək hesab-faktura", "Səbəb", "Kredit-notanızın nömrəsi", "Tarix" - Düymələr: "Ləğv et", "Send to the buyer / Request from the supplier"

**Göstəriləcək heç nə olmadıqda**

- No acceptance acts yet: An order line marked as a service is accepted here instead of being received as goods.
- No credit notes yet: A credit note corrects an invoice that was too high and reduces what is paid.

**Səhifədəki qeydlər**

- Malları geri götürmək üçün miqdarı hesab-fakturadakı qiymətlə kredit edin. Qiyməti düzəltmək üçün bütün miqdarı fərq məbləği ilə kredit edin. Kredit-nota ödəniləcək məbləği azaldır; sifarişi yenidən açmır.

**Hər sahədə nə olmalıdır**

- `file: nullable|file|mimes:`

## Necə etməli

### Report work done … Record acceptance

1. Xidmətin qəbulu və kredit-notalar səhifəsini açın (Maliyyə > Xidmətin qəbulu).
2. Bu sahələri doldurun: Sifariş, Dövrün başlanğıcı, Dövrün sonu, Nə görülüb, İmzalanmış akt və ya iş vaxtı cədvəli.
3. Bitirmək üçün "Report / Record as accepted" düyməsini seçin.

### Send credit note … Request credit note

1. Xidmətin qəbulu və kredit-notalar səhifəsini açın (Maliyyə > Xidmətin qəbulu).
2. Bu sahələri doldurun: Düzəldiləcək hesab-faktura, Səbəb, Kredit-notanızın nömrəsi, Tarix.
3. Bitirmək üçün "Send to the buyer / Request from the supplier" düyməsini seçin.

## Statuslar

Sistemdəki kod: `partly`, `submitted`

## Sistemin tətbiq etdiyi qaydalar

- Görülmüş işi yalnız bu sifarişin təchizatçısı və ya alıcısı bildirə bilər.
- Rolunuz görülmüş işi bildirə bilməz.
- İş təchizatçı sifarişi təsdiqlədikdən sonra və sifariş tam fakturalanmazdan əvvəl bildirilə bilər.
- Dövr başlamazdan əvvəl bitir.
- Dövr gələcəkdə bitə bilməz: görülmüş işi bildirin.
- Attach a PDF, JPG or PNG file of up to
- The quantity for "…" is not a number.
- The quantity for "…" cannot be negative.
- "…": only
- Ən azı bir xidmət sətri üçün görülmüş işi daxil edin.
- İşi yalnız bu sifarişin alıcısı qəbul edə bilər.
- Bu akt üzrə artıq qərar verilib.
- The accepted quantity for "…" is not a number.
- "…": accept between 0 and
- Heç nə qəbul edilmir. Əvəzinə aktı rədd edin və səbəbini yazın.
- Nə üçün hər şeyin qəbul edilmədiyini təchizatçıya ən azı 10 simvolla yazın.
- İş üzrə qərarı yalnız bu sifarişin alıcısı verə bilər.
- Səbəbini təchizatçıya ən azı 10 simvolla yazın.

## Görə biləcəyiniz mesajlar

- İşin aid olduğu sifarişi seçin.
- Düzəldiləcək hesab-fakturanı seçin.

## Tez-tez verilən suallar

Q: Xidmətin qəbulu harada yerləşir?
A: İnzibatçı: menyu Maliyyə > Xidmətin qəbulu. Alıcı: menyu Maliyyə > Xidmətin qəbulu. Təchizatçı: menyu Şirkət > Xidmətin qəbulu.

Q: Xidmətin qəbulu bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı, Alıcı, Təchizatçı.

Q: Xidmətin qəbulu bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı, Alıcı, Təchizatçı.

Q: Xidmətin qəbulu bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Xidmətin qəbulu bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Xidmətin qəbulu və kredit-notalar səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Send credit note / Request credit note", "Report work done / Record acceptance", "Ləğv et", "Report / Record as accepted", "Rədd et", "Qəbul et", "Send to the buyer / Request from the supplier", "Alıcıya göndər", "Kredit-notanı ləğv et", "Hesab-fakturaya tətbiq et".

Q: Xidmətin qəbulu və kredit-notalar siyahısı nəyi göstərir?
A: Sütunları: "Akt", "Xidmət", "Sifariş", "Müddət", "Bildirilib", "Qəbul edilib", "Status", "Kredit-nota", "Səbəb", "Düzəldilən hesab-faktura", "Məbləğ", "Tarix", "Sifariş edilib", "İndiyədək qəbul edilib", "Gözləyir", "Done now / Accept now", "Sətir", "Fakturalanıb", "Qiymət", "Kredit ediləcək miqdar", "Kredit ediləcək qiymət", "Miqdar", "Kredit".

Q: "Report work done … Record acceptance" pəncərəsindən necə istifadə edim?
A: 1) Xidmətin qəbulu və kredit-notalar səhifəsini açın (Maliyyə > Xidmətin qəbulu). 2) Bu sahələri doldurun: Sifariş, Dövrün başlanğıcı, Dövrün sonu, Nə görülüb, İmzalanmış akt və ya iş vaxtı cədvəli. 3) Bitirmək üçün "Report / Record as accepted" düyməsini seçin.

Q: "Send credit note … Request credit note" pəncərəsindən necə istifadə edim?
A: 1) Xidmətin qəbulu və kredit-notalar səhifəsini açın (Maliyyə > Xidmətin qəbulu). 2) Bu sahələri doldurun: Düzəldiləcək hesab-faktura, Səbəb, Kredit-notanızın nömrəsi, Tarix. 3) Bitirmək üçün "Send to the buyer / Request from the supplier" düyməsini seçin.

Q: Xidmətin qəbulu bölməsində sistem əməliyyatı niyə rədd edir?
A: Qayda pozulduqda rədd edir. Mesajlar: Görülmüş işi yalnız bu sifarişin təchizatçısı və ya alıcısı bildirə bilər. | Rolunuz görülmüş işi bildirə bilməz. | İş təchizatçı sifarişi təsdiqlədikdən sonra və sifariş tam fakturalanmazdan əvvəl bildirilə bilər. | Dövr başlamazdan əvvəl bitir. | Dövr gələcəkdə bitə bilməz: görülmüş işi bildirin. | Attach a PDF, JPG or PNG file of up to | The quantity for "…" is not a number. | The quantity for "…" cannot be negative. | "…": only | Ən azı bir xidmət sətri üçün görülmüş işi daxil edin. | İşi yalnız bu sifarişin alıcısı qəbul edə bilər. | Bu akt üzrə artıq qərar verilib.
