# Daxili tələblər

Nəyinsə alınması üçün daxili tələblər, təsdiq statusu ilə.

- **Modul:** Sifarişlər və çatdırılma
- **İcazə sahəsi:** Daxili tələblər

## Kim istifadə edə bilər

| Rol | Baxış | Yaratma | Redaktə | Təsdiq |
|---|---|---|---|---|
| İnzibatçı | bəli | bəli | bəli | bəli |
| Alıcı | bəli | bəli | bəli | bəli |
| Təchizatçı | xeyr | xeyr | xeyr | xeyr |
| Satıcı | xeyr | xeyr | xeyr | xeyr |
| Bazar işçisi | xeyr | xeyr | xeyr | xeyr |
| Təchizatçının sahə işçisi | xeyr | xeyr | xeyr | xeyr |

## Səhifələr

### Satınalma tələbləri

Hər kəs nəyinsə alınmasını istəyə bilər. Tələb məbləğə görə müəyyən olunan zəncir üzrə təsdiqlənir, sonra təklif sorğusuna çevrilir.

**Daxili tələblər.** Nəyinsə alınması üçün daxili tələblər, təsdiq statusu ilə.

**Burada nə edə bilərsiniz**

- Yaradın, qaralama kimi saxlayın, təsdiqə göndərin
- Sizi gözləyən daxili tələbləri təsdiqləyin və ya rədd edin
- Təsdiqlənmiş daxili tələbi qiymət sorğusuna çevirin

**Məsləhət:** Yuxarıdakı qara zolaq cəmləri göstərir: qaralamalar, gözləyənlər, təsdiqlənmişlər.

Daxili satınalma tələbləri. Təklif sorğusuna çevrilməzdən əvvəl təsdiq zəncirindən keçir.

- **Ünvan:** `/requisitions`
- **Harada yerləşir:** İnzibatçı: Alış > Daxili tələblər; Alıcı: Tədarük > Daxili tələblər
- **İcazə sahəsi:** Daxili tələblər (baxış)
- **Yuxarıdakı göstəricilər:** "Təsdiqimi gözləyir", "In approval (across all approvers)", "Approved, not yet ordered (ready to source)", "Rejected this month (with a reason recorded)"
- **Cədvəl sütunları:** "İstinad", "Başlıq", "Tələb edən", "Status", "Təsdiq", "Təxmini", "Lazım olan tarix", "Yaradılıb"
- **Axtarış sahəsi:** "İstinad, başlıq və ya tələb edən üzrə axtar"
- **Düymələr:** "Yeni satınalma tələbi"

**Göstəriləcək heç nə olmadıqda**

- No requisitions yet: Raise a requisition when a team needs something bought.

### Edit  … New requisition

Nəyin və niyə lazım olduğunu yazın. Kimin təsdiqləməli olduğunu təxmini cəm müəyyən edir.

- **Ünvan:** `/requisitions/create`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** Daxili tələblər (baxış), Daxili tələblər (yaratma)
- **Cədvəl sütunları:** "#", "Mal", "Miqdar", "Vahid", "Təxmini vahid qiymət"
- **Düymələr:** "İmtina et", "Mal əlavə et", "Remove item …", "Qaralamanı yadda saxla", "Təsdiqə göndər"
- **Səhifədəki bölmələr:** "Nə lazımdır", "Items - Estimated prices are optional but decide the approval chain", "Approval chain - From the estimated total"
- **Sahələr:** "Başlıq", "Kateqoriya", "Lazım olan tarix", "Niyə lazımdır"
- **Siyahılarda təklif olunan seçimlər:** "Kateqoriyasız", "Choose / None", "… - …", "Yoxdur"

**Səhifədəki qeydlər**

- Heç kim öz satınalma tələbini təsdiqləmir.

### Satınalma tələbi

- **Ünvan:** `/requisitions/{number}`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** Daxili tələblər (baxış)
- **Cədvəl sütunları:** "Mal", "Miqdar", "Təxmini vahid qiymət", "Təxmini cəm"
- **Düymələr:** "Redaktə et", "Təsdiqə göndər", "Rədd et", "Təsdiqlə", "RFQ yarat", "Ləğv et", "Open …", "Hələ yox", "Saxla", "Tələbi ləğv et"
- **Səhifədəki bölmələr:** "Niyə lazımdır", "Mallar", "Approval chain - Built when the requisition is submitted", "Tarixçə"
- **Sahələr:** "Şərh", "Səbəb"

**Pəncərələr və yan panellər**

- Pəncərə "Bu satınalma tələbi təsdiqlənsin?" - Açılır: "Təsdiqlə" - Sahələr: "Şərh" - Düymələr: "Hələ yox", "Təsdiqlə"
- Pəncərə "Bu satınalma tələbi rədd edilsin?" - Açılır: "Rədd et" - Sahələr: "Səbəb" - Düymələr: "Saxla", "Rədd et"
- Pəncərə "Bu satınalma tələbi ləğv edilsin?" - Açılır: "Ləğv et" - Düymələr: "Saxla", "Tələbi ləğv et"

