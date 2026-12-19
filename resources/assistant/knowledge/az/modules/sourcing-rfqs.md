# Sorğular və məlumat sorğuları

Statusu, son tarixi və təkliflərin sayı ilə bütün qiymət sorğularının siyahısı.

- **Modul:** Tədarük
- **İcazə sahəsi:** Qiymət sorğuları

## Kim istifadə edə bilər

| Rol | Baxış | Yaratma | Redaktə | Təsdiq |
|---|---|---|---|---|
| İnzibatçı | bəli | bəli | bəli | bəli |
| Alıcı | bəli | bəli | bəli | xeyr |
| Təchizatçı | bəli | xeyr | xeyr | xeyr |
| Satıcı | xeyr | xeyr | xeyr | xeyr |
| Bazar işçisi | xeyr | xeyr | xeyr | xeyr |
| Təchizatçının sahə işçisi | xeyr | xeyr | xeyr | xeyr |

## Səhifələr

### Requests for quotation … My RFQs

Every request in the organisation, from draft to award. … Requests you own, from draft to award.

**RFQ-lər (qiymət sorğuları).** Statusu, son tarixi və təkliflərin sayı ilə bütün qiymət sorğularının siyahısı.

**Burada nə edə bilərsiniz**

- "Yeni sorğu" ilə sorğu yaradın
- Status və kateqoriya üzrə filtrləyin, çeşidləyin və ixrac edin
- Toplu əməliyyatlar: ixrac, xatırlatma göndərmək, təklif qəbulunu bağlamaq

**Məsləhət:** Alıcılar öz sorğularını "Sorğularım" bölməsində görür.

**Sorğu səhifəsi.** Bir sorğu və onunla bağlı hər şey, tablarda.

**Burada nə edə bilərsiniz**

- İcmal: təfərrüatlar, vacib tarixlər, sahə qiymətləndirmələri, tədarük alətləri, son fəaliyyət
- Mallar: miqdarlar, vahidlər və təxmini dəyər, Excel-ə ixrac ilə
- Təchizatçılar: kim dəvət olunub, kim cavab verib, hər təchizatçı üçün "Xatırlat", "Təchizatçı dəvət et"
- Təkliflər: alınmış hər təklif və müqayisəyə aparan "Qəbul et"
- Suallar: təchizatçıların sualları və sizin cavablarınız
- Fayllar: sorğuya əlavə olunmuş sənədlər, "Yüklə" düyməsi ilə
- Audit paketi: sorğu haqqında hər şey bir faylda
- Sorğunu ləğv et (qaralama, açıq və ya bağlı): səbəbini yazın; sorğudakı təchizatçılar xəbərdar edilir, ləğvi geri almaq olmur

**Məsləhət:** İnzibatçıların əlavə idarəetmə vasitələri də var: statusu və ya növü dəyişmək və təkliflər üçün qiymət düzəlişi aləti.

Təklif sorğuları. Yaradın, təchizatçıları dəvət edin və seçimə qədər izləyin.

- **Ünvan:** `/rfqs`
- **Harada yerləşir:** İnzibatçı: Mənbə > Qiymət sorğuları; Alıcı: Tədarük > Qiymət sorğularım
- **İcazə sahəsi:** Qiymət sorğuları (baxış)
- **Cədvəl sütunları:** "İstinad", "Başlıq", "Alıcı", "Növ", "Status", "Son tarix", "Mallar", "Təkliflər", "Yaradılıb"
- **Axtarış sahəsi:** "İstinad, başlıq, alıcı və ya kateqoriya üzrə axtar"
- **Düymələr:** "Yeni RFQ", "İxrac", "Xatırlatma göndər", "Təklif qəbulunu bağla"

**Göstəriləcək heç nə olmadıqda**

- No requests yet: Create a request to start collecting quotations.

**Əməliyyatdan əvvəl verilən suallar**

- Seçilmiş açıq sorğular üzrə təklif qəbulu bağlansın?

### Edit  … Create RFQ

Nəyə ehtiyacınız olduğunu təsvir edin, malları sadalayın və kimin təklif verə biləcəyini seçin. İstənilən addımda qaralama saxlaya bilərsiniz.

- **Ünvan:** `/rfqs/create`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** Qiymət sorğuları (baxış), Qiymət sorğuları (yaratma)
- **Cədvəl sütunları:** "#", "Mal", "Miqdar", "Vahid", "Hədəf vahid qiymət", "Hədəf qiymət"
- **Düymələr:** "İmtina et", "($step > $n) … …", "Mal əlavə et", "Remove item …", "Geri", "Qaralamanı yadda saxla", "Davam et", "Dərc et və təchizatçılara bildir"
- **Səhifədəki bölmələr:** "Sorğu məlumatı", "Items - One line per thing you want priced", "Dəvət ediləcək təchizatçılar", "Yoxlama", "Mallar", "Dəvət edilmiş təchizatçılar"
- **Sahələr:** "Başlıq", "Kateqoriya", "Təklif üçün son tarix", "Çatdırılma yeri", "Çatdırılma üçün son tarix", "Büdcə", "Valyuta", "Ödəniş şərtləri", "Təkliflər necə qiymətləndirilir", "Təsvir", "Təchizatçılar üçün tələblər"
- **Siyahılarda təklif olunan seçimlər:** "Kateqoriyasız", "… - price …%, quality …%, delivery …%, terms …%"

**Göstəriləcək heç nə olmadıqda**

- No active suppliers found: Approve a pending supplier or add one under Suppliers.

**Səhifədəki qeydlər**

- Fix these before publishing: ($errors->all() as $e)…

**Hər sahədə nə olmalıdır**

