# İşçi qüvvəsi

Təşkilatın adamları: harada işləyirlər, kimə tabedirlər, nəyi təsdiqləyə bilərlər və nə vaxt işdə olmurlar.

- **Modul:** Təhlil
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

- "İşçi qüvvəsi" bölməsində yeddi səhifə var: İcmal, İnsanlar, Təşkilati struktur, Məzuniyyət, Vəzifələr və səlahiyyət, İşə qəbul və çıxış və Ayarlar.
- Əməkdaşın nömrəsi, şöbəsi, vəzifəsi, rəhbəri, sahəsi, məşğulluq növü və əlaqə məlumatları var. Hər əməkdaş istifadəçidir: İstifadəçilər səhifəsində əlavə edilən əməkdaş hesabı İşçi qüvvəsində özü görünür.
- Təşkilati struktur kimin kimə tabe olmasına görə qurulur. Rəhbəri olmayanlar "İcmal" səhifəsində diqqət tələb edənlər kimi göstərilir.
- Məzuniyyətin illik məzuniyyət, xəstəlik, ödənişsiz məzuniyyət və ezamiyyət kimi növləri, hər şəxs üçün qalığı və kimin işdə olmadığını göstərən təqvimi var. Bayram günləri götürülən günlər kimi sayılmır.
- Məzuniyyət sorğusunu şəxsin rəhbəri və ya administrator təsdiqləyir və ya rədd edir. İşdə olmadığı günlər üçün əvəzedici təyin etmək olar.
- Vəzifənin dərəcəsi var və onun təsdiq limiti ola bilər və ya limitsiz ola bilər. Vəzifədəki şəxs sənədləri bu məbləğə qədər təsdiqləyir; şəxsin özünə qoyulan limit onu əvəz edir. Administratorların limiti yoxdur.
- Əməkdaş işə qəbul olunanda və ya çıxanda adi addımlarla yoxlama siyahısı başlayır. Addımlar "İşə qəbul və çıxış" səhifəsində işarələnir, addımların siyahıları isə "İşçi qüvvəsi"nin "Ayarlar" səhifəsində təyin olunur.
- Əməkdaşın sənədlərini bitmə tarixi ilə saxlamaq olar. "İcmal" səhifəsi 30 gün ərzində bitən və ya artıq bitmiş sənədləri və 14 gün ərzində bitən sınaq müddətlərini göstərir.

## Səhifələr

### İşçi qüvvəsi

Təşkilatın adamları: harada işləyirlər, kimə tabedirlər, nəyi təsdiqləyə bilərlər və nə vaxt işdə olmurlar.

**Burada nə edə bilərsiniz**

- Şöbəsi, vəzifəsi və rəhbəri ilə əməkdaş əlavə edin
- Təşkilat sxeminə və rəhbəri olmayanlara baxın
- Məzuniyyəti ümumi təqvimdə sorğu edin, təsdiqləyin və planlaşdırın
- Dərəcəsi və təsdiq limiti olan vəzifələr təyin edin
- İşə qəbul və işdən çıxma yoxlama siyahılarını izləyin və əməkdaş sənədlərini saxlayın

**Məsləhət:** Vəzifənin təsdiq limiti həmin vəzifədəki hər kəsə aiddir, əgər şəxsin öz limiti yoxdursa.

The workforce: departments, approval authority and leave.

- **Ünvan:** `/workforce`
- **Harada yerləşir:** İnzibatçı: İnsanlar > İşçi qüvvəsi
- **İcazə sahəsi:** İstifadəçilər və rollar (baxış)
- **Düymələr:** "Əməkdaş əlavə et", "İşçi hesablarından əlavə et", "Əlavə et"
- **Səhifədəki bölmələr:** "Diqqətinizi tələb edir", "Şöbələr üzrə əməkdaşlar", "Bu gün işdə olmayanlar", "Son 6 ayda gələnlər və gedənlər"

**Göstəriləcək heç nə olmadıqda**

- No employees yet: Add the first employee, or make a record for every staff account in one step.
- Nothing waits for you: Requests, stand-ins, documents and checklists are all in order.

### İnsanlar

Hər əməkdaş vəzifəsi, şöbəsi və rəhbəri ilə. Bütün məlumat üçün şəxsi açın.

