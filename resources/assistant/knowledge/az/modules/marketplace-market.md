# Bazar və kataloq

Kateqoriyalar məhsulları və sorğuları qruplaşdırır. Sorğu üçün hansı təchizatçıların təklif olunacağını onlar müəyyən edir.

- **Modul:** Bazar
- **İcazə sahəsi:** Bazar sifarişləri

## Kim istifadə edə bilər

| Rol | Baxış | Yaratma | Redaktə | Təsdiq |
|---|---|---|---|---|
| İnzibatçı | bəli | bəli | bəli | bəli |
| Alıcı | bəli | bəli | bəli | xeyr |
| Təchizatçı | bəli | bəli | bəli | bəli |
| Satıcı | bəli | bəli | bəli | bəli |
| Bazar işçisi | bəli | xeyr | bəli | xeyr |
| Təchizatçının sahə işçisi | xeyr | xeyr | xeyr | xeyr |

## Səhifələr

### Kateqoriyalar

İki səviyyə: qruplar və onların içindəki kateqoriyalar. Kateqoriyalar sorğu üçün hansı təchizatçıların təklif olunacağını müəyyən edir.

Kateqoriyalar məhsulları və sorğuları qruplaşdırır. Sorğu üçün hansı təchizatçıların təklif olunacağını onlar müəyyən edir.

**Burada nə edə bilərsiniz**

- Kateqoriyaları əlavə edin, adını dəyişin və iç-içə yerləşdirin

Kateqoriyalar sorğu üçün hansı təchizatçıların təklif olunacağını müəyyən edir.

- **Ünvan:** `/categories`
- **Harada yerləşir:** İnzibatçı: Mənbə > Kateqoriyalar
- **İcazə sahəsi:** Məhsullar və bazarlar (baxış)
- **Cədvəl sütunları:** "Kateqoriya", "Təchizatçılar", "Sorğular"
- **Düymələr:** "Kateqoriya əlavə et", "Edit …", "Ləğv et", "Kateqoriyanı yadda saxla"
- **Sahələr:** "Ad", "Qrup"
- **Siyahılarda təklif olunan seçimlər:** "Yoxdur - bu qrupdur"

**Pəncərələr və yan panellər**

- Pəncərə "Edit category … Add category" - Sahələr: "Ad", "Qrup" - Düymələr: "Ləğv et", "Kateqoriyanı yadda saxla"

**Göstəriləcək heç nə olmadıqda**

- No categories yet: Add a group first, then the categories inside it.

**Hər sahədə nə olmalıdır**

- `f.name: required|string|min:2|max:80`
- `f.parent_id: nullable|exists:categories,id`

### Products … Marketplace

Products you can see across the markets open to you. Compare the offers of each one, add what you need to the basket and place an order. … Search every seller and market at once. Open a product to compare its offers side by side, then take each item from the seller that suits you. One basket, as many sellers as you like.

**Bazar.** Bütün satıcılarda və bazarlarda birdən axtarın.

**Burada nə edə bilərsiniz**

- Kateqoriya, satıcı, bazar və çatdırılma müddəti üzrə filtrləyin
- "Məhsul üzrə" və "Bütün təkliflər" arasında keçin
- Bir məhsulun təkliflərini müqayisə edin və səbətə əlavə edin

**Məsləhət:** Uzun filtr siyahıları bir neçə seçim göstərir; qalanlarını tapmaq üçün kiçik axtarış xanasına yazın.

Bazar yeri. Məhsul axtarın, satıcıları müqayisə edin və səbətinizi doldurun.

- **Ünvan:** `/market`
- **Harada yerləşir:** Alıcı: Bazar > Bazar; Təchizatçı: Bazar > Məhsul al
- **İcazə sahəsi:** Bazar sifarişləri (baxış)
- **Yuxarıdakı göstəricilər:** "Məhsullar", "In stock (can be ordered now)", "Out of stock (not orderable now)", "Stock value (at list prices)"
- **Cədvəl sütunları:** "Məhsul", "Satıcı", "Bazar", "Qiymət", "Anbarda var", "Çatdırılma", "Min. sifariş", "SKU", "Kateqoriya", "Satıcılar", "Başlanğıc", "Mövcudluq", "Ən sürətli"
- **Düymələr:** "Sorğu üçün təminat", "Basket ($basket)…", "Vitrin", "Cədvəl", "All …", "All categories…", "Hamısını təmizlə", "Məhsul üzrə", "Bütün təkliflər", "Remove filter …", "Süzgəcləri təmizlə", "Müqayisə", "Added / Add", "Compare … offer…", "Update / Add", "Səbəti aç"
- **Siyahılarda təklif olunan seçimlər:** "Ad: A-Z", "Qiymət: aşağıdan yuxarı", "Qiymət: yuxarıdan aşağı", "Ən sürətli çatdırılma", "İstənilən mövcudluq", "Anbarda var", "Az ehtiyat", "Mövcud deyil", "Bütün bazarlar", "Ən uyğun"

**Pəncərələr və yan panellər**

- Yan panel "Təklifləri müqayisə et" - Düymələr: "Update / Add", "Səbəti aç"

**Göstəriləcək heç nə olmadıqda**

- No offers match: Try another word or clear the filters.
- No products match: Try another word or clear the filters.
- Not available right now: No store has this product in stock at the moment.

### Products … Marketplace

Products you can see across the markets open to you. Compare the offers of each one, add what you need to the basket and place an order. … Search every seller and market at once. Open a product to compare its offers side by side, then take each item from the seller that suits you. One basket, as many sellers as you like.

**Məhsullar.** Mağazaların təklif etdiyi hər məhsul: satıcılar, ən aşağı qiymət və ehtiyatla.

**Burada nə edə bilərsiniz**

