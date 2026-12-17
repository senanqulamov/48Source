# Integrations, import and export

Mühasibat sistemi və digər proqramlarla əlaqə.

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

### İnteqrasiyalar

48Source mühasibat sisteminiz və digər proqramlarla necə əlaqə saxlayır: onlar sənədləri API vasitəsilə oxuyur, 48Source isə nəsə baş verdikdə onlara xəbər verir.

Mühasibat sistemi və digər proqramlarla əlaqə.

**Burada nə edə bilərsiniz**

- API açarları yaradın və ləğv edin
- Hadisələr barədə başqa sistemə xəbər verən vebhuklar əlavə edin
- Sorğuların və çatdırılmaların jurnalını oxuyun
- Uğursuz çatdırılmanı yenidən göndərin

**Məsləhət:** Açar bir dəfə göstərilir. Onu digər sistemdə saxlayın.

Digər sistemlər üçün API açarları, göndərilən bildirişlər və hər ikisinin jurnalı.

- **Ünvan:** `/integrations`
- **Harada yerləşir:** İnzibatçı: Sistem > İnteqrasiyalar
- **İcazə sahəsi:** Sistem ayarları (baxış)
- **Tablar:** "İcmal", "API açarları"
- **Yuxarıdakı göstəricilər:** "Active API keys (systems that may call in)", "Calls so far (all keys together)", "Waiting to be sent (sent every minute)", "Son 24 saatda uğursuz"
- **Cədvəl sütunları:** "Metod", "Ünvan", "Nə edir", "Tələb edir", "Təyinatı", "Açar", "May", "Sorğular", "Son istifadə", "Bitmə tarixi", "Status", "Vaxt", "İstiqamət", "Hadisə", "Qeyd", "Sistem", "Cəhdlər"
- **Axtarış sahəsi:** "Hadisə, qeyd və ya mesaj axtar"
- **Düymələr:** "Create API key", "Qəbuledici əlavə et", "Gözləyən mesajları indi göndər", "API açarları", "Göndərilən bildirişlər", "Əvəzinə fayl ixracı", "Ləğv et", "Sınaq göndər", "Redaktə et", "Switch off / Switch on", "Qəbuledicini sil", "Ləğv et", "Create key", "Onu saxladım", "Yadda saxla", "Yenidən göndər"
- **Səhifədəki bölmələr:** "Accounting connector - Works with any system that can call an API, including 1C", "Bağlantı məlumatları", "Nəyi çağırmaq olar"
- **Sahələr:** "Açar nə üçündür", "Bitmə tarixi", "Ad", "Mesajları qəbul edən ünvan"

**Pəncərələr və yan panellər**

- Pəncərə "Create API key" - Sahələr: "Açar nə üçündür", "Bitmə tarixi" - Düymələr: "Ləğv et", "Create key"
- Pəncərə "Açarı indi kopyalayın" - Düymələr: "Onu saxladım"
- Pəncərə "Edit receiver … Add receiver" - Sahələr: "Ad", "Mesajları qəbul edən ünvan" - Düymələr: "Ləğv et", "Yadda saxla"

**Göstəriləcək heç nə olmadıqda**

- No API keys yet: Create a key for each system that reads from 48Source. The key is shown once; only you and that system should have it.
- Nobody is told yet: Add the address of a system that wants to know at once when an order is issued, a receipt recorded or an invoice approved.
- Nothing sent or received yet: Messages sent out, and calls that changed something or failed, are listed here.

**Əməliyyatdan əvvəl verilən suallar**

- Bu açar ləğv edilsin? Ondan istifadə edən sistem dərhal rədd ediləcək.
- Bu qəbuledici silinsin? Onu gözləyən mesajlar göndərilməyəcək.

**Səhifədəki qeydlər**

- Every message is JSON with the header X-48Source-Signature: an HMAC-SHA256 of the body made with the signing secret. The receiver should check it. A message that is not accepted is tried again after 1, 5, 30 and 120 minutes.
- Açar yalnız bu dəfə göstərilir. Onu indi digər sistemdə saxlayın. İtərsə, onu ləğv edib yenisini yaradın.

