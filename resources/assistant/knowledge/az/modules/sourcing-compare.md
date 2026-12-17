# Təkliflərin müqayisəsi

Bir sorğunun təklifləri yan-yana, mal-mal.

- **Modul:** Tədarük
- **İcazə sahəsi:** Təkliflər

## Kim istifadə edə bilər

| Rol | Baxış | Yaratma | Redaktə | Təsdiq |
|---|---|---|---|---|
| İnzibatçı | bəli | bəli | bəli | bəli |
| Alıcı | bəli | xeyr | xeyr | bəli |
| Təchizatçı | xeyr | xeyr | xeyr | xeyr |
| Satıcı | xeyr | xeyr | xeyr | xeyr |
| Bazar işçisi | xeyr | xeyr | xeyr | xeyr |
| Təchizatçının sahə işçisi | xeyr | xeyr | xeyr | xeyr |

## Səhifələr

### Təkliflərin müqayisəsi

Təklifləri yan-yana müqayisə etmək üçün sorğu seçin. Bağlanmış sorğular qalib seçimi üçün hazırdır.

**Təklifləri müqayisə et.** Bir sorğunun təklifləri yan-yana, mal-mal.

**Burada nə edə bilərsiniz**

- Hər mal üzrə ən aşağı qiymətə və hər təchizatçı üzrə çəkili bala baxın
- Qalib ssenarilərini açın: tək təchizatçı və ya ən ucuz bölgü
- Ən yaxşı və son təklif mərhələsi və ya əks hərrac başladın
- Bir təchizatçıya verin və ya mallar üzrə bölün

**Məsləhət:** Qalibi seçmək təklif qəbulu bağlandıqdan sonra mümkündür.

Təklifləri olan bağlanmış sorğular. Yan-yana müqayisə edin, son təklif raundu və ya hərrac keçirin, sonra qalibi seçin.

- **Ünvan:** `/compare`
- **Harada yerləşir:** İnzibatçı: Mənbə > Təklifləri müqayisə et; Alıcı: Tədarük > Təklifləri müqayisə et
- **İcazə sahəsi:** Təkliflər (baxış)
- **Cədvəl sütunları:** "RFQ", "Status", "Təkliflər", "Ən aşağı cəm", "Qiymət fərqi", "Qalib seçimi son tarixi"
- **Axtarış sahəsi:** "Sorğu və ya RFQ nömrəsini axtarın"
- **Düymələr:** "Müqayisə"

**Göstəriləcək heç nə olmadıqda**

- Nothing to compare yet: Closed requests with quotations will appear here. They can then be compared side by side.

## Statuslar

**Təklif**

- **Qaralama**: Təchizatçı başlayıb, hələ göndərilməyib.
- **Göndərilib**: Alıcıya göndərilib.
- **Geri götürülüb**: Təchizatçı tərəfindən geri götürülüb.
- **Qazanılıb**: Qalib seçilərkən seçilib.
- **Seçilməyib**: Başqa təklif seçilib.

Sistemdəki kod: `closed`, `ended`, `lost`, `submitted`, `won`

## Sistemin tətbiq etdiyi qaydalar

