# System health, feature flags, inspector and control console

Verilənlər bazası, keş, poçt, planlayıcı və fayl anbarının işləyib-işləmədiyi.

- **Modul:** İnzibatçılıq
- **İcazə sahəsi:** Sistem ayarları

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

### Demo sorğuları

Açıq səhifədə nümayiş istəyən şəxslər. Onlara yazın, sonra sorğunu qeyd edin.

Açıq səhifədə nümayiş istəyən şəxslər.

- **Ünvan:** `/demo-requests`
- **Harada yerləşir:** İnzibatçı: Sistem > Demo sorğuları
- **İcazə sahəsi:** Sistem ayarları (baxış)
- **Cədvəl sütunları:** "Qəbul edilib", "Şirkət", "Əlaqə", "Nə alırlar", "Status"
- **Axtarış sahəsi:** "Ad, şirkət və ya e-poçt üzrə axtarın"
- **Düymələr:** "Yeniyə qaytar", "Bağla", "Əlaqə saxlanılıb kimi qeyd et"

**Göstəriləcək heç nə olmadıqda**

- No demo requests yet: They appear here when someone sends the form on the public page.

### Rəylər

İnsanların səhifədə iki dəfə klikləyərək göndərdikləri: sözləri, səhifə və göstərdikləri yer.

İnsanların səhifədə iki dəfə klikləyərək göndərdikləri.

- **Ünvan:** `/feedback`
- **Harada yerləşir:** İnzibatçı: Sistem > Rəylər
- **İcazə sahəsi:** Sistem ayarları (baxış)
- **Cədvəl sütunları:** "Qəbul edilib", "Növ", "Mesaj", "Səhifə", "Başlanğıc", "Status"
- **Axtarış sahəsi:** "Mətn və ya səhifə üzrə axtar"
- **Düymələr:** "Yeniyə qaytar", "Qeydi saxla", "Hazır kimi işarələ"
- **Sahələr:** "Komanda üçün qeyd"

**Göstəriləcək heç nə olmadıqda**

- No feedback yet: It appears here when someone double clicks a page and sends a message.

**Hər sahədə nə olmalıdır**

- `note: nullable|string|max:2000`

### Yoxlayıcı

Hər gecə saxlanmış rəqəmlər, sənəd zəncirləri və icazələr yarandıqları qeydlərdən yenidən hesablanır. Burada üst-üstə düşməyənlər göstərilir. Heç nə avtomatik dəyişdirilmir.

Saxlanmış hər rəqəm, sənəd zənciri və icazə öz qeydlərindən yenidən hesablanır və üst-üstə düşməyənlər göstərilir.

- **Ünvan:** `/system/inspector`
- **Harada yerləşir:** İnzibatçı: Sistem > Yoxlayıcı
- **İcazə sahəsi:** Sistem ayarları (baxış)
- **Cədvəl sütunları:** "Ciddilik", "Nə üst-üstə düşmür", "Qeyd", "Olmalıdır", "Saxlanıb", "Ətraflı", "İlk görülüb", "Qeydlər"
- **Düymələr:** "İndi yoxla", "All areas…"
- **Səhifədəki bölmələr:** "Nəticələr", "Who can see what - Records each role's first active person sees, as the pages filter them. A dash: no permission for that page."

**Göstəriləcək heç nə olmadıqda**

- Nothing here … Nothing to report: No findings match this filter. Clear it to see the rest. … Every figure that was checked adds up.

### Sistem

**Sistemin vəziyyəti.** Verilənlər bazası, keş, poçt, planlayıcı və fayl anbarının işləyib-işləmədiyi.

**Burada nə edə bilərsiniz**

- Hər xidməti bir baxışda yoxlayın

Verilənlər bazası, keş, poçt, planlayıcı və fayl anbarının işləyib-işləmədiyi.

