# Xərclər və büdcələr

Ay, təchizatçı, kateqoriya və şöbə üzrə öhdəlik götürülmüş xərclər, kateqoriya, xərc mərkəzi və layihə üzrə büdcələr və valyutaları toplamaq üçün istifadə olunan məzənnələr.

- **Modul:** Xərc analitikası
- **İcazə sahəsi:** Xərclər və qənaət

## Kim istifadə edə bilər

| Rol | Baxış | Yaratma | Redaktə | Təsdiq |
|---|---|---|---|---|
| İnzibatçı | bəli | bəli | bəli | bəli |
| Alıcı | bəli | xeyr | xeyr | xeyr |
| Təchizatçı | xeyr | xeyr | xeyr | xeyr |
| Satıcı | xeyr | xeyr | xeyr | xeyr |
| Bazar işçisi | xeyr | xeyr | xeyr | xeyr |
| Təchizatçının sahə işçisi | xeyr | xeyr | xeyr | xeyr |

## Səhifələr

### Xərclər və hesabatlar

**Xərclər və büdcələr.** Ay, təchizatçı, kateqoriya və şöbə üzrə öhdəlik götürülmüş xərclər, kateqoriya, xərc mərkəzi və layihə üzrə büdcələr və valyutaları toplamaq üçün istifadə olunan məzənnələr.

**Burada nə edə bilərsiniz**

- Kateqoriya üçün büdcə təyin edin və ya dəyişin
- Hər büdcənin nə qədərinin istifadə olunduğuna baxın
- Büdcə aşılacağı halda nə baş verəcəyini seçin: yalnız göstər, xəbərdar et və ya rədd et
- Xərc mərkəzi və ya layihə üçün büdcə təyin edin
- Məzənnələri aparın və əsas valyutanı seçin
- Qrafiklərin arxasındakı xərc qeydlərini açın

Ay, təchizatçı və kateqoriya üzrə öhdəlik götürülmüş xərclər, hər kateqoriya üçün illik büdcə ilə.

- **Ünvan:** `/spend`
- **Harada yerləşir:** İnzibatçı: Maliyyə > Xərclər və büdcələr; Alıcı: Maliyyə > Xərclər və büdcələr
- **İcazə sahəsi:** Xərclər və qənaət (baxış)
- **Tablar:** "Təhlil", "Kateqoriyalar üzrə büdcələr", "Xərc mərkəzləri və layihələr", "Valyuta məzənnələri"
- **Cədvəl sütunları:** "Qeyd", "Növ", "Təchizatçı", "Kateqoriya", "Şöbə", "Tarix", "Məbləğ", "Büdcə", "Öhdəlik götürülüb", "Qalıb", "İstifadə edilib", "Sorğu", "Təkliflər", "Orta təklif", "Qalib seçilib", "Büdcəyə nisbətən", "Ortaya nisbətən", "Dəvət edilib", "Təklif verilib", "Qalibiyyət faizi", "Seçilmiş dəyər", "Kod", "Ad", "Valyuta", "Dərəcə", "Qüvvəyə minmə tarixi"
- **Düymələr:** "… months", "Excel", "Büdcə təyin et", "Məzənnə təyin et", "Əsas et", "Ləğv et", "Məzənnəni yadda saxla", "Büdcəni yadda saxla", "Bağla"
- **Səhifədəki bölmələr:** "Aylar üzrə xərc", "Kateqoriyalar üzrə xərc", "Top suppliers - No supplier above 30% of spend", "Şöbələr üzrə xərc", "Xərc qeydləri", "Kateqoriyalar üzrə büdcələr", "Qalibi seçilmiş sorğular", "RFQ trends - Published and awarded per month", "Quotation participation - Share of invitations that became a quotation, %", "Purchasing activity - $ thousand awarded per month", "Supplier comparison - Invitations, quotations and awards in the period", "Exchange rates - One unit of each currency in"
- **Sahələr:** "Valyuta", "Dərəcə", "Qüvvəyə minmə tarixi", "Project … Cost centre", "İllik büdcə", "Kateqoriya"
- **Siyahılarda təklif olunan seçimlər:** "Seçin", "… - …", "Kateqoriya seçin"

**Pəncərələr və yan panellər**

- Pəncərə "Valyuta məzənnəsi təyin et" - Açılır: "Məzənnə təyin et" - Sahələr: "Valyuta", "Dərəcə", "Qüvvəyə minmə tarixi" - Düymələr: "Ləğv et", "Məzənnəni yadda saxla"
- Pəncərə "Set a budget for " - Sahələr: "Project … Cost centre", "İllik büdcə" - Düymələr: "Ləğv et", "Büdcəni yadda saxla"
- Pəncərə "Set a budget for …" - Açılır: "Büdcə təyin et" - Sahələr: "Kateqoriya", "İllik büdcə", "Valyuta" - Düymələr: "Ləğv et", "Büdcəni yadda saxla"

**Göstəriləcək heç nə olmadıqda**