- `f.title: required|string|min:4|max:160`
- `f.type: required|in:invited,public`
- `f.category_id: nullable|exists:categories,id`
- `f.currency: required|in:`
- `f.budget: nullable`
- `f.deadline_at: required|date|after:now`
- `f.required_by: nullable|date|after_or_equal:`
- `f.delivery_location: nullable|string|max:190`
- `f.payment_terms: nullable|string|max:60`
- `f.scoring_preset: required|in:`
- `items: required|array|min:1`
- `items.*.name: required|string|min:2|max:190`
- `items.*.quantity: required`
- `items.*.unit: required|string|max:20`
- `items.*.target_price: nullable`
- `suppliers: required|array|min:1`

### Rfqs Show

- **Ünvan:** `/rfqs/{number}`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** Qiymət sorğuları (baxış)
- **Tablar:** "İcmal", "Mallar", "Təchizatçılar", "Təkliflər", "Suallar", "Fayllar", "Fəaliyyət"
- **Cədvəl sütunları:** "#", "Mal", "Miqdar", "Vahid", "Hədəf vahid qiymət", "Təxmini cəm", "Təchizatçı", "Əlaqə", "Dəvət", "Reytinq", "Vaxtında", "Miq.", "Vahid qiymət", "Cəmi"
- **Düymələr:** "PDF", "Müzakirə", "Redaktə et", "Təklif qəbulunu bağla", "Audit paketi", "Compare and award / View comparison", "Xülasə et", "Sorğunu ləğv et", "Digər əməliyyatlar", "Qaralama kimi kopyala", "Başqa alıcıya təyin et", "Yenidən aç", "Təklifi düzəlt", "Təchizatçılara xatırlat", "Dərc et", "Təklifləri müqayisə et", "Open …", "Sorğu", "Questions & answers ($openQuestions)… open", "Live auction / Auction result", "Əks hərrac başlat", "Son və ən yaxşı təklifləri istə", "Qalib ssenariləri", "Sealed bids: on / Seal bids until deadline", "Təklifləri ümumiləşdir", "Hamısına bax", "Excel", "Təchizatçı dəvət et", "Xatırlat", "Yan-yana müqayisə et", "Qəbul et", "Düzəldilmiş qiymətləri tətbiq et", "Cavab", "Yüklə", "Yüklə", "Remove …", "Açıq saxla", "Sorğunu saxla", "Ləğv et", "Qiymətləndirmə istə", "Dəvət et", "Təyin et", "Cəmi düzəlt"
- **Səhifədəki bölmələr:** "Field assessments - Site checks asked from invited suppliers … Open one to approve or reject it", "Admin controls - Only administrators see this", "Təfərrüatlar", "Təsvir", "Təchizatçılar üçün tələblər", "Sourcing tools - Clarify, negotiate and compare before you award", "Vacib tarixlər", "Alıcı", "Son fəaliyyət", "Requested items - Budget  … No budget set", "Təchizatçı dəvətləri", "Questions from suppliers - Your answers are shown to every invited supplier, without saying who asked", "Related files - Specifications, drawings and terms. Every invited supplier can download them."
- **Sahələr:** "Statusu dəyiş", "Sorğu növü", "Alıcı", "Səbəb", "Təchizatçı", "Başlıq", "Son tarix", "Yeni son tarix", "Təklif", "Razılaşdırılmış cəm"
- **Siyahılarda təklif olunan seçimlər:** "status === $k)>…", "type === $k)>…", "Dəvət edilmiş təchizatçı seçin", "Təchizatçı seçin", "Alıcı seçin", "Təklif seçin", "… - …"

**Pəncərələr və yan panellər**

- Pəncərə "Təklif qəbulu bağlansın?" - Açılır: "Təklif qəbulunu bağla" - Düymələr: "Açıq saxla", "Təklif qəbulunu bağla"
- Pəncərə "Bu sorğu ləğv edilsin?" - Açılır: "Sorğunu ləğv et" - Sahələr: "Səbəb" - Düymələr: "Sorğunu saxla", "Sorğunu ləğv et"
- Pəncərə "Sahə qiymətləndirməsi istəyin" - Açılır: "Sorğu" - Sahələr: "Təchizatçı", "Başlıq", "Son tarix" - Düymələr: "Ləğv et", "Qiymətləndirmə istə"
- Pəncərə "Təchizatçı dəvət et" - Açılır: "Təchizatçı dəvət et" - Sahələr: "Təchizatçı" - Düymələr: "Ləğv et", "Dəvət et"
- Pəncərə "Bu sorğu yenidən açılsın?" - Açılır: "Yenidən aç" - Sahələr: "Yeni son tarix", "Səbəb" - Düymələr: "Ləğv et", "Yenidən aç"
- Pəncərə "Başqa alıcıya təyin et" - Açılır: "Başqa alıcıya təyin et" - Sahələr: "Alıcı" - Düymələr: "Ləğv et", "Təyin et"
- Pəncərə "Təklifin cəmini düzəldin" - Açılır: "Təklifi düzəlt" - Sahələr: "Təklif", "Razılaşdırılmış cəm", "Səbəb" - Düymələr: "Ləğv et", "Cəmi düzəlt"

**Göstəriləcək heç nə olmadıqda**

- No suppliers invited: This is a public tender. Suppliers appear here when they join. … Invite the suppliers that should quote on this request.
- Son tarixə qədər möhürlüdür
- No quotations yet: Suppliers have until  … No supplier sent a quotation.
- No questions yet: Suppliers ask on their quotation page while the request is open. You answer here, and every invited supplier sees the answer.
- No files yet: Add the specification or drawings suppliers need to price the request. … Nothing was attached to this request.

**Əməliyyatdan əvvəl verilən suallar**