- Kateqoriya, mövcudluq və bazar üzrə filtrləyin
- "Vitrin" və "Cədvəl" arasında keçin

Mağazaların təqdim etdiyi hər məhsul, satıcıları, ən aşağı qiyməti və ehtiyatı ilə.

- **Ünvan:** `/market/catalogue`
- **Harada yerləşir:** İnzibatçı: Bazar > Məhsullar; Alıcı: Şəbəkə > Məhsullar; Təchizatçı: Bazar > Məhsullar
- **İcazə sahəsi:** Bazar sifarişləri (baxış)
- **Yuxarıdakı göstəricilər:** "Məhsullar", "In stock (can be ordered now)", "Out of stock (not orderable now)", "Stock value (at list prices)"
- **Cədvəl sütunları:** "Məhsul", "Satıcı", "Bazar", "Qiymət", "Anbarda var", "Çatdırılma", "Min. sifariş", "SKU", "Kateqoriya", "Satıcılar", "Başlanğıc", "Mövcudluq", "Ən sürətli"
- **Düymələr:** "Sorğu üçün təminat", "Basket ($basket)…", "Vitrin", "Cədvəl", "All …", "All categories…", "Hamısını təmizlə", "Məhsul üzrə", "Bütün təkliflər", "Remove filter …", "Süzgəcləri təmizlə", "Müqayisə", "Added / Add", "Compare … offer…", "Update / Add", "Səbəti aç"
- **Siyahılarda təklif olunan seçimlər:** "Ad: A-Z", "Qiymət: aşağıdan yuxarı", "Qiymət: yuxarıdan aşağı", "Ən sürətli çatdırılma", "İstənilən mövcudluq", "Anbarda var", "Az ehtiyat", "Mövcud deyil", "Bütün bazarlar", "Ən uyğun"

**Pəncərələr və yan panellər**

- Yan panel "Təklifləri müqayisə et" - Düymələr: "Update / Add", "Səbəti aç"

**Göstəriləcək heç nə olmadıqda**

- No offers match: Try another word or clear the filters.
- No products match: Try another word or clear the filters.
- Not available right now: No store has this product in stock at the moment.

### Bazarlar

Marketplaces where sellers list products, with the stores and workers attached to each. … Markets open to you. Open one to see its stores and what is sold there.

Bazarlar, hər birində nə satıldığı, neçə mağaza və işçisi olduğu.

**Burada nə edə bilərsiniz**

- Məhsullarını görmək üçün bazarı açın
- İnzibatçı: bazarları və mağazaları idarə edir

Bazarlar, hər birində nə satıldığı, neçə mağaza və işçisi olduğu.

- **Ünvan:** `/market/markets`
- **Harada yerləşir:** İnzibatçı: Bazar > Bazarlar və mağazalar; Alıcı: Şəbəkə > Bazarlar; Təchizatçı: Bazar > Bazarlar; Satıcı: Bazar > Bazarlar
- **İcazə sahəsi:** Bazar sifarişləri (baxış)
- **Yuxarıdakı göstəricilər:** "Bazarlar", "Products listed (across all markets)", "Open orders (being prepared or shipped)", "Market workers (assigned to stores)"
- **Cədvəl sütunları:** "Məhsul", "Kateqoriya", "Qiymət", "Lead", "Ehtiyat"
- **Düymələr:** "Bazar və mağazaları idarə et", "……No city", "Bazarı aç", "Browse all products in this market", "Back to …", "Browse this store in the marketplace"

**Göstəriləcək heç nə olmadıqda**

- No markets yet: Add a market first, then its stores. … No market is open to you at the moment.
- No active stores: This market has no stores open right now.
- No offers: This store has nothing listed right now.

### Səbət

One order is placed for each store. Stock is reserved when you place the orders. … Nothing here yet.

Bazarda seçdiyiniz məhsullar.

**Burada nə edə bilərsiniz**

- Miqdarları dəyişin, sətirləri silin
- Sifariş verin: hər mağaza üçün bir sifariş

Bazarda seçdiyiniz məhsullar. Hər mağaza üçün bir sifariş verilir.

- **Ünvan:** `/market/basket`
- **Harada yerləşir:** Alıcı: Bazar > Səbət; Təchizatçı: Bazar > Səbət
- **İcazə sahəsi:** Bazar sifarişləri (baxış)
- **Cədvəl sütunları:** "Məhsul", "Vahid qiymət", "Miqdar", "Cəmi"
- **Düymələr:** "Daha çox məhsul əlavə et", "Bazar yerini aç", "Sorğu üçün təminat", "Remove …", "Place …"
- **Səhifədəki bölmələr:** "Sifarişləri ver"
- **Sahələr:** "Çatdırılma ünvanı", "Mağazalara qeyd"

**Göstəriləcək heç nə olmadıqda**

- Your basket is empty: Browse the marketplace, or let the sourcing page find sellers for a request.

**Səhifədəki qeydlər**

- Hər mağaza öz sifarişini təsdiqləyir. Mağaza təsdiqləyənə qədər sifarişi ləğv edə bilərsiniz.

### Sorğu üçün təminat

Sorğunun hər malı üçün hansı mağazaların onu neçəyə satdığına baxın. Hər malı seçdiyiniz satıcıdan alın.

Sorğu seçin və mal-mal hansı mağazaların neçəyə satdığına baxın.

- **Ünvan:** `/market/sourcing/{number?}`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** Bazar sifarişləri (baxış)
- **Cədvəl sütunları:** "Məhsul və mağaza", "Vahid qiymət", "Ən kiçik sifariş", "Anbarda var", "Hazır olur", "For …"
- **Düymələr:** "Basket ($basket)…", "Ən ucuz dəsti əlavə et", "Əlavə et"
- **Siyahılarda təklif olunan seçimlər:** "Sorğu seçin", "… - …"

**Göstəriləcək heç nə olmadıqda**

