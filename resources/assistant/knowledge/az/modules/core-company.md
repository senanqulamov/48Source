# Companies, sites and markets

Alış edən hüquqi şəxslər və onların çatdırılma ünvanları.

- **Modul:** İnzibatçılıq
- **İcazə sahəsi:** Məhsullar və bazarlar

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

### Bazarlar və mağazalar

Bazarlar, onlardakı mağazalar və hər mağazaya aid satıcı və işçi hesabları.

Bazarlar, mağazalar və hər mağazaya aid hesablar.

- **Ünvan:** `/markets`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** Məhsullar və bazarlar (təsdiq)
- **Cədvəl sütunları:** "Mağaza", "Bazar", "İnsanlar", "Məhsullar", "Status", "SKU", "Məhsul", "Kateqoriya", "Satıcılar", "Başlanğıc", "Sifarişlər", "Qiymət", "Ehtiyat", "Lead"
- **Düymələr:** "Bazar əlavə et", "Mağaza əlavə et", "Edit …", "Retire / Restore", "Ləğv et", "Bazarı yadda saxla", "Mağazanı yadda saxla", "Close market / Reopen market", "Edit details", "Suspend / Activate", "Bağla", "Suspend store / Activate store", "Edit & sellers", "Retire from the marketplace / Restore to the marketplace", "Remove …", "Əlavə et"
- **Səhifədəki bölmələr:** "Bazarlar", "Mağazalar", "Məhsullar", "Stores in this market", "Seller and worker accounts", "Price list - Top lines by stock", "Recent orders", "Specification - Product characteristics - the detail buyers see", "Sellers and prices - Every store that lists this product"
- **Sahələr:** "Ad", "Şəhər", "Ünvan", "Status", "Bazar", "Piştaxta", "Telefon", "Qrup", "Label", "Dəyər", "Vahid"
- **Siyahılarda təklif olunan seçimlər:** "Aktiv", "Bağlı", "Bazar seçin", "Dayandırılıb"

**Pəncərələr və yan panellər**

- Pəncərə "Edit market … Add market" - Sahələr: "Ad", "Şəhər", "Ünvan", "Status" - Düymələr: "Ləğv et", "Bazarı yadda saxla"
- Pəncərə "Edit store … Add store" - Sahələr: "Ad", "Bazar", "Piştaxta", "Telefon", "Status" - Düymələr: "Ləğv et", "Mağazanı yadda saxla"

**Göstəriləcək heç nə olmadıqda**

- No markets yet: Add the first market, then its stores.
- No stores yet: A store needs a market and at least one seller account.
- No products yet: Stores add products when they build their price list.

**Əməliyyatdan əvvəl verilən suallar**

- Close this market? / Reopen this market?
- Bu xüsusiyyət silinsin?

### Şirkətlər və obyektlər

Alış edən hüquqi şəxslər və malların çatdırıldığı yerlər. Satınalma tələbi, sorğu və sifarişdə bir şirkət və bir çatdırılma obyekti göstərilə bilər; çap olunmuş sifarişdə kimə hesab kəsildiyi və hara çatdırılacağı görünür.

**Şirkətlər və obyektlər.** Alış edən hüquqi şəxslər və onların çatdırılma ünvanları.

**Burada nə edə bilərsiniz**

- Vergi nömrəsi və ünvanı ilə şirkət əlavə edin
- Obyektlər əlavə edin: ofislər, anbarlar, tikinti sahələri
- Standart şirkəti seçin
- Hansı alıcıların şirkət üçün işlədiyini göstərin

**Məsləhət:** Şirkətə təyin olunmuş alıcı yalnız öz şirkətləri arasından seçə bilər.

Alış edən hüquqi şəxslər və malların çatdırıldığı obyektlər.