- Remove …?

**Səhifədəki qeydlər**

- Round … - best and final offers.
- Təchizatçı ilə sistemdən kənar razılaşdırılmış cəmi qeyd edir. Hər sətir qiyməti eyni nisbətdə azaldılır, ilkin cəm saxlanılır və alıcıya göstərilir, təchizatçıya xəbər verilir.
- Təchizatçının sahə işçisi beş bəndlik sahə yoxlama siyahısına cavab verir və nəticələri yazır. Sonra siz onu təsdiqləyir və ya geri qaytarırsınız.
- The request is open, so the supplier is told at once and can quote until ….
- Cancelled on …. …
- Total adjusted by an administrator on … from … to …. Reason: …

### Edit  … Create RFQ

Nəyə ehtiyacınız olduğunu təsvir edin, malları sadalayın və kimin təklif verə biləcəyini seçin. İstənilən addımda qaralama saxlaya bilərsiniz.

- **Ünvan:** `/rfqs/{number}/edit`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** Qiymət sorğuları (baxış), Qiymət sorğuları (redaktə)
- **Cədvəl sütunları:** "#", "Mal", "Miqdar", "Vahid", "Hədəf vahid qiymət", "Hədəf qiymət"
- **Düymələr:** "İmtina et", "($step > $n) … …", "Mal əlavə et", "Remove item …", "Geri", "Qaralamanı yadda saxla", "Davam et", "Dərc et və təchizatçılara bildir"
- **Səhifədəki bölmələr:** "Sorğu məlumatı", "Items - One line per thing you want priced", "Dəvət ediləcək təchizatçılar", "Yoxlama", "Mallar", "Dəvət edilmiş təchizatçılar"
- **Sahələr:** "Başlıq", "Kateqoriya", "Təklif üçün son tarix", "Çatdırılma yeri", "Çatdırılma üçün son tarix", "Büdcə", "Valyuta", "Ödəniş şərtləri", "Təkliflər necə qiymətləndirilir", "Təsvir", "Təchizatçılar üçün tələblər"
- **Siyahılarda təklif olunan seçimlər:** "Kateqoriyasız", "… - price …%, quality …%, delivery …%, terms …%"

**Göstəriləcək heç nə olmadıqda**

- No active suppliers found: Approve a pending supplier or add one under Suppliers.

**Səhifədəki qeydlər**

- Fix these before publishing: ($errors->all() as $e)…

**Hər sahədə nə olmalıdır**

- `f.title: required|string|min:4|max:160`
- `f.type: required|in:invited,public`
- `f.category_id: nullable|exists:categories,id`
- `f.currency: required|in:`
- `f.budget: nullable`
- `f.deadline_at: required|date|after:now`
- `f.required_by: nullable|date|after_or_equal:`
- `f.delivery_location: nullable|string|max:190`
- `f.payment_terms: nullable|string|max:60`
- `f.scoring_preset: required|in:`
- `items: required|array|min:1`
- `items.*.name: required|string|min:2|max:190`
- `items.*.quantity: required`
- `items.*.unit: required|string|max:20`
- `items.*.target_price: nullable`
- `suppliers: required|array|min:1`

### Təklifləri müqayisə et

- **Ünvan:** `/rfqs/{number}/compare`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** Təkliflər (baxış)
- **Cədvəl sütunları:** "… item… · … supplier…Weighting: …", "($r['rank'] === 1)Best value ($lowest && $lowest->id === $q->id)Lowest price (in_array($q->status, ['won', 'lost'])) ($r['complete'])Partial · …/… …No city · quoted … … ($canAward) ($r['complete'] && ! $q->isExpired())Selected / Select for award Expired, cannot be awarded / Incomplete, cannot be awarded alone", "…… …", "Vergisiz cəm", "Büdcəyə nisbətən", "Çatdırılma", "Ödəniş şərtləri", "Valyuta", "Etibarlılıq tarixi", "Təchizatçı reytinqi", "Weighted scoreprice · quality · delivery · terms"
- **Düymələr:** "Close round …", "Son və ən yaxşı təklif", "Əks hərrac", "Watch auction / Auction result", "Ssenarilər", "RFQ-ni aç", "Sorğuya qayıt", "($shown) …", "Selected / Select for award", "Mal-mal seçim", "Hələ yox", "Qalibi seç və sifariş yarat", "Qalibləri seç və sifarişlər yarat", "Ləğv et", "Raundu aç", "İndi başla"
- **Səhifədəki bölmələr:** "Or award item by item - Each item to its cheapest supplier ·"
- **Sahələr:** "Niyə bu təchizatçı", "Qeyd", "Son tarix", "Təchizatçılara mesaj", "Müddət, dəqiqə", "Ən kiçik addım, %"
- **Siyahılarda təklif olunan seçimlər:** "Bütün təchizatçılar (üfüqi sürüşdürün)"

**Pəncərələr və yan panellər**

- Pəncərə "Bu sorğunun qalibi seçilsin?" - Sahələr: "Niyə bu təchizatçı", "Qeyd" - Düymələr: "Hələ yox", "Qalibi seç və sifariş yarat"
- Pəncərə "Mal-mal seçilsin?" - Açılır: "Mal-mal seçim" - Düymələr: "Hələ yox", "Qalibləri seç və sifarişlər yarat"
- Pəncərə "Son və ən yaxşı təklifləri istə" - Açılır: "Son və ən yaxşı təklif" - Sahələr: "Son tarix", "Təchizatçılara mesaj" - Düymələr: "Ləğv et", "Raundu aç"
- Pəncərə "Əks hərrac başlat" - Açılır: "Əks hərrac" - Sahələr: "Müddət, dəqiqə", "Ən kiçik addım, %" - Düymələr: "Ləğv et", "İndi başla"