- Choose a request: You have no open or won requests to source for. … Pick a request above to see matching products for each of its items.

### Sales … Marketplace orders

Orders buyers placed with your store. Confirm them, then pick and deliver. … What you bought in the marketplace, one order per store.

**Bazar sifarişləri.** Bazar sifarişləri və onların statusu.

**Burada nə edə bilərsiniz**

- Alıcı: sifarişlərinizi izləyin
- Satıcı: yeni sifarişləri təsdiqləyir
- İşçi: "Hazırdır" və "Çatdırılıb" kimi qeyd edir
- Siyahını ixrac edin

Bazar yeri sifarişləri, hər mağazaya bir.

- **Ünvan:** `/market/orders`
- **Harada yerləşir:** İnzibatçı: Bazar > Bazar sifarişləri; Alıcı: Bazar > Bazar yeri sifarişlərim; Təchizatçı: Bazar > Bazar sifarişləri; Satıcı: Bazar > Sifarişlər; Bazar işçisi: İşim > Sifarişlər
- **İcazə sahəsi:** Bazar sifarişləri (baxış)
- **Cədvəl sütunları:** "Sifariş", "Buyer / Store", "Sorğu üçün", "Sətirlər", "Məbləğ", "Verilib", "Status"
- **Axtarış sahəsi:** "Sifariş, mağaza və ya məhsul üzrə axtar"
- **Düymələr:** "Bazar yerini aç", "İxrac"

**Göstəriləcək heç nə olmadıqda**

- No sales yet … No marketplace orders yet: Orders appear here as soon as a buyer places one. … Put products in the basket and place your first order.

### Bazar sifarişi

- **Ünvan:** `/market/orders/{number}`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **İcazə sahəsi:** Bazar sifarişləri (baxış)
- **Cədvəl sütunları:** "Məhsul", "Miqdar", "Vahid qiymət", "Cəmi"
- **Düymələr:** "PDF", "Sifarişi ləğv et", "Open …", "Sifarişi saxla"
- **Səhifədəki bölmələr:** "Mallar", "Mağaza tapşırıqları", "Tarixçə"
- **Sahələr:** "Səbəb"

**Pəncərələr və yan panellər**

- Pəncərə "Bu sifariş ləğv edilsin?" - Açılır: "Sifarişi ləğv et" - Sahələr: "Səbəb" - Düymələr: "Sifarişi saxla", "Sifarişi ləğv et"

**Səhifədəki qeydlər**

- Cancelled on …. …

### Məhsullarım

**Məhsullar (satıcının qiymət siyahısı).** Qiymət siyahınız: qiymətlər, ehtiyat, çatdırılma müddəti və ən kiçik sifariş.

**Burada nə edə bilərsiniz**

- Təklif əlavə edin və ya dəyişin
- Bütün siyahını Excel-dən idxal edin

Qiymət siyahınız: qiymətlər, ehtiyat və ən kiçik sifariş. Excel-dən idxal edin.

- **Ünvan:** `/market/products`
- **Harada yerləşir:** Satıcı: Bazar > Məhsullar
- **İcazə sahəsi:** Bazar sifarişləri (baxış)
- **Cədvəl sütunları:** "Məhsul", "Kateqoriya", "Qiymət", "Ən kiçik sifariş", "Ehtiyat", "Hazır olur", "Status", "Əməliyyatlar"
- **Axtarış sahəsi:** "Məhsul və ya SKU üzrə axtar"
- **Düymələr:** "Qiymət siyahısını idxal et", "Məhsul əlavə et", "Pause / Resume", "Edit …", "Ləğv et", "Yadda saxla", "Şablon", "Bağla", "İdxal"
- **Sahələr:** "SKU", "Ad", "Vahid", "Kateqoriya", "Vahidin qiyməti", "Ehtiyat", "Ən kiçik sifariş", "Hazır olma müddəti, gün"
- **Siyahılarda təklif olunan seçimlər:** "Kateqoriyasız"

**Pəncərələr və yan panellər**

- Pəncərə "Edit product … Add product" - Sahələr: "SKU", "Ad", "Vahid", "Kateqoriya", "Vahidin qiyməti", "Ehtiyat", "Ən kiçik sifariş", "Hazır olma müddəti, gün" - Düymələr: "Ləğv et", "Yadda saxla"
- Pəncərə "Qiymət siyahısını idxal edin" - Açılır: "Qiymət siyahısını idxal et" - Düymələr: "Şablon", "Bağla", "İdxal"

**Göstəriləcək heç nə olmadıqda**

- No products yet: Add your first product, or import your whole price list from Excel.

**Səhifədəki qeydlər**

- … offer(s) saved. ($report['errors']) … row(s) were skipped: ($report['errors'] as $e)…

**Hər sahədə nə olmalıdır**

- `file: required|file|mimes:xlsx,csv,txt|max:2048`

### Tapşırıqlar

Təsdiqlənmiş sifarişlərin mallarını yığın, sonra çatdırın. Tapşırığı bitirmək sifarişi irəli aparır və alıcıya xəbər verir.

**Bu gün / İşçi tapşırıqları.** Yığılmalı və çatdırılmalı olan təsdiqlənmiş sifarişlərin malları.

**Burada nə edə bilərsiniz**

- Hər sifariş üçün nə yığmalı olduğunuza baxın
- Sifarişi "Hazırdır", sonra "Çatdırılıb" kimi qeyd edin

Təsdiqlənmiş sifarişlərin mallarını yığın və çatdırın.

- **Ünvan:** `/market/tasks`
- **Harada yerləşir:** Satıcı: Komanda > İşçi tapşırıqları; Bazar işçisi: İşim > Bu gün
- **İcazə sahəsi:** Bazar sifarişləri (baxış)
- **Tablar:** "Ediləcək", "Hazırdır"
- **Cədvəl sütunları:** "Məhsul", "SKU", "Miqdar"
- **Düymələr:** "Picked / Delivered"