- **Ünvan:** `/companies`
- **Harada yerləşir:** İnzibatçı: Sistem > Şirkətlər və obyektlər
- **İcazə sahəsi:** Sistem ayarları (baxış)
- **Tablar:** "Şirkətlər"
- **Yuxarıdakı göstəricilər:** "Companies (legal entities that buy)", "Delivery sites (active)", "Default company (new documents start with it)", "Documents with a site (requisitions, requests and orders)"
- **Cədvəl sütunları:** "Kod", "Obyekt", "Şirkət", "Növ", "Əlaqə", "Sənədlər", "Status"
- **Axtarış sahəsi:** "Obyekt, ünvan və ya əlaqə şəxsi axtar"
- **Düymələr:** "Obyekt əlavə et", "Şirkət əlavə et", "Redaktə et", "Alıcılar", "Standart et", "Switch off / Switch on", "Delete …", "Ləğv et", "Yadda saxla"
- **Sahələr:** "Hüquqi ad", "Kod", "Vergi nömrəsi", "Ünvan", "Şəhər", "Valyuta", "Şirkət", "Növ", "Ad", "Çatdırılma ünvanı", "Obyektdə əlaqə şəxsi", "Telefon", "Qəbul saatları"

**Pəncərələr və yan panellər**

- Pəncərə "Edit company … Add company" - Sahələr: "Hüquqi ad", "Kod", "Vergi nömrəsi", "Ünvan", "Şəhər", "Valyuta" - Düymələr: "Ləğv et", "Yadda saxla"
- Pəncərə "Edit site … Add site" - Sahələr: "Şirkət", "Növ", "Ad", "Kod", "Çatdırılma ünvanı", "Obyektdə əlaqə şəxsi", "Telefon", "Qəbul saatları" - Düymələr: "Ləğv et", "Yadda saxla"
- Pəncərə "Bu şirkətdən kim istifadə edə bilər" - Düymələr: "Ləğv et", "Yadda saxla"

**Göstəriləcək heç nə olmadıqda**

- No companies yet: Add the legal entity that buys. Until then documents work as before, with a free-text delivery location.
- No delivery sites yet: A site has an address, a contact and the company it belongs to. Suppliers deliver to it.

**Əməliyyatdan əvvəl verilən suallar**

- Delete …? This cannot be undone.

## Necə etməli

### Edit market … Add market

1. Bazarlar və mağazalar səhifəsini açın.
2. Bu sahələri doldurun: Ad, Şəhər, Ünvan, Status.
3. Bitirmək üçün "Bazarı yadda saxla" düyməsini seçin.

### Edit store … Add store

1. Bazarlar və mağazalar səhifəsini açın.
2. Bu sahələri doldurun: Ad, Bazar, Piştaxta, Telefon, Status.
3. Bitirmək üçün "Mağazanı yadda saxla" düyməsini seçin.

### Edit company … Add company

1. Şirkətlər və obyektlər səhifəsini açın (Sistem > Şirkətlər və obyektlər).
2. Bu sahələri doldurun: Hüquqi ad, Kod, Vergi nömrəsi, Ünvan, Şəhər, Valyuta.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

### Edit site … Add site

1. Şirkətlər və obyektlər səhifəsini açın (Sistem > Şirkətlər və obyektlər).
2. Bu sahələri doldurun: Şirkət, Növ, Ad, Kod, Çatdırılma ünvanı, Obyektdə əlaqə şəxsi, Telefon, Qəbul saatları.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

## Sistemin tətbiq etdiyi qaydalar

- Bazara hələ istifadə olunmayan ad verin.
- Mağazaya hələ istifadə olunmayan ad verin.
- Mağazanın yerləşdiyi bazarı seçin.
- A specification needs both a label and a value.
- Şirkətləri və obyektləri yalnız inzibatçı dəyişə bilər.
- Kod 2-dən 20-yə qədər hərf, rəqəm, nöqtə və ya defisdən ibarət olmalıdır.
- Code … is already used.
- Şirkətin hüquqi adını yazın, 2-dən 160 simvola qədər.
- Valyuta üç hərfli koddur, məsələn AZN.
- Bu vergi nömrəsi artıq başqa şirkətdə var.
- Söndürülmüş şirkət standart ola bilməz.
- Əvvəlcə başqa standart şirkət seçin.
- … is on documents. Switch it off instead of deleting it.
- Əvvəlcə bu şirkətin obyektlərini silin və ya köçürün.
- Obyektin aid olduğu şirkəti seçin.
- Obyektə 2-dən 160 simvola qədər ad verin.
- Çatdırılma ünvanını yazın: təchizatçılar ora çatdırır.
- Obyektin növünü seçin.
- Aktiv çatdırılma obyekti seçin.
- Aktiv şirkət seçin.
- … does not belong to …. Choose one of its sites.
- You are not assigned to …. Choose one of your companies.
- Çatdırılma yerini yalnız bu sifarişin alıcısı dəyişə bilər.
- Çatdırılma obyektini yalnız sifariş qaralama olduqda dəyişmək olar.

