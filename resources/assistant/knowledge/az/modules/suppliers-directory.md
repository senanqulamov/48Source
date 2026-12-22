# Təchizatçı kataloqu və 360

Statusu və reytinqi ilə təchizatçılar kataloqu.

- **Modul:** Təchizatçılar
- **İcazə sahəsi:** Təchizatçılar

## Kim istifadə edə bilər

| Rol | Baxış | Yaratma | Redaktə | Təsdiq |
|---|---|---|---|---|
| İnzibatçı | bəli | bəli | bəli | bəli |
| Alıcı | bəli | xeyr | bəli | xeyr |
| Təchizatçı | xeyr | xeyr | xeyr | xeyr |
| Satıcı | xeyr | xeyr | xeyr | xeyr |
| Bazar işçisi | xeyr | xeyr | xeyr | xeyr |
| Təchizatçının sahə işçisi | xeyr | xeyr | xeyr | xeyr |

## Səhifələr

### Təchizatçı kataloqu

Təsdiqlənmiş və potensial təchizatçılar, cavab və icra göstəriciləri ilə. Yalnız aktiv təchizatçılar dəvət edilə və ya təklif göndərə bilər.

**Təchizatçılar.** Statusu və reytinqi ilə təchizatçılar kataloqu.

**Burada nə edə bilərsiniz**

- Təchizatçı əlavə edin, əlaqə şəxsini dəvət edin
- Status və kateqoriya üzrə filtrləyin, ixrac edin
- Toplu əməliyyatlar: sorğuya dəvət etmək, ixrac

**Təchizatçı səhifəsi.** Bir təchizatçı tam şəkildə.

**Burada nə edə bilərsiniz**

- Statusu dəyişin: Təsdiq gözləyir, Aktiv, Qeyri-aktiv, Bloklanıb
- Sənədlərə və onların bitmə tarixlərinə baxın
- Qiymətləndirmə vərəqlərini doldurun
- Qiymət verməzdən əvvəl rübün qeydlərinin nə dediyinə baxın
- Bu təchizatçı ilə sorğulara, sifarişlərə və müqavilələrə baxın

Hər təchizatçı statusu, reytinqi və sənədlər, qiymətləndirmə kartları və risklə 360 səhifəsi ilə.

- **Ünvan:** `/suppliers`
- **Harada yerləşir:** İnzibatçı: Təchizatçılar > Təchizatçılar; Alıcı: Şəbəkə > Təchizatçılar
- **İcazə sahəsi:** Təchizatçılar (baxış)
- **Cədvəl sütunları:** "Təchizatçı", "Status", "Kateqoriya", "İştirak", "Göstəricilər", "Əlaqə"
- **Axtarış sahəsi:** "Ad, şəhər, əlaqə şəxsi və ya e-poçt üzrə axtar"
- **Düymələr:** "Təchizatçı əlavə et", "RFQ-yə dəvət et", "İxrac", "Təchizatçı 360-ı aç", "Redaktə et", "Yenidən aktiv et", "Ləğv et", "Təchizatçını yadda saxla", "Təsdiqlə", "Dəvət et"
- **Sahələr:** "Şirkətin adı", "Kateqoriya", "Şəhər", "Əlaqə şəxsi", "E-poçt", "Telefon", "Səbəb", "Sorğu"
- **Siyahılarda təklif olunan seçimlər:** "Seçin…", "Sorğu seçin", "… - …"

**Pəncərələr və yan panellər**

- Pəncərə "Edit supplier … Add supplier" - Sahələr: "Şirkətin adı", "Kateqoriya", "Şəhər", "Əlaqə şəxsi", "E-poçt", "Telefon" - Düymələr: "Ləğv et", "Təchizatçını yadda saxla"
- Pəncərə "Yenidən aktiv et" - Sahələr: "Səbəb" - Düymələr: "Ləğv et", "Təsdiqlə"
- Pəncərə "Sorğuya dəvət et" - Açılır: "RFQ-yə dəvət et" - Sahələr: "Sorğu" - Düymələr: "Ləğv et", "Dəvət et"

**Göstəriləcək heç nə olmadıqda**

- No suppliers yet: Add the first supplier, or let suppliers register themselves.

**Səhifədəki qeydlər**

- The supplier is active at once and can be invited. / The supplier waits for an administrator to approve it.

**Hər sahədə nə olmalıdır**

- `f.name: required|string|min:2|max:120`
- `f.category_id: nullable|exists:categories,id`
- `f.city: nullable|string|max:120`
- `f.contact_name: nullable|string|max:120`
- `f.email: nullable|email|max:190`
- `f.phone: nullable|string|max:40`