**Göstəriləcək heç nə olmadıqda**

- Nothing to do right now … No finished tasks yet: Tasks appear when the store confirms an order.

### Ehtiyat nəzarəti

Stock of every seller on the marketplace: what is on hand, what is reserved for orders, what moved and why. … What you have on hand in each warehouse, what is reserved for orders and what is free to sell. Every change is a movement with a reason.

**Ehtiyat.** Məhsullarınızın anbar üzrə ehtiyatı, hər hərəkəti ilə.

**Burada nə edə bilərsiniz**

- Qəbul, düzəliş, silinmə və ya köçürmə qeydə alın
- Ən kiçik və ən böyük səviyyəni təyin edin
- Anbarlar əlavə edin
- Ehtiyatı sayın və fərqləri qeydə alın
- Qalıqları və hərəkətləri ixrac edin

**Məsləhət:** Hərəkətlər tabı kimin nəyi və nə üçün dəyişdiyini göstərir.

Hər anbardakı ehtiyat: mövcud, rezerv edilmiş, hərəkətlər, sayımlar və yenidən sifariş ediləcəklər.

- **Ünvan:** `/market/stock`
- **Harada yerləşir:** İnzibatçı: Bazar > Ehtiyat; Satıcı: Bazar > Ehtiyat
- **İcazə sahəsi:** Bazar sifarişləri (baxış)
- **Yuxarıdakı göstəricilər:** "Ehtiyatın dəyəri", "Sifarişlər üçün rezerv edilib", "Az ehtiyat", "Anbarda yoxdur"
- **Cədvəl sütunları:** "Məhsul", "Anbar", "Anbarda", "Rezerv edilib", "Mövcud", "Yenidən sifariş səviyyəsi", "Dəyər", "Status", "Bu səviyyəyə qədər doldur", "Təklif olunan sifariş", "Maya dəyəri", "Tarix", "Növ", "Miqdar", "Sonrakı ehtiyat", "Sənəd", "Qeydə alan", "Sayım", "Başlanıb", "Başlayan", "Sayılıb", "Fərqlər", "Sinif", "Məhsullar", "Sərbəst", "30 gündə satılıb", "Qalan günlər", "Sistemdə", "Fərq"
- **Axtarış sahəsi:** "Məhsul və ya SKU üzrə axtar", "Məhsul, sənəd və ya qeyd axtar", "Sayım və ya anbar axtar"
- **Düymələr:** "Köçürmə", "Düzəliş et", "Ehtiyat sayımı", "Ehtiyat qəbul et", "Qəbul et", "Sayıma başla", "Anbar əlavə et", "Ehtiyatı göstər", "Redaktə et", "Əsas et", "Close / Open again", "Ləğv et", "Receive / Post adjustment / Transfer / Write off", "Yenidən sifariş səviyyələri", "Silinmə", "Yadda saxla", "Sayımı ləğv et", "Sonraya saxla", "Fərqləri qeydə al"
- **Səhifədəki bölmələr:** "Where the value is - ABC classes", "Ən böyük ehtiyat mövqeləri", "Runs out first - Free stock divided by what sold per day in the last 30 days", "Not sold for 90 days - Money that sits on the shelf", "Anbar üzrə dəyər"
- **Sahələr:** "Məhsul", "From warehouse … Warehouse", "Hansı anbara", "Change, + or - … Quantity", "Vahidin maya dəyəri", "Təhvil qaiməsi", "Note … Reason", "Yenidən sifariş səviyyəsi", "Bu səviyyəyə qədər doldur", "Satıcı", "Ad", "Kod", "Ünvan", "Storekeeper"
- **Siyahılarda təklif olunan seçimlər:** "Məhsul seçin", "… (…) ($admin) - …", "Anbar seçin", "… ($admin) - …", "Satıcı seçin"

**Pəncərələr və yan panellər**

- Pəncərə "Yenidən sifariş səviyyələri" - Sahələr: "Yenidən sifariş səviyyəsi", "Bu səviyyəyə qədər doldur" - Düymələr: "Ləğv et", "Yadda saxla"
- Pəncərə "Edit warehouse … Add warehouse" - Sahələr: "Satıcı", "Ad", "Kod", "Ünvan", "Storekeeper" - Düymələr: "Ləğv et", "Yadda saxla"

**Göstəriləcək heç nə olmadıqda**

- Nothing to reorder: Every product with a reorder level is above it. Set reorder levels on the Stock levels tab.
- No stock yet: Stock appears here as soon as a product is on the price list. Receive stock to add to it.
- No movements yet: Every receipt, sale, transfer and correction is listed here with who posted it.
- No stock counts yet: Count a warehouse to compare the shelf with the system. Differences are posted in one step.
- Nothing to analyse yet: The analysis appears when products have stock.
- No sales in the last 30 days: Days of cover appear when marketplace orders are delivered.
- Everything in stock has sold recently: Products with stock and no sale for 90 days are listed here.
- No warehouses yet: A warehouse is any place you keep goods: a store room, the shop floor, a depot.

**Əməliyyatdan əvvəl verilən suallar**

- Bu sayım ləğv edilsin? Heç nə yazılmır və ehtiyat olduğu kimi qalır.

**Səhifədəki qeydlər**

- Products in stock without a cost: …. Their value counts as zero. Record a receipt with a cost to value them. ($canEdit) Receive stock
- Saxlanılmış sayım bəzi məhsullar üzrə sistemdən fərqlənir.

### Kataloq

Şirkətinizin müqavilə ilə aldığı, razılaşdırılmış qiymətlə sifarişə hazır mallar.

**Burada nə edə bilərsiniz**

