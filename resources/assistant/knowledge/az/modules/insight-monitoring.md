# Monitorinq, SLA və KPI

Xidmət göstəriciləri: cavab faizi, vaxtında çatdırılma, ilk dəfədən uyğun gələn hesab-fakturalar, təchizatçıların müqayisəsi.

- **Modul:** Təhlil
- **İcazə sahəsi:** Hesabatlar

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

### Xərclər və hesabatlar

**KPI hesabatları.** Xidmət göstəriciləri: cavab faizi, vaxtında çatdırılma, ilk dəfədən uyğun gələn hesab-fakturalar, təchizatçıların müqayisəsi.

**Burada nə edə bilərsiniz**

- Göstəricilərin əhatə etdiyi dövrü seçin

Xidmət göstəriciləri: cavab nisbəti, vaxtında çatdırılma, ilk dəfədən uyğun gələn hesab-fakturalar.

- **Ünvan:** `/kpi-reports`
- **Harada yerləşir:** İnzibatçı: Təhlil > KPI hesabatları
- **İcazə sahəsi:** Hesabatlar (baxış)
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

### RFQ monitorinqi

Every active request against its quotation deadline and the 

Aktiv sorğular son tarixlərinə nisbətən və gecikən hər şey.

**Burada nə edə bilərsiniz**

- Hansı sorğuların riskdə olduğuna və səbəbinə baxın
- İş görmək üçün sorğunu açın

Aktiv sorğular son tarixlərinə nisbətən və gecikən hər şey.

- **Ünvan:** `/monitoring`
- **Harada yerləşir:** İnzibatçı: Təhlil > RFQ monitorinqi
- **İcazə sahəsi:** Hesabatlar (baxış)
- **Tablar:** "Aktiv sorğular", "Tələb olunan tədbirlər"
- **Yuxarıdakı göstəricilər:** "İzlənilən sorğular", "Overdue (past the deadline or award target)", "At risk (need action before the deadline)", "Reminders sent (in the last 7 days)", "Aktiv RFQ-lər", "Overdue or breached (past the deadline or the award target)", "7 gün ərzində"
- **Cədvəl sütunları:** "RFQ", "Mərhələ", "Sahibi", "Son tarix", "SLA gedişatı", "Status", "Təkliflər", "Sorğu", "İstifadə olunmuş vaxt", "Təchizatçıya xatırlatma"
- **Axtarış sahəsi:** "Sorğu və ya sahibini axtar"
- **Düymələr:** "İxrac", "Yoxlamanı indi işə sal", "Hamısını göstər", "Qaydaları yadda saxla"
- **Səhifədəki bölmələr:** "Nə diqqət tələb edir", "Reminder history - Each reminder is sent once", "SLA rules - Used by the hourly check"
- **Siyahılarda təklif olunan seçimlər:** "Bütün xatırlatmalar", "Təklif üçün son tarix", "Satınalma sifarişləri", "Hesab-fakturalar", "Daxili tələblər", "Təchizatçı sənədləri"

**Göstəriləcək heç nə olmadıqda**

- No active requests: Open and closed requests that are not yet awarded appear here.
- Nothing is overdue: Late orders, unmatched invoices and waiting approvals appear here.
- Nothing to track: Open and closed requests that are not yet awarded appear here.
- Nothing needs action: Every tracked request is on track.

**Səhifədəki qeydlər**

- Sabit qaydalar: keçmiş çatdırılma tarixi dərhal bildirilir, təsdiqlənmiş hesab-faktura ödəniş tarixindən 3 gün əvvəl, təchizatçı sənədi isə bitməsindən 14 gün əvvəl işarələnir.

### RFQ monitorinqi

Every active request against its quotation deadline and the 

**SLA izləyicisi.** Son tarixlər, sistemin göndərdiyi xatırlatmalar və onların arxasındakı qaydalar.

**Burada nə edə bilərsiniz**

- Əvvəlcə iş tələb edən sorğulara baxın
- Xatırlatmaların tarixçəsini oxuyun
- SLA qaydalarını dəyişin
- Yoxlamanı indi işə salın

**Məsləhət:** Yoxlama hər saat işləyir.

Sistemin göndərdiyi xatırlatmalar və onların arxasındakı qaydalar.

- **Ünvan:** `/sla`
- **Harada yerləşir:** İnzibatçı: Təhlil > SLA izləyicisi
- **İcazə sahəsi:** Hesabatlar (baxış)
- **Tablar:** "Aktiv sorğular", "Tələb olunan tədbirlər"
- **Yuxarıdakı göstəricilər:** "İzlənilən sorğular", "Overdue (past the deadline or award target)", "At risk (need action before the deadline)", "Reminders sent (in the last 7 days)", "Aktiv RFQ-lər", "Overdue or breached (past the deadline or the award target)", "7 gün ərzində"
- **Cədvəl sütunları:** "RFQ", "Mərhələ", "Sahibi", "Son tarix", "SLA gedişatı", "Status", "Təkliflər", "Sorğu", "İstifadə olunmuş vaxt", "Təchizatçıya xatırlatma"
- **Axtarış sahəsi:** "Sorğu və ya sahibini axtar"
- **Düymələr:** "İxrac", "Yoxlamanı indi işə sal", "Hamısını göstər", "Qaydaları yadda saxla"
- **Səhifədəki bölmələr:** "Nə diqqət tələb edir", "Reminder history - Each reminder is sent once", "SLA rules - Used by the hourly check"
- **Siyahılarda təklif olunan seçimlər:** "Bütün xatırlatmalar", "Təklif üçün son tarix", "Satınalma sifarişləri", "Hesab-fakturalar", "Daxili tələblər", "Təchizatçı sənədləri"