### Təchizatçı 360

- **Ünvan:** `/suppliers/{supplier}`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **Tablar:** "İcmal", "Sənədlər", "Qiymətləndirmə vərəqləri", "Tədbirlər planı", "Tarixçə"
- **Cədvəl sütunları:** "Sənəd", "Növ", "Bitmə tarixi", "Status", "Müddət", "Keyfiyyət", "Çatdırılma", "Qiymət", "Xidmət", "Bal", "Şərh"
- **Düymələr:** "Sahə qiymətləndirməsi", "Qiymətləndirmə vərəqi", "Mesajlar", "Sənəd əlavə et", "Açıq", "Yoxla", "Rədd et", "Yeni qiymətləndirmə vərəqi", "Tədbir əlavə et", "Bitmiş kimi qeyd et", "Ləğv et", "Bu qiymətlərdən istifadə et", "Vərəqi yadda saxla", "Qiymətləndirmə istə"
- **Səhifədəki bölmələr:** "Kvalifikasiya", "Risk", "Müqavilələr", "Sahə qiymətləndirmələri", "Şirkət", "İnsanlar", "Documents - Certificates and registrations, with their expiry dates", "Scorecards - One per quarter. The rating is the average of the last four.", "Action plan - What the supplier has agreed to improve"
- **Sahələr:** "Növ", "Başlıq", "Bitmə tarixi", "Fayl", "Müddət", "Şərh", "Nə edilməlidir", "Son tarix", "Təfərrüatlar", "Kimə təyin edilsin"
- **Siyahılarda təklif olunan seçimlər:** "Təchizatçıda istənilən şəxs", "… - …"

**Pəncərələr və yan panellər**

- Pəncərə "Sənəd əlavə edin" - Açılır: "Sənəd əlavə et" - Sahələr: "Növ", "Başlıq", "Bitmə tarixi", "Fayl" - Düymələr: "Ləğv et", "Sənəd əlavə et"
- Pəncərə "Qiymətləndirmə vərəqi" - Açılır: "Qiymətləndirmə vərəqi" - Sahələr: "Müddət", "Şərh" - Düymələr: "Bu qiymətlərdən istifadə et", "Ləğv et", "Vərəqi yadda saxla"
- Pəncərə "Tədbir əlavə edin" - Açılır: "Tədbir əlavə et" - Sahələr: "Nə edilməlidir", "Son tarix", "Təfərrüatlar" - Düymələr: "Ləğv et", "Tədbir əlavə et"
- Pəncərə "Sahə qiymətləndirməsi istəyin" - Açılır: "Sahə qiymətləndirməsi" - Sahələr: "Başlıq", "Kimə təyin edilsin", "Son tarix" - Düymələr: "Ləğv et", "Qiymətləndirmə istə"

**Göstəriləcək heç nə olmadıqda**

- No documents yet: Add the company registration first. It lowers the risk rating once verified.
- No scorecards yet: Score quality, delivery, price and service after each quarter.
- No actions: Add an action when a scorecard or an assessment shows something to fix.

**Səhifədəki qeydlər**

- Missing documents can be added by you or by the supplier under Documents. / Upload the missing documents under Documents. The buyer verifies them.

**Hər sahədə nə olmalıdır**

- `file: nullable|file|mimes:`

### Təchizatçı 360

Hər təchizatçı üzrə risk, sənədlər, qiymətləndirmə vərəqləri və açıq tədbirlər. Tam qeydi görmək üçün təchizatçını açın.

Hər təchizatçı bir siyahıda: risk, sənədlər, qiymətləndirmə vərəqləri və açıq tapşırıqlar.

**Burada nə edə bilərsiniz**

- Sənədlərinin müddəti bitən və ya balı düşən təchizatçıları vaxtında görün
- Tam mənzərə üçün təchizatçını açın

Hər təchizatçı bir siyahıda: risk, sənədlər, qiymətləndirmə vərəqləri və açıq tapşırıqlar.

- **Ünvan:** `/supplier-360`
- **Harada yerləşir:** İnzibatçı: Təchizatçılar > Təchizatçı 360; Alıcı: Təhlil > Təchizatçı 360
- **İcazə sahəsi:** Təchizatçılar (baxış)
- **Yuxarıdakı göstəricilər:** "Yüksək riskli təchizatçılar", "Müddəti bitmiş sənədlər", "Waiting for approval (registered, not yet approved)", "Açıq tədbir planları"
- **Cədvəl sütunları:** "Təchizatçı", "Status", "Risk", "Sənədlər", "Son qiymətləndirmə vərəqi", "Açıq tədbirlər", "Reytinq"
- **Axtarış sahəsi:** "Təchizatçı və ya şəhər üzrə axtar"