- Kataloqa açıq bütün müqavilələrin mallarında axtarın
- Miqdarları daxil edin və sifarişi bir addımda verin
- Hər malın altında sifariş üzrə limiti görün

**Məsləhət:** Hansı müqavilələrin burada görünəcəyinə alıcı müqavilə səhifəsində qərar verir.

- **Ünvan:** `/catalogue`
- **Harada yerləşir:** İnzibatçı: Alış > Kataloq; Alıcı: Tədarük > Kataloq
- **İcazə sahəsi:** Daxili tələblər (yaratma)
- **Cədvəl sütunları:** "Mal", "Təchizatçı", "Miqdar", "Vahid qiymət", "Cəmi"
- **Düymələr:** "isEmpty())>Order …", "Geri", "Sifarişi ver"
- **Sahələr:** "Lazım olan tarix", "Təchizatçı üçün qeyd"

**Pəncərələr və yan panellər**

- Pəncərə "Sifarişiniz" - Açılır: "isEmpty())>Order …" - Sahələr: "Lazım olan tarix", "Təchizatçı üçün qeyd" - Düymələr: "Geri", "Sifarişi ver"

**Göstəriləcək heç nə olmadıqda**

- Nothing in the catalogue: A buyer opens a contract to the catalogue on the contract page. Its items then appear here.

## Necə etməli

### Bazarda alış

Gündəlik malları qiymət sorğusu olmadan birbaşa mağazalardan alın.

1. **Alıcı:** "Bazar yeri"ni açın. Axtarın və ya kateqoriya, satıcı, bazar və çatdırılma müddəti üzrə filtrləyin. "Məhsul üzrə" və "Bütün təkliflər" arasında keçin.
2. **Alıcı:** Satıcılarını müqayisə etmək üçün məhsulu açın: qiymət, ehtiyat, çatdırılma müddəti və ən kiçik sifariş. İstədiyiniz təklifi səbətə əlavə edin.
3. **Alıcı:** "Səbət"i açın, miqdarları yoxlayın və sifariş verin. Hər mağaza üçün bir sifariş yaradılır.
4. **Satıcı:** "Sifarişlər"i açın və yeni sifarişi təsdiqləyin.
5. **İşçi:** Sifariş "Bu gün" bölməsində görünür. Malları yığın, sifarişi "Hazırdır", təhvil verdikdən sonra isə "Çatdırılıb" kimi qeyd edin.
6. **Alıcı:** Statusu "Bazar yeri sifarişlərim" bölməsində izləyin: Verilib, Təsdiqlənib, Hazırdır, Çatdırılıb.

**Bilmək faydalıdır**

- "Sorğu üçün təminat" sorğunun mallarını hansı mağazaların və hansı qiymətə satdığını mal-mal göstərir.
- Satıcı qiymət siyahısını "Məhsullar" bölməsində saxlayır və onu Excel-dən idxal edə bilər.

### Bazarda ehtiyat nəzarəti

Ehtiyat anbar üzrə saxlanılır. Hər dəyişiklik səbəbi olan hərəkətdir, ona görə qalığı həmişə izah etmək olar.

1. **Satıcı:** Ehtiyat səhifəsini açın və miqdar və maya dəyəri ilə qəbulu qeydə alın. Məhsulun orta maya dəyəri yenidən hesablanır.
2. **Satıcı:** Məhsulun ən kiçik və ən böyük səviyyəsini təyin edin. Ən kiçik səviyyədən aşağı olan məhsullar "Az" kimi göstərilir.
3. **Alıcı:** Bazar sifarişi ehtiyatı rezerv edir. Çatdırıldıqda ehtiyat silinir.
4. **Satıcı:** Sayıma başlayın, rəfdə olanı daxil edin və qeydə alın. Fərqlər düzəlişə çevrilir.

**Bilmək faydalıdır**

- Silinmə və düzəliş üçün səbəb lazımdır.
- Ehtiyat anbarlar arasında köçürmə ilə hərəkət edir.

### Kataloqdan sifariş

Müqavilə üzrə malları birbaşa kataloqdan sifariş etmək olar. Qiymət və təchizatçı artıq razılaşdırılıb, ona görə yeni sorğu lazım deyil.

1. **Alıcı:** Aktiv müqavilədə "Kataloqa aç" seçin. Bir nəfərin bir dəfəyə sifariş edə biləcəyi ən böyük məbləği təyin edə bilərsiniz.
2. **Alıcı:** "Kataloq"u açın, lazım olan malların yanında miqdarı daxil edin və "Sifariş" seçin. Lazım olan tarixi və təchizatçı üçün qeydi əlavə edin.
3. **Təchizatçı:** Çağırış sifarişini müqavilə səhifəsində qəbul edin. O, satınalma sifarişinə çevrilir.
4. **Alıcı:** Mallar gələndə satınalma sifarişində mal qəbulunu qeyd edin.

**Bilmək faydalıdır**

- Limiti və ya müqavilənin qalığını aşan sifariş səbəbi göstərilməklə rədd edilir.

### Edit category … Add category

1. Kateqoriyalar səhifəsini açın (Mənbə > Kateqoriyalar).
2. Bu sahələri doldurun: Ad, Qrup.
3. Bitirmək üçün "Kateqoriyanı yadda saxla" düyməsini seçin.

### Bu sifariş ləğv edilsin?

1. Bazar sifarişi səhifəsini açın.
2. "Sifarişi ləğv et" düyməsini seçin.
3. Bu sahələri doldurun: Səbəb.
4. Bitirmək üçün "Sifarişi ləğv et" düyməsini seçin.

### Edit product … Add product

1. Məhsullarım səhifəsini açın (Bazar > Məhsullar).
2. Bu sahələri doldurun: SKU, Ad, Vahid, Kateqoriya, Vahidin qiyməti, Ehtiyat, Ən kiçik sifariş, Hazır olma müddəti, gün.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