**Göstəriləcək heç nə olmadıqda**

- No active requests: Open and closed requests that are not yet awarded appear here.
- Nothing is overdue: Late orders, unmatched invoices and waiting approvals appear here.
- Nothing to track: Open and closed requests that are not yet awarded appear here.
- Nothing needs action: Every tracked request is on track.

**Səhifədəki qeydlər**

- Sabit qaydalar: keçmiş çatdırılma tarixi dərhal bildirilir, təsdiqlənmiş hesab-faktura ödəniş tarixindən 3 gün əvvəl, təchizatçı sənədi isə bitməsindən 14 gün əvvəl işarələnir.

## Necə etməli

### Valyuta məzənnəsi təyin et

1. Xərclər və hesabatlar səhifəsini açın (Təhlil > KPI hesabatları).
2. "Məzənnə təyin et" düyməsini seçin.
3. Bu sahələri doldurun: Valyuta, Dərəcə, Qüvvəyə minmə tarixi.
4. Bitirmək üçün "Məzənnəni yadda saxla" düyməsini seçin.

### Set a budget for 

1. Xərclər və hesabatlar səhifəsini açın (Təhlil > KPI hesabatları).
2. Bu sahələri doldurun: Project … Cost centre, İllik büdcə.
3. Bitirmək üçün "Büdcəni yadda saxla" düyməsini seçin.

### Set a budget for …

1. Xərclər və hesabatlar səhifəsini açın (Təhlil > KPI hesabatları).
2. "Büdcə təyin et" düyməsini seçin.
3. Bu sahələri doldurun: Kateqoriya, İllik büdcə, Valyuta.
4. Bitirmək üçün "Büdcəni yadda saxla" düyməsini seçin.

## Görə biləcəyiniz mesajlar

- SLA qaydaları saxlanıldı. Növbəti yoxlamadan tətbiq olunur.

## Tez-tez verilən suallar

Q: Monitorinq, SLA və KPI harada yerləşir?
A: İnzibatçı: menyu Təhlil > KPI hesabatları. İnzibatçı: menyu Təhlil > RFQ monitorinqi. İnzibatçı: menyu Təhlil > SLA izləyicisi.

Q: Monitorinq, SLA və KPI bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı.

Q: Monitorinq, SLA və KPI bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı.

Q: Monitorinq, SLA və KPI bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı.

Q: Monitorinq, SLA və KPI bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı.

Q: Xərclər və hesabatlar səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "… months", "Excel", "Büdcə təyin et", "Məzənnə təyin et", "Əsas et", "Ləğv et", "Məzənnəni yadda saxla", "Büdcəni yadda saxla", "Bağla".

Q: Xərclər və hesabatlar siyahısı nəyi göstərir?
A: Sütunları: "Qeyd", "Növ", "Təchizatçı", "Kateqoriya", "Şöbə", "Tarix", "Məbləğ", "Büdcə", "Öhdəlik götürülüb", "Qalıb", "İstifadə edilib", "Sorğu", "Təkliflər", "Orta təklif", "Qalib seçilib", "Büdcəyə nisbətən", "Ortaya nisbətən", "Dəvət edilib", "Təklif verilib", "Qalibiyyət faizi", "Seçilmiş dəyər", "Kod", "Ad", "Valyuta", "Dərəcə", "Qüvvəyə minmə tarixi".

Q: "Valyuta məzənnəsi təyin et" pəncərəsindən necə istifadə edim?
A: 1) Xərclər və hesabatlar səhifəsini açın (Təhlil > KPI hesabatları). 2) "Məzənnə təyin et" düyməsini seçin. 3) Bu sahələri doldurun: Valyuta, Dərəcə, Qüvvəyə minmə tarixi. 4) Bitirmək üçün "Məzənnəni yadda saxla" düyməsini seçin.

Q: "Set a budget for " pəncərəsindən necə istifadə edim?
A: 1) Xərclər və hesabatlar səhifəsini açın (Təhlil > KPI hesabatları). 2) Bu sahələri doldurun: Project … Cost centre, İllik büdcə. 3) Bitirmək üçün "Büdcəni yadda saxla" düyməsini seçin.

Q: "Set a budget for …" pəncərəsindən necə istifadə edim?
A: 1) Xərclər və hesabatlar səhifəsini açın (Təhlil > KPI hesabatları). 2) "Büdcə təyin et" düyməsini seçin. 3) Bu sahələri doldurun: Kateqoriya, İllik büdcə, Valyuta. 4) Bitirmək üçün "Büdcəni yadda saxla" düyməsini seçin.

Q: RFQ monitorinqi səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "İxrac", "Yoxlamanı indi işə sal", "Hamısını göstər", "Qaydaları yadda saxla".

Q: RFQ monitorinqi siyahısı nəyi göstərir?
A: Sütunları: "RFQ", "Mərhələ", "Sahibi", "Son tarix", "SLA gedişatı", "Status", "Təkliflər", "Sorğu", "İstifadə olunmuş vaxt", "Təchizatçıya xatırlatma".

Q: RFQ monitorinqi səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "İxrac", "Yoxlamanı indi işə sal", "Hamısını göstər", "Qaydaları yadda saxla".

Q: RFQ monitorinqi siyahısı nəyi göstərir?
A: Sütunları: "RFQ", "Mərhələ", "Sahibi", "Son tarix", "SLA gedişatı", "Status", "Təkliflər", "Sorğu", "İstifadə olunmuş vaxt", "Təchizatçıya xatırlatma".
