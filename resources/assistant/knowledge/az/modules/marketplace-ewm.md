# Anbar idarəetməsi (EWM)

Saxlama yerləri və ehtiyatı onların içindən keçirən tapşırıqlar: qəbulda yerləşdirmə, göndəriş üçün götürmə, köçürmə və sayım.

- **Modul:** Bazar
- **İcazə sahəsi:** Bazar sifarişləri

## Kim istifadə edə bilər

| Rol | Baxış | Yaratma | Redaktə | Təsdiq |
|---|---|---|---|---|
| İnzibatçı | bəli | bəli | bəli | bəli |
| Alıcı | xeyr | xeyr | xeyr | xeyr |
| Təchizatçı | xeyr | xeyr | xeyr | xeyr |
| Satıcı | xeyr | xeyr | xeyr | xeyr |
| Bazar işçisi | xeyr | xeyr | xeyr | xeyr |
| Təchizatçının sahə işçisi | xeyr | xeyr | xeyr | xeyr |

## Səhifələr

### Anbar idarəetməsi (EWM)

Warehouses, the storage bins inside them, and the tasks that move stock through them: put away on receipt, pick for despatch, move and count.

Saxlama yerləri və ehtiyatı onların içindən keçirən tapşırıqlar: qəbulda yerləşdirmə, göndəriş üçün götürmə, köçürmə və sayım.

**Burada nə edə bilərsiniz**

- Anbara saxlama yerləri əlavə et
- Create put-away, pick, move and count tasks
- Tapşırığı özün götür və tamamlanmış kimi işarələ
- Anbar idarəetməsinə keç

Storage bins and warehouse tasks: put away, pick, move and count.

- **Ünvan:** `/warehouse`
- **Harada yerləşir:** İnzibatçı: Bazar > Ehtiyat, "Yerlər və tapşırıqlar" tabı
- **İcazə sahəsi:** Bazar sifarişləri (baxış)
- **Tablar:** "Anbarlar", "Anbar tapşırıqları", "Saxlama yerləri"
- **Yuxarıdakı göstəricilər:** "Saxlama yerləri", "Açıq tapşırıqlar", "Yerləşdirmə gözləyir", "Yığım gözləyir", "Yer doluluğu"
- **Cədvəl sütunları:** "Anbar", "Bins", "Doluluq", "Açıq tapşırıqlar", "Stock lines", "Ehtiyatın dəyəri", "Task", "Mal", "Miq.", "Assignee", "Bin", "Növ"
- **Düymələr:** "Anbar", "Yerləşdirmə yarat", "Yeni yer", "Yeni tapşırıq", "Mənə təyin et", "Hazırdır", "Remove bin", "Bağla", "Ləğv et", "Yer əlavə et", "Tapşırıq əlavə et"
- **Səhifədəki bölmələr:** "Bins by type", "Açıq tapşırıqlar", "Stock on hand - Top lines by value"
- **Sahələr:** "Anbar", "Yer kodu", "Növ", "Capacity", "Yerə", "Miqdar", "İstinad"
- **Siyahılarda təklif olunan seçimlər:** "Seçin", "Yoxdur", "… · …"

**Pəncərələr və yan panellər**

- Pəncərə "Yeni saxlama yeri" - Açılır: "Yeni yer" - Sahələr: "Anbar", "Yer kodu", "Növ", "Capacity" - Düymələr: "Ləğv et", "Yer əlavə et"
- Pəncərə "Yeni anbar tapşırığı" - Açılır: "Yeni tapşırıq" - Sahələr: "Anbar", "Növ", "Yerə", "Miqdar", "İstinad" - Düymələr: "Ləğv et", "Tapşırıq əlavə et"

**Göstəriləcək heç nə olmadıqda**

- No warehouses yet: Warehouses come from the stores and sites you operate.
- No tasks here: Generate put-away from recent receipts, or add a task.
- No storage bins yet: Add bins to organise each warehouse into receiving, picking, bulk and shipping.