### Yenidən sifariş səviyyələri

1. Ehtiyat nəzarəti səhifəsini açın (Bazar > Ehtiyat).
2. Bu sahələri doldurun: Yenidən sifariş səviyyəsi, Bu səviyyəyə qədər doldur.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

### Edit warehouse … Add warehouse

1. Ehtiyat nəzarəti səhifəsini açın (Bazar > Ehtiyat).
2. Bu sahələri doldurun: Satıcı, Ad, Kod, Ünvan, Storekeeper.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

### Sifarişiniz

1. Kataloq səhifəsini açın (Alış > Kataloq).
2. "isEmpty())>Order …" düyməsini seçin.
3. Bu sahələri doldurun: Lazım olan tarix, Təchizatçı üçün qeyd.
4. Bitirmək üçün "Sifarişi ver" düyməsini seçin.

## Statuslar

**Bazar sifarişi**

- **Verilib**: Mağazaya göndərilib.
- **Təsdiqlənib**: Satıcı tərəfindən qəbul edilib.
- **Hazırdır**: Yığılıb və təhvil verilməyə hazırdır.
- **Çatdırılıb**: Təhvil verilib.
- **Ləğv edilib**: Dayandırılıb.

Sistemdəki kod: `active`, `cancelled`, `confirmed`, `counting`, `delivered`, `placed`, `ready`

## Sistemin tətbiq etdiyi qaydalar