**Göstəriləcək heç nə olmadıqda**

- No quotations to compare: Quotations appear here once suppliers submit them.

**Əməliyyatdan əvvəl verilən suallar**

- Ən yaxşı və son təklif mərhələsi indi bağlansın?

**Səhifədəki qeydlər**

- Best-and-final round … is open until …. Suppliers may still lower their prices; awarding waits until it ends.
- … best-and-final round… held. The prices below are the final ones.
- This request is awarded. The comparison is shown as it stood.
- Not ready to award: …
- This is not the lowest complete quotation (…: …). Explain the choice.

### Məlumat sorğuları

Ask suppliers questions before you write a request for quotation: capability, lead times, certificates. … Questions from the buyer. Your answers help them decide who to invite to quote.

**Məlumat sorğuları.** Qiymət istənilməzdən əvvəl təchizatçılara suallar.

**Burada nə edə bilərsiniz**

- Alıcı: suallarla sorğu yaradır və təchizatçıları seçir
- Təchizatçı: cavab verir
- Alıcı: cavabları müqayisə edir

Qiymət istənilməzdən əvvəl təchizatçılara suallar.

- **Ünvan:** `/rfis`
- **Harada yerləşir:** İnzibatçı: Mənbə > Məlumat sorğuları; Alıcı: Tədarük > Məlumat sorğuları; Təchizatçı: Şirkət > Məlumat sorğuları
- **İcazə sahəsi:** Qiymət sorğuları (baxış)
- **Cədvəl sütunları:** "İstinad", "Başlıq", "Status", "Son tarix", "Answers / Your answer"
- **Axtarış sahəsi:** "İstinad və ya başlıq üzrə axtar"
- **Düymələr:** "Yeni məlumat sorğusu"

**Göstəriləcək heç nə olmadıqda**

- No information requests yet: Use one to learn about the market before asking for prices. … When a buyer asks your company a question, it appears here.

### Edit  … New information request

Sualları yazın, kimdən soruşacağınızı seçin və son tarix təyin edin.

- **Ünvan:** `/rfis/create`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** Qiymət sorğuları (yaratma)
- **Düymələr:** "İmtina et", "Sual əlavə et", "Remove question …", "Qaralamanı yadda saxla", "Təchizatçılara göndər"
- **Səhifədəki bölmələr:** "Sorğu", "Questions - Every supplier answers all of them", "Soruşulacaq təchizatçılar"
- **Sahələr:** "Başlıq", "Cavab tarixi", "Ümumi məlumat"

**Göstəriləcək heç nə olmadıqda**

- No active suppliers: Approve a supplier first.

### Məlumat sorğusu

- **Ünvan:** `/rfis/{number}`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** Qiymət sorğuları (baxış)
- **Cədvəl sütunları:** "Sual", "…answered …"
- **Düymələr:** "Redaktə et", "Təchizatçılara göndər", "İndi bağla", "Open …", "Cavablardan RFQ yarat", "Send changed answers / Send answers"
- **Səhifədəki bölmələr:** "Ümumi məlumat", "Suallar", "Your answers - Sent  … Answer every question"

**Əməliyyatdan əvvəl verilən suallar**

- Bu məlumat sorğusu bağlansın? Təchizatçılar daha cavab verə bilməyəcək.

**Səhifədəki qeydlər**

- Bu məlumat sorğusu bağlıdır.

### Edit  … New information request

Sualları yazın, kimdən soruşacağınızı seçin və son tarix təyin edin.

- **Ünvan:** `/rfis/{number}/edit`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** Qiymət sorğuları (redaktə)
- **Düymələr:** "İmtina et", "Sual əlavə et", "Remove question …", "Qaralamanı yadda saxla", "Təchizatçılara göndər"
- **Səhifədəki bölmələr:** "Sorğu", "Questions - Every supplier answers all of them", "Soruşulacaq təchizatçılar"
- **Sahələr:** "Başlıq", "Cavab tarixi", "Ümumi məlumat"

**Göstəriləcək heç nə olmadıqda**

- No active suppliers: Approve a supplier first.

### Əks hərrac

- **Ünvan:** `/rfqs/{number}/auction`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** Təkliflər (baxış)
- **Cədvəl sütunları:** "Yer", "Təchizatçı", "Açılış", "Cari", "Dəyişiklik", "Təkliflər"
- **Düymələr:** "İndi bitir", "Təklifləri müqayisə et", "Təklif ver"
- **Səhifədəki bölmələr:** "Standing - Best total first", "Lower your total - You see your own rank, never the other prices … The auction has ended", "Latest bids … Your bids"
- **Sahələr:** "Bütün təklif üçün yeni cəm"

**Əməliyyatdan əvvəl verilən suallar**

- Hərrac indi bitirilsin? Cari cəmlər yekun olacaq.

**Səhifədəki qeydlər**

- Your final total of … is recorded on your quotation. You finished in position … of …. The buyer decides the award.
- Şirkətiniz bu hərracda iştirak etməyib.

### Qalib ssenariləri

- **Ünvan:** `/rfqs/{number}/scenarios`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** Təkliflər (baxış)
- **Cədvəl sütunları:** "Mal", "Miqdar", "Ən ucuz təchizatçı", "Vahid qiymət", "Sətir cəmi"
- **Düymələr:** "Müqayisəni aç"
- **Səhifədəki bölmələr:** "Hər mal üçün ən ucuz təchizatçı"

**Göstəriləcək heç nə olmadıqda**

- Nothing to compare yet: Scenarios need at least one complete, valid quotation.

**Səhifədəki qeydlər**

