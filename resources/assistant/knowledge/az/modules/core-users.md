# Users & access and activity log

Hesablar, rollar və hər rola nə icazə verilir.

- **Modul:** İnsanlar
- **İcazə sahəsi:** İstifadəçilər və rollar

## Kim istifadə edə bilər

| Rol | Baxış | Yaratma | Redaktə | Təsdiq |
|---|---|---|---|---|
| İnzibatçı | bəli | bəli | bəli | bəli |
| Alıcı | xeyr | xeyr | xeyr | xeyr |
| Təchizatçı | xeyr | xeyr | xeyr | xeyr |
| Satıcı | xeyr | xeyr | xeyr | xeyr |
| Bazar işçisi | xeyr | xeyr | xeyr | xeyr |
| Təchizatçının sahə işçisi | xeyr | xeyr | xeyr | xeyr |

## Necə işləyir

- "İstifadəçilər və rollar" bölməsində beş səhifə var: İstifadəçilər, Təsdiq gözləyir, Rollar və icazələr, Təhlükəsizlik siyasəti və Giriş tarixçəsi.
- Rolun tətbiqin hər sahəsi üzrə icazələri var: Baxış, Yaratma, Redaktə, Təsdiq, İxrac və Silmə.
- Hazır rollardan başqa administrator "Rollar və icazələr" səhifəsində öz rollarını yarada və iki rolu müqayisə edə bilər; fərqlər seçilir.
- Bir şəxsə rolundan istisna vermək olar: bir icazə artıq və ya bir icazə əskik, bu həmin şəxsin səhifəsində təyin olunur.
- "Təhlükəsizlik siyasəti" parol qaydalarını (ən qısa parol, simvol, məşhur parolların rədd edilməsi, bitmə müddəti, son parolların təkrar istifadə edilməməsi), giriş kodunu (hansı rollar üçün, cihazın yadda saxlanması), sessiyaları (fəaliyyətsizlikdən sonra çıxış, ən uzun sessiya, bir şəxsə bir sessiya), səhv parollardan sonra kilidlənməni və qeydiyyat və dəvət qaydalarını təyin edir.
- "Giriş tarixçəsi" hər girişi və hər uğursuz cəhdi vaxtı, cihazı və ünvanı ilə göstərir. Şəxsin səhifəsində administrator onun indi harada daxil olduğunu görür və onu hər yerdən çıxara bilər.
- Özü qeydiyyatdan keçən şəxs, təhlükəsizlik siyasəti bunu tələb edəndə, administrator onu təsdiqləyənə və ya rədd edənə qədər "Təsdiq gözləyir" səhifəsində gözləyir.
- Səhv parollardan sonra kilidlənən hesab təhlükəsizlik siyasətində təyin olunan müddətdən sonra və ya administrator kilidi açanda dərhal açılır.

## Səhifələr

### İstifadəçilər və rollar

Sistemə daxil ola bilən hər kəs, nə edə bildikləri və hesablarının necə qorunduğu.

Hesablar, rollar və hər rola nə icazə verilir.

**Burada nə edə bilərsiniz**

- Şəxsi üç hissədə əlavə edin və e-poçtla dəvət edin
- Şəxsi açın: kimdir, nə edə bilər, harada daxil olub və nə edib
- Özü qeydiyyatdan keçənləri təsdiqləyin və ya rədd edin
- Hesabı deaktiv edin və açıq sənədlərini həmkara təhvil verin
- Hər rolun nəyə baxa və nəyi dəyişə biləcəyini modul-modul təyin edin
- Öz rollarınızı yaradın və bir şəxsə rolundan istisna verin
- Parol və giriş qaydalarını təyin edin və giriş tarixçəsini oxuyun

**Məsləhət:** Toplu əməliyyatlar: dəvəti yenidən göndər, deaktiv et, ixrac et.

Hesablar, rollar və hər rola nə icazə verilir.