- **Ünvan:** `/workforce/people`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** İstifadəçilər və rollar (baxış)
- **Cədvəl sütunları:** "Əməkdaş", "Nömrə", "Vəzifə", "Şöbə", "Rəhbər", "Obyekt", "Başlanıb", "Status", "Hesab"
- **Axtarış sahəsi:** "Ad, e-poçt, vəzifə və ya nömrə axtar"
- **Düymələr:** "Əməkdaş əlavə et"

**Göstəriləcək heç nə olmadıqda**

- No employees yet: Add the first employee to start the org chart.

### Əməkdaş əlavə et

Şəxs, onun işi və daxil olduğu hesab. İşçi qüvvəsindəki hər şəxs istifadəçidir.

- **Ünvan:** `/workforce/people/create`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** İstifadəçilər və rollar (yaratma)
- **Düymələr:** "Əməkdaş əlavə et", "Ləğv et"
- **Səhifədəki bölmələr:** "1. İstifadəçi hesabı", "2. İş", "3. Giriş hüququ"
- **Sahələr:** "Tam ad", "İş e-poçtu", "İş telefonu", "Mobil", "Təcili əlaqə şəxsi", "Vəzifə", "Şöbə", "Rəhbər", "Obyekt", "Məşğulluq", "İlk gün", "Sınaq müddəti", "Şəxsi təsdiq limiti"
- **Siyahılarda təklif olunan seçimlər:** "Vəzifəni seçin", "Şöbəni seçin", "Heç kim", "Sahəni seçin", "Yoxdur", "1 ay", "2 ay", "3 ay", "6 ay"

**Səhifədəki qeydlər**

- There are no positions yet. Add positions

### Əməkdaş

- **Ünvan:** `/workforce/people/{employee}`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** İstifadəçilər və rollar (baxış)
- **Cədvəl sütunları:** "Tarixlər", "Növ", "İş günləri", "Status", "Qərar verən", "Əvəzedici", "Sənəd", "Əlavə edilib", "Etibarlılıq tarixi"
- **Düymələr:** "Mesaj", "Redaktə et", "Məzuniyyət əlavə et", "İşdən çıxmanı ləğv et", "İşdən çıxmanı qeyd et", "Açıq", "Hesabı aç", "Hesab ver", "Başlanğıc", "Əvvəlki il", "Növbəti il", "Qərar ver", "Ləğv et", "Sənəd əlavə et", "Yüklə", "Sil", "Yadda saxla", "Vəzifələr", "Əlavə et"
- **Səhifədəki bölmələr:** "İş", "Tabelik xətti", "Əlaqə", "İstifadəçi hesabı", "İşdə deyil", "Joining checklist … Leaving checklist", "İşə qəbul siyahısı", "İl bir baxışda", "Sorğular", "Sənədlər", "Bu şəxs nəyi təsdiqləyə bilər", "Olmadıqda əvəzedici", "İş tarixçəsi"
- **Sahələr:** "Tam ad", "İş e-poçtu", "İş telefonu", "Mobil", "Təcili əlaqə şəxsi", "Vəzifə", "Şöbə", "Rəhbər", "Obyekt", "Məşğulluq", "İlk gün", "Sınaq müddəti bu tarixədək", "Şəxsi təsdiq limiti", "Növ", "Son gün", "Qeyd", "Fayl", "Etibarlılıq tarixi", "Ad", "Kim əvəz edir", "Səbəb", "Son iş günü", "Mövcud hesab", "Yeni hesabın rolu"
- **Siyahılarda təklif olunan seçimlər:** "Yoxdur", "Heç kim", "Şəxs seçin", "Yeni hesab yarat", "… (…)"

**Pəncərələr və yan panellər**

- Pəncərə "Əməkdaşı redaktə et" - Sahələr: "Tam ad", "İş e-poçtu", "İş telefonu", "Mobil", "Təcili əlaqə şəxsi", "Vəzifə", "Şöbə", "Rəhbər", "Obyekt", "Məşğulluq", "İlk gün", "Sınaq müddəti bu tarixədək", "Şəxsi təsdiq limiti" - Düymələr: "Ləğv et", "Yadda saxla"
- Pəncərə "Məzuniyyət əlavə et" - Sahələr: "Növ", "İlk gün", "Son gün", "Qeyd" - Düymələr: "Ləğv et", "Yadda saxla"
- Pəncərə "Sənəd əlavə et" - Sahələr: "Fayl", "Növ", "Etibarlılıq tarixi", "Ad" - Düymələr: "Ləğv et", "Sənəd əlavə et"
- Pəncərə "Əvəzedici əlavə et" - Sahələr: "Kim əvəz edir", "İlk gün", "Son gün", "Səbəb" - Düymələr: "Ləğv et", "Yadda saxla"
- Pəncərə "İşdən çıxmanı qeyd et" - Sahələr: "Son iş günü", "Səbəb" - Düymələr: "Ləğv et", "İşdən çıxmanı qeyd et"
- Pəncərə "Hesab ver" - Sahələr: "Mövcud hesab", "Yeni hesabın rolu" - Düymələr: "Ləğv et", "Yadda saxla"