- The quantity for … is not a number.
- Enter a quantity above zero for ….
- "…" from … is no longer on sale.
- "…" from …: the smallest order is
- "…" from …: only
- Rolunuz bazarda alış edə bilməz.
- Təchizatçı hesabınız aktiv deyil.
- Səbətiniz boşdur.
- Malların hara çatdırılacağını yazın.
- {…[
- Bu sifarişi növbəti addıma keçirə bilməzsiniz.
- Bu sifarişi artıq ləğv edə bilməzsiniz.
- Ləğv etmək üçün qısa səbəb yazın.
- No store has a matching product in stock for any item of this request.
- Bu müqaviləni dəyişə bilməzsiniz.
- Yalnız aktiv müqavilə kataloqa açıla bilər.
- Sifariş üzrə limit sıfırdan böyükdür, limitsiz üçün isə boşdur.
- Kataloqdan sifariş verə bilməzsiniz.
- Ən azı bir mal üçün miqdar daxil edin.
- The quantity for "…" is not a number.
- Your order on … is
- SKU 2-dən 40-a qədər hərf, rəqəm, nöqtə və ya tiredən ibarət olmalıdır.
- …: price, smallest order or stock is not a number.
- …: the price must be above zero.
- …: the smallest order must be above zero and stock cannot be negative.
- …: lead time is between 0 and 365 days.
- Bu təklif başqa mağazaya aiddir.
- … is a new product: it needs a name and a unit.
- The file needs at least the columns
- You cannot change the stock of this store.
- … is not a number.
- … must be above zero.
- This warehouse belongs to another store.
- Give the warehouse a name of 2 to 120 characters.
- Kod 2-dən 20-yə qədər hərf, rəqəm, nöqtə və ya defisdən ibarət olmalıdır.
- Code … is already used by another warehouse.
- A closed warehouse cannot be the main one.
- Choose another main warehouse first.
- Move or write off the stock of this warehouse first.
- Finish the stock count of this warehouse first.
- … is closed.
- There is not that much on hand.
- There is not that much reserved.
- Only … are free. The rest is reserved for orders.
- Maya dəyəri rəqəm deyil.
- Maya dəyəri sıfırdan aşağı ola bilməz.
- Səbəbi yazın. O, hərəkət tarixçəsində qalır.
- Ehtiyatı köçürmək üçün başqa anbar seçin.
- Doldurma səviyyəsi yenidən sifariş səviyyəsindən aşağı ola bilməz.
- "…": only
- A count of … is already open. Finish or cancel it first.
- … holds no products to count.
- Bu sayım artıq bağlanıb.
- Sayılmış miqdar rəqəm deyil və ya sıfırdan azdır.
- Əvvəlcə hər məhsulu sayın. Olmayan məhsul üçün 0 yazın.
- "…": the counted quantity is below what is reserved for orders. Cancel or deliver those orders first.

## Görə biləcəyiniz mesajlar

- … saved.
- Səbətdən çıxarıldı.
- Cheapest offer added for … of … items. Check the basket before ordering.
- {…[
- Məhsulu və anbarı seçin.
- Anbarın aid olduğu satıcını seçin.
- Choose the warehouse to count and press
- Sifariş edilib:

## Tez-tez verilən suallar

Q: Bazar və kataloq harada yerləşir?
A: İnzibatçı: menyu Mənbə > Kateqoriyalar. Alıcı: menyu Bazar > Bazar. Təchizatçı: menyu Bazar > Məhsul al. İnzibatçı: menyu Bazar > Məhsullar. Alıcı: menyu Şəbəkə > Məhsullar. Təchizatçı: menyu Bazar > Məhsullar. İnzibatçı: menyu Bazar > Bazarlar və mağazalar. Alıcı: menyu Şəbəkə > Bazarlar. Təchizatçı: menyu Bazar > Bazarlar. Satıcı: menyu Bazar > Bazarlar. Alıcı: menyu Bazar > Səbət. Təchizatçı: menyu Bazar > Səbət. İnzibatçı: menyu Bazar > Bazar sifarişləri. Alıcı: menyu Bazar > Bazar yeri sifarişlərim. Təchizatçı: menyu Bazar > Bazar sifarişləri. Satıcı: menyu Bazar > Sifarişlər. Bazar işçisi: menyu İşim > Sifarişlər. Satıcı: menyu Bazar > Məhsullar. Satıcı: menyu Komanda > İşçi tapşırıqları. Bazar işçisi: menyu İşim > Bu gün. İnzibatçı: menyu Bazar > Ehtiyat. Satıcı: menyu Bazar > Ehtiyat. İnzibatçı: menyu Alış > Kataloq. Alıcı: menyu Tədarük > Kataloq.

Q: Bazar və kataloq bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı, Alıcı, Təchizatçı, Satıcı, Bazar işçisi.

Q: Bazar və kataloq bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı, Alıcı, Təchizatçı, Satıcı.

Q: Bazar və kataloq bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı, Alıcı, Təchizatçı, Satıcı, Bazar işçisi.

Q: Bazar və kataloq bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı, Təchizatçı, Satıcı.

Q: Kateqoriyalar səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Kateqoriya əlavə et", "Edit …", "Ləğv et", "Kateqoriyanı yadda saxla".

Q: Kateqoriyalar siyahısı nəyi göstərir?
A: Sütunları: "Kateqoriya", "Təchizatçılar", "Sorğular".

Q: "Edit category … Add category" pəncərəsindən necə istifadə edim?
A: 1) Kateqoriyalar səhifəsini açın (Mənbə > Kateqoriyalar). 2) Bu sahələri doldurun: Ad, Qrup. 3) Bitirmək üçün "Kateqoriyanı yadda saxla" düyməsini seçin.

Q: Products … Marketplace səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Sorğu üçün təminat", "Basket ($basket)…", "Vitrin", "Cədvəl", "All …", "All categories…", "Hamısını təmizlə", "Məhsul üzrə", "Bütün təkliflər", "Remove filter …", "Süzgəcləri təmizlə", "Müqayisə", "Added / Add", "Compare … offer…", "Update / Add", "Səbəti aç".

Q: Products … Marketplace siyahısı nəyi göstərir?
A: Sütunları: "Məhsul", "Satıcı", "Bazar", "Qiymət", "Anbarda var", "Çatdırılma", "Min. sifariş", "SKU", "Kateqoriya", "Satıcılar", "Başlanğıc", "Mövcudluq", "Ən sürətli".

Q: Products … Marketplace səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Sorğu üçün təminat", "Basket ($basket)…", "Vitrin", "Cədvəl", "All …", "All categories…", "Hamısını təmizlə", "Məhsul üzrə", "Bütün təkliflər", "Remove filter …", "Süzgəcləri təmizlə", "Müqayisə", "Added / Add", "Compare … offer…", "Update / Add", "Səbəti aç".

Q: Products … Marketplace siyahısı nəyi göstərir?
A: Sütunları: "Məhsul", "Satıcı", "Bazar", "Qiymət", "Anbarda var", "Çatdırılma", "Min. sifariş", "SKU", "Kateqoriya", "Satıcılar", "Başlanğıc", "Mövcudluq", "Ən sürətli".

Q: Bazarlar səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Bazar və mağazaları idarə et", "……No city", "Bazarı aç", "Browse all products in this market", "Back to …", "Browse this store in the marketplace".

Q: Bazarlar siyahısı nəyi göstərir?
A: Sütunları: "Məhsul", "Kateqoriya", "Qiymət", "Lead", "Ehtiyat".

Q: Səbət səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Daha çox məhsul əlavə et", "Bazar yerini aç", "Sorğu üçün təminat", "Remove …", "Place …".

Q: Səbət siyahısı nəyi göstərir?
A: Sütunları: "Məhsul", "Vahid qiymət", "Miqdar", "Cəmi".

Q: Sorğu üçün təminat səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Basket ($basket)…", "Ən ucuz dəsti əlavə et", "Əlavə et".

Q: Sorğu üçün təminat siyahısı nəyi göstərir?
A: Sütunları: "Məhsul və mağaza", "Vahid qiymət", "Ən kiçik sifariş", "Anbarda var", "Hazır olur", "For …".

Q: Sales … Marketplace orders səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Bazar yerini aç", "İxrac".

Q: Sales … Marketplace orders siyahısı nəyi göstərir?
A: Sütunları: "Sifariş", "Buyer / Store", "Sorğu üçün", "Sətirlər", "Məbləğ", "Verilib", "Status".

Q: Bazar sifarişi səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "PDF", "Sifarişi ləğv et", "Open …", "Sifarişi saxla".

Q: Bazar sifarişi siyahısı nəyi göstərir?
A: Sütunları: "Məhsul", "Miqdar", "Vahid qiymət", "Cəmi".

Q: "Bu sifariş ləğv edilsin?" pəncərəsindən necə istifadə edim?
A: 1) Bazar sifarişi səhifəsini açın. 2) "Sifarişi ləğv et" düyməsini seçin. 3) Bu sahələri doldurun: Səbəb. 4) Bitirmək üçün "Sifarişi ləğv et" düyməsini seçin.

Q: Məhsullarım səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Qiymət siyahısını idxal et", "Məhsul əlavə et", "Pause / Resume", "Edit …", "Ləğv et", "Yadda saxla", "Şablon", "Bağla", "İdxal".

Q: Məhsullarım siyahısı nəyi göstərir?
A: Sütunları: "Məhsul", "Kateqoriya", "Qiymət", "Ən kiçik sifariş", "Ehtiyat", "Hazır olur", "Status", "Əməliyyatlar".

Q: "Edit product … Add product" pəncərəsindən necə istifadə edim?
A: 1) Məhsullarım səhifəsini açın (Bazar > Məhsullar). 2) Bu sahələri doldurun: SKU, Ad, Vahid, Kateqoriya, Vahidin qiyməti, Ehtiyat, Ən kiçik sifariş, Hazır olma müddəti, gün. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: Tapşırıqlar səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Picked / Delivered".