- **Ünvan:** `/users`
- **Harada yerləşir:** İnzibatçı: İnsanlar > İstifadəçilər və rollar
- **İcazə sahəsi:** İstifadəçilər və rollar (baxış)
- **Cədvəl sütunları:** "İstifadəçi", "Rol", "Şöbə", "Status", "2 addım", "Son aktivlik", "Şəxs", "Qeydiyyat rolu", "Şirkət", "Yoxlamalar", "Qeydiyyat tarixi"
- **Axtarış sahəsi:** "Ad, e-poçt, telefon və ya şöbə üzrə axtar"
- **Düymələr:** "İstifadəçi əlavə et", "Dəvəti yenidən göndər", "Deaktiv et", "İxrac", "Təsdiqlə", "Əlavə məlumat istə", "Rədd et", "Ləğv et", "Göndər"
- **Sahələr:** "Səbəb", "Sualınız"

**Pəncərələr və yan panellər**

- Pəncərə "Qeydiyyatı rədd et" - Açılır: "Rədd et" - Sahələr: "Səbəb" - Düymələr: "Ləğv et", "Rədd et"
- Pəncərə "Əlavə məlumat istə" - Açılır: "Əlavə məlumat istə" - Sahələr: "Sualınız" - Düymələr: "Ləğv et", "Göndər"

**Göstəriləcək heç nə olmadıqda**

- Nobody is waiting: People who register themselves appear here until an administrator approves or rejects them.

**Əməliyyatdan əvvəl verilən suallar**

- Seçilmiş hesablar deaktiv edilsin? Onlar sistemə daxil ola bilməyəcək.

**Səhifədəki qeydlər**

- Approval of registrations is switched off. People who register can sign in at once. Switch it on under Feature flags.
- Asked before: …

### Rollar və icazələr

Rol icazələr toplusudur. Onu burada dəyişin, həmin rolu olan hər kəs dəyişikliyi dərhal alır.

- **Ünvan:** `/users/roles`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** İstifadəçilər və rollar (baxış)
- **Cədvəl sütunları:** "Sahə"
- **Düymələr:** "Rolları müqayisə et", "Yeni rol", "İnsanlar", "Tarixçə", "Yeni rol kimi kopyala", "Sil", "İmtina et", "Rolu yadda saxla", "Ləğv et", "Rol yarat"
- **Sahələr:** "Ad", "Buradan kopyala", "Təsvir", "Bununla müqayisə et"
- **Siyahılarda təklif olunan seçimlər:** "Rol seçin"

**Pəncərələr və yan panellər**

- Pəncərə "Yeni rol" - Sahələr: "Ad", "Buradan kopyala", "Təsvir" - Düymələr: "Ləğv et", "Rol yarat"
- Pəncərə "Rolları müqayisə et" - Açılır: "Rolları müqayisə et" - Sahələr: "Bununla müqayisə et"

**Göstəriləcək heç nə olmadıqda**

- No difference: Both roles may do exactly the same.

**Əməliyyatdan əvvəl verilən suallar**

- Bu rol silinsin? Bunu geri qaytarmaq olmur.

### Təhlükəsizlik siyasəti

Hər hesabın əməl etdiyi qaydalar. Dəyişiklik növbəti girişdən tətbiq olunur və jurnala yazılır.

- **Ünvan:** `/users/security`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** İstifadəçilər və rollar (baxış)
- **Düymələr:** "' . e($label) . '", "İmtina et", "Qaydanı yadda saxla"
- **Səhifədəki bölmələr:** "Parollar", "Giriş kodu", "Sessiyalar və kilidləmə", "Qeydiyyat və dəvətlər"

**Səhifədəki qeydlər**

- …% of active users sign in with a code.
- … accounts are locked now. Show them

**Hər sahədə nə olmalıdır**

- `p.password_min: required|integer|min:8|max:64`
- `p.password_history: required|integer|min:0|max:24`
- `p.lock_after: required`

### Giriş tarixçəsi

Hər giriş və hər uğursuz cəhd, 12 ay saxlanılır.