**Göstəriləcək heç nə olmadıqda**

- No time off yet: Requests and recorded absences appear here.
- No documents yet: Add the contract, certificates and other papers of this person.

**Əməliyyatdan əvvəl verilən suallar**

- Bu şəxsin işdən çıxması ləğv edilsin?
- Bu məzuniyyət ləğv edilsin?
- Bu sənəd silinsin? Fayl da silinir.
- Bu əvəzedici silinsin?

**Səhifədəki qeydlər**

- Last working day … · …. After that day the person leaves the workforce and the account is closed. Open the checklist
- (! $e->user)This person has no account, so they approve nothing. (! $approver)The role of the account does not approve documents. The limit applies once it does. Which documents they approve comes from the role …. A document above the limit waits for somebody with a higher limit or an administrator.
- Şəxsiyyət və tibbi sənədləri yalnız "İstifadəçilər və rollar" üzrə "Təsdiq" icazəsi olanlar aça bilər.

**Hər sahədə nə olmalıdır**

- `file: required|file|mimes:`
- `doc.kind: required|in:`
- `doc.name: nullable|string|max:160`
- `doc.valid_until: nullable|date`

### Təşkilati struktur

Şöbələr və kimin kimə tabe olduğu. Hər şəxsin rəhbərinə əsasən çəkilir, ona görə həmişə aktualdır.

- **Ünvan:** `/workforce/org`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** İstifadəçilər və rollar (baxış)
- **Cədvəl sütunları:** "Şöbə", "Tərkibində olduğu", "Rəhbər", "İnsanlar", "Xərc mərkəzi", "Bu gün işdə olmayanlar"
- **Düymələr:** "Yeni şöbə", "Hamısını aç", "Hamısını bağla", ""Əməkdaşlar"ı aç", "Redaktə et", "Sil", "Ləğv et", "Yadda saxla"
- **Səhifədəki bölmələr:** "Tabelik xətləri", "Şöbələr"
- **Sahələr:** "Ad", "Tərkibində olduğu", "Rəhbər", "Xərc mərkəzi"
- **Siyahılarda təklif olunan seçimlər:** "Heç nə", "Heç kim", "Yoxdur", "… …"

**Pəncərələr və yan panellər**

- Pəncərə "Edit department … New department" - Sahələr: "Ad", "Tərkibində olduğu", "Rəhbər", "Xərc mərkəzi" - Düymələr: "Sil", "Ləğv et", "Yadda saxla"

**Göstəriləcək heç nə olmadıqda**

- No reporting lines yet: Set the manager of each person and the chart draws itself.
- No departments yet: Add the departments, then put people in them.

**Əməliyyatdan əvvəl verilən suallar**

- Bu şöbə silinsin? Bunu geri qaytarmaq olmur.

**Səhifədəki qeydlər**

- … people have no manager and lead nobody, so they are not in the chart. Show them

### Məzuniyyət

Gözləyən sorğular, kimin olmadığı və hər yoxluğun təsdiqlər üçün nə demək olduğu.

- **Ünvan:** `/workforce/time-off`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** İstifadəçilər və rollar (baxış)
- **Düymələr:** "Məzuniyyət əlavə et", "Əvvəlki", "Bu gün", "Sonrakı", "İmtina et", "Təsdiqlə", "Ləğv et", "Yadda saxla"
- **Səhifədəki bölmələr:** "Qərar gözləyir"
- **Sahələr:** "Səbəb", "Şəxs", "Növ", "İlk gün", "Son gün", "Qeyd"
- **Siyahılarda təklif olunan seçimlər:** "İşdə olmayanlar", "Əvəzedicini seçin", "Şəxsi seçin", "… ($emp->position) (…)"

**Pəncərələr və yan panellər**

