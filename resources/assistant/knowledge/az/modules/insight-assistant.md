# Köməkçi və Ask 48Source

Yazmağa və oxumağa vaxt qənaət edən, qaydalara əsaslanan köməkçilər. Onlar sabit qaydalarla işləyir; təxmin etmir.

- **Modul:** Təhlil
- **İcazə sahəsi:** Qiymət sorğuları

## Kim istifadə edə bilər

| Rol | Baxış | Yaratma | Redaktə | Təsdiq |
|---|---|---|---|---|
| İnzibatçı | bəli | bəli | bəli | bəli |
| Alıcı | bəli | bəli | bəli | xeyr |
| Təchizatçı | xeyr | xeyr | xeyr | xeyr |
| Satıcı | xeyr | xeyr | xeyr | xeyr |
| Bazar işçisi | xeyr | xeyr | xeyr | xeyr |
| Təchizatçının sahə işçisi | xeyr | xeyr | xeyr | xeyr |

## Səhifələr

### 48Source-dan soruş

Daxili köməkçi. Cavablarını yoxlayın, cavab verə bilmədiklərinə baxın və onu öyrədin.

- **Ünvan:** `/ask`
- **Harada yerləşir:** İnzibatçı: Təhlil > 48Source-dan soruş

**Hər sahədə nə olmalıdır**

- `r.score: nullable|in:1,2,3,4,5`
- `r.helpful: nullable|in:0,1`
- `r.comment: nullable|string|max:2000`
- `r.corrected_answer: nullable|string|max:4000`

### Köməkçi

Gündəlik satınalma işi üçün iki köməkçi. Siz nəzarətdəsiniz: təsdiqləməyinizdən əvvəl heç nə yaradılmır, göndərilmir və ya seçilmir.

Yazmağa və oxumağa vaxt qənaət edən, qaydalara əsaslanan köməkçilər. Onlar sabit qaydalarla işləyir; təxmin etmir.

**Burada nə edə bilərsiniz**

- Bir cümlədən sorğu layihəsi hazırlayın
- Sorğunun təkliflərini ümumiləşdirin
- Qeyri-adi qiymətləri göstərin
- Kateqoriya üçün təchizatçılar təklif edin

**Məsləhət:** Təklif olunan sorğunu dərc etməzdən əvvəl həmişə yoxlayın.

Qaydalara əsaslanan köməkçilər: cümlədən sorğu qaralaması, təkliflərin oxunması, təchizatçı təklifi.

- **Ünvan:** `/assistant`
- **Harada yerləşir:** İnzibatçı: Təhlil > Köməkçi; Alıcı: Təhlil > Köməkçi
- **İcazə sahəsi:** Qiymət sorğuları (baxış)
- **Cədvəl sütunları:** "Təchizatçı", "Mal", "Qiymət", "Median", "Fərq", "Nəyi yoxlamalı"
- **Düymələr:** "Sorğu qaralamasını hazırla", "Təklifləri ümumiləşdir", "Qeyri-adi qiymətləri tap", "RFQ ustasında aç", "Müqayisəni aç", "Qalib ssenariləri"
- **Səhifədəki bölmələr:** "Draft an RFQ from a sentence - Write quantities, units and items the way you would say them", "Review quotations - A plain reading of the quotations on one request", "Suggested request - Check it before you use it", "Summary -  - Based on the quotations as they stand now", "Unusual prices -  - More than 20% away from the median of all quotations"
- **Sahələr:** "Nəyə ehtiyacınız olduğunu təsvir edin", "Sorğu"
- **Siyahılarda təklif olunan seçimlər:** "Təklifləri olan sorğunu seçin", "… - …"

**Göstəriləcək heç nə olmadıqda**

- No unusual prices: Every unit price is within 20% of the median, or fewer than three quotations price an item.
- Results appear here: Pick one of the helpers on the left.

**Səhifədəki qeydlər**

- Bu köməkçilər öz məlumatlarınız üzərində sabit qaydalarla işləyir. Onlar süni intellekt modeli deyil və 48Source-dan kənara heç nə göndərmir.
- Bu sorğudakı təkliflər son tarixə qədər möhürlüdür.

## Görə biləcəyiniz mesajlar

- Söhbət təmizləndi.
- Əvvəlcə nəyə ehtiyacınız olduğunu bir cümlə ilə yazın.
- Hələ RFQ sehrbazına qoyulacaq mal yoxdur.

## Tez-tez verilən suallar

Q: Köməkçi və Ask 48Source harada yerləşir?
A: İnzibatçı: menyu Təhlil > 48Source-dan soruş. İnzibatçı: menyu Təhlil > Köməkçi. Alıcı: menyu Təhlil > Köməkçi.

Q: Köməkçi və Ask 48Source bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Köməkçi və Ask 48Source bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Köməkçi və Ask 48Source bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Köməkçi və Ask 48Source bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı.

Q: Köməkçi səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Sorğu qaralamasını hazırla", "Təklifləri ümumiləşdir", "Qeyri-adi qiymətləri tap", "RFQ ustasında aç", "Müqayisəni aç", "Qalib ssenariləri".

Q: Köməkçi siyahısı nəyi göstərir?
A: Sütunları: "Təchizatçı", "Mal", "Qiymət", "Median", "Fərq", "Nəyi yoxlamalı".