- **Ünvan:** `/system/health`
- **Harada yerləşir:** İnzibatçı: Sistem > Sistemin vəziyyəti
- **İcazə sahəsi:** Sistem ayarları (baxış)
- **Tablar:** "Xidmətlər", "Valyutalar"
- **Yuxarıdakı göstəricilər:** "Overall (services working)", "Bu gün uğursuz məktublar", "Events today (logged actions)", "Poçt çatdırılması"
- **Düymələr:** "İndi yenidən yoxla", "Switch off / Switch on", "Təchizatçıları idxal et", "Mühasibat ixracı", "RFQ-ləri ixrac et", "Deactivate / Activate", "Valyuta əlavə et", "Şablon", "İdxal"
- **Səhifədəki bölmələr:** "Services - Checked each time this page opens", "Feature flags - Changes take effect at once and are logged", "İdxal və ixrac", "Currencies - Active currencies can be chosen on requests, quotations and contracts", "Valyuta əlavə edin", "Import suppliers - Excel or CSV, checked row by row", "Son idxallar"
- **Sahələr:** "Kod", "Ad"

**Səhifədəki qeydlər**

- İdxal 48Source şablonları ilə .xlsx və .csv qəbul edir. Hər siyahı göstərdiyini ixrac edir.
- … supplier(s) added. ($report['errors']) … row(s) were skipped: ($report['errors'] as $e)…

**Hər sahədə nə olmalıdır**

- `file: required|file|mimes:xlsx,csv,txt|max:2048`

### Sistem

**Funksiya açarları.** Əlavə funksiyaları bütün təşkilat üçün yandırın və ya söndürün.

**Burada nə edə bilərsiniz**

- Funksiyanı yandırın və ya söndürün

Əlavə funksiyaları bütün təşkilat üçün yandırın və ya söndürün.

- **Ünvan:** `/system/flags`
- **Harada yerləşir:** İnzibatçı: Sistem > Funksiya açarları
- **İcazə sahəsi:** Sistem ayarları (baxış)
- **Tablar:** "Xidmətlər", "Valyutalar"
- **Yuxarıdakı göstəricilər:** "Overall (services working)", "Bu gün uğursuz məktublar", "Events today (logged actions)", "Poçt çatdırılması"
- **Düymələr:** "İndi yenidən yoxla", "Switch off / Switch on", "Təchizatçıları idxal et", "Mühasibat ixracı", "RFQ-ləri ixrac et", "Deactivate / Activate", "Valyuta əlavə et", "Şablon", "İdxal"
- **Səhifədəki bölmələr:** "Services - Checked each time this page opens", "Feature flags - Changes take effect at once and are logged", "İdxal və ixrac", "Currencies - Active currencies can be chosen on requests, quotations and contracts", "Valyuta əlavə edin", "Import suppliers - Excel or CSV, checked row by row", "Son idxallar"
- **Sahələr:** "Kod", "Ad"

**Səhifədəki qeydlər**

- İdxal 48Source şablonları ilə .xlsx və .csv qəbul edir. Hər siyahı göstərdiyini ixrac edir.
- … supplier(s) added. ($report['errors']) … row(s) were skipped: ($report['errors'] as $e)…

**Hər sahədə nə olmalıdır**

- `file: required|file|mimes:xlsx,csv,txt|max:2048`

### İdarəetmə konsolu

Yalnız təchizatçı sahibi üçün. Modulları və cədvəlləri aç və ya bağla, lisenziyanı yoxla və tətbiqi kilidlə.

Vendor owner console: modules, data, license and the application lock.

- **Ünvan:** `/control/{tab?}`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **Tablar:** "İcmal", "Modullar", "Məlumat və cədvəllər", "Lisenziya", "Audit jurnalı", "Kilid"
- **Cədvəl sütunları:** "Cədvəl", "Sətir", "Aiddir", "Əlçatan"
- **Düymələr:** "Dəyiş", "İndi yenidən yoxla", "Tətbiqi kiliddən çıxar", "İndi kilidlə"
- **Səhifədəki bölmələr:** "Bu nüsxə", "Modules and submodules - Off hides the menu and refuses the routes. The stored data is kept.", "Data and tables - A table under an off module is locked. Turning one off hides its feature; the rows stay.", "Owner audit log - Every action in this console, kept apart from the application."
- **Sahələr:** "Parolunuzla təsdiqləyin", "Səbəb (audit jurnalında saxlanılır)"

**Göstəriləcək heç nə olmadıqda**

- Nothing yet: Owner actions appear here.

