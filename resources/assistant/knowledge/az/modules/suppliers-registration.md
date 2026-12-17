# Qeydiyyat və ixtisaslaşma

Sizə təyin olunmuş sahə qiymətləndirmələri.

- **Modul:** Təchizatçılar
- **İcazə sahəsi:** Sahə qiymətləndirmələri

## Kim istifadə edə bilər

| Rol | Baxış | Yaratma | Redaktə | Təsdiq |
|---|---|---|---|---|
| İnzibatçı | bəli | bəli | bəli | bəli |
| Alıcı | bəli | xeyr | xeyr | bəli |
| Təchizatçı | bəli | bəli | bəli | xeyr |
| Satıcı | xeyr | xeyr | xeyr | xeyr |
| Bazar işçisi | xeyr | xeyr | xeyr | xeyr |
| Təchizatçının sahə işçisi | bəli | bəli | bəli | xeyr |

## Səhifələr

### Sahə qiymətləndirmələri

Site checks you asked suppliers to carry out. Approve them or return them for correction. … Site checks the buyer asked for. Answer the checklist, write the findings and submit.

**Təyin edilmiş RFQ-lər.** Sizə təyin olunmuş sahə qiymətləndirmələri.

**Burada nə edə bilərsiniz**

- Qiymətləndirməni açın, nəticələri qeyd edin, göndərin

Alıcının istədiyi və təchizatçının apardığı sahə yoxlamaları.

- **Ünvan:** `/assessments`
- **Harada yerləşir:** Təchizatçının sahə işçisi: İşim > Təyin edilmiş RFQ-lər
- **İcazə sahəsi:** Sahə qiymətləndirmələri (baxış)
- **Cədvəl sütunları:** "İstinad", "Qiymətləndirmə", "Sorğu", "Təyin edilib", "Status", "Son tarix"
- **Axtarış sahəsi:** "İstinad, başlıq və ya təchizatçı üzrə axtar"

**Göstəriləcək heç nə olmadıqda**

- No field assessments yet: Request one from a request for quotation or from a supplier profile. … When a buyer asks for a site check, it appears here.

### Sahə qiymətləndirməsi

- **Ünvan:** `/assessments/{number}`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** Sahə qiymətləndirmələri (baxış)
- **Düymələr:** "Gedişatı yadda saxla", "Göndər", "Düzəlişə qaytar", "Təsdiqlə", "Bəli", "Xeyr", "Ləğv et", "Təchizatçıya qaytar"
- **Səhifədəki bölmələr:** "Yoxlama siyahısı", "Nəticələr"
- **Sahələr:** "Sahədə nə aşkar edildi", "Nə düzəldilməlidir"

**Pəncərələr və yan panellər**

- Pəncərə "Düzəlişə qaytarılsın?" - Açılır: "Düzəlişə qaytar" - Sahələr: "Nə düzəldilməlidir" - Düymələr: "Ləğv et", "Təchizatçıya qaytar"

**Əməliyyatdan əvvəl verilən suallar**

- Bu qiymətləndirmə təsdiqlənsin?

### Təchizatçı qeydiyyatı

Qeydiyyatdan keçmiş və kvalifikasiya formasını göndərmiş təchizatçılar. Cavablara və sənədlərə baxın, sonra təsdiqləyin, düzəliş üçün qaytarın və ya rədd edin.

Baxış gözləyən təchizatçıların kvalifikasiya formaları və formanın sualları.

**Burada nə edə bilərsiniz**

- Təchizatçının cavablarını və fayllarını oxuyun
- Təsdiqləyin və ya şərhlə geri göndərin
- Formanın suallarını təyin edin

Kvalifikasiya formasını göndərmiş təchizatçılar və formanın özü.

