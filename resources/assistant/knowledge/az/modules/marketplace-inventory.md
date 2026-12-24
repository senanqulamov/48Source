# Anbar idarəetməsi

Hər anbar üzrə ehtiyat: dəyər, ABC sinfi, dövriyyə, nəyin yenidən sifariş olunacağı və nəyin hərəkət etmədiyi.

- **Modul:** Bazar
- **İcazə sahəsi:** Bazar sifarişləri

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

### Anbar idarəetməsi

Hər anbar üzrə ehtiyat: dəyər, ABC sinfi, dövriyyə, nəyin yenidən sifariş olunacağı və nəyin hərəkət etmədiyi.

**Burada nə edə bilərsiniz**

- Anbarlar üzrə ehtiyat dəyərini və ABC sinfini gör
- Nəyin yenidən sifariş olunacağını və nəyin yavaş hərəkət etdiyini tapın
- Məhsulun ehtiyatını tənzimlə
- Anbar idarəetməsinə (EWM) keç

Stock value across warehouses, what to reorder and recent movements.

- **Ünvan:** `/inventory`
- **Harada yerləşir:** İnzibatçı: Bazar > Ehtiyat, "Dəyər və ABC" tabı
- **İcazə sahəsi:** Bazar sifarişləri (baxış)
- **Tablar:** "Sifariş siyahısı", "Yavaş hərəkət edən", "Anbar üzrə", "Hərəkətlər"
- **Yuxarıdakı göstəricilər:** "Anbar dəyəri", "Stock turnover", "Sifariş həddindən aşağı", "Ölü ehtiyat"
- **Cədvəl sütunları:** "Mal", "Anbar", "Mövcud", "Yenidən sifariş səviyyəsi", "Çatışmazlıq", "Təklif olunan sifariş", "Anbarda", "Bağlı dəyər", "Sətirlər", "Share of value", "Dəyər"
- **Düymələr:** "Anbar idarəetməsi (EWM)", "Ləğv et", "Ehtiyatı düzəlt"
- **Səhifədəki bölmələr:** "ABC analysis - A items hold most of the value - watch those first", "Stock by warehouse", "Son hərəkətlər"
- **Sahələr:** "Dəyişiklik", "Səbəb"

**Pəncərələr və yan panellər**

- Pəncərə "Ehtiyatı düzəlt" - Sahələr: "Dəyişiklik", "Səbəb" - Düymələr: "Ləğv et", "Ehtiyatı düzəlt"

**Göstəriləcək heç nə olmadıqda**

- Nothing to reorder: Items at or below their reorder point will appear here.
- Nothing slow-moving: Items with stock but no sale in 180 days will appear here.

## Necə etməli

### Ehtiyatı düzəlt

1. Anbar idarəetməsi səhifəsini açın (Bazar > Ehtiyat, "Dəyər və ABC" tabı).
2. Bu sahələri doldurun: Dəyişiklik, Səbəb.
3. Bitirmək üçün "Ehtiyatı düzəlt" düyməsini seçin.

## Tez-tez verilən suallar

Q: Anbar idarəetməsi harada yerləşir?
A: İnzibatçı: menyu Bazar > Ehtiyat, "Dəyər və ABC" tabı.

Q: Anbar idarəetməsi bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı.

Q: Anbar idarəetməsi bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı.

Q: Anbar idarəetməsi bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı.

Q: Anbar idarəetməsi bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı.

Q: Anbar idarəetməsi səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Anbar idarəetməsi (EWM)", "Ləğv et", "Ehtiyatı düzəlt".

Q: Anbar idarəetməsi siyahısı nəyi göstərir?
A: Sütunları: "Mal", "Anbar", "Mövcud", "Yenidən sifariş səviyyəsi", "Çatışmazlıq", "Təklif olunan sifariş", "Anbarda", "Bağlı dəyər", "Sətirlər", "Share of value", "Dəyər".

Q: "Ehtiyatı düzəlt" pəncərəsindən necə istifadə edim?
A: 1) Anbar idarəetməsi səhifəsini açın (Bazar > Ehtiyat, "Dəyər və ABC" tabı). 2) Bu sahələri doldurun: Dəyişiklik, Səbəb. 3) Bitirmək üçün "Ehtiyatı düzəlt" düyməsini seçin.

Q: Ehtiyat nəzarəti, İnventar və Anbar idarəetməsi haradadır?
A: İndi onlar bir səhifədir: menyunun "Bazar" qrupundakı "Ehtiyat". Onun tablar sırasında ehtiyat səviyyələri, hərəkətlər, yenidən sifariş siyahısı, saymalar və anbarlar, sonra "Dəyər və ABC" (əvvəlki İnventar) və "Yerlər və tapşırıqlar" (əvvəlki Anbar idarəetməsi) var. "Bazarlar" indi "Bazarlar və mağazalar"ın içindədir, "Kateqoriyalar" isə "Mənbə" qrupuna keçib. Köhnə keçidlər yenə açılır.