- Item-by-item award is not possible here: …

## Necə etməli

### Qiymət sorğusundan qalibin seçilməsinə qədər

Alıcı bir neçə təchizatçıdan qiymət istəyir, cavabları bərabər şərtlərlə müqayisə edir və sorğu üzrə qalibi seçir.

1. **Alıcı:** "Yeni sorğu" ilə sorğu yaradın: başlıq, kateqoriya, son tarix, miqdar və vahidləri ilə mallar. Dəvət ediləcək təchizatçıları əlavə edin. Kateqoriya uyğun təchizatçıları təklif edir.
2. **Alıcı:** Sorğunu dərc edin. Status "Qaralama"dan "Açıq"a keçir və dəvət olunmuş hər təchizatçı bildiriş və e-poçt alır.
3. **Təchizatçı:** "Dəvətlər və təkliflər"i açın, sorğunu açın, hər mal üçün vahid qiymətini, çatdırılma müddətini və qeydləri daxil edin və təklifi göndərin. Göndərilmiş təklifi son tarixə qədər dəyişmək və ya geri götürmək olar.
4. **Təchizatçı:** Nəsə aydın deyilsə, sorğu üzrə sual verin. Alıcı "Suallar" tabında cavab verir.
5. **Sistem:** Cavab verməmiş təchizatçılara son tarixdən əvvəl xatırlatma göndərilir. Son tarixdə sorğu bağlanır.
6. **Alıcı:** "Təklifləri müqayisə et" səhifəsini açın. Bütün təkliflər yan-yana, mal-mal göstərilir, ən aşağı qiymət işarələnir və çəkili bal verilir.
7. **Alıcı:** İstəsəniz, qiymətləri yaxşılaşdırmaq üçün ən yaxşı və son təklif mərhələsi və ya əks hərrac keçirin, yaxud qalib ssenarilərinə baxın (bir təchizatçı və ya mallar üzrə ən ucuz bölgü).
8. **Alıcı:** Sorğunu bir təchizatçıya verin və ya mallar üzrə bölün. Qalib təklif "Qalib", qalanları "Seçilməyib" olur və hər qalib üçün qaralama satınalma sifarişi yaradılır.

**Bilmək faydalıdır**

- Möhürlənmiş təkliflər: möhürləmə açıq olduqda qiymətlər təklif qəbulu bağlanana qədər alıcıdan gizli qalır.
- İkidən az təklifi olan sorğu "RFQ monitorinqi" səhifəsində risk kimi işarələnir.
- Bağlanma ilə qalibin seçilməsi arasında icazə verilən vaxt SLA izləyicisində izlənilir.
- Sorğudakı "Audit paketi" düyməsi onun haqqında hər şeyi bir faylda yükləyir: ehtiyac, dəvət olunmuş təchizatçılar, təkliflər, qalibin seçilməsi, sifarişlər, qəbullar və hesab-fakturalar.

### Əvvəlcə təchizatçılardan məlumat istəmək

Qiymət soruşmazdan əvvəl təchizatçılara suallar verə bilərsiniz: nə təchiz edə bilirlər, çatdırılma müddətləri, sertifikatlar.

1. **Alıcı:** "Məlumat sorğuları"nı açın və suallarınızla, soruşulacaq təchizatçılarla yeni sorğu yaradın.
2. **Təchizatçı:** Məlumat sorğusunu açın və suallara cavab verin.
3. **Alıcı:** Cavabları yan-yana oxuyun və qiymət sorğusuna kimi dəvət edəcəyinizə qərar verin.

### Bu sorğu ləğv edilsin?

1. Rfqs Show səhifəsini açın.
2. "Sorğunu ləğv et" düyməsini seçin.
3. Bu sahələri doldurun: Səbəb.
4. Bitirmək üçün "Sorğunu ləğv et" düyməsini seçin.

### Sahə qiymətləndirməsi istəyin

1. Rfqs Show səhifəsini açın.
2. "Sorğu" düyməsini seçin.
3. Bu sahələri doldurun: Təchizatçı, Başlıq, Son tarix.
4. Bitirmək üçün "Qiymətləndirmə istə" düyməsini seçin.

### Təchizatçı dəvət et

1. Rfqs Show səhifəsini açın.
2. "Təchizatçı dəvət et" düyməsini seçin.
3. Bu sahələri doldurun: Təchizatçı.
4. Bitirmək üçün "Dəvət et" düyməsini seçin.

### Bu sorğu yenidən açılsın?

1. Rfqs Show səhifəsini açın.
2. "Yenidən aç" düyməsini seçin.
3. Bu sahələri doldurun: Yeni son tarix, Səbəb.
4. Bitirmək üçün "Yenidən aç" düyməsini seçin.

### Başqa alıcıya təyin et

1. Rfqs Show səhifəsini açın.
2. "Başqa alıcıya təyin et" düyməsini seçin.
3. Bu sahələri doldurun: Alıcı.
4. Bitirmək üçün "Təyin et" düyməsini seçin.

### Təklifin cəmini düzəldin

1. Rfqs Show səhifəsini açın.
2. "Təklifi düzəlt" düyməsini seçin.
3. Bu sahələri doldurun: Təklif, Razılaşdırılmış cəm, Səbəb.
4. Bitirmək üçün "Cəmi düzəlt" düyməsini seçin.

### Bu sorğunun qalibi seçilsin?

1. Təklifləri müqayisə et səhifəsini açın.
2. Bu sahələri doldurun: Niyə bu təchizatçı, Qeyd.
3. Bitirmək üçün "Qalibi seç və sifariş yarat" düyməsini seçin.

### Son və ən yaxşı təklifləri istə