**Göstəriləcək heç nə olmadıqda**

- No suppliers yet: Suppliers appear here once they are added or register themselves.

## Necə etməli

### Təchizatçının cəlb edilməsi və idarə olunması

Təchizatçı əlavə olunur, təsdiqlənir, sənədləri yenilənir və çatdırılmalardan sonra qiymətləndirilir.

1. **Alıcı:** Təchizatçını "Təchizatçılar" səhifəsində əlavə edin və ya siyahını "İdxal / ixrac" səhifəsində Excel və ya CSV-dən idxal edin.
2. **Alıcı:** Əlaqə şəxsini dəvət edin. Həmin şəxs parol təyin etmək üçün keçidi olan e-poçt alır.
3. **Təchizatçı:** Şirkət profilini doldurun və tələb olunan sənədləri (PDF, JPG və ya PNG) bitmə tarixləri ilə yükləyin.
4. **Alıcı:** Yoxlayın və təchizatçını "Aktiv" edin. Sorğulara yalnız aktiv təchizatçıları dəvət etmək olar.
5. **Alıcı:** Çatdırılmalardan sonra qiymətləndirmə vərəqi doldurun (keyfiyyət, çatdırılma, xidmət). Reytinq bütün sistemdə ulduzlarla göstərilir.
6. **Sistem:** Müddəti bitmək üzrə olan sənəd barədə bitmə tarixindən 14 gün əvvəl məlumat verilir.

**Bilmək faydalıdır**

- Təchizatçını "Qeyri-aktiv" və ya "Bloklanıb" statusuna keçirmək olar. Bloklanmış təchizatçını dəvət etmək və ya qalib seçmək olmaz.
- "Təchizatçı 360" bütün təchizatçılar üzrə riski, sənədləri, qiymətləndirmə vərəqlərini və açıq tapşırıqları bir siyahıda göstərir.
- Qiymətləndirmə pəncərəsi rübün qeydlərinin nə dediyini göstərir: vaxtında çatdırılmalar, rədd edilmiş miqdar, digər təkliflərlə müqayisədə qiymət, uyğun gəlməyən hesab-fakturalar. "Bu qiymətlərdən istifadə et" onları doldurur; siz yoxlayıb yadda saxlayırsınız.
- Risk hesablanarkən ilin xərclərinin 40%-ni və ya daha çoxunu alan təchizatçı, mübahisəli hesab-fakturalar və altı ayda çatdırılmaların 70%-dən azının vaxtında olması da nəzərə alınır.

### Edit supplier … Add supplier

1. Təchizatçı kataloqu səhifəsini açın (Təchizatçılar > Təchizatçılar).
2. Bu sahələri doldurun: Şirkətin adı, Kateqoriya, Şəhər, Əlaqə şəxsi, E-poçt, Telefon.
3. Bitirmək üçün "Təchizatçını yadda saxla" düyməsini seçin.

### Yenidən aktiv et

1. Təchizatçı kataloqu səhifəsini açın (Təchizatçılar > Təchizatçılar).
2. Bu sahələri doldurun: Səbəb.
3. Bitirmək üçün "Təsdiqlə" düyməsini seçin.

### Sorğuya dəvət et

1. Təchizatçı kataloqu səhifəsini açın (Təchizatçılar > Təchizatçılar).
2. "RFQ-yə dəvət et" düyməsini seçin.
3. Bu sahələri doldurun: Sorğu.
4. Bitirmək üçün "Dəvət et" düyməsini seçin.

### Sənəd əlavə edin

1. Təchizatçı 360 səhifəsini açın.
2. "Sənəd əlavə et" düyməsini seçin.
3. Bu sahələri doldurun: Növ, Başlıq, Bitmə tarixi, Fayl.
4. Bitirmək üçün "Sənəd əlavə et" düyməsini seçin.

### Qiymətləndirmə vərəqi

1. Təchizatçı 360 səhifəsini açın.
2. "Qiymətləndirmə vərəqi" düyməsini seçin.
3. Bu sahələri doldurun: Müddət, Şərh.
4. Bitirmək üçün "Vərəqi yadda saxla" düyməsini seçin.

### Tədbir əlavə edin

1. Təchizatçı 360 səhifəsini açın.
2. "Tədbir əlavə et" düyməsini seçin.
3. Bu sahələri doldurun: Nə edilməlidir, Son tarix, Təfərrüatlar.
4. Bitirmək üçün "Tədbir əlavə et" düyməsini seçin.