- Pəncərə "Sorğunu rədd et" - Sahələr: "Səbəb" - Düymələr: "Ləğv et", "İmtina et"
- Pəncərə "Məzuniyyət əlavə et" - Sahələr: "Şəxs", "Növ", "İlk gün", "Son gün", "Qeyd" - Düymələr: "Ləğv et", "Yadda saxla"

**Göstəriləcək heç nə olmadıqda**

- Nothing waits: New requests appear here with what each absence means for the team.

**Səhifədəki qeydlər**

- This person approves documents. … wait for them now. ($in['standIn'])Stand-in: …. No stand-in is set for these days.
- Away on the same days in this team: ….

### Vəzifələr və səlahiyyət

Hər vəzifənin təsdiq limiti var. Şəxs onu vəzifə ilə alır, ona görə limitlər ad siyahısına yox, təşkilati struktura bağlıdır.

- **Ünvan:** `/workforce/positions`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** İstifadəçilər və rollar (baxış)
- **Cədvəl sütunları:** "Vəzifə", "Dərəcə", "İnsanlar", "Təsdiq limiti"
- **Düymələr:** "Yeni vəzifə", "Redaktə et", "Əlavə et", "Sil", "Təyin edin:", "Sil", "Ləğv et", "Yadda saxla"
- **Səhifədəki bölmələr:** "Vəzifələr", "Əvəzedicilər: indi və qarşıda", "Əvəzedicisi olmadan işdə deyil"
- **Sahələr:** "Ad", "Dərəcə", "Təsdiq limiti", "Kim işdə deyil", "Kim əvəz edir", "İlk gün", "Son gün", "Səbəb"
- **Siyahılarda təklif olunan seçimlər:** "Şəxs seçin"

**Pəncərələr və yan panellər**

- Pəncərə "Edit position … New position" - Sahələr: "Ad", "Dərəcə", "Təsdiq limiti" - Düymələr: "Sil", "Ləğv et", "Yadda saxla"
- Pəncərə "Əvəzedici əlavə et" - Sahələr: "Kim işdə deyil", "Kim əvəz edir", "İlk gün", "Son gün", "Səbəb" - Düymələr: "Ləğv et", "Yadda saxla"

**Göstəriləcək heç nə olmadıqda**

- No positions yet: Add the positions of the organisation with the amount each may approve.
- Everybody is covered: Approvers who are away today all have a stand-in.

**Əməliyyatdan əvvəl verilən suallar**

- Bu əvəzedici silinsin?
- Bu vəzifə silinsin? Bunu geri qaytarmaq olmur.

### İşə qəbul və çıxış

İşə başlayan və ya ayrılan hər kəs üçün yoxlama siyahısı: hesablar, təhvil-təslim və avadanlıq unudulmasın.

- **Ünvan:** `/workforce/joining`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** İstifadəçilər və rollar (baxış)
- **Düymələr:** "İşə qəbul addımları", "İşdən çıxma addımları", "Başlanğıc", "Sil", "Addım əlavə et", "Ləğv et", "Yadda saxla"

**Pəncərələr və yan panellər**

- Pəncərə "Joining steps … Leaving steps" - Düymələr: "Sil", "Addım əlavə et", "Ləğv et", "Yadda saxla"

### Heyət ayarları

Məzuniyyət növləri, iş həftəsi və qeyri-iş günləri.

- **Ünvan:** `/workforce/settings`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** İstifadəçilər və rollar (baxış)
- **Cədvəl sütunları:** "Növ", "İldə gün sayı", "Ödənilib", "Təsdiq tələb edir", "Növbəti ilə keçir"
- **Düymələr:** "Əlavə et", "Redaktə et", "Yadda saxla", "Sil", "Sil", "Ləğv et"
- **Səhifədəki bölmələr:** "Məzuniyyət növləri", "İş həftəsi", "Qeyri-iş günləri"
- **Sahələr:** "Ad", "İldə gün sayı", "Növbəti ilə keçir", "İlk gün", "Son gün"

**Pəncərələr və yan panellər**

- Pəncərə "Edit the kind of time off … New kind of time off" - Sahələr: "Ad", "İldə gün sayı", "Növbəti ilə keçir" - Düymələr: "Sil", "Ləğv et", "Yadda saxla"
- Pəncərə "Qeyri-iş günü əlavə et" - Sahələr: "Ad", "İlk gün", "Son gün" - Düymələr: "Ləğv et", "Yadda saxla"

**Əməliyyatdan əvvəl verilən suallar**