1. Təklifləri müqayisə et səhifəsini açın.
2. "Son və ən yaxşı təklif" düyməsini seçin.
3. Bu sahələri doldurun: Son tarix, Təchizatçılara mesaj.
4. Bitirmək üçün "Raundu aç" düyməsini seçin.

### Əks hərrac başlat

1. Təklifləri müqayisə et səhifəsini açın.
2. "Əks hərrac" düyməsini seçin.
3. Bu sahələri doldurun: Müddət, dəqiqə, Ən kiçik addım, %.
4. Bitirmək üçün "İndi başla" düyməsini seçin.

## Statuslar

**Təklif sorğusu**

- **Qaralama**: Hazırlanır. Təchizatçılar onu görmür.
- **Açıq**: Dərc edilib. Təchizatçılar son tarixə qədər təklif verə bilər.
- **Bağlı**: Təklif qəbulu bitib. Müqayisə və qalibin seçilməsi üçün hazırdır.
- **Qalib seçilib**: Təchizatçı seçilib və sifariş yaradılıb.
- **Ləğv edilib**: Dayandırılıb. Qalib seçilməyib.

Sistemdəki kod: `accepted`, `answered`, `awarded`, `cancelled`, `closed`, `draft`, `open`, `pending`

## Sistemin tətbiq etdiyi qaydalar

- Yalnız qaralama sorğu redaktə edilə bilər.
- Yalnız qaralama sorğu dərc edilə bilər.
- Yalnız açıq sorğu təkliflər üçün bağlana bilər.
- Bu sorğunu artıq ləğv etmək olmaz.
- Ləğv etmək üçün qısa səbəb yazın.
- Yalnız qaralama redaktə edilə bilər.
- Məlumat sorğusuna başlıq verin.
- Bu məlumat sorğusu artıq göndərilib.
- Ən azı bir sual əlavə edin.
- Ən azı bir aktiv təchizatçı seçin.
- Gələcəkdə olan son tarix təyin edin.
- Şirkətinizdən soruşulmayıb.
- Bu məlumat sorğusu bağlıdır.
- Təchizatçı hesabınız aktiv deyil.
- Answer every question. Question
- Yalnız açıq məlumat sorğusu bağlana bilər.
- Əvvəlcə məlumat sorğusunu göndərin.
- Bu məlumat sorğusundan artıq təklif sorğusu yaradılıb.
- Hələ heç bir təchizatçı cavab verməyib.
- Xatırlatmalar yalnız sorğu açıq olduqda göndərilə bilər.
- Suppliers were reminded
- Dəvət olunmuş hər təchizatçı artıq təklif verib və ya imtina edib.
- Bu təchizatçı sorğuya dəvət olunmayıb.
- Bu təchizatçı dəvətdən imtina edib.
- Bu təchizatçı artıq təklif verib.
- Bu təchizatçıya 12 saatdan az əvvəl xatırladılıb.
- Təchizatçıları yalnız bu sorğunun alıcısı dəvət edə bilər.
- Təchizatçılar sorğu qaralama və ya açıq olduqda dəvət edilə bilər.
- Aktiv təchizatçı seçin.
- … is already invited.
- Sorğu növünü yalnız inzibatçı dəyişə bilər.
- Sorğu növünü seçin.
- Növ sorğu qaralama və ya açıq olduqda dəyişdirilə bilər.
- Bunu yalnız inzibatçı dəyişə bilər.
- Bu sorğu bitib.
- Yalnız bağlanmış və qalibi seçilməmiş sorğu yenidən açıla bilər.
- Bu sorğuda artıq yekun təklif raundu və ya hərrac olub və o, yenidən açıla bilməz.
- Yeni son tarix gələcəkdə olmalıdır.
- Aktiv alıcı seçin.
- … already owns this request.
- Qiymətlər yalnız bağlanmış və hələ qalibi seçilməmiş sorğunun göndərilmiş təklifində düzəldilə bilər.
- Hədəf cəmi düzgün məbləğ deyil.
- Hədəf cəmini daxil edin.
- Hədəf cari cəmlə eynidir.
- Hədəf ilkin təklifin yarısından azdır. Əvəzinə təchizatçıdan yenilənmiş təklif göndərməsini xahiş edin.
- Bunu yalnız inzibatçı edə bilər.
- Ən azı 10 simvoldan ibarət səbəb yazın. O, fəaliyyət jurnalında saxlanılır.
- Yalnız aktiv təchizatçı sual verə bilər.
- Suallar yalnız sorğu açıq olduqda verilə bilər.
- Şirkətiniz bu sorğuda iştirak etmir.
- Sualı ən azı 10 simvolla yazın.
- Yalnız bu sorğunun alıcısı cavab verə bilər.
- Cavab yazın.
- Bu sorğuya yalnız onun alıcısı fayl əlavə edə bilər.
- Sorğu qaralama və ya açıq olduqda fayl əlavə etmək olar.
- Bu təklifə yalnız onun sahibi olan təchizatçı fayl əlavə edə bilər.
- Fayllar təklif üçün son tarixə qədər əlavə edilə bilər.
- There are already
- Bu faylı artıq silə bilməzsiniz.

## Görə biləcəyiniz mesajlar

- Reminder sent to … supplier(s).
- Təklif seçin.
- Field assessment … requested.
- Reminder sent to ….
- … invited.
- This change is not possible from

## Tez-tez verilən suallar

Q: Sorğular və məlumat sorğuları harada yerləşir?
A: İnzibatçı: menyu Mənbə > Qiymət sorğuları. Alıcı: menyu Tədarük > Qiymət sorğularım. İnzibatçı: menyu Mənbə > Məlumat sorğuları. Alıcı: menyu Tədarük > Məlumat sorğuları. Təchizatçı: menyu Şirkət > Məlumat sorğuları.