**Səhifədəki qeydlər**

- Müştəri imzalanmış müqavilədə lisenziya yoxlaması və kilidlə razılaşdı. Kilid ekranı təchizatçını və onunla necə əlaqə saxlamağı göstərir.
- Kilidləndikdə hər səhifə kilid ekranını göstərir və server hər əməliyyatı rədd edir, sadəcə gizlətmir. İstifadəçilər məlumatlarını saxlayır. Bunu ödənişsizlik və ya fövqəladə hal üçün istifadə edin.
- Locked by … ($lockedAt) at … . ($lockReasonNow)Reason: …

**Hər sahədə nə olmalıdır**

- `lockReason: required|string|max:300`
- `password: required|string`

## Sistemin tətbiq etdiyi qaydalar

- Valyuta kodu üç hərfdən ibarətdir, məsələn GBP.
- Valyutaya ad verin.
- … is already in the list.
- Ən azı bir valyuta aktiv qalmalıdır.
- The file needs at least the column

## Görə biləcəyiniz mesajlar

- Inspector ran :n checks: :f findings (:new new, :res resolved).
- Valyuta yeniləndi.
- {…[
- The application is locked for everyone but you.
- The application is open again.
- License re-checked.

## Tez-tez verilən suallar

Q: System health, feature flags, inspector and control console harada yerləşir?
A: İnzibatçı: menyu Sistem > Demo sorğuları. İnzibatçı: menyu Sistem > Rəylər. İnzibatçı: menyu Sistem > Yoxlayıcı. İnzibatçı: menyu Sistem > Sistemin vəziyyəti. İnzibatçı: menyu Sistem > Funksiya açarları.

Q: System health, feature flags, inspector and control console bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı.

Q: System health, feature flags, inspector and control console bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı.

Q: System health, feature flags, inspector and control console bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı.

Q: System health, feature flags, inspector and control console bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı.

Q: Demo sorğuları səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Yeniyə qaytar", "Bağla", "Əlaqə saxlanılıb kimi qeyd et".

Q: Demo sorğuları siyahısı nəyi göstərir?
A: Sütunları: "Qəbul edilib", "Şirkət", "Əlaqə", "Nə alırlar", "Status".

Q: Rəylər səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Yeniyə qaytar", "Qeydi saxla", "Hazır kimi işarələ".

Q: Rəylər siyahısı nəyi göstərir?
A: Sütunları: "Qəbul edilib", "Növ", "Mesaj", "Səhifə", "Başlanğıc", "Status".

Q: Yoxlayıcı səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "İndi yoxla", "All areas…".

Q: Yoxlayıcı siyahısı nəyi göstərir?
A: Sütunları: "Ciddilik", "Nə üst-üstə düşmür", "Qeyd", "Olmalıdır", "Saxlanıb", "Ətraflı", "İlk görülüb", "Qeydlər".

Q: Sistem səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "İndi yenidən yoxla", "Switch off / Switch on", "Təchizatçıları idxal et", "Mühasibat ixracı", "RFQ-ləri ixrac et", "Deactivate / Activate", "Valyuta əlavə et", "Şablon", "İdxal".

Q: Sistem səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "İndi yenidən yoxla", "Switch off / Switch on", "Təchizatçıları idxal et", "Mühasibat ixracı", "RFQ-ləri ixrac et", "Deactivate / Activate", "Valyuta əlavə et", "Şablon", "İdxal".

Q: İdarəetmə konsolu səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Dəyiş", "İndi yenidən yoxla", "Tətbiqi kiliddən çıxar", "İndi kilidlə".

Q: İdarəetmə konsolu siyahısı nəyi göstərir?
A: Sütunları: "Cədvəl", "Sətir", "Aiddir", "Əlçatan".

Q: System health, feature flags, inspector and control console bölməsində sistem əməliyyatı niyə rədd edir?
A: Qayda pozulduqda rədd edir. Mesajlar: Valyuta kodu üç hərfdən ibarətdir, məsələn GBP. | Valyutaya ad verin. | … is already in the list. | Ən azı bir valyuta aktiv qalmalıdır. | The file needs at least the column