- No spend in …: Issued purchase orders appear here.
- No budgets for …: Set a yearly budget for a category to see how much of it is committed.
- No awards in …: Savings are measured when a request is awarded.
- No supplier activity: Suppliers appear here once they are invited to a published request.
- Sifariş sətirlərinin nə qədər istifadə etdiyini görmək üçün büdcə təyin edin.

**Əməliyyatdan əvvəl verilən suallar**

- Make … the base currency? The rates of the other currencies must then be entered against it.

**Səhifədəki qeydlər**

- Məzənnəsi olmayan valyuta başqa valyutadakı cəmlərə daxil edilmir və səhifə hansı olduğunu göstərir. Sənədlərdəki məbləğlər heç vaxt dəyişmir: məzənnələr yalnız toplamaq üçündür.

## Necə etməli

### Valyuta məzənnəsi təyin et

1. Xərclər və hesabatlar səhifəsini açın (Maliyyə > Xərclər və büdcələr).
2. "Məzənnə təyin et" düyməsini seçin.
3. Bu sahələri doldurun: Valyuta, Dərəcə, Qüvvəyə minmə tarixi.
4. Bitirmək üçün "Məzənnəni yadda saxla" düyməsini seçin.

### Set a budget for 

1. Xərclər və hesabatlar səhifəsini açın (Maliyyə > Xərclər və büdcələr).
2. Bu sahələri doldurun: Project … Cost centre, İllik büdcə.
3. Bitirmək üçün "Büdcəni yadda saxla" düyməsini seçin.

### Set a budget for …

1. Xərclər və hesabatlar səhifəsini açın (Maliyyə > Xərclər və büdcələr).
2. "Büdcə təyin et" düyməsini seçin.
3. Bu sahələri doldurun: Kateqoriya, İllik büdcə, Valyuta.
4. Bitirmək üçün "Büdcəni yadda saxla" düyməsini seçin.

## Sistemin tətbiq etdiyi qaydalar

- Büdcə aşıldıqda nə baş verəcəyini seçin.
- Enter a budget of zero or more.
- Kateqoriya və il seçin.
- Sıfırdan böyük büdcə daxil edin.
- Büdcənin valyutasını seçin.

## Tez-tez verilən suallar

Q: Xərclər və büdcələr harada yerləşir?
A: İnzibatçı: menyu Maliyyə > Xərclər və büdcələr. Alıcı: menyu Maliyyə > Xərclər və büdcələr.

Q: Xərclər və büdcələr bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Xərclər və büdcələr bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı.

Q: Xərclər və büdcələr bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı.

Q: Xərclər və büdcələr bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı.

Q: Xərclər və hesabatlar səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "… months", "Excel", "Büdcə təyin et", "Məzənnə təyin et", "Əsas et", "Ləğv et", "Məzənnəni yadda saxla", "Büdcəni yadda saxla", "Bağla".

Q: Xərclər və hesabatlar siyahısı nəyi göstərir?
A: Sütunları: "Qeyd", "Növ", "Təchizatçı", "Kateqoriya", "Şöbə", "Tarix", "Məbləğ", "Büdcə", "Öhdəlik götürülüb", "Qalıb", "İstifadə edilib", "Sorğu", "Təkliflər", "Orta təklif", "Qalib seçilib", "Büdcəyə nisbətən", "Ortaya nisbətən", "Dəvət edilib", "Təklif verilib", "Qalibiyyət faizi", "Seçilmiş dəyər", "Kod", "Ad", "Valyuta", "Dərəcə", "Qüvvəyə minmə tarixi".

Q: "Valyuta məzənnəsi təyin et" pəncərəsindən necə istifadə edim?
A: 1) Xərclər və hesabatlar səhifəsini açın (Maliyyə > Xərclər və büdcələr). 2) "Məzənnə təyin et" düyməsini seçin. 3) Bu sahələri doldurun: Valyuta, Dərəcə, Qüvvəyə minmə tarixi. 4) Bitirmək üçün "Məzənnəni yadda saxla" düyməsini seçin.

Q: "Set a budget for " pəncərəsindən necə istifadə edim?
A: 1) Xərclər və hesabatlar səhifəsini açın (Maliyyə > Xərclər və büdcələr). 2) Bu sahələri doldurun: Project … Cost centre, İllik büdcə. 3) Bitirmək üçün "Büdcəni yadda saxla" düyməsini seçin.

Q: "Set a budget for …" pəncərəsindən necə istifadə edim?
A: 1) Xərclər və hesabatlar səhifəsini açın (Maliyyə > Xərclər və büdcələr). 2) "Büdcə təyin et" düyməsini seçin. 3) Bu sahələri doldurun: Kateqoriya, İllik büdcə, Valyuta. 4) Bitirmək üçün "Büdcəni yadda saxla" düyməsini seçin.

Q: Xərclər və büdcələr bölməsində sistem əməliyyatı niyə rədd edir?
A: Qayda pozulduqda rədd edir. Mesajlar: Büdcə aşıldıqda nə baş verəcəyini seçin. | Enter a budget of zero or more. | Kateqoriya və il seçin. | Sıfırdan böyük büdcə daxil edin. | Büdcənin valyutasını seçin.