- **Ünvan:** `/users/sign-ins`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** İstifadəçilər və rollar (baxış)
- **Cədvəl sütunları:** "Vaxt", "Şəxs", "Nəticə", "Cihaz", "Başlanğıc", "Qeyd"
- **Axtarış sahəsi:** "Şəxs, e-poçt, cihaz və ya ünvan axtar"

**Göstəriləcək heç nə olmadıqda**

- No sign-ins recorded yet: They appear here from the next sign-in on.

### İstifadəçi əlavə et

Bir səhifədə üç qısa hissə. Sağdakı düyməni basana qədər heç nə göndərilmir.

- **Ünvan:** `/users/create`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** İstifadəçilər və rollar (yaratma)
- **Düymələr:** "Send invitation / Add user", "Ləğv et"
- **Səhifədəki bölmələr:** "1 · Person", "2 · Role and access", "3 · Invitation"
- **Sahələr:** "Tam ad", "İş e-poçtu", "Telefon", "Dil", "Şöbə", "Vəzifə", "Təchizatçı şirkət", "Kimə tabedir", "Təsdiq limiti", "Qarşılama qeydi"
- **Siyahılarda təklif olunan seçimlər:** "English", "Azərbaycanca", "Русский", "Şirkəti seçin", "Heç kim"

**Hər sahədə nə olmalıdır**

- `f.name: required|string|min:2|max:120`
- `f.email: required`
- `f.phone: nullable|string|max:40`
- `f.locale: required|in:en,az,ru`
- `f.department: nullable|string|max:80`
- `f.position: nullable|string|max:120`
- `f.manager_id: nullable|exists:users,id`
- `f.role: required`
- `f.limit: nullable`
- `f.note: nullable|string|max:500`

### Users Show

- **Ünvan:** `/users/{user}`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** İstifadəçilər və rollar (baxış)
- **Tablar:** "İcmal", "Giriş icazələri", "Təhlükəsizlik", "Fəaliyyət"
- **Cədvəl sütunları:** "Sahə"
- **Düymələr:** "Mesaj", "Redaktə et", "Dəvəti yenidən göndər", "Parol təyin etmə keçidini göndər", "Yenidən aktiv et", "Deaktiv et", "Təsdiqlə", "Rədd et", "Rolu dəyiş", "Rolu aç", "İstisna əlavə et", "Sil", "Dəyişiklik", "Hər yerdən çıxış et", "Çıxış", "Kilidi aç", "Söndür", "Keçid göndər", "Hamısı", "Ləğv et", "Yadda saxla", "İstisnanı yadda saxla"
- **Səhifədəki bölmələr:** "Bu şəxs qeydiyyatdan keçib və təsdiq gözləyir", "Şəxs", "Hesab", "48Source-da iş", "Əvəzedici", "Rol nəyə icazə verir", "Bu nə deməkdir", "Bu şəxs üçün istisnalar", "Təsdiq limiti", "Hazırda daxil olub", "Qoruma", "Son girişlər", "Bu şəxsin etdiyi və hesabla edilən hər şey"
- **Sahələr:** "Tam ad", "İş e-poçtu", "Telefon", "Dil", "Şöbə", "Vəzifə", "Rol", "Təchizatçı şirkət", "Təsdiq limiti", "Sahə", "İcazə", "Nə baş verir", "Bu tarixədək", "Səbəb", "Kim təhvil alır"
- **Siyahılarda təklif olunan seçimlər:** "English", "Azərbaycanca", "Русский", "Şirkəti seçin", "Sahəni seçin", "Roldan əlavə olaraq ver", "Roldan geri al", "Həmkar seçin"

**Pəncərələr və yan panellər**