**Səhifədəki qeydlər**

- …. …

### Edit  … New requisition

Nəyin və niyə lazım olduğunu yazın. Kimin təsdiqləməli olduğunu təxmini cəm müəyyən edir.

- **Ünvan:** `/requisitions/{number}/edit`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** Daxili tələblər (baxış), Daxili tələblər (redaktə)
- **Cədvəl sütunları:** "#", "Mal", "Miqdar", "Vahid", "Təxmini vahid qiymət"
- **Düymələr:** "İmtina et", "Mal əlavə et", "Remove item …", "Qaralamanı yadda saxla", "Təsdiqə göndər"
- **Səhifədəki bölmələr:** "Nə lazımdır", "Items - Estimated prices are optional but decide the approval chain", "Approval chain - From the estimated total"
- **Sahələr:** "Başlıq", "Kateqoriya", "Lazım olan tarix", "Niyə lazımdır"
- **Siyahılarda təklif olunan seçimlər:** "Kateqoriyasız", "Choose / None", "… - …", "Yoxdur"

**Səhifədəki qeydlər**

- Heç kim öz satınalma tələbini təsdiqləmir.

## Necə etməli

### Ehtiyacdan qiymət sorğusuna qədər

Şirkətdə kiməsə nəsə lazımdır. Daxili tələb nəyin və nə üçün lazım olduğunu bildirir, təsdiqlənir və qiymət sorğusuna çevrilir.

1. **Alıcı:** "Daxili tələblər"i açın və "Yeni satınalma tələbi" seçin. Başlığı, səbəbi və miqdarları ilə malları daxil edin. Təxmini qiymətlər məcburi deyil, lakin kimin təsdiqləməli olduğunu onlar müəyyən edir.
2. **Alıcı:** Şirkətiniz xərc mərkəzlərindən istifadə edirsə, hər sətirdə xərc mərkəzi və layihə seçin. Onlar sətirlə birlikdə sorğuya, sonra isə sifarişə keçir.
3. **Alıcı:** "Təsdiqə göndər" seçin. Təsdiq zənciri təxmini cəmə əsasən qurulur.
4. **Təsdiqləyən:** Satınalma yoxlaması şərhlə təsdiqləyir və ya rədd edir. Aşağıda göstərilən həddən yuxarı olduqda Satınalma rəhbəri ikinci addım kimi təsdiqləyir. Heç kim öz daxili tələbini təsdiqləmir.
5. **Alıcı:** Təsdiqlənmiş daxili tələbdə "Sorğuya çevir" seçin. Mallar yeni qaralama sorğuya köçürülür.

**Bilmək faydalıdır**

- Rədd edilmiş daxili tələbi düzəldib yenidən göndərmək olar.
- Daxili tələb SLA qaydalarında göstərilən müddətdən çox gözləyəndə təsdiqləyənlərə xatırlatma göndərilir.

### Bu satınalma tələbi təsdiqlənsin?

1. Satınalma tələbi səhifəsini açın.
2. "Təsdiqlə" düyməsini seçin.
3. Bu sahələri doldurun: Şərh.
4. Bitirmək üçün "Təsdiqlə" düyməsini seçin.

### Bu satınalma tələbi rədd edilsin?

1. Satınalma tələbi səhifəsini açın.
2. "Rədd et" düyməsini seçin.
3. Bu sahələri doldurun: Səbəb.
4. Bitirmək üçün "Rədd et" düyməsini seçin.

## Statuslar

**Satınalma tələbi**

- **Qaralama**: Hələ göndərilməyib.
- **Təsdiq gözləyir**: Təsdiqləyəndədir.
- **Təsdiqlənib**: Sorğuya çevrilə bilər.
- **Rədd edilib**: Şərhlə geri qaytarılıb.
- **RFQ-yə çevrilib**: Ondan sorğu yaradılıb.
- **Ləğv edilib**: Tələb edən tərəfindən dayandırılıb.

Sistemdəki kod: `approved`, `converted`, `draft`

## Sistemin tətbiq etdiyi qaydalar

- Yalnız qaralama satınalma tələbi redaktə edilə bilər.
- Bu satınalma tələbini yalnız tələb edən redaktə edə bilər.
- Satınalma tələbinə başlıq verin.
- Item … needs a name.
- Item … has a quantity or price that is not a number.
- Item … needs a quantity above zero.
- Item … cannot have a negative price.
- Item …:
- Ən azı bir mal əlavə edin.
- Bu satınalma tələbi artıq göndərilib.
- Bu satınalma tələbini yalnız tələb edən göndərə bilər.
- Göndərməzdən əvvəl ən azı bir mal əlavə edin.
- Choose a cost centre for:
- Bu satınalma tələbi təsdiq gözləmir.
- Öz satınalma tələbinizi təsdiqləyə bilməzsiniz. Qərarı başqa təsdiqləyici verməlidir.
- Bu addım başqa təsdiqləyicini gözləyir.
- Satınalma tələbinin nə üçün rədd edildiyini ən azı 5 simvolla yazın.
- Yalnız təsdiqlənmiş satınalma tələbi təklif sorğusuna çevrilə bilər.
- Yalnız qaralama və ya gözləyən satınalma tələbi ləğv edilə bilər.
- Bu satınalma tələbini yalnız tələb edən ləğv edə bilər.