- Bu təklifi qalib seçmək olmaz.
- Bu təklif hər malı qiymətləndirmir, ona görə bütün sorğu üzrə qalib seçilə bilməz.
- This quotation expired on
- Təchizatçı aktiv deyil və qalib seçilə bilməz.
- This is not the lowest complete quotation. Explain the choice in at least
- No valid quotation prices "…". The request cannot be split.
- Bölünmüş qalib seçimi söndürülüb.
- Şirkətiniz bu sorğuya dəvət olunmayıb.
- Withdraw your quotation before declining the invitation.
- Bu dəvətdən imtina etmisiniz. Təklif verməzdən əvvəl ona yenidən qoşulun.
- Valyuta seçin.
- Çatdırılma müddətini günlə, 1-dən 365-ə qədər daxil edin.
- Təklif bu günə və ya daha sonraya qədər etibarlı olmalıdır.
- The price for "…" is not a valid amount.
- The price for "…" must be above zero.
- Ən azı bir mal üçün qiymət daxil edin.
- Yalnız göndərilmiş təklif geri götürülə bilər.
- Sorğu bağlanıb. Təklif artıq geri götürülə bilməz.
- Your supplier account is
- Bu sorğu təkliflər üçün açıq deyil.
- Təklif üçün son tarix keçib.
- Hərrac yalnız bağlanmış və hələ qalibi seçilməmiş sorğuda keçirilə bilər.
- Bu sorğuda artıq hərrac olub.
- Bu sorğuda yekun təklif raundu hələ açıqdır.
- Hərrac 5 dəqiqədən 240 dəqiqəyə qədər davam edir.
- Ən kiçik addım 0,01% ilə 10% arasındadır.
- Hərrac üçün ən azı iki tam və etibarlı təklif lazımdır.
- Təkliflər müxtəlif valyutalardadır və bir-birinə qarşı hərraca çıxarıla bilməz.
- Yalnız təchizatçılar təklif verə bilər.
- Təklif düzgün məbləğ deyil.
- Yeni cəminizi daxil edin.
- Hərrac bitib.
- Şirkətiniz bu hərracda iştirak etmir.
- Your new total must be
- This auction has already ended.
- Yekun təklif raundu yalnız bağlanmış və hələ qalibi seçilməmiş sorğuda açıla bilər.
- Raund artıq açıqdır.
- Bu sorğuda hərrac gedir.
- Son tarix gələcəkdə olmalıdır.
- Heç bir təchizatçının yaxşılaşdırılacaq təklifi yoxdur.
- Bu raund artıq bağlanıb.

## Tez-tez verilən suallar

Q: Təkliflərin müqayisəsi harada yerləşir?
A: İnzibatçı: menyu Mənbə > Təklifləri müqayisə et. Alıcı: menyu Tədarük > Təklifləri müqayisə et.

Q: Təkliflərin müqayisəsi bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Təkliflərin müqayisəsi bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı.

Q: Təkliflərin müqayisəsi bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı.

Q: Təkliflərin müqayisəsi bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Təkliflərin müqayisəsi səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Müqayisə".

Q: Təkliflərin müqayisəsi siyahısı nəyi göstərir?
A: Sütunları: "RFQ", "Status", "Təkliflər", "Ən aşağı cəm", "Qiymət fərqi", "Qalib seçimi son tarixi".

Q: təklif üçün "Qaralama" statusu nə deməkdir?
A: Təchizatçı başlayıb, hələ göndərilməyib.

Q: təklif üçün "Göndərilib" statusu nə deməkdir?
A: Alıcıya göndərilib.

Q: təklif üçün "Geri götürülüb" statusu nə deməkdir?
A: Təchizatçı tərəfindən geri götürülüb.

Q: təklif üçün "Qazanılıb" statusu nə deməkdir?
A: Qalib seçilərkən seçilib.

Q: təklif üçün "Seçilməyib" statusu nə deməkdir?
A: Başqa təklif seçilib.

Q: Təkliflərin müqayisəsi bölməsində sistem əməliyyatı niyə rədd edir?
A: Qayda pozulduqda rədd edir. Mesajlar: Bu təklifi qalib seçmək olmaz. | Bu təklif hər malı qiymətləndirmir, ona görə bütün sorğu üzrə qalib seçilə bilməz. | This quotation expired on | Təchizatçı aktiv deyil və qalib seçilə bilməz. | This is not the lowest complete quotation. Explain the choice in at least | No valid quotation prices "…". The request cannot be split. | Bölünmüş qalib seçimi söndürülüb. | Şirkətiniz bu sorğuya dəvət olunmayıb. | Withdraw your quotation before declining the invitation. | Bu dəvətdən imtina etmisiniz. Təklif verməzdən əvvəl ona yenidən qoşulun. | Valyuta seçin. | Çatdırılma müddətini günlə, 1-dən 365-ə qədər daxil edin.