- Pəncərə "İstifadəçini redaktə et" - Sahələr: "Tam ad", "İş e-poçtu", "Telefon", "Dil", "Şöbə", "Vəzifə", "Rol", "Təchizatçı şirkət", "Təsdiq limiti" - Düymələr: "Ləğv et", "Yadda saxla"
- Pəncərə "İstisna əlavə et" - Sahələr: "Sahə", "İcazə", "Nə baş verir", "Bu tarixədək", "Səbəb" - Düymələr: "Ləğv et", "İstisnanı yadda saxla"
- Pəncərə "Hesabı deaktiv et" - Sahələr: "Kim təhvil alır" - Düymələr: "Ləğv et", "Deaktiv et"
- Pəncərə "Qeydiyyatı rədd et" - Açılır: "Rədd et" - Sahələr: "Səbəb" - Düymələr: "Ləğv et", "Rədd et"

**Göstəriləcək heç nə olmadıqda**

- Not signed in anywhere: Devices appear here while the person is signed in.

**Əməliyyatdan əvvəl verilən suallar**

- Bu hesab yenidən aktiv edilsin? Şəxs yenidən daxil ola biləcək.
- Bu istisna silinsin? Yenə rol qərar verəcək.
- Bu şəxs bütün cihazlardan çıxarılsın?
- Bu şəxs üçün 2 addımlı giriş söndürülsün?

**Səhifədəki qeydlər**

- The registration was rejected. … ($u->decider) … ($u->decided_at)…
- The invitation link has expired. Send the invitation again so that the person can set a password.
- Bu hesab deaktiv ediləndə açıq sənədləri kimin təhvil alacağı soruşulur.
- Bu şəxsin hələ açıq sənədləri var. Onları kimin təhvil alacağını seçin.

**Hər sahədə nə olmalıdır**

- `f.name: required|string|min:2|max:120`
- `f.email: required`
- `f.phone: nullable|string|max:40`
- `f.locale: required|in:en,az,ru`
- `f.department: nullable|string|max:80`
- `f.position: nullable|string|max:120`
- `f.role: required`
- `f.limit: nullable`

### Activity logs … My activity

Who did what and when. Every business action is recorded and cannot be edited. … What you did in 48Source and when. The record cannot be edited.

**Jurnallar.** Kim nə vaxt nə edib.

**Burada nə edə bilərsiniz**

- Sahə və şəxs üzrə axtarın və filtrləyin
- İxrac

**Məsləhət:** İnzibatçıdan başqa hər kəs yalnız öz fəaliyyətini görür.

Kim nə vaxt nə edib.

- **Ünvan:** `/logs`
- **Harada yerləşir:** İnzibatçı: Sistem > Jurnallar; Alıcı: Qeydlər > Fəaliyyət jurnalları; Təchizatçı: Qeydlər > Fəaliyyət jurnalları; Satıcı: Qeydlər > Fəaliyyət jurnalları; Təchizatçının sahə işçisi: İşim > Fəaliyyətim
- **Cədvəl sütunları:** "Vaxt", "İstifadəçi", "Sahə", "Hadisə", "Qeyd"
- **Axtarış sahəsi:** "Əməliyyat, şəxs və ya qeyd üzrə axtar"

**Göstəriləcək heç nə olmadıqda**

- Nothing recorded yet: Actions appear here as people work.

## Necə etməli

### Qeydiyyatı rədd et

1. İstifadəçilər və rollar səhifəsini açın (İnsanlar > İstifadəçilər və rollar).
2. "Rədd et" düyməsini seçin.
3. Bu sahələri doldurun: Səbəb.
4. Bitirmək üçün "Rədd et" düyməsini seçin.

### Əlavə məlumat istə

1. İstifadəçilər və rollar səhifəsini açın (İnsanlar > İstifadəçilər və rollar).
2. "Əlavə məlumat istə" düyməsini seçin.
3. Bu sahələri doldurun: Sualınız.
4. Bitirmək üçün "Göndər" düyməsini seçin.

### Yeni rol

1. Rollar və icazələr səhifəsini açın.
2. Bu sahələri doldurun: Ad, Buradan kopyala, Təsvir.
3. Bitirmək üçün "Rol yarat" düyməsini seçin.

### Rolları müqayisə et