## Tez-tez verilən suallar

Q: Daxili tələblər harada yerləşir?
A: İnzibatçı: menyu Alış > Daxili tələblər. Alıcı: menyu Tədarük > Daxili tələblər.

Q: Daxili tələblər bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Daxili tələblər bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Daxili tələblər bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Daxili tələblər bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Satınalma tələbləri səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Yeni satınalma tələbi".

Q: Satınalma tələbləri siyahısı nəyi göstərir?
A: Sütunları: "İstinad", "Başlıq", "Tələb edən", "Status", "Təsdiq", "Təxmini", "Lazım olan tarix", "Yaradılıb".

Q: Edit  … New requisition səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "İmtina et", "Mal əlavə et", "Remove item …", "Qaralamanı yadda saxla", "Təsdiqə göndər".

Q: Edit  … New requisition siyahısı nəyi göstərir?
A: Sütunları: "#", "Mal", "Miqdar", "Vahid", "Təxmini vahid qiymət".

Q: Satınalma tələbi səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Redaktə et", "Təsdiqə göndər", "Rədd et", "Təsdiqlə", "RFQ yarat", "Ləğv et", "Open …", "Hələ yox", "Saxla", "Tələbi ləğv et".

Q: Satınalma tələbi siyahısı nəyi göstərir?
A: Sütunları: "Mal", "Miqdar", "Təxmini vahid qiymət", "Təxmini cəm".

Q: "Bu satınalma tələbi təsdiqlənsin?" pəncərəsindən necə istifadə edim?
A: 1) Satınalma tələbi səhifəsini açın. 2) "Təsdiqlə" düyməsini seçin. 3) Bu sahələri doldurun: Şərh. 4) Bitirmək üçün "Təsdiqlə" düyməsini seçin.

Q: "Bu satınalma tələbi rədd edilsin?" pəncərəsindən necə istifadə edim?
A: 1) Satınalma tələbi səhifəsini açın. 2) "Rədd et" düyməsini seçin. 3) Bu sahələri doldurun: Səbəb. 4) Bitirmək üçün "Rədd et" düyməsini seçin.

Q: Edit  … New requisition səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "İmtina et", "Mal əlavə et", "Remove item …", "Qaralamanı yadda saxla", "Təsdiqə göndər".

Q: Edit  … New requisition siyahısı nəyi göstərir?
A: Sütunları: "#", "Mal", "Miqdar", "Vahid", "Təxmini vahid qiymət".

Q: satınalma tələbi üçün "Qaralama" statusu nə deməkdir?
A: Hələ göndərilməyib.

Q: satınalma tələbi üçün "Təsdiq gözləyir" statusu nə deməkdir?
A: Təsdiqləyəndədir.

Q: satınalma tələbi üçün "Təsdiqlənib" statusu nə deməkdir?
A: Sorğuya çevrilə bilər.

Q: satınalma tələbi üçün "Rədd edilib" statusu nə deməkdir?
A: Şərhlə geri qaytarılıb.

Q: satınalma tələbi üçün "RFQ-yə çevrilib" statusu nə deməkdir?
A: Ondan sorğu yaradılıb.

Q: satınalma tələbi üçün "Ləğv edilib" statusu nə deməkdir?
A: Tələb edən tərəfindən dayandırılıb.

Q: Daxili tələbimə niyə ikinci təsdiq lazımdır?
A: Təsdiq zənciri təxmini cəmə əsaslanır. Şirkətinizin təyin etdiyi həddən yuxarı olduqda Satınalma yoxlamasından sonra Satınalma rəhbəri təsdiqləyir.

Q: Daxili tələbi təsdiqləyə bilmirəm.
A: Öz daxili tələbinizi təsdiqləyə bilməzsiniz və yalnız rolunuza aid olan addımı təsdiqləyə bilərsiniz.

Q: Daxili tələblər bölməsində sistem əməliyyatı niyə rədd edir?
A: Qayda pozulduqda rədd edir. Mesajlar: Yalnız qaralama satınalma tələbi redaktə edilə bilər. | Bu satınalma tələbini yalnız tələb edən redaktə edə bilər. | Satınalma tələbinə başlıq verin. | Item … needs a name. | Item … has a quantity or price that is not a number. | Item … needs a quantity above zero. | Item … cannot have a negative price. | Item …: | Ən azı bir mal əlavə edin. | Bu satınalma tələbi artıq göndərilib. | Bu satınalma tələbini yalnız tələb edən göndərə bilər. | Göndərməzdən əvvəl ən azı bir mal əlavə edin.
