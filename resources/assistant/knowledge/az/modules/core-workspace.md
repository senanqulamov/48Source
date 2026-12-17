# Dashboard, search, notifications and messages

Başlanğıc səhifəniz. O, ilk növbədə diqqətinizi tələb edənləri göstərir: görüləcək işlər, son tarixlər, son fəaliyyət və rolunuz üçün əsas göstəricilər.

- **Modul:** Core

## Kim istifadə edə bilər

| Rol | Baxış | Yaratma | Redaktə | Təsdiq |
|---|---|---|---|---|
| İnzibatçı | bəli | xeyr | xeyr | xeyr |
| Alıcı | bəli | xeyr | xeyr | xeyr |
| Təchizatçı | bəli | xeyr | xeyr | xeyr |
| Satıcı | bəli | xeyr | xeyr | xeyr |
| Bazar işçisi | xeyr | xeyr | xeyr | xeyr |
| Təchizatçının sahə işçisi | bəli | xeyr | xeyr | xeyr |

## Səhifələr

### Good morning … Good afternoon … Good evening

You have 

**İdarə paneli.** Başlanğıc səhifəniz. O, ilk növbədə diqqətinizi tələb edənləri göstərir: görüləcək işlər, son tarixlər, son fəaliyyət və rolunuz üçün əsas göstəricilər.

**Burada nə edə bilərsiniz**

- Birbaşa qeydə keçmək üçün istənilən bəndi açın
- Açıq sorğuların, sifarişlərin və hesab-fakturaların sayına baxın

Başlanğıc səhifəniz: bu gün sizdən nə tələb olunur, sorğu və sifarişlərinizin qrafikləri.

- **Ünvan:** `/dashboard`
- **Harada yerləşir:** İnzibatçı: İcmal > İdarə paneli; Alıcı: İş sahəsi > Mənim panelim; Təchizatçı: İş sahəsi > İdarə paneli; Satıcı: İş sahəsi > İdarə paneli; Təchizatçının sahə işçisi: İşim > İdarə paneli
- **Yuxarıdakı göstəricilər:** "Açıq sorğular", "Ready to compare (closed, with quotations)", "Orders to issue (draft purchase orders)", "Çatdırılma gözlənilir", "Requests to answer (open and not yet quoted)", "Quotations under review (submitted, no decision yet)", "Tədbir tələb edən sifarişlər", "Requests won (all time)", "New orders (waiting to be confirmed)", "Open tasks (pick or deliver)", "Products on sale (with stock)", "Sales this month (not counting cancelled orders)"
- **Cədvəl sütunları:** "Sorğu", "Status", "Son tarix", "Təkliflər"
- **Düymələr:** "RFQ yarat", "Bütün sorğular", "Yeni RFQ", "Bildirişləri aç", "Bütün satışlar"
- **Səhifədəki bölmələr:** "Requires attention - Most urgent first", "Son sorğular", "Recent activity - Everyone … Your actions", "Requests to answer - Soonest deadline first", "Son sifarişlər", "Tədbir tələb edən sifarişlər", "Low stock - Under the smallest order", "Sahə qiymətləndirmələriniz"

**Göstəriləcək heç nə olmadıqda**

- Nothing needs you right now: Deadlines, comparisons and orders to issue will appear here.
- No requests yet: Create your first request for quotation to ask suppliers for prices.
- Nothing waiting for you: New invitations appear here as soon as a buyer publishes a request.
- No orders yet: When you win a request, the purchase order appears here.
- Your account is not linked to a store yet: Ask an administrator to add you to your store under Markets & stores. Notifications and settings already work.
- Nothing waiting: New orders and open tasks appear here.
- No field assessments yet: When a buyer asks for a site check, it appears here.

**Səhifədəki qeydlər**

- … supplier… waiting for approval. Review now
- ($supplier->status === 'pending')Your account is waiting for approval. An administrator reviews new suppliers before they can receive invitations or send quotations. Your supplier account is …. You cannot respond to requests. …

### Axtar

Type a request number, title, order number or supplier name. … Results for “

Yuxarı paneldəki axtarış xanası sorğuları, sifarişləri, təchizatçıları, hesab-fakturaları və digərlərini nömrə və ya ada görə tapır.

**Burada nə edə bilərsiniz**

- İstənilən yerdən ona keçmək üçün Ctrl və K düymələrini birlikdə basın
- Nəticələr yazdıqca görünür; tam siyahı üçün Enter basın