**Əməliyyatdan əvvəl verilən suallar**

- Bu saxlama yerini silmək?

## Necə etməli

### Yeni saxlama yeri

1. Anbar idarəetməsi (EWM) səhifəsini açın (Bazar > Ehtiyat, "Yerlər və tapşırıqlar" tabı).
2. "Yeni yer" düyməsini seçin.
3. Bu sahələri doldurun: Anbar, Yer kodu, Növ, Capacity.
4. Bitirmək üçün "Yer əlavə et" düyməsini seçin.

### Yeni anbar tapşırığı

1. Anbar idarəetməsi (EWM) səhifəsini açın (Bazar > Ehtiyat, "Yerlər və tapşırıqlar" tabı).
2. "Yeni tapşırıq" düyməsini seçin.
3. Bu sahələri doldurun: Anbar, Növ, Yerə, Miqdar, İstinad.
4. Bitirmək üçün "Tapşırıq əlavə et" düyməsini seçin.

## Statuslar

Sistemdəki kod: `open`

## Görə biləcəyiniz mesajlar

- Put-away tasks created.
- Bin removed.
- Task assigned to you.
- Task completed.

## Tez-tez verilən suallar

Q: Anbar idarəetməsi (EWM) harada yerləşir?
A: İnzibatçı: menyu Bazar > Ehtiyat, "Yerlər və tapşırıqlar" tabı.

Q: Anbar idarəetməsi (EWM) bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı.

Q: Anbar idarəetməsi (EWM) bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı.

Q: Anbar idarəetməsi (EWM) bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı.

Q: Anbar idarəetməsi (EWM) bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı.

Q: Anbar idarəetməsi (EWM) səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Anbar", "Yerləşdirmə yarat", "Yeni yer", "Yeni tapşırıq", "Mənə təyin et", "Hazırdır", "Remove bin", "Bağla", "Ləğv et", "Yer əlavə et", "Tapşırıq əlavə et".

Q: Anbar idarəetməsi (EWM) siyahısı nəyi göstərir?
A: Sütunları: "Anbar", "Bins", "Doluluq", "Açıq tapşırıqlar", "Stock lines", "Ehtiyatın dəyəri", "Task", "Mal", "Miq.", "Assignee", "Bin", "Növ".

Q: "Yeni saxlama yeri" pəncərəsindən necə istifadə edim?
A: 1) Anbar idarəetməsi (EWM) səhifəsini açın (Bazar > Ehtiyat, "Yerlər və tapşırıqlar" tabı). 2) "Yeni yer" düyməsini seçin. 3) Bu sahələri doldurun: Anbar, Yer kodu, Növ, Capacity. 4) Bitirmək üçün "Yer əlavə et" düyməsini seçin.

Q: "Yeni anbar tapşırığı" pəncərəsindən necə istifadə edim?
A: 1) Anbar idarəetməsi (EWM) səhifəsini açın (Bazar > Ehtiyat, "Yerlər və tapşırıqlar" tabı). 2) "Yeni tapşırıq" düyməsini seçin. 3) Bu sahələri doldurun: Anbar, Növ, Yerə, Miqdar, İstinad. 4) Bitirmək üçün "Tapşırıq əlavə et" düyməsini seçin.

Q: Ehtiyat nəzarəti, İnventar və Anbar idarəetməsi haradadır?
A: İndi onlar bir səhifədir: menyunun "Bazar" qrupundakı "Ehtiyat". Onun tablar sırasında ehtiyat səviyyələri, hərəkətlər, yenidən sifariş siyahısı, saymalar və anbarlar, sonra "Dəyər və ABC" (əvvəlki İnventar) və "Yerlər və tapşırıqlar" (əvvəlki Anbar idarəetməsi) var. "Bazarlar" indi "Bazarlar və mağazalar"ın içindədir, "Kateqoriyalar" isə "Mənbə" qrupuna keçib. Köhnə keçidlər yenə açılır.