1. Rollar və icazələr səhifəsini açın.
2. "Rolları müqayisə et" düyməsini seçin.
3. Bu sahələri doldurun: Bununla müqayisə et.

### İstifadəçini redaktə et

1. Users Show səhifəsini açın.
2. Bu sahələri doldurun: Tam ad, İş e-poçtu, Telefon, Dil, Şöbə, Vəzifə, Rol, Təchizatçı şirkət, Təsdiq limiti.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

### İstisna əlavə et

1. Users Show səhifəsini açın.
2. Bu sahələri doldurun: Sahə, İcazə, Nə baş verir, Bu tarixədək, Səbəb.
3. Bitirmək üçün "İstisnanı yadda saxla" düyməsini seçin.

### Hesabı deaktiv et

1. Users Show səhifəsini açın.
2. Bu sahələri doldurun: Kim təhvil alır.
3. Bitirmək üçün "Deaktiv et" düyməsini seçin.

### Qeydiyyatı rədd et

1. Users Show səhifəsini açın.
2. "Rədd et" düyməsini seçin.
3. Bu sahələri doldurun: Səbəb.
4. Bitirmək üçün "Rədd et" düyməsini seçin.

## Sistemin tətbiq etdiyi qaydalar

- Kopyalanacaq rolu seçin.
- Rola 2-60 hərfdən ibarət ad verin.
- Bu adda başqa rol artıq var.
- Bu rol hələ insanlarda var. Əvvəlcə onlara başqa rol verin.
- Bu rol artıq mövcud deyil.
- Sahəni və icazəni seçin.
- Öz icazələrinizi dəyişə bilməzsiniz.
- Bu şəxsin niyə istisna olduğunu bir neçə sözlə yazın.
- Bitmə tarixi keçmişdə ola bilməz.

## Görə biləcəyiniz mesajlar

- İnzibatçılar İstifadəçilər və rollar üzərində həmişə tam nəzarəti saxlayır, ona görə heç kim kənarda qala bilməz.
- Hazır rolu silmək olmur.
- Heç nə dəyişmədi.
- Siyasət yadda saxlanıldı. Növbəti girişdən tətbiq olunur.
- … saved.
- İstisna silindi. Yenə rol qərar verir.
- Invitation sent again to ….
- Keçid yalnız aktiv və ya dəvət edilmiş hesaba göndərilə bilər.
- A set-password link was sent to ….
- Özünüzü hər yerdən çıxarmaq üçün "Ayarlar"dan istifadə edin.
- Hesabın kilidi açıldı. Şəxs indi daxil ola bilər.
- 2-step sign-in is off for …. They can turn it on again in Settings.

## Tez-tez verilən suallar

Q: Users & access and activity log harada yerləşir?
A: İnzibatçı: menyu İnsanlar > İstifadəçilər və rollar. İnzibatçı: menyu Sistem > Jurnallar. Alıcı: menyu Qeydlər > Fəaliyyət jurnalları. Təchizatçı: menyu Qeydlər > Fəaliyyət jurnalları. Satıcı: menyu Qeydlər > Fəaliyyət jurnalları. Təchizatçının sahə işçisi: menyu İşim > Fəaliyyətim.

Q: Users & access and activity log bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı.

Q: Users & access and activity log bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı.

Q: Users & access and activity log bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı.

Q: Users & access and activity log bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı.

Q: İstifadəçilər və rollar səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "İstifadəçi əlavə et", "Dəvəti yenidən göndər", "Deaktiv et", "İxrac", "Təsdiqlə", "Əlavə məlumat istə", "Rədd et", "Ləğv et", "Göndər".

Q: İstifadəçilər və rollar siyahısı nəyi göstərir?
A: Sütunları: "İstifadəçi", "Rol", "Şöbə", "Status", "2 addım", "Son aktivlik", "Şəxs", "Qeydiyyat rolu", "Şirkət", "Yoxlamalar", "Qeydiyyat tarixi".