- Bu gün silinsin?
- Bu məzuniyyət növü silinsin?

## Necə etməli

### Əməkdaşı redaktə et

1. Əməkdaş səhifəsini açın.
2. Bu sahələri doldurun: Tam ad, İş e-poçtu, İş telefonu, Mobil, Təcili əlaqə şəxsi, Vəzifə, Şöbə, Rəhbər, Obyekt, Məşğulluq, İlk gün, Sınaq müddəti bu tarixədək, Şəxsi təsdiq limiti.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

### Məzuniyyət əlavə et

1. Əməkdaş səhifəsini açın.
2. Bu sahələri doldurun: Növ, İlk gün, Son gün, Qeyd.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

### Sənəd əlavə et

1. Əməkdaş səhifəsini açın.
2. Bu sahələri doldurun: Fayl, Növ, Etibarlılıq tarixi, Ad.
3. Bitirmək üçün "Sənəd əlavə et" düyməsini seçin.

### Əvəzedici əlavə et

1. Əməkdaş səhifəsini açın.
2. Bu sahələri doldurun: Kim əvəz edir, İlk gün, Son gün, Səbəb.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

### İşdən çıxmanı qeyd et

1. Əməkdaş səhifəsini açın.
2. Bu sahələri doldurun: Son iş günü, Səbəb.
3. Bitirmək üçün "İşdən çıxmanı qeyd et" düyməsini seçin.

### Hesab ver

1. Əməkdaş səhifəsini açın.
2. Bu sahələri doldurun: Mövcud hesab, Yeni hesabın rolu.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

### Edit department … New department

1. Təşkilati struktur səhifəsini açın.
2. Bu sahələri doldurun: Ad, Tərkibində olduğu, Rəhbər, Xərc mərkəzi.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

### Sorğunu rədd et

1. Məzuniyyət səhifəsini açın.
2. Bu sahələri doldurun: Səbəb.
3. Bitirmək üçün "İmtina et" düyməsini seçin.

### Məzuniyyət əlavə et

1. Məzuniyyət səhifəsini açın.
2. Bu sahələri doldurun: Şəxs, Növ, İlk gün, Son gün, Qeyd.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

### Edit position … New position

1. Vəzifələr və səlahiyyət səhifəsini açın.
2. Bu sahələri doldurun: Ad, Dərəcə, Təsdiq limiti.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

### Əvəzedici əlavə et

1. Vəzifələr və səlahiyyət səhifəsini açın.
2. Bu sahələri doldurun: Kim işdə deyil, Kim əvəz edir, İlk gün, Son gün, Səbəb.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

### Edit the kind of time off … New kind of time off

1. Heyət ayarları səhifəsini açın.
2. Bu sahələri doldurun: Ad, İldə gün sayı, Növbəti ilə keçir.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

### Qeyri-iş günü əlavə et

1. Heyət ayarları səhifəsini açın.
2. Bu sahələri doldurun: Ad, İlk gün, Son gün.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

## Statuslar

Sistemdəki kod: `active`, `approved`, `pending`

## Sistemin tətbiq etdiyi qaydalar