### Sahə qiymətləndirməsi istəyin

1. Təchizatçı 360 səhifəsini açın.
2. "Sahə qiymətləndirməsi" düyməsini seçin.
3. Bu sahələri doldurun: Başlıq, Kimə təyin edilsin, Son tarix.
4. Bitirmək üçün "Qiymətləndirmə istə" düyməsini seçin.

## Statuslar

**Təchizatçı**

- **Təsdiq gözləyir**: Əlavə olunub, hələ yoxlanılmayıb.
- **Aktiv**: Dəvət edilə və qalib seçilə bilər.
- **Qeyri-aktiv**: Hazırda istifadə olunmur.
- **Bloklanıb**: Dəvət etmək və qalib seçmək olmaz.

Sistemdəki kod: `active`, `blocked`, `done`, `open`, `pending`, `verified`

## Sistemin tətbiq etdiyi qaydalar

- Rolunuz təchizatçının statusunu dəyişə bilməz.
- A supplier cannot go from
- Bu təchizatçı hələ kvalifikasiyadan keçməyib. Formaya Təchizatçı qeydiyyatı bölməsində baxın.
- Səbəb yazın. O, təchizatçının tarixçəsində qeyd olunur.
- Sənədin növünü seçin.
- Sənədə başlıq verin.
- Yalnız öz şirkətiniz üçün sənəd əlavə edə bilərsiniz.
- Dövr 2026-Q4 kimi görünür.
- Dörd qiymətin hər birinə 1-dən 5-ə qədər dəyər verin.
- Tədbirə başlıq və son tarix lazımdır.
- Bu tədbir artıq bağlanıb.

## Görə biləcəyiniz mesajlar

- … saved.
- Choose a request.
- Qiymətlər qeydlərdən dolduruldu. Yoxlayın və yadda saxlayın.
- Field assessment … requested.

## Tez-tez verilən suallar

Q: Təchizatçı kataloqu və 360 harada yerləşir?
A: İnzibatçı: menyu Təchizatçılar > Təchizatçılar. Alıcı: menyu Şəbəkə > Təchizatçılar. İnzibatçı: menyu Təchizatçılar > Təchizatçı 360. Alıcı: menyu Təhlil > Təchizatçı 360.

Q: Təchizatçı kataloqu və 360 bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Təchizatçı kataloqu və 360 bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı.

Q: Təchizatçı kataloqu və 360 bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Təchizatçı kataloqu və 360 bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı.

Q: Təchizatçı kataloqu səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Təchizatçı əlavə et", "RFQ-yə dəvət et", "İxrac", "Təchizatçı 360-ı aç", "Redaktə et", "Yenidən aktiv et", "Ləğv et", "Təchizatçını yadda saxla", "Təsdiqlə", "Dəvət et".

Q: Təchizatçı kataloqu siyahısı nəyi göstərir?
A: Sütunları: "Təchizatçı", "Status", "Kateqoriya", "İştirak", "Göstəricilər", "Əlaqə".

Q: "Edit supplier … Add supplier" pəncərəsindən necə istifadə edim?
A: 1) Təchizatçı kataloqu səhifəsini açın (Təchizatçılar > Təchizatçılar). 2) Bu sahələri doldurun: Şirkətin adı, Kateqoriya, Şəhər, Əlaqə şəxsi, E-poçt, Telefon. 3) Bitirmək üçün "Təchizatçını yadda saxla" düyməsini seçin.

Q: "Yenidən aktiv et" pəncərəsindən necə istifadə edim?
A: 1) Təchizatçı kataloqu səhifəsini açın (Təchizatçılar > Təchizatçılar). 2) Bu sahələri doldurun: Səbəb. 3) Bitirmək üçün "Təsdiqlə" düyməsini seçin.

Q: "Sorğuya dəvət et" pəncərəsindən necə istifadə edim?
A: 1) Təchizatçı kataloqu səhifəsini açın (Təchizatçılar > Təchizatçılar). 2) "RFQ-yə dəvət et" düyməsini seçin. 3) Bu sahələri doldurun: Sorğu. 4) Bitirmək üçün "Dəvət et" düyməsini seçin.

Q: Təchizatçı 360 səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Sahə qiymətləndirməsi", "Qiymətləndirmə vərəqi", "Mesajlar", "Sənəd əlavə et", "Açıq", "Yoxla", "Rədd et", "Yeni qiymətləndirmə vərəqi", "Tədbir əlavə et", "Bitmiş kimi qeyd et", "Ləğv et", "Bu qiymətlərdən istifadə et", "Vərəqi yadda saxla", "Qiymətləndirmə istə".