### Göndərilən e-poçtlar

Sistemin yazdığı hər məktub və onun göndərilib-göndərilmədiyi.

**Burada nə edə bilərsiniz**

- E-poçtu alıcı və ya mövzu üzrə tapın
- Göndərilməmiş e-poçtlara baxın

- **Ünvan:** `/outbox`
- **Harada yerləşir:** İnzibatçı: Sistem > Göndərilən e-poçtlar
- **İcazə sahəsi:** Sistem ayarları (baxış)
- **Cədvəl sütunları:** "Vaxt", "Kimə", "Mövzu", "Sahə", "Status"
- **Axtarış sahəsi:** "Alıcı və ya mövzu üzrə axtar"
- **Düymələr:** "Yenidən göndər"

**Göstəriləcək heç nə olmadıqda**

- No emails yet: Emails appear here as notifications are sent.

**Səhifədəki qeydlər**

- (! $on)Email is switched off. People only get notifications inside the app. Switch it on under Settings. ($mailer === 'log')Mail is written to the log file, not delivered. Set MAIL_MAILER and the SMTP details in .env to send real email. Email is on. Mailer: ….

### İdxal / ixrac

Siyahıları Excel və ya CSV-dən gətirin və ya çıxarın. Beş qısa addım, və idxalı başlatmayınca heç nə saxlanmır.

Təchizatçıları Excel və ya CSV-dən idxal edin və hər siyahının harada ixrac oluna biləcəyinə baxın.

**Burada nə edə bilərsiniz**

- Şablonu yükləyin, doldurun, idxal edin
- Nəyin idxal olunduğuna və nəyin ötürüldüyünə baxın

Təchizatçıları Excel və ya CSV-dən idxal edin və hər siyahının harada ixrac oluna biləcəyinə baxın.

- **Ünvan:** `/import-export`
- **Harada yerləşir:** İnzibatçı: Sistem > İdxal / ixrac
- **İcazə sahəsi:** Sistem ayarları (baxış)
- **Cədvəl sütunları:** "Vaxt", "Nə", "Kim"
- **Düymələr:** "Yenidən başlayın", "Geri", "CSV şablonu", "Excel şablonu", "Faylı yoxla", "Başqa fayl", "İdxalı başlat", "İxracı başlat", "Yenidən yüklə", "See what was imported / Open the list", "Import something else / Export something else"
- **Səhifədəki bölmələr:** "Son idxal və ixraclar", "Fayl belə görünür", "Sizin fayl", "Faylda nə olacaq"

**Göstəriləcək heç nə olmadıqda**

- Nothing you can use here: Your role cannot do this for any list. Ask an administrator.

**Səhifədəki qeydlər**

- Sorğular, sifarişlər, fakturalar, müqavilələr və tələbnamələr 48Source daxilində yaradılır, çünki təsdiqlər və qaydalar orada işləyir. Onları ixrac etmək olar, idxal etmək olmaz.
- … rows found. The columns match the template. Nothing is saved yet.

**Hər sahədə nə olmalıdır**

- `file: required|file|mimes:xlsx,csv,txt|max:4096`

## Necə etməli

### Create API key

1. İnteqrasiyalar səhifəsini açın (Sistem > İnteqrasiyalar).
2. Bu sahələri doldurun: Açar nə üçündür, Bitmə tarixi.
3. Bitirmək üçün "Create key" düyməsini seçin.

### Edit receiver … Add receiver

1. İnteqrasiyalar səhifəsini açın (Sistem > İnteqrasiyalar).
2. Bu sahələri doldurun: Ad, Mesajları qəbul edən ünvan.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

## Sistemin tətbiq etdiyi qaydalar