- **Ünvan:** `/supplier-registration`
- **Harada yerləşir:** İnzibatçı: Təchizatçılar > Təchizatçı qeydiyyatı; Alıcı: Şəbəkə > Təchizatçı qeydiyyatı
- **İcazə sahəsi:** Təchizatçılar (baxış)
- **Tablar:** "Müraciətlər"
- **Yuxarıdakı göstəricilər:** "Baxış gözləyir", "Qualified suppliers (passed the form)", "Registered, form not sent (pending suppliers)", "Kvalifikasiya"
- **Cədvəl sütunları:** "Təchizatçı", "Şəhər", "Göndərilib", "Bal", "Baxan", "Status", "Sual", "Bölmə", "Cavab", "Çəki"
- **Axtarış sahəsi:** "Şirkət, e-poçt və ya şəhər axtar"
- **Düymələr:** "Sual əlavə et", "Adi sualları əlavə et", "Yuxarı köçür", "Aşağı köçür", "Redaktə et", "Switch off / Switch on", "Sualı sil", "Təchizatçı səhifəsi", "Qaydasındadır", "Qaydasında deyil", "Rədd et", "Düzəliş üçün qaytar", "Təsdiqlə", "Ləğv et", "Yadda saxla"
- **Səhifədəki bölmələr:** "Qayda", "Questions - In the order the supplier sees them"
- **Sahələr:** "Təchizatçı üçün qeyd", "Sual", "Sualın altındakı ipucu", "Bölmə", "Cavabın növü", "Seçimlər, hər sətirdə bir", "Baldakı çəki"

**Pəncərələr və yan panellər**

- Pəncərə "Edit question … Add question" - Sahələr: "Sual", "Sualın altındakı ipucu", "Bölmə", "Cavabın növü", "Seçimlər, hər sətirdə bir", "Baldakı çəki" - Düymələr: "Ləğv et", "Yadda saxla"

**Göstəriləcək heç nə olmadıqda**

- No applications yet: When a registered supplier sends the qualification form, it is listed here and you are told.
- The form is empty: Add the questions and documents a new supplier has to give you.

**Əməliyyatdan əvvəl verilən suallar**

- Bu sual silinsin? Artıq verilmiş cavablar saxlanılır.

### Kvalifikasiya

Answer the questions and upload the documents the buyer asks for. 

Təchizatçının təsdiqlənmək üçün doldurduğu forma.

**Burada nə edə bilərsiniz**

- Suallara cavab verin və faylları yükləyin
- Saxlayın və sonra davam edin
- Baxışa göndərin

Alıcının şirkətinizdən istədiyi suallar və sənədlər.

- **Ünvan:** `/qualification`
- **Harada yerləşir:** Təchizatçı: Şirkət > Kvalifikasiya
- **Düymələr:** "Sonraya saxla", "Baxışa göndər"
- **Siyahılarda təklif olunan seçimlər:** "Seçin", "Bəli", "Xeyr"

**Göstəriləcək heç nə olmadıqda**

- Nothing to fill in: The buyer has not set up a qualification form. Your company is reviewed from its profile.

**Səhifədəki qeydlər**

- Returned for changes. …
- Rejected. …
- Qualified. Your answers were approved….
- Cavablarınız alıcıdadır. Baxış zamanı onları dəyişmək olmaz.

**Hər sahədə nə olmalıdır**

- `files.*: nullable|file|mimes:`

## Necə etməli

### Sahə qiymətləndirmələri

Qiymətlər kifayət etmədikdə bir nəfər yerində yoxlama aparır və nəticə sorğuya əlavə olunur.

1. **Alıcı:** Sorğu səhifəsində təchizatçıdan sahə qiymətləndirməsi istəyin.
2. **Təchizatçı:** "Sahə işçiləri" səhifəsində sahə işçilərinizdən birini təyin edin.
3. **Sahə işçisi:** "Təyin edilmiş RFQ-lər" bölməsini açın, yoxlamanı aparın və nəticələri göndərin.
4. **Alıcı:** Qiymətləndirməni sorğu səhifəsində, "İcmal" və "Təkliflər" tablarında oxuyun.

**Bilmək faydalıdır**

- Sorğuda "Sahə qiymətləndirməsi tələb olunur" işarəsi göstərilir. O, qalibin seçilməsinə mane olmur.

### Təchizatçı qeydiyyatı və kvalifikasiyası

Yeni təchizatçı kvalifikasiya formasını doldurur. Təchizatçı təsdiqlənməzdən əvvəl alıcı cavablara və fayllara baxır.

1. **İnzibatçı:** Təchizatçı qeydiyyatı səhifəsində Forma tabını açın və sualları təyin edin: mətn, bəli və ya xeyr, seçim və ya fayl.
2. **Təchizatçı:** Kvalifikasiya səhifəsini açın, hər məcburi suala cavab verin, faylları yükləyin və göndərin.
3. **Alıcı:** Təchizatçı qeydiyyatı səhifəsini açın, cavabları oxuyun və təsdiqləyin və ya formanı şərhlə geri göndərin.
4. **Təchizatçı:** Forma geri qayıtdıqda cavabları düzəldin və yenidən göndərin.