Q: Təchizatçı 360 siyahısı nəyi göstərir?
A: Sütunları: "Sənəd", "Növ", "Bitmə tarixi", "Status", "Müddət", "Keyfiyyət", "Çatdırılma", "Qiymət", "Xidmət", "Bal", "Şərh".

Q: "Sənəd əlavə edin" pəncərəsindən necə istifadə edim?
A: 1) Təchizatçı 360 səhifəsini açın. 2) "Sənəd əlavə et" düyməsini seçin. 3) Bu sahələri doldurun: Növ, Başlıq, Bitmə tarixi, Fayl. 4) Bitirmək üçün "Sənəd əlavə et" düyməsini seçin.

Q: "Qiymətləndirmə vərəqi" pəncərəsindən necə istifadə edim?
A: 1) Təchizatçı 360 səhifəsini açın. 2) "Qiymətləndirmə vərəqi" düyməsini seçin. 3) Bu sahələri doldurun: Müddət, Şərh. 4) Bitirmək üçün "Vərəqi yadda saxla" düyməsini seçin.

Q: "Tədbir əlavə edin" pəncərəsindən necə istifadə edim?
A: 1) Təchizatçı 360 səhifəsini açın. 2) "Tədbir əlavə et" düyməsini seçin. 3) Bu sahələri doldurun: Nə edilməlidir, Son tarix, Təfərrüatlar. 4) Bitirmək üçün "Tədbir əlavə et" düyməsini seçin.

Q: "Sahə qiymətləndirməsi istəyin" pəncərəsindən necə istifadə edim?
A: 1) Təchizatçı 360 səhifəsini açın. 2) "Sahə qiymətləndirməsi" düyməsini seçin. 3) Bu sahələri doldurun: Başlıq, Kimə təyin edilsin, Son tarix. 4) Bitirmək üçün "Qiymətləndirmə istə" düyməsini seçin.

Q: Təchizatçı 360 siyahısı nəyi göstərir?
A: Sütunları: "Təchizatçı", "Status", "Risk", "Sənədlər", "Son qiymətləndirmə vərəqi", "Açıq tədbirlər", "Reytinq".

Q: təchizatçı üçün "Təsdiq gözləyir" statusu nə deməkdir?
A: Əlavə olunub, hələ yoxlanılmayıb.

Q: təchizatçı üçün "Aktiv" statusu nə deməkdir?
A: Dəvət edilə və qalib seçilə bilər.

Q: təchizatçı üçün "Qeyri-aktiv" statusu nə deməkdir?
A: Hazırda istifadə olunmur.

Q: təchizatçı üçün "Bloklanıb" statusu nə deməkdir?
A: Dəvət etmək və qalib seçmək olmaz.

Q: Xatırlatmalar göndərilmir.
A: "SLA izləyicisi"ni açın. Saatlıq yoxlama işləməyibsə, serverin planlayıcısı qurulmayıb: səhifə təlimatı göstərir. "Yoxlamanı indi işə sal" da seçə bilərsiniz.

Q: Təchizatçı kataloqu və 360 bölməsində sistem əməliyyatı niyə rədd edir?
A: Qayda pozulduqda rədd edir. Mesajlar: Rolunuz təchizatçının statusunu dəyişə bilməz. | A supplier cannot go from | Bu təchizatçı hələ kvalifikasiyadan keçməyib. Formaya Təchizatçı qeydiyyatı bölməsində baxın. | Səbəb yazın. O, təchizatçının tarixçəsində qeyd olunur. | Sənədin növünü seçin. | Sənədə başlıq verin. | Yalnız öz şirkətiniz üçün sənəd əlavə edə bilərsiniz. | Dövr 2026-Q4 kimi görünür. | Dörd qiymətin hər birinə 1-dən 5-ə qədər dəyər verin. | Tədbirə başlıq və son tarix lazımdır. | Bu tədbir artıq bağlanıb.

Q: Təchizatçının istifadəçisini, satıcını və ya mağaza işçisini harada əlavə edim?
A: Təchizatçının istifadəçisi Təchizatçılar, Təchizatçı istifadəçiləri bölməsində əlavə olunur. Satıcı və ya mağaza işçisi Bazarlar və mağazalar, Satıcılar və mağaza işçiləri bölməsində əlavə olunur. Hər ikisində əvvəl istifadəçi hesabı, sonra təchizatçı və ya mağaza, sonra rol gəlir.