- Hesab üçün şəxsin iş e-poçtu lazımdır.
- Bu e-poçtla istifadəçi hesabı artıq var. Həmin şəxs artıq İşçi qüvvəsindədir və ya ora İstifadəçilər səhifəsindən düşür.
- Hesabın rolunu seçin.
- Təsdiq limiti düzgün məbləğ deyil.
- Bu əməkdaşın artıq hesabı var.
- Hələ heç bir əməkdaşa aid olmayan hesab seçin.
- Bu e-poçtla istifadəçi hesabı artıq var. Onu siyahıdan seçin.
- Məzuniyyət növünə ad verin.
- Bu adda məzuniyyət növü artıq var.
- İldə gün sayı 1-dən 366-ya qədər rəqəmdir, limitsiz üçün boş saxlayın.
- Bu növdə məzuniyyət var. Növü silmək əvəzinə söndürün.
- Günə ad verin.
- İlk və son günü göstərin. Son gün ilk gündən əvvəl ola bilməz.
- Əməkdaşın adı olmalıdır.
- İş e-poçtu düzgün ünvan deyil.
- Bu iş e-poçtu başqa əməkdaşda var.
- The … is not a valid date.
- Sınaq müddəti ilk gündən əvvəl bitə bilməz.
- Burada işləyən rəhbər seçin.
- Bu, dövrə yaradardı: seçdiyiniz rəhbər bu şəxsə tabedir.
- Bu şəxs artıq ayrılıb.
- Son iş gününü yazın. O, ilk gündən əvvəl ola bilməz.
- Şəxsin niyə ayrıldığını yazın.
- Bu şəxs üçün işdən çıxma qeyd olunmayıb.
- Şöbəyə ad verin.
- Bu adda şöbə artıq var.
- Şöbə özünün tərkibində ola bilməz.
- Bu şöbədə hələ insanlar işləyir. Əvvəlcə onları köçürün.
- Başqa şöbələr bunun tərkibindədir. Əvvəlcə onları köçürün.
- Vəzifəyə ad verin.
- Bu adda vəzifə artıq var.
- Dərəcə 1-dən 20-yə qədər rəqəmdir.
- Bu vəzifədə hələ insanlar var. Əvvəlcə onlara başqa vəzifə verin.
- Məzuniyyət növünü seçin.
- Bu şəxs təşkilatdan ayrılıb.
- Məzuniyyət bir ildən uzun ola bilməz.
- Bu tarixlər arasında iş günü yoxdur.
- Bu şəxsin həmin tarixlərdə artıq məzuniyyəti var.
- Not enough days left:
- Bu sorğu barədə artıq qərar verilib.
- Sorğunun niyə rədd edildiyini yazın.
- Not enough days left: {…[
- Bu şəxs sənədləri təsdiqləyir. O olmadıqda kimin əvəz edəcəyini seçin.
- Yalnız gözləyən və ya hələ başlamamış məzuniyyəti ləğv etmək olar.
- İşə qəbul və ya işdən çıxma seçin.
- Bu addımı iş görüləndə sistem özü işarələyir.

## Görə biləcəyiniz mesajlar

- Sənəd əlavə edildi.
- Sənəd silindi.
- Təsdiq limiti yadda saxlanıldı.
- İşə qəbul siyahısı başladı.
- Ən azı bir gün iş günü olmalıdır.
- İş həftəsi yadda saxlanıldı. Bundan sonra istənilən məzuniyyət ona görə hesablanır.
- Yadda saxlanıldı.
- Ən çoxu 8 hərf, rəqəm və ya tire yazın.
- Yadda saxlanıldı. Növbəti əməkdaşın nömrəsi bununla başlayacaq.
- Silindi.

## Tez-tez verilən suallar

Q: İşçi qüvvəsi harada yerləşir?
A: İnzibatçı: menyu İnsanlar > İşçi qüvvəsi.

Q: İşçi qüvvəsi bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı.

Q: İşçi qüvvəsi bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı.

Q: İşçi qüvvəsi bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı.

Q: İşçi qüvvəsi bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı.

Q: İşçi qüvvəsi səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Əməkdaş əlavə et", "İşçi hesablarından əlavə et", "Əlavə et".

Q: İnsanlar səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Əməkdaş əlavə et".

Q: İnsanlar siyahısı nəyi göstərir?
A: Sütunları: "Əməkdaş", "Nömrə", "Vəzifə", "Şöbə", "Rəhbər", "Obyekt", "Başlanıb", "Status", "Hesab".

Q: Əməkdaş əlavə et səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Əməkdaş əlavə et", "Ləğv et".

Q: Əməkdaş səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Mesaj", "Redaktə et", "Məzuniyyət əlavə et", "İşdən çıxmanı ləğv et", "İşdən çıxmanı qeyd et", "Açıq", "Hesabı aç", "Hesab ver", "Başlanğıc", "Əvvəlki il", "Növbəti il", "Qərar ver", "Ləğv et", "Sənəd əlavə et", "Yüklə", "Sil", "Yadda saxla", "Vəzifələr", "Əlavə et".

Q: Əməkdaş siyahısı nəyi göstərir?
A: Sütunları: "Tarixlər", "Növ", "İş günləri", "Status", "Qərar verən", "Əvəzedici", "Sənəd", "Əlavə edilib", "Etibarlılıq tarixi".

Q: "Əməkdaşı redaktə et" pəncərəsindən necə istifadə edim?
A: 1) Əməkdaş səhifəsini açın. 2) Bu sahələri doldurun: Tam ad, İş e-poçtu, İş telefonu, Mobil, Təcili əlaqə şəxsi, Vəzifə, Şöbə, Rəhbər, Obyekt, Məşğulluq, İlk gün, Sınaq müddəti bu tarixədək, Şəxsi təsdiq limiti. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: "Məzuniyyət əlavə et" pəncərəsindən necə istifadə edim?
A: 1) Əməkdaş səhifəsini açın. 2) Bu sahələri doldurun: Növ, İlk gün, Son gün, Qeyd. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: "Sənəd əlavə et" pəncərəsindən necə istifadə edim?
A: 1) Əməkdaş səhifəsini açın. 2) Bu sahələri doldurun: Fayl, Növ, Etibarlılıq tarixi, Ad. 3) Bitirmək üçün "Sənəd əlavə et" düyməsini seçin.

