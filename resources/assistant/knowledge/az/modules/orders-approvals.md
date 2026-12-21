# İşim

Bu səhifə əvvəl "Təsdiqlər" adlanırdı. Burada təsdiqinizi gözləyən sənədlər və satınalmanın sizə aid addımları göstərilir, həmçinin "Kim nə edir", təsdiq qaydaları və əvəzedicilər buradadır.

Qərar gözləyən sifarişlər, müqavilələr, əlavə razılaşmalar və hesab-fakturalar və onların arxasındakı qaydalar.

- **Modul:** Sifarişlər və çatdırılma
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

### İşim

Çıxmazdan əvvəl ikinci baxış tələb edən satınalma sifarişləri, müqavilələr və hesab-fakturalar. Qaydalar hansı sənədin, hansı məbləğdən kimin təsdiqinə ehtiyacı olduğunu göstərir.

Qərar gözləyən sifarişlər, müqavilələr, əlavə razılaşmalar və hesab-fakturalar və onların arxasındakı qaydalar.

**Burada nə edə bilərsiniz**

- Sizi gözləyənləri təsdiqləyin və ya rədd edin
- Nə göndərdiyinizə və hansı mərhələdə olduğuna baxın
- Yerində olmadığınız müddətə əvəzedici təyin edin
- İnzibatçı: qaydaları təyin edin

**Məsləhət:** Sənədin özü də təsdiq addımlarını göstərir.

Təsdiq gözləyən sifarişlər, müqavilələr və hesab-fakturalar, qaydalar və əvəzedicilər.

- **Ünvan:** `/approvals`
- **Harada yerləşir:** İnzibatçı: Alış > İşim; Alıcı: Tədarük > İşim
- **Yuxarıdakı göstəricilər:** "Məni gözləyir", "Mənim göndərdiklərim, hələ açıq", "Approved this month (steps)", "Aktiv qaydalar"
- **Cədvəl sütunları:** "Addım", "Qərar verilib", "Rədd edilib", "Orta vaxt", "Gözləyir", "Təsdiqləyən", "Sənəd", "Nə", "Təchizatçı", "Məbləğ", "Göndərən", "Göndərilib", "Status", "Məbləğdən başlayaraq", "Təsdiqləyən", "Kim", "Əvəzedici", "Başlanğıc", "Bu tarixədək", "Səbəb"
- **Axtarış sahəsi:** "Sənəd, təchizatçı və ya addım axtar"
- **Düymələr:** "Qayda əlavə et", "Əvəzedici əlavə et", "Adi qaydaları əlavə et", "Addım əlavə et", "Redaktə et", "Switch off / Switch on", "Qaydanı sil", "Əvəzedicini sil", "Sənədi aç", "Rədd et", "Təsdiqlə", "Ləğv et", "Yadda saxla"
- **Səhifədəki bölmələr:** "Decisions per week - Last 8 weeks", "Hazırda gözləyənlər, müddətə görə", "By step - Slowest first", "By approver - Decisions in the last 90 days", "Stand-ins - While an approver is away, the stand-in decides in their place"
- **Sahələr:** "Şərh", "Sənəd", "Məbləğdən başlayaraq", "Addımın adı", "Təsdiqləyən", "Yerində olmayan təsdiqləyici", "Əvəzedici", "İlk gün", "Son gün", "Səbəb"
- **Siyahılarda təklif olunan seçimlər:** "Şəxs seçin"

**Pəncərələr və yan panellər**

- Pəncərə "Edit approval rule … Add approval rule" - Sahələr: "Sənəd", "Məbləğdən başlayaraq", "Addımın adı", "Təsdiqləyən" - Düymələr: "Ləğv et", "Yadda saxla"
- Pəncərə "Əvəzedici əlavə et" - Sahələr: "Yerində olmayan təsdiqləyici", "Əvəzedici", "İlk gün", "Son gün", "Səbəb" - Düymələr: "Ləğv et", "Yadda saxla"

**Göstəriləcək heç nə olmadıqda**

- No decisions yet: Steps appear here once documents are approved or rejected.
- Nothing is waiting for you: When a document reaches a step you approve, it is listed here and you are told.
- You have not sent anything for approval: Open a draft order, a draft contract or an invoice and choose Send for approval.
- No approvals yet: Add a rule on the Rules tab. Documents that match it then need approval.
- No approval rules yet: Without a rule, orders are issued, contracts activated and invoices approved by the buyer alone, as before.
- Nobody is standing in: Add a stand-in before you go on leave, so approvals do not wait for you.