Q: "Qeydiyyatı rədd et" pəncərəsindən necə istifadə edim?
A: 1) İstifadəçilər və rollar səhifəsini açın (İnsanlar > İstifadəçilər və rollar). 2) "Rədd et" düyməsini seçin. 3) Bu sahələri doldurun: Səbəb. 4) Bitirmək üçün "Rədd et" düyməsini seçin.

Q: "Əlavə məlumat istə" pəncərəsindən necə istifadə edim?
A: 1) İstifadəçilər və rollar səhifəsini açın (İnsanlar > İstifadəçilər və rollar). 2) "Əlavə məlumat istə" düyməsini seçin. 3) Bu sahələri doldurun: Sualınız. 4) Bitirmək üçün "Göndər" düyməsini seçin.

Q: Rollar və icazələr səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Rolları müqayisə et", "Yeni rol", "İnsanlar", "Tarixçə", "Yeni rol kimi kopyala", "Sil", "İmtina et", "Rolu yadda saxla", "Ləğv et", "Rol yarat".

Q: Rollar və icazələr siyahısı nəyi göstərir?
A: Sütunları: "Sahə".

Q: "Yeni rol" pəncərəsindən necə istifadə edim?
A: 1) Rollar və icazələr səhifəsini açın. 2) Bu sahələri doldurun: Ad, Buradan kopyala, Təsvir. 3) Bitirmək üçün "Rol yarat" düyməsini seçin.

Q: "Rolları müqayisə et" pəncərəsindən necə istifadə edim?
A: 1) Rollar və icazələr səhifəsini açın. 2) "Rolları müqayisə et" düyməsini seçin. 3) Bu sahələri doldurun: Bununla müqayisə et.

Q: Təhlükəsizlik siyasəti səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "' . e($label) . '", "İmtina et", "Qaydanı yadda saxla".

Q: Giriş tarixçəsi siyahısı nəyi göstərir?
A: Sütunları: "Vaxt", "Şəxs", "Nəticə", "Cihaz", "Başlanğıc", "Qeyd".

Q: İstifadəçi əlavə et səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Send invitation / Add user", "Ləğv et".

Q: Users Show səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Mesaj", "Redaktə et", "Dəvəti yenidən göndər", "Parol təyin etmə keçidini göndər", "Yenidən aktiv et", "Deaktiv et", "Təsdiqlə", "Rədd et", "Rolu dəyiş", "Rolu aç", "İstisna əlavə et", "Sil", "Dəyişiklik", "Hər yerdən çıxış et", "Çıxış", "Kilidi aç", "Söndür", "Keçid göndər", "Hamısı", "Ləğv et", "Yadda saxla", "İstisnanı yadda saxla".

Q: Users Show siyahısı nəyi göstərir?
A: Sütunları: "Sahə".

Q: "İstifadəçini redaktə et" pəncərəsindən necə istifadə edim?
A: 1) Users Show səhifəsini açın. 2) Bu sahələri doldurun: Tam ad, İş e-poçtu, Telefon, Dil, Şöbə, Vəzifə, Rol, Təchizatçı şirkət, Təsdiq limiti. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: "İstisna əlavə et" pəncərəsindən necə istifadə edim?
A: 1) Users Show səhifəsini açın. 2) Bu sahələri doldurun: Sahə, İcazə, Nə baş verir, Bu tarixədək, Səbəb. 3) Bitirmək üçün "İstisnanı yadda saxla" düyməsini seçin.

Q: "Hesabı deaktiv et" pəncərəsindən necə istifadə edim?
A: 1) Users Show səhifəsini açın. 2) Bu sahələri doldurun: Kim təhvil alır. 3) Bitirmək üçün "Deaktiv et" düyməsini seçin.

Q: "Qeydiyyatı rədd et" pəncərəsindən necə istifadə edim?
A: 1) Users Show səhifəsini açın. 2) "Rədd et" düyməsini seçin. 3) Bu sahələri doldurun: Səbəb. 4) Bitirmək üçün "Rədd et" düyməsini seçin.