Q: "Əvəzedici əlavə et" pəncərəsindən necə istifadə edim?
A: 1) Əməkdaş səhifəsini açın. 2) Bu sahələri doldurun: Kim əvəz edir, İlk gün, Son gün, Səbəb. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: "İşdən çıxmanı qeyd et" pəncərəsindən necə istifadə edim?
A: 1) Əməkdaş səhifəsini açın. 2) Bu sahələri doldurun: Son iş günü, Səbəb. 3) Bitirmək üçün "İşdən çıxmanı qeyd et" düyməsini seçin.

Q: "Hesab ver" pəncərəsindən necə istifadə edim?
A: 1) Əməkdaş səhifəsini açın. 2) Bu sahələri doldurun: Mövcud hesab, Yeni hesabın rolu. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: Təşkilati struktur səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Yeni şöbə", "Hamısını aç", "Hamısını bağla", ""Əməkdaşlar"ı aç", "Redaktə et", "Sil", "Ləğv et", "Yadda saxla".

Q: Təşkilati struktur siyahısı nəyi göstərir?
A: Sütunları: "Şöbə", "Tərkibində olduğu", "Rəhbər", "İnsanlar", "Xərc mərkəzi", "Bu gün işdə olmayanlar".

Q: "Edit department … New department" pəncərəsindən necə istifadə edim?
A: 1) Təşkilati struktur səhifəsini açın. 2) Bu sahələri doldurun: Ad, Tərkibində olduğu, Rəhbər, Xərc mərkəzi. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: Məzuniyyət səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Məzuniyyət əlavə et", "Əvvəlki", "Bu gün", "Sonrakı", "İmtina et", "Təsdiqlə", "Ləğv et", "Yadda saxla".

Q: "Sorğunu rədd et" pəncərəsindən necə istifadə edim?
A: 1) Məzuniyyət səhifəsini açın. 2) Bu sahələri doldurun: Səbəb. 3) Bitirmək üçün "İmtina et" düyməsini seçin.

Q: "Məzuniyyət əlavə et" pəncərəsindən necə istifadə edim?
A: 1) Məzuniyyət səhifəsini açın. 2) Bu sahələri doldurun: Şəxs, Növ, İlk gün, Son gün, Qeyd. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: Vəzifələr və səlahiyyət səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Yeni vəzifə", "Redaktə et", "Əlavə et", "Sil", "Təyin edin:", "Sil", "Ləğv et", "Yadda saxla".

Q: Vəzifələr və səlahiyyət siyahısı nəyi göstərir?
A: Sütunları: "Vəzifə", "Dərəcə", "İnsanlar", "Təsdiq limiti".

Q: "Edit position … New position" pəncərəsindən necə istifadə edim?
A: 1) Vəzifələr və səlahiyyət səhifəsini açın. 2) Bu sahələri doldurun: Ad, Dərəcə, Təsdiq limiti. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: "Əvəzedici əlavə et" pəncərəsindən necə istifadə edim?
A: 1) Vəzifələr və səlahiyyət səhifəsini açın. 2) Bu sahələri doldurun: Kim işdə deyil, Kim əvəz edir, İlk gün, Son gün, Səbəb. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: İşə qəbul və çıxış səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "İşə qəbul addımları", "İşdən çıxma addımları", "Başlanğıc", "Sil", "Addım əlavə et", "Ləğv et", "Yadda saxla".

Q: Heyət ayarları səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Əlavə et", "Redaktə et", "Yadda saxla", "Sil", "Sil", "Ləğv et".

Q: Heyət ayarları siyahısı nəyi göstərir?
A: Sütunları: "Növ", "İldə gün sayı", "Ödənilib", "Təsdiq tələb edir", "Növbəti ilə keçir".