**Bilmək faydalıdır**

- Məcburi suallar olduqca təchizatçı kvalifikasiya təsdiqlənməzdən əvvəl Aktiv edilə bilməz.

### Düzəlişə qaytarılsın?

1. Sahə qiymətləndirməsi səhifəsini açın.
2. "Düzəlişə qaytar" düyməsini seçin.
3. Bu sahələri doldurun: Nə düzəldilməlidir.
4. Bitirmək üçün "Təchizatçıya qaytar" düyməsini seçin.

### Edit question … Add question

1. Təchizatçı qeydiyyatı səhifəsini açın (Təchizatçılar > Təchizatçı qeydiyyatı).
2. Bu sahələri doldurun: Sual, Sualın altındakı ipucu, Bölmə, Cavabın növü, Seçimlər, hər sətirdə bir, Baldakı çəki.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

## Statuslar

**Sahə qiymətləndirməsi**

- **Təyin edilib**: Təchizatçıya göndərilib. Yoxlama siyahısına hələ heç kim başlamayıb.
- **İcradadır**: Təchizatçı cavabları yadda saxlayıb, amma hələ göndərməyib.
- **Göndərilib**: Təchizatçı göndərib, alıcının təsdiq etməsini və ya düzəliş üçün qaytarmasını gözləyir.
- **Təsdiqlənib**: Alıcı qəbul edib. Başqa iş qalmayıb.
- **Rədd edilib**: Qeydlə düzəliş üçün qaytarılıb. Təchizatçı düzəldib yenidən göndərir.

Sistemdəki kod: `approved`, `draft`, `submitted`

## Sistemin tətbiq etdiyi qaydalar

- Rolunuz kvalifikasiya formasını dəyişə bilməz.
- Sualı 5-dən 300 simvola qədər yazın.
- Cavabın növünü seçin.
- Ən azı iki seçim verin, hər sətirdə bir.
- Çəki 0-dan 10-a qədər rəqəmdir. Sıfır o deməkdir ki, cavaba bal verilmir.
- Formada artıq suallar var. Onları bir-bir dəyişin.
- Bu başqa şirkətin formasıdır.
- Forma göndərilib və artıq dəyişdirilə bilməz. Nəsə çatışmırsa, sizə bildiriləcək.
- "…": upload a PDF, JPG or PNG file of up to
- "…" needs a number.
- "…" needs yes or no.
- "…": choose one of the listed answers.
- Still missing:
- Hələ göndəriləcək heç nə yoxdur.
- Rolunuz təchizatçı kvalifikasiyalarına baxa bilməz.
- Yalnız baxış gözləyən formanı qeyd etmək olar.
- Təsdiq, qaytarma və ya rədd seçin.
- Yalnız baxış gözləyən forma üzrə qərar vermək olar.
- Nəyin çatışmadığını və ya səbəbini təchizatçıya ən azı 10 simvolla yazın.
- Only an active supplier can be asked for a field assessment.
- A field assessment needs a title and at least one checklist point.
- The assessment can only be assigned to a user of that supplier.
- Only the supplier asked for this assessment can fill it in.
- This assessment is assigned to a colleague.
- This assessment was already submitted.
- Answer every checklist point with yes or no before submitting.
- Add a note to explain the "no" on: …
- Write the findings in at least 10 characters.
- Only a submitted assessment can be approved or returned.
- Say what has to be corrected, in at least 10 characters.

## Görə biləcəyiniz mesajlar

- Qiymətləndirmə alıcıya göndərildi.

## Tez-tez verilən suallar

Q: Qeydiyyat və ixtisaslaşma harada yerləşir?
A: Təchizatçının sahə işçisi: menyu İşim > Təyin edilmiş RFQ-lər. İnzibatçı: menyu Təchizatçılar > Təchizatçı qeydiyyatı. Alıcı: menyu Şəbəkə > Təchizatçı qeydiyyatı. Təchizatçı: menyu Şirkət > Kvalifikasiya.

Q: Qeydiyyat və ixtisaslaşma bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı, Alıcı, Təchizatçı, Təchizatçının sahə işçisi.