- The file was read more than 30 minutes ago. Upload it again.
- İnteqrasiyaları yalnız inzibatçı dəyişə bilər.
- Say what the key is for, in 3 to 120 characters, for example
- Bitmə tarixi keçmişdə ola bilməz.
- https:// ilə başlayan tam ünvan verin
- Ünvan açıq https:// ünvanı olmalıdır.
- Qəbulediciyə 3-dən 120 simvola qədər ad verin.
- Xəbər veriləcək ən azı bir hadisə seçin.
- Yalnız çatdırılmamış mesajı yenidən göndərmək olar.
- Choose what to export.
- This list cannot be imported.
- The first row of the file needs the column
- The file has no rows under its first row.
- The file has more than

## Görə biləcəyiniz mesajlar

- Əvvəlcə faylı yoxlayın.

## Tez-tez verilən suallar

Q: Integrations, import and export harada yerləşir?
A: İnzibatçı: menyu Sistem > İnteqrasiyalar. İnzibatçı: menyu Sistem > Göndərilən e-poçtlar. İnzibatçı: menyu Sistem > İdxal / ixrac.

Q: Integrations, import and export bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı.

Q: Integrations, import and export bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı.

Q: Integrations, import and export bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı.

Q: Integrations, import and export bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı.

Q: İnteqrasiyalar səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Create API key", "Qəbuledici əlavə et", "Gözləyən mesajları indi göndər", "API açarları", "Göndərilən bildirişlər", "Əvəzinə fayl ixracı", "Ləğv et", "Sınaq göndər", "Redaktə et", "Switch off / Switch on", "Qəbuledicini sil", "Ləğv et", "Create key", "Onu saxladım", "Yadda saxla", "Yenidən göndər".

Q: İnteqrasiyalar siyahısı nəyi göstərir?
A: Sütunları: "Metod", "Ünvan", "Nə edir", "Tələb edir", "Təyinatı", "Açar", "May", "Sorğular", "Son istifadə", "Bitmə tarixi", "Status", "Vaxt", "İstiqamət", "Hadisə", "Qeyd", "Sistem", "Cəhdlər".

Q: "Create API key" pəncərəsindən necə istifadə edim?
A: 1) İnteqrasiyalar səhifəsini açın (Sistem > İnteqrasiyalar). 2) Bu sahələri doldurun: Açar nə üçündür, Bitmə tarixi. 3) Bitirmək üçün "Create key" düyməsini seçin.

Q: "Edit receiver … Add receiver" pəncərəsindən necə istifadə edim?
A: 1) İnteqrasiyalar səhifəsini açın (Sistem > İnteqrasiyalar). 2) Bu sahələri doldurun: Ad, Mesajları qəbul edən ünvan. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: Göndərilən e-poçtlar səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Yenidən göndər".

Q: Göndərilən e-poçtlar siyahısı nəyi göstərir?
A: Sütunları: "Vaxt", "Kimə", "Mövzu", "Sahə", "Status".

Q: İdxal / ixrac səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Yenidən başlayın", "Geri", "CSV şablonu", "Excel şablonu", "Faylı yoxla", "Başqa fayl", "İdxalı başlat", "İxracı başlat", "Yenidən yüklə", "See what was imported / Open the list", "Import something else / Export something else".

Q: İdxal / ixrac siyahısı nəyi göstərir?
A: Sütunları: "Vaxt", "Nə", "Kim".

Q: Integrations, import and export bölməsində sistem əməliyyatı niyə rədd edir?
A: Qayda pozulduqda rədd edir. Mesajlar: The file was read more than 30 minutes ago. Upload it again. | İnteqrasiyaları yalnız inzibatçı dəyişə bilər. | Say what the key is for, in 3 to 120 characters, for example | Bitmə tarixi keçmişdə ola bilməz. | https:// ilə başlayan tam ünvan verin | Ünvan açıq https:// ünvanı olmalıdır. | Qəbulediciyə 3-dən 120 simvola qədər ad verin. | Xəbər veriləcək ən azı bir hadisə seçin. | Yalnız çatdırılmamış mesajı yenidən göndərmək olar. | Choose what to export. | This list cannot be imported. | The first row of the file needs the column