**Əməliyyatdan əvvəl verilən suallar**

- Bu təsdiq qaydası silinsin?
- Bu əvəzedici silinsin?

**Səhifədəki qeydlər**

- Requisitions waiting for your approval: …. Open requisitions
- Sənəd məbləği çatdığı hər aktiv addımdan keçir, ən kiçik məbləğdən başlayaraq. Heç kim özünün göndərdiyini təsdiqləmir. Alıcılara sənəd növü üzrə Təsdiq icazəsi lazımdır; inzibatçılarda o həmişə var.
- Does not match the order: ((array) $doc->issues as $issue)…

## Necə etməli

### Sifarişlərin, müqavilələrin və hesab-fakturaların təsdiqi

İnzibatçı qaydalar təyin edir: hansı sənəd, hansı məbləğdən, kim təsdiqləyir. Qaydaya düşən sənəd hər addım təsdiqlənənə qədər gözləyir.

1. **İnzibatçı:** İşim səhifəsində "Kim nə edir" tabını açın və təsdiq qaydası əlavə edin: sənəd, başlanğıc məbləğ, kim təsdiqləyir və addımın adı.
2. **Alıcı:** Sifarişdə, müqavilədə, müqaviləyə əlavə razılaşmada və ya hesab-fakturada "Təsdiqə göndər" seçin. Təsdiqləyicilər üçün qeyd əlavə edə bilərsiniz.
3. **Təsdiqləyən:** İşim səhifəsini açın, sənədi oxuyun və təsdiqləyin və ya rədd edin. Rədd üçün səbəb lazımdır. Heç kim öz sənədini təsdiqləmir.
4. **Alıcı:** Hər addım təsdiqləndikdə sifarişi verin, müqaviləni aktivləşdirin, əlavə razılaşmanı qüvvəyə mindirin və ya hesab-fakturanı həmişəki kimi təsdiqləyin.

**Bilmək faydalıdır**

- Təsdiqdən sonra məbləğ dəyişdikdə təsdiq etibarsız olur və sənəd yenidən göndərilir.
- Yerində olmayan təsdiqləyici İşim səhifəsində müəyyən dövr üçün əvəzedici təyin edir.
- Qaydalar olmadıqda heç nə dəyişmir: sənədlər əvvəlki kimi hərəkət edir.

### Edit approval rule … Add approval rule

1. İşim səhifəsini açın (Alış > İşim).
2. Bu sahələri doldurun: Sənəd, Məbləğdən başlayaraq, Addımın adı, Təsdiqləyən.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

### Əvəzedici əlavə et

1. İşim səhifəsini açın (Alış > İşim).
2. Bu sahələri doldurun: Yerində olmayan təsdiqləyici, Əvəzedici, İlk gün, Son gün, Səbəb.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

## Statuslar

Sistemdəki kod: `approved`, `pending`

## Sistemin tətbiq etdiyi qaydalar

- Bu sənəd üçün təsdiq istəmək artıq gecdir.
- Bu sənəd üçün təsdiq lazım deyil.
- Bu hesab-faktura uyğun gəlmir. Buna baxmayaraq nə üçün ödənilməli olduğunu ən azı 15 simvolla izah edin.
- Choose a cost centre before sending the order for approval. Missing on:
- Bu addım üzrə artıq qərar verilib.
- Özünüzün təsdiqə göndərdiyinizi təsdiqləyə bilməzsiniz. Qərarı başqa təsdiqləyici verməlidir.
- Bu addım başqa təsdiqləyicini gözləyir.
- Nə üçün rədd edildiyini ən azı 5 simvolla yazın.
- Sənəd irəli gedib və artıq onun üzrə qərar vermək olmaz.
- Təsdiq qaydalarını yalnız inzibatçı dəyişə bilər.
- Qaydanın aid olduğu sənədi seçin.
- Kimin təsdiqlədiyini seçin.
- Name the step in 3 to 80 characters, for example
- Məbləğ rəqəm deyil və ya sıfırdan azdır.
- Artıq qaydalar var. Onları bir-bir dəyişin.
- Əvəzedici kimi aktiv alıcı və ya inzibatçı seçin.
- Əvəzedici başqa şəxs olmalıdır.
- İlk və son günü göstərin. Son gün ilk gündən əvvəl ola bilməz.
- Son gün artıq keçmişdədir.
- Yalnız öz əvəzedicinizi silə bilərsiniz.