Q: Qeydiyyat və ixtisaslaşma bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı, Təchizatçı, Təchizatçının sahə işçisi.

Q: Qeydiyyat və ixtisaslaşma bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı, Təchizatçı, Təchizatçının sahə işçisi.

Q: Qeydiyyat və ixtisaslaşma bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Sahə qiymətləndirmələri siyahısı nəyi göstərir?
A: Sütunları: "İstinad", "Qiymətləndirmə", "Sorğu", "Təyin edilib", "Status", "Son tarix".

Q: Sahə qiymətləndirməsi səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Gedişatı yadda saxla", "Göndər", "Düzəlişə qaytar", "Təsdiqlə", "Bəli", "Xeyr", "Ləğv et", "Təchizatçıya qaytar".

Q: "Düzəlişə qaytarılsın?" pəncərəsindən necə istifadə edim?
A: 1) Sahə qiymətləndirməsi səhifəsini açın. 2) "Düzəlişə qaytar" düyməsini seçin. 3) Bu sahələri doldurun: Nə düzəldilməlidir. 4) Bitirmək üçün "Təchizatçıya qaytar" düyməsini seçin.

Q: Təchizatçı qeydiyyatı səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Sual əlavə et", "Adi sualları əlavə et", "Yuxarı köçür", "Aşağı köçür", "Redaktə et", "Switch off / Switch on", "Sualı sil", "Təchizatçı səhifəsi", "Qaydasındadır", "Qaydasında deyil", "Rədd et", "Düzəliş üçün qaytar", "Təsdiqlə", "Ləğv et", "Yadda saxla".

Q: Təchizatçı qeydiyyatı siyahısı nəyi göstərir?
A: Sütunları: "Təchizatçı", "Şəhər", "Göndərilib", "Bal", "Baxan", "Status", "Sual", "Bölmə", "Cavab", "Çəki".

Q: "Edit question … Add question" pəncərəsindən necə istifadə edim?
A: 1) Təchizatçı qeydiyyatı səhifəsini açın (Təchizatçılar > Təchizatçı qeydiyyatı). 2) Bu sahələri doldurun: Sual, Sualın altındakı ipucu, Bölmə, Cavabın növü, Seçimlər, hər sətirdə bir, Baldakı çəki. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: Kvalifikasiya səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Sonraya saxla", "Baxışa göndər".

Q: sahə qiymətləndirməsi üçün "Təyin edilib" statusu nə deməkdir?
A: Təchizatçıya göndərilib. Yoxlama siyahısına hələ heç kim başlamayıb.

Q: sahə qiymətləndirməsi üçün "İcradadır" statusu nə deməkdir?
A: Təchizatçı cavabları yadda saxlayıb, amma hələ göndərməyib.

Q: sahə qiymətləndirməsi üçün "Göndərilib" statusu nə deməkdir?
A: Təchizatçı göndərib, alıcının təsdiq etməsini və ya düzəliş üçün qaytarmasını gözləyir.

Q: sahə qiymətləndirməsi üçün "Təsdiqlənib" statusu nə deməkdir?
A: Alıcı qəbul edib. Başqa iş qalmayıb.

Q: sahə qiymətləndirməsi üçün "Rədd edilib" statusu nə deməkdir?
A: Qeydlə düzəliş üçün qaytarılıb. Təchizatçı düzəldib yenidən göndərir.

Q: Qeydiyyat və ixtisaslaşma bölməsində sistem əməliyyatı niyə rədd edir?
A: Qayda pozulduqda rədd edir. Mesajlar: Rolunuz kvalifikasiya formasını dəyişə bilməz. | Sualı 5-dən 300 simvola qədər yazın. | Cavabın növünü seçin. | Ən azı iki seçim verin, hər sətirdə bir. | Çəki 0-dan 10-a qədər rəqəmdir. Sıfır o deməkdir ki, cavaba bal verilmir. | Formada artıq suallar var. Onları bir-bir dəyişin. | Bu başqa şirkətin formasıdır. | Forma göndərilib və artıq dəyişdirilə bilməz. Nəsə çatışmırsa, sizə bildiriləcək. | "…": upload a PDF, JPG or PNG file of up to | "…" needs a number. | "…" needs yes or no. | "…": choose one of the listed answers.