**Məsləhət:** Yalnız baxmağa icazəniz olan qeydləri görürsünüz.

- **Ünvan:** `/search`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **Səhifədəki bölmələr:** "Sorğular", "Satınalma sifarişləri", "Təchizatçılar"

**Göstəriləcək heç nə olmadıqda**

- Start typing: At least two characters.
- Nothing found: Check the spelling or try fewer words.

### Bildirişlər

Diqqətinizi tələb edən hər şey, əvvəlcə ən yenilər. Birbaşa qeydə keçmək üçün klikləyin.

Sistemin sizə bildirdiyi hər şey: dəvətlər, gözləyən təsdiqlər, status dəyişiklikləri, xatırlatmalar.

**Burada nə edə bilərsiniz**

- Ən sonuncular üçün yuxarı paneldəki zəngi açın
- Oxunmuş kimi qeyd edin və ya bildirişin aid olduğu qeydi açın

Sistemin sizə bildirdiyi hər şey.

- **Ünvan:** `/notifications`
- **Harada yerləşir:** İnzibatçı: Sistem > Bildirişlər
- **Düymələr:** "Hamısını oxunmuş kimi qeyd et", "! $n->read_at])>…General …"

**Göstəriləcək heç nə olmadıqda**

- No unread notifications … No notifications yet: You are told here when a request, quotation or order needs you.

### Mesajlar

Conversations with suppliers. Everything said here stays on record. … Conversations with the buyer.

Alıcı ilə təchizatçı arasındakı yazışmalar; e-poçt əvəzinə bir yerdə saxlanılır.

**Burada nə edə bilərsiniz**

- Təchizatçı və ya alıcı ilə yazışma başladın
- Cavab yazın və menyuda oxunmamışların sayını görün

Alıcı ilə təchizatçı arasında yazışmalar.

- **Ünvan:** `/messages`
- **Harada yerləşir:** İnzibatçı: İnsanlar > Mesajlar; Alıcı: Şəbəkə > Mesajlar; Təchizatçı: Komanda > Mesajlar
- **Düymələr:** "Yeni mesaj", "Göndər", "Ləğv et"
- **Səhifədəki bölmələr:** "- With the buyer"
- **Sahələr:** "Təchizatçı", "Mövzu", "Mesaj"
- **Siyahılarda təklif olunan seçimlər:** "Təchizatçı seçin"

**Pəncərələr və yan panellər**

- Pəncərə "Yeni mesaj" - Açılır: "Yeni mesaj" - Sahələr: "Təchizatçı", "Mövzu", "Mesaj" - Düymələr: "Ləğv et", "Göndər"

**Göstəriləcək heç nə olmadıqda**

- No conversations: Start one with the button above.
- Choose a conversation: Pick one on the left to read it and reply.

### Bələdçi

Rolunuz üçün izah edilmiş hər proses, hər səhifə və hər status. Axtarın və ya mövzu seçin.

- **Ünvan:** `/handbook`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **Cədvəl sütunları:** "Rol", "Kimdir", "Kimlə işləyir", "Addım", "Təxmini cəm bundan başlayaraq:", "Səhifə", "Nə üçündür", "Request 4", "Son tarix", "Təkliflər", "Status", "Mənası", "Xatırlatma", "Kimə bildirilir", "Vaxt", "Gün"
- **Düymələr:** "Çap et", "Axtarışı təmizlə", "Mənə göstər", "Göstər", "Açıq", "Bütün proseslər", "Bağla", "Bu səhifəni aç"
- **Səhifədəki bölmələr:** "İlk gününüz", "Ekran", "Help inside the application - The round i button in the top bar", "Sistemə giriş", "Roles - What you see depends on your role and on what the administrator allows", "Addımlar", "Approval steps - Set by your company", "Bilmək faydalıdır", "Burada tez-tez verilən suallar", "What each part does - The numbers match the example", "Bütün xatırlatmalar", "Vergi sənədə necə düşür", "Xərc haraya aiddir"

**Göstəriləcək heç nə olmadıqda**

- Nothing found: Try a shorter word.

**Səhifədəki qeydlər**