## Görə biləcəyiniz mesajlar

- Qayda silindi. Artıq göndərilmiş təsdiqlər öz addımlarını saxlayır.

## Tez-tez verilən suallar

Q: Təsdiqlər harada yerləşir?
A: İnzibatçı: menyu Alış > İşim. Alıcı: menyu Tədarük > İşim.

Q: Təsdiqlər bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı.

Q: Təsdiqlər bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı.

Q: Təsdiqlər bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı.

Q: Təsdiqlər bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı.

Q: İşim səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Qayda əlavə et", "Əvəzedici əlavə et", "Adi qaydaları əlavə et", "Addım əlavə et", "Redaktə et", "Switch off / Switch on", "Qaydanı sil", "Əvəzedicini sil", "Sənədi aç", "Rədd et", "Təsdiqlə", "Ləğv et", "Yadda saxla".

Q: Təsdiqlər siyahısı nəyi göstərir?
A: Sütunları: "Addım", "Qərar verilib", "Rədd edilib", "Orta vaxt", "Gözləyir", "Təsdiqləyən", "Sənəd", "Nə", "Təchizatçı", "Məbləğ", "Göndərən", "Göndərilib", "Status", "Məbləğdən başlayaraq", "Təsdiqləyən", "Kim", "Əvəzedici", "Başlanğıc", "Bu tarixədək", "Səbəb".

Q: "Edit approval rule … Add approval rule" pəncərəsindən necə istifadə edim?
A: 1) İşim səhifəsini açın (Alış > İşim). 2) Bu sahələri doldurun: Sənəd, Məbləğdən başlayaraq, Addımın adı, Təsdiqləyən. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: "Əvəzedici əlavə et" pəncərəsindən necə istifadə edim?
A: 1) İşim səhifəsini açın (Alış > İşim). 2) Bu sahələri doldurun: Yerində olmayan təsdiqləyici, Əvəzedici, İlk gün, Son gün, Səbəb. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: Artıq qüvvədə olan müqaviləni necə dəyişim?
A: Müqaviləni açın, Əlavə razılaşmalar tabında "Müqaviləyə əlavə et" seçin. Yalnız dəyişəni daxil edin: bitmə tarixi, hədd, ödəniş şərtləri və ya qiymətlər. Əlavə razılaşmanı qüvvəyə mindirin; müqavilə yeni versiya alır və əvvəlki dəyərləri saxlayır.

Q: Sifariş, müqavilə və ya hesab-faktura təsdiq tələb etdiyini yazır. İndi nə etməli?
A: Sənəddə "Təsdiqə göndər" seçin. Təsdiqləyicilərə bildirilir. Hər addım təsdiqləndikdə sifarişi verə, müqaviləni aktivləşdirə və ya hesab-fakturanı təsdiqləyə bilərsiniz. Qaydalar İşim səhifəsindədir.

Q: Təsdiqlər bölməsində sistem əməliyyatı niyə rədd edir?
A: Qayda pozulduqda rədd edir. Mesajlar: Bu sənəd üçün təsdiq istəmək artıq gecdir. | Bu sənəd üçün təsdiq lazım deyil. | Bu hesab-faktura uyğun gəlmir. Buna baxmayaraq nə üçün ödənilməli olduğunu ən azı 15 simvolla izah edin. | Choose a cost centre before sending the order for approval. Missing on: | Bu addım üzrə artıq qərar verilib. | Özünüzün təsdiqə göndərdiyinizi təsdiqləyə bilməzsiniz. Qərarı başqa təsdiqləyici verməlidir. | Bu addım başqa təsdiqləyicini gözləyir. | Nə üçün rədd edildiyini ən azı 5 simvolla yazın. | Sənəd irəli gedib və artıq onun üzrə qərar vermək olmaz. | Təsdiq qaydalarını yalnız inzibatçı dəyişə bilər. | Qaydanın aid olduğu sənədi seçin. | Kimin təsdiqlədiyini seçin.