## Görə biləcəyiniz mesajlar

- Specification added.
- Removed ….

## Tez-tez verilən suallar

Q: Companies, sites and markets harada yerləşir?
A: İnzibatçı: menyu Sistem > Şirkətlər və obyektlər.

Q: Companies, sites and markets bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı.

Q: Companies, sites and markets bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı.

Q: Companies, sites and markets bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı.

Q: Companies, sites and markets bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı.

Q: Bazarlar və mağazalar səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Bazar əlavə et", "Mağaza əlavə et", "Edit …", "Retire / Restore", "Ləğv et", "Bazarı yadda saxla", "Mağazanı yadda saxla", "Close market / Reopen market", "Edit details", "Suspend / Activate", "Bağla", "Suspend store / Activate store", "Edit & sellers", "Retire from the marketplace / Restore to the marketplace", "Remove …", "Əlavə et".

Q: Bazarlar və mağazalar siyahısı nəyi göstərir?
A: Sütunları: "Mağaza", "Bazar", "İnsanlar", "Məhsullar", "Status", "SKU", "Məhsul", "Kateqoriya", "Satıcılar", "Başlanğıc", "Sifarişlər", "Qiymət", "Ehtiyat", "Lead".

Q: "Edit market … Add market" pəncərəsindən necə istifadə edim?
A: 1) Bazarlar və mağazalar səhifəsini açın. 2) Bu sahələri doldurun: Ad, Şəhər, Ünvan, Status. 3) Bitirmək üçün "Bazarı yadda saxla" düyməsini seçin.

Q: "Edit store … Add store" pəncərəsindən necə istifadə edim?
A: 1) Bazarlar və mağazalar səhifəsini açın. 2) Bu sahələri doldurun: Ad, Bazar, Piştaxta, Telefon, Status. 3) Bitirmək üçün "Mağazanı yadda saxla" düyməsini seçin.

Q: Şirkətlər və obyektlər səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Obyekt əlavə et", "Şirkət əlavə et", "Redaktə et", "Alıcılar", "Standart et", "Switch off / Switch on", "Delete …", "Ləğv et", "Yadda saxla".

Q: Şirkətlər və obyektlər siyahısı nəyi göstərir?
A: Sütunları: "Kod", "Obyekt", "Şirkət", "Növ", "Əlaqə", "Sənədlər", "Status".

Q: "Edit company … Add company" pəncərəsindən necə istifadə edim?
A: 1) Şirkətlər və obyektlər səhifəsini açın (Sistem > Şirkətlər və obyektlər). 2) Bu sahələri doldurun: Hüquqi ad, Kod, Vergi nömrəsi, Ünvan, Şəhər, Valyuta. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: "Edit site … Add site" pəncərəsindən necə istifadə edim?
A: 1) Şirkətlər və obyektlər səhifəsini açın (Sistem > Şirkətlər və obyektlər). 2) Bu sahələri doldurun: Şirkət, Növ, Ad, Kod, Çatdırılma ünvanı, Obyektdə əlaqə şəxsi, Telefon, Qəbul saatları. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: Companies, sites and markets bölməsində sistem əməliyyatı niyə rədd edir?
A: Qayda pozulduqda rədd edir. Mesajlar: Bazara hələ istifadə olunmayan ad verin. | Mağazaya hələ istifadə olunmayan ad verin. | Mağazanın yerləşdiyi bazarı seçin. | A specification needs both a label and a value. | Şirkətləri və obyektləri yalnız inzibatçı dəyişə bilər. | Kod 2-dən 20-yə qədər hərf, rəqəm, nöqtə və ya defisdən ibarət olmalıdır. | Code … is already used. | Şirkətin hüquqi adını yazın, 2-dən 160 simvola qədər. | Valyuta üç hərfli koddur, məsələn AZN. | Bu vergi nömrəsi artıq başqa şirkətdə var. | Söndürülmüş şirkət standart ola bilməz. | Əvvəlcə başqa standart şirkət seçin.