- Bələdçini başqa rolun gördüyü kimi oxuyursunuz. Səhifələrə keçidlər burada söndürülüb.
- Qeydi açmaq üçün onun sətrinin istənilən yerini seçin. Klaviatura ilə Tab düyməsi ilə sətrə keçin və Enter basın.
- Rənglər hər yerdə eyni məna daşıyır: mavi - icradadır, kəhrəba - gözləyir və ya diqqət tələb edir, yaşıl - tamamlanıb, qırmızı - dayandırılıb və ya rədd edilib.
- Dəyişdirilə bilən rəqəmləri inzibatçı "SLA izləyicisi" səhifəsində dəyişir.
- Xatırlatmalar gəlmirsə, inzibatçı "SLA izləyicisi" səhifəsini açır. Saatlıq yoxlama heç vaxt işləməyibsə, həmin səhifə serverə nə lazım olduğunu göstərir.

## Necə etməli

### Yeni mesaj

1. Mesajlar səhifəsini açın (İnsanlar > Mesajlar).
2. "Yeni mesaj" düyməsini seçin.
3. Bu sahələri doldurun: Təchizatçı, Mövzu, Mesaj.
4. Bitirmək üçün "Göndər" düyməsini seçin.

## Sistemin tətbiq etdiyi qaydalar

- Yalnız öz şirkətiniz adından yaza bilərsiniz.
- Rolunuz mesaj göndərə bilməz.
- Mesaja mövzu və mətn lazımdır.
- Siz bu söhbətin iştirakçısı deyilsiniz.
- Əvvəlcə mesaj yazın.

## Görə biləcəyiniz mesajlar

- Bütün bildirişlər oxunmuş kimi qeyd edildi.

## Tez-tez verilən suallar

Q: Dashboard, search, notifications and messages harada yerləşir?
A: İnzibatçı: menyu İcmal > İdarə paneli. Alıcı: menyu İş sahəsi > Mənim panelim. Təchizatçı: menyu İş sahəsi > İdarə paneli. Satıcı: menyu İş sahəsi > İdarə paneli. Təchizatçının sahə işçisi: menyu İşim > İdarə paneli. İnzibatçı: menyu Sistem > Bildirişlər. İnzibatçı: menyu İnsanlar > Mesajlar. Alıcı: menyu Şəbəkə > Mesajlar. Təchizatçı: menyu Komanda > Mesajlar.

Q: Dashboard, search, notifications and messages bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı, Alıcı, Təchizatçı, Satıcı, Təchizatçının sahə işçisi.

Q: Good morning … Good afternoon … Good evening səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "RFQ yarat", "Bütün sorğular", "Yeni RFQ", "Bildirişləri aç", "Bütün satışlar".

Q: Good morning … Good afternoon … Good evening siyahısı nəyi göstərir?
A: Sütunları: "Sorğu", "Status", "Son tarix", "Təkliflər".

Q: Bildirişlər səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Hamısını oxunmuş kimi qeyd et", "! $n->read_at])>…General …".

Q: Mesajlar səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Yeni mesaj", "Göndər", "Ləğv et".

Q: "Yeni mesaj" pəncərəsindən necə istifadə edim?
A: 1) Mesajlar səhifəsini açın (İnsanlar > Mesajlar). 2) "Yeni mesaj" düyməsini seçin. 3) Bu sahələri doldurun: Təchizatçı, Mövzu, Mesaj. 4) Bitirmək üçün "Göndər" düyməsini seçin.

Q: Bələdçi səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Çap et", "Axtarışı təmizlə", "Mənə göstər", "Göstər", "Açıq", "Bütün proseslər", "Bağla", "Bu səhifəni aç".

Q: Bələdçi siyahısı nəyi göstərir?
A: Sütunları: "Rol", "Kimdir", "Kimlə işləyir", "Addım", "Təxmini cəm bundan başlayaraq:", "Səhifə", "Nə üçündür", "Request 4", "Son tarix", "Təkliflər", "Status", "Mənası", "Xatırlatma", "Kimə bildirilir", "Vaxt", "Gün".

Q: Dashboard, search, notifications and messages bölməsində sistem əməliyyatı niyə rədd edir?
A: Qayda pozulduqda rədd edir. Mesajlar: Yalnız öz şirkətiniz adından yaza bilərsiniz. | Rolunuz mesaj göndərə bilməz. | Mesaja mövzu və mətn lazımdır. | Siz bu söhbətin iştirakçısı deyilsiniz. | Əvvəlcə mesaj yazın.