Q: "Edit the kind of time off … New kind of time off" pəncərəsindən necə istifadə edim?
A: 1) Heyət ayarları səhifəsini açın. 2) Bu sahələri doldurun: Ad, İldə gün sayı, Növbəti ilə keçir. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: "Qeyri-iş günü əlavə et" pəncərəsindən necə istifadə edim?
A: 1) Heyət ayarları səhifəsini açın. 2) Bu sahələri doldurun: Ad, İlk gün, Son gün. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: Məzuniyyəti necə sorğu edim və ya təsdiqləyim?
A: "İşçi qüvvəsi", "Məzuniyyət" bölməsini açın və "Yeni sorğu" seçin: şəxs, növ və tarixlər. Səhifə qalığı və başqa kimin işdə olmadığını göstərir. Şəxsin rəhbəri və ya administrator onu həmin səhifədə təsdiqləyir və ya rədd edir.

Q: Vəzifənin təsdiq limiti nə edir?
A: Vəzifənin təsdiq limiti ola bilər. Həmin vəzifədəki şəxs sənədləri bu məbləğə qədər təsdiqləyir. Şəxsin özünə qoyulan limit vəzifənin limitini əvəz edir. Administratorların limiti yoxdur.

Q: Əməkdaş işə qəbul olunanda və ya çıxanda "İşçi qüvvəsi"ndə nə baş verir?
A: Hesabın yaradılması və ya açıq sənədlərin təhvil verilməsi kimi adi addımlarla yoxlama siyahısı başlayır. Addımları işarələmək üçün "İşçi qüvvəsi", "İşə qəbul və çıxış" bölməsini açın. Hər iki siyahının addımları "İşçi qüvvəsi", "Ayarlar" altında təyin olunur.

Q: İşçi qüvvəsi bölməsində sistem əməliyyatı niyə rədd edir?
A: Qayda pozulduqda rədd edir. Mesajlar: Hesab üçün şəxsin iş e-poçtu lazımdır. | Bu e-poçtla istifadəçi hesabı artıq var. Həmin şəxs artıq İşçi qüvvəsindədir və ya ora İstifadəçilər səhifəsindən düşür. | Hesabın rolunu seçin. | Təsdiq limiti düzgün məbləğ deyil. | Bu əməkdaşın artıq hesabı var. | Hələ heç bir əməkdaşa aid olmayan hesab seçin. | Bu e-poçtla istifadəçi hesabı artıq var. Onu siyahıdan seçin. | Məzuniyyət növünə ad verin. | Bu adda məzuniyyət növü artıq var. | İldə gün sayı 1-dən 366-ya qədər rəqəmdir, limitsiz üçün boş saxlayın. | Bu növdə məzuniyyət var. Növü silmək əvəzinə söndürün. | Günə ad verin.

Q: Əməkdaşı necə əlavə edim?
A: İşçi qüvvəsi, İnsanlar bölməsini açın və Əməkdaş əlavə et düyməsini basın. Əvvəl istifadəçi hesabı, sonra şirkət, şöbə və vəzifə, sonra giriş hüququ. Rol vəzifədən gəlir. Şəxs parol təyin etmək üçün dəvət alır.

Q: «Alıcı» rolu haradadır?
A: Artıq tək «alıcı» rolu yoxdur. Şirkət əməkdaşları öz vəzifələrinin roluna malikdir: Şirkət direktoru, Şöbə rəhbəri, Satınalma mütəxəssisi, Maliyyə, Anbardar, Sahə işçisi və ya Əməkdaş.

Q: Kiminsə nə edə biləcəyini necə dəyişim?
A: İşçi qüvvəsində onun vəzifəsini, və ya Vəzifələr və səlahiyyətlər bölməsində həmin vəzifənin rolunu, və ya İşçi qüvvəsi, Rollar bölməsində rolun icazələrini dəyişin. Yalnız bir şəxs üçün onun hesabını açın və istisna əlavə edin.

Q: «Ver» düyməsinin arxasındakı siyahı niyə yalnız bir neçə nəfəri göstərir?
A: Addım yalnız rolu həmin işi görən, satın alan şirkətdə və ya holdinqdə işləyən şəxsə verilə bilər. Maliyyə yoxlaması Maliyyəyə, qəbul anbardarlara, təchizatçı seçimi satınalmaya təklif olunur. Rola hansı addımların verilə biləcəyi İşçi qüvvəsi, Rollar bölməsində təyin olunur.