Q: Activity logs … My activity siyahısı nəyi göstərir?
A: Sütunları: "Vaxt", "İstifadəçi", "Sahə", "Hadisə", "Qeyd".

Q: Yeni istifadəçini necə əlavə edim və ya rolun nə edə biləcəyini necə dəyişim?
A: İstifadəçilər və rollar səhifəsini açın. Şəxsi rolu ilə əlavə edin və ya Rollar və icazələr tabını açıb hər rolun nəyə baxa, nə yarada, redaktə edə və təsdiqləyə biləcəyini işarələyin.

Q: Bir şəxsə rolundan çox və ya az icazə necə verim?
A: "İstifadəçilər və rollar" bölməsini açın, şəxsi açın və "İstisnalar" altında istisna əlavə edin. İstisna yalnız həmin şəxs üçün bir icazəni verir və ya götürür. Bir neçə nəfər üçün "Rollar və icazələr" səhifəsində öz rolunuzu yaradın.

Q: Hər kəs üçün parol qaydalarını və ya giriş kodunu necə təyin edim?
A: "İstifadəçilər və rollar", "Təhlükəsizlik siyasəti" bölməsini açın. Orada ən qısa parolu, onun bitmə müddətini, səhv parollardan sonra hesabın nə vaxt kilidləndiyini, sessiyanın müddətini və hansı rolların girişdə kod tələb etdiyini təyin edirsiniz.

Q: Kimin haradan daxil olduğunu harada görürəm?
A: "İstifadəçilər və rollar", "Giriş tarixçəsi" bölməsini açın. Hər giriş və hər uğursuz cəhd vaxtı, cihazı və ünvanı ilə göstərilir. İndi harada daxil olduğunu görmək və onu hər yerdən çıxarmaq üçün şəxsi açın.

Q: Users & access and activity log bölməsində sistem əməliyyatı niyə rədd edir?
A: Qayda pozulduqda rədd edir. Mesajlar: Kopyalanacaq rolu seçin. | Rola 2-60 hərfdən ibarət ad verin. | Bu adda başqa rol artıq var. | Bu rol hələ insanlarda var. Əvvəlcə onlara başqa rol verin. | Bu rol artıq mövcud deyil. | Sahəni və icazəni seçin. | Öz icazələrinizi dəyişə bilməzsiniz. | Bu şəxsin niyə istisna olduğunu bir neçə sözlə yazın. | Bitmə tarixi keçmişdə ola bilməz.

Q: İstifadəçilər səhifəsində niyə «İstifadəçi əlavə et» yoxdur?
A: İstifadəçilər və rollar səhifəsi hər hesabı göstərir, amma heç kimi əlavə etmir. İnsanlar öz modulunda əlavə olunur: əməkdaşlar İşçi qüvvəsində, təchizatçı istifadəçiləri Təchizatçılarda, satıcılar və mağaza işçiləri Bazarlar və mağazalarda.

Q: Kimsə necə inzibatçı olur?
A: İnzibatçı və ya sahib şirkət əməkdaşının səhifəsini açır və İnzibatçı hüquqları ver düyməsini basır. İlk inzibatçı sistem qurulanda yaradılır. Heç kim birbaşa inzibatçı kimi əlavə edilə bilməz.

Q: Təşkilatın sahibi kimdir?
A: Tətbiqi holdinq üçün idarə edən şəxs. Nişan şəxsin səhifəsində göstərilir. Sahib başqa sahib təyin edə bilər, sonuncu sahib isə götürülə bilməz.

Q: Kiminsə nə edə biləcəyini necə dəyişim?
A: İşçi qüvvəsində onun vəzifəsini, və ya Vəzifələr və səlahiyyətlər bölməsində həmin vəzifənin rolunu, və ya İşçi qüvvəsi, Rollar bölməsində rolun icazələrini dəyişin. Yalnız bir şəxs üçün onun hesabını açın və istisna əlavə edin.