Q: Tapşırıqlar siyahısı nəyi göstərir?
A: Sütunları: "Məhsul", "SKU", "Miqdar".

Q: Ehtiyat nəzarəti səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Köçürmə", "Düzəliş et", "Ehtiyat sayımı", "Ehtiyat qəbul et", "Qəbul et", "Sayıma başla", "Anbar əlavə et", "Ehtiyatı göstər", "Redaktə et", "Əsas et", "Close / Open again", "Ləğv et", "Receive / Post adjustment / Transfer / Write off", "Yenidən sifariş səviyyələri", "Silinmə", "Yadda saxla", "Sayımı ləğv et", "Sonraya saxla", "Fərqləri qeydə al".

Q: Ehtiyat nəzarəti siyahısı nəyi göstərir?
A: Sütunları: "Məhsul", "Anbar", "Anbarda", "Rezerv edilib", "Mövcud", "Yenidən sifariş səviyyəsi", "Dəyər", "Status", "Bu səviyyəyə qədər doldur", "Təklif olunan sifariş", "Maya dəyəri", "Tarix", "Növ", "Miqdar", "Sonrakı ehtiyat", "Sənəd", "Qeydə alan", "Sayım", "Başlanıb", "Başlayan", "Sayılıb", "Fərqlər", "Sinif", "Məhsullar", "Sərbəst", "30 gündə satılıb", "Qalan günlər", "Sistemdə", "Fərq".

Q: "Yenidən sifariş səviyyələri" pəncərəsindən necə istifadə edim?
A: 1) Ehtiyat nəzarəti səhifəsini açın (Bazar > Ehtiyat). 2) Bu sahələri doldurun: Yenidən sifariş səviyyəsi, Bu səviyyəyə qədər doldur. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: "Edit warehouse … Add warehouse" pəncərəsindən necə istifadə edim?
A: 1) Ehtiyat nəzarəti səhifəsini açın (Bazar > Ehtiyat). 2) Bu sahələri doldurun: Satıcı, Ad, Kod, Ünvan, Storekeeper. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: Kataloq səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "isEmpty())>Order …", "Geri", "Sifarişi ver".

Q: Kataloq siyahısı nəyi göstərir?
A: Sütunları: "Mal", "Təchizatçı", "Miqdar", "Vahid qiymət", "Cəmi".

Q: "Sifarişiniz" pəncərəsindən necə istifadə edim?
A: 1) Kataloq səhifəsini açın (Alış > Kataloq). 2) "isEmpty())>Order …" düyməsini seçin. 3) Bu sahələri doldurun: Lazım olan tarix, Təchizatçı üçün qeyd. 4) Bitirmək üçün "Sifarişi ver" düyməsini seçin.

Q: bazar sifarişi üçün "Verilib" statusu nə deməkdir?
A: Mağazaya göndərilib.

Q: bazar sifarişi üçün "Təsdiqlənib" statusu nə deməkdir?
A: Satıcı tərəfindən qəbul edilib.

Q: bazar sifarişi üçün "Hazırdır" statusu nə deməkdir?
A: Yığılıb və təhvil verilməyə hazırdır.

Q: bazar sifarişi üçün "Çatdırılıb" statusu nə deməkdir?
A: Təhvil verilib.

Q: bazar sifarişi üçün "Ləğv edilib" statusu nə deməkdir?
A: Dayandırılıb.

Q: Anbardakı ehtiyatı necə sayım?
A: Ehtiyat nəzarəti səhifəsində Ehtiyat sayımları tabını açın, anbarı seçin və sayıma başlayın. Rəfdə olanı yazın və qeydə alın. Hər fərq tarixçədə hərəkətə çevrilir.

Q: Təklif sorğusu olmadan sifariş verə bilərəm?
A: Bəli, mal kataloqa açıq müqavilə üzrədirsə. "Kataloq"u açın, miqdarı daxil edin və "Sifariş" seçin. Təchizatçı onu qəbul edir və o, satınalma sifarişinə çevrilir.

Q: Bazar və kataloq bölməsində sistem əməliyyatı niyə rədd edir?
A: Qayda pozulduqda rədd edir. Mesajlar: The quantity for … is not a number. | Enter a quantity above zero for …. | "…" from … is no longer on sale. | "…" from …: the smallest order is | "…" from …: only | Rolunuz bazarda alış edə bilməz. | Təchizatçı hesabınız aktiv deyil. | Səbətiniz boşdur. | Malların hara çatdırılacağını yazın. | {…[ | Bu sifarişi növbəti addıma keçirə bilməzsiniz. | Bu sifarişi artıq ləğv edə bilməzsiniz.

Q: Təchizatçının istifadəçisini, satıcını və ya mağaza işçisini harada əlavə edim?
A: Təchizatçının istifadəçisi Təchizatçılar, Təchizatçı istifadəçiləri bölməsində əlavə olunur. Satıcı və ya mağaza işçisi Bazarlar və mağazalar, Satıcılar və mağaza işçiləri bölməsində əlavə olunur. Hər ikisində əvvəl istifadəçi hesabı, sonra təchizatçı və ya mağaza, sonra rol gəlir.

Q: Ehtiyat nəzarəti, İnventar və Anbar idarəetməsi haradadır?
A: İndi onlar bir səhifədir: menyunun "Bazar" qrupundakı "Ehtiyat". Onun tablar sırasında ehtiyat səviyyələri, hərəkətlər, yenidən sifariş siyahısı, saymalar və anbarlar, sonra "Dəyər və ABC" (əvvəlki İnventar) və "Yerlər və tapşırıqlar" (əvvəlki Anbar idarəetməsi) var. "Bazarlar" indi "Bazarlar və mağazalar"ın içindədir, "Kateqoriyalar" isə "Mənbə" qrupuna keçib. Köhnə keçidlər yenə açılır.