Q: Sorğular və məlumat sorğuları bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı, Alıcı, Təchizatçı.

Q: Sorğular və məlumat sorğuları bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Sorğular və məlumat sorğuları bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Sorğular və məlumat sorğuları bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı.

Q: Requests for quotation … My RFQs səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Yeni RFQ", "İxrac", "Xatırlatma göndər", "Təklif qəbulunu bağla".

Q: Requests for quotation … My RFQs siyahısı nəyi göstərir?
A: Sütunları: "İstinad", "Başlıq", "Alıcı", "Növ", "Status", "Son tarix", "Mallar", "Təkliflər", "Yaradılıb".

Q: Edit  … Create RFQ səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "İmtina et", "($step > $n) … …", "Mal əlavə et", "Remove item …", "Geri", "Qaralamanı yadda saxla", "Davam et", "Dərc et və təchizatçılara bildir".

Q: Edit  … Create RFQ siyahısı nəyi göstərir?
A: Sütunları: "#", "Mal", "Miqdar", "Vahid", "Hədəf vahid qiymət", "Hədəf qiymət".

Q: Rfqs Show səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "PDF", "Müzakirə", "Redaktə et", "Təklif qəbulunu bağla", "Audit paketi", "Compare and award / View comparison", "Xülasə et", "Sorğunu ləğv et", "Digər əməliyyatlar", "Qaralama kimi kopyala", "Başqa alıcıya təyin et", "Yenidən aç", "Təklifi düzəlt", "Təchizatçılara xatırlat", "Dərc et", "Təklifləri müqayisə et", "Open …", "Sorğu", "Questions & answers ($openQuestions)… open", "Live auction / Auction result", "Əks hərrac başlat", "Son və ən yaxşı təklifləri istə", "Qalib ssenariləri", "Sealed bids: on / Seal bids until deadline", "Təklifləri ümumiləşdir", "Hamısına bax", "Excel", "Təchizatçı dəvət et", "Xatırlat", "Yan-yana müqayisə et", "Qəbul et", "Düzəldilmiş qiymətləri tətbiq et", "Cavab", "Yüklə", "Yüklə", "Remove …", "Açıq saxla", "Sorğunu saxla", "Ləğv et", "Qiymətləndirmə istə", "Dəvət et", "Təyin et", "Cəmi düzəlt".

Q: Rfqs Show siyahısı nəyi göstərir?
A: Sütunları: "#", "Mal", "Miqdar", "Vahid", "Hədəf vahid qiymət", "Təxmini cəm", "Təchizatçı", "Əlaqə", "Dəvət", "Reytinq", "Vaxtında", "Miq.", "Vahid qiymət", "Cəmi".

Q: "Bu sorğu ləğv edilsin?" pəncərəsindən necə istifadə edim?
A: 1) Rfqs Show səhifəsini açın. 2) "Sorğunu ləğv et" düyməsini seçin. 3) Bu sahələri doldurun: Səbəb. 4) Bitirmək üçün "Sorğunu ləğv et" düyməsini seçin.

Q: "Sahə qiymətləndirməsi istəyin" pəncərəsindən necə istifadə edim?
A: 1) Rfqs Show səhifəsini açın. 2) "Sorğu" düyməsini seçin. 3) Bu sahələri doldurun: Təchizatçı, Başlıq, Son tarix. 4) Bitirmək üçün "Qiymətləndirmə istə" düyməsini seçin.

Q: "Təchizatçı dəvət et" pəncərəsindən necə istifadə edim?
A: 1) Rfqs Show səhifəsini açın. 2) "Təchizatçı dəvət et" düyməsini seçin. 3) Bu sahələri doldurun: Təchizatçı. 4) Bitirmək üçün "Dəvət et" düyməsini seçin.

Q: "Bu sorğu yenidən açılsın?" pəncərəsindən necə istifadə edim?
A: 1) Rfqs Show səhifəsini açın. 2) "Yenidən aç" düyməsini seçin. 3) Bu sahələri doldurun: Yeni son tarix, Səbəb. 4) Bitirmək üçün "Yenidən aç" düyməsini seçin.

Q: "Başqa alıcıya təyin et" pəncərəsindən necə istifadə edim?
A: 1) Rfqs Show səhifəsini açın. 2) "Başqa alıcıya təyin et" düyməsini seçin. 3) Bu sahələri doldurun: Alıcı. 4) Bitirmək üçün "Təyin et" düyməsini seçin.

Q: "Təklifin cəmini düzəldin" pəncərəsindən necə istifadə edim?
A: 1) Rfqs Show səhifəsini açın. 2) "Təklifi düzəlt" düyməsini seçin. 3) Bu sahələri doldurun: Təklif, Razılaşdırılmış cəm, Səbəb. 4) Bitirmək üçün "Cəmi düzəlt" düyməsini seçin.

Q: Edit  … Create RFQ səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "İmtina et", "($step > $n) … …", "Mal əlavə et", "Remove item …", "Geri", "Qaralamanı yadda saxla", "Davam et", "Dərc et və təchizatçılara bildir".

Q: Edit  … Create RFQ siyahısı nəyi göstərir?
A: Sütunları: "#", "Mal", "Miqdar", "Vahid", "Hədəf vahid qiymət", "Hədəf qiymət".

Q: Təklifləri müqayisə et səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Close round …", "Son və ən yaxşı təklif", "Əks hərrac", "Watch auction / Auction result", "Ssenarilər", "RFQ-ni aç", "Sorğuya qayıt", "($shown) …", "Selected / Select for award", "Mal-mal seçim", "Hələ yox", "Qalibi seç və sifariş yarat", "Qalibləri seç və sifarişlər yarat", "Ləğv et", "Raundu aç", "İndi başla".

Q: Təklifləri müqayisə et siyahısı nəyi göstərir?
A: Sütunları: "… item… · … supplier…Weighting: …", "($r['rank'] === 1)Best value ($lowest && $lowest->id === $q->id)Lowest price (in_array($q->status, ['won', 'lost'])) ($r['complete'])Partial · …/… …No city · quoted … … ($canAward) ($r['complete'] && ! $q->isExpired())Selected / Select for award Expired, cannot be awarded / Incomplete, cannot be awarded alone", "…… …", "Vergisiz cəm", "Büdcəyə nisbətən", "Çatdırılma", "Ödəniş şərtləri", "Valyuta", "Etibarlılıq tarixi", "Təchizatçı reytinqi", "Weighted scoreprice · quality · delivery · terms".

Q: "Bu sorğunun qalibi seçilsin?" pəncərəsindən necə istifadə edim?
A: 1) Təklifləri müqayisə et səhifəsini açın. 2) Bu sahələri doldurun: Niyə bu təchizatçı, Qeyd. 3) Bitirmək üçün "Qalibi seç və sifariş yarat" düyməsini seçin.

Q: "Son və ən yaxşı təklifləri istə" pəncərəsindən necə istifadə edim?
A: 1) Təklifləri müqayisə et səhifəsini açın. 2) "Son və ən yaxşı təklif" düyməsini seçin. 3) Bu sahələri doldurun: Son tarix, Təchizatçılara mesaj. 4) Bitirmək üçün "Raundu aç" düyməsini seçin.

Q: "Əks hərrac başlat" pəncərəsindən necə istifadə edim?
A: 1) Təklifləri müqayisə et səhifəsini açın. 2) "Əks hərrac" düyməsini seçin. 3) Bu sahələri doldurun: Müddət, dəqiqə, Ən kiçik addım, %. 4) Bitirmək üçün "İndi başla" düyməsini seçin.

Q: Məlumat sorğuları səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Yeni məlumat sorğusu".

Q: Məlumat sorğuları siyahısı nəyi göstərir?
A: Sütunları: "İstinad", "Başlıq", "Status", "Son tarix", "Answers / Your answer".

Q: Edit  … New information request səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "İmtina et", "Sual əlavə et", "Remove question …", "Qaralamanı yadda saxla", "Təchizatçılara göndər".

Q: Məlumat sorğusu səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Redaktə et", "Təchizatçılara göndər", "İndi bağla", "Open …", "Cavablardan RFQ yarat", "Send changed answers / Send answers".

Q: Məlumat sorğusu siyahısı nəyi göstərir?
A: Sütunları: "Sual", "…answered …".

Q: Edit  … New information request səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "İmtina et", "Sual əlavə et", "Remove question …", "Qaralamanı yadda saxla", "Təchizatçılara göndər".

Q: Əks hərrac səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "İndi bitir", "Təklifləri müqayisə et", "Təklif ver".

Q: Əks hərrac siyahısı nəyi göstərir?
A: Sütunları: "Yer", "Təchizatçı", "Açılış", "Cari", "Dəyişiklik", "Təkliflər".

Q: Qalib ssenariləri səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Müqayisəni aç".

Q: Qalib ssenariləri siyahısı nəyi göstərir?
A: Sütunları: "Mal", "Miqdar", "Ən ucuz təchizatçı", "Vahid qiymət", "Sətir cəmi".

Q: təklif sorğusu üçün "Qaralama" statusu nə deməkdir?
A: Hazırlanır. Təchizatçılar onu görmür.

Q: təklif sorğusu üçün "Açıq" statusu nə deməkdir?
A: Dərc edilib. Təchizatçılar son tarixə qədər təklif verə bilər.

Q: təklif sorğusu üçün "Bağlı" statusu nə deməkdir?
A: Təklif qəbulu bitib. Müqayisə və qalibin seçilməsi üçün hazırdır.

Q: təklif sorğusu üçün "Qalib seçilib" statusu nə deməkdir?
A: Təchizatçı seçilib və sifariş yaradılıb.

Q: təklif sorğusu üçün "Ləğv edilib" statusu nə deməkdir?
A: Dayandırılıb. Qalib seçilməyib.

Q: Sorğu üzrə qalibi seçə bilmirəm.
A: Qalibi seçmək təklif qəbulu bağlandıqdan sonra mümkün olur. Son tarixi gözləyin və ya təklif qəbulunu bağlayın, sonra "Təklifləri müqayisə et" səhifəsini açın.

Q: Təklifimi səhvən dəyişmişəm.
A: Təklifi son tarixə qədər dəyişə və ya geri götürə bilərsiniz. Son tarixdən sonra "Mesajlar" bölməsində alıcıya yazın.

Q: Sorğular və məlumat sorğuları bölməsində sistem əməliyyatı niyə rədd edir?
A: Qayda pozulduqda rədd edir. Mesajlar: Yalnız qaralama sorğu redaktə edilə bilər. | Yalnız qaralama sorğu dərc edilə bilər. | Yalnız açıq sorğu təkliflər üçün bağlana bilər. | Bu sorğunu artıq ləğv etmək olmaz. | Ləğv etmək üçün qısa səbəb yazın. | Yalnız qaralama redaktə edilə bilər. | Məlumat sorğusuna başlıq verin. | Bu məlumat sorğusu artıq göndərilib. | Ən azı bir sual əlavə edin. | Ən azı bir aktiv təchizatçı seçin. | Gələcəkdə olan son tarix təyin edin. | Şirkətinizdən soruşulmayıb.
