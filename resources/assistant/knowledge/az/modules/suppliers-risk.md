# Təchizatçı riski

Hər təchizatçı üçün qiymətləndirmə reytinqi, çatdırılma, mübahisələr, uyğunluq və xərc cəmlənməsindən qurulan vahid risk balı.

- **Modul:** Təchizatçılar
- **İcazə sahəsi:** Təchizatçılar

## Kim istifadə edə bilər

| Rol | Baxış | Yaratma | Redaktə | Təsdiq |
|---|---|---|---|---|
| İnzibatçı | bəli | bəli | bəli | bəli |
| Alıcı | bəli | xeyr | bəli | xeyr |
| Təchizatçı | xeyr | xeyr | xeyr | xeyr |
| Satıcı | xeyr | xeyr | xeyr | xeyr |
| Bazar işçisi | xeyr | xeyr | xeyr | xeyr |
| Təchizatçının sahə işçisi | xeyr | xeyr | xeyr | xeyr |

## Səhifələr

### Təchizatçı riski

A composite score per supplier from rating, delivery, disputes, compliance and spend concentration. Open a supplier to act on it.

Hər təchizatçı üçün qiymətləndirmə reytinqi, çatdırılma, mübahisələr, uyğunluq və xərc cəmlənməsindən qurulan vahid risk balı.

**Burada nə edə bilərsiniz**

- Təchizatçıları risk zolağı üzrə, hər balın arxasındakı amillərlə gör
- Balları ən son qeydlərdən yenidən hesabla
- Xəbərdarlığı təsdiqlə və risk azaltma tapşırığı aç
- Təchizatçıdan sənədlər tələb et
- Təchizatçını açın və ya Təchizatçı 360-a keçin
- Siyahını ixrac edin

Supplier risk scored from rating, delivery, disputes, compliance and spend concentration.

- **Ünvan:** `/supplier-risk`
- **Harada yerləşir:** İnzibatçı: Təchizatçılar > Təchizatçı riski; Alıcı: Təhlil > Təchizatçı riski
- **İcazə sahəsi:** Təchizatçılar (baxış)
- **Tablar:** "Risk reyestri", "Təsir azaltma", "Xəbərdarlıqlar"
- **Yuxarıdakı göstəricilər:** "Yüksək risk", "Orta risk", "Aşağı risk", "Open alerts (across all suppliers)", "Mitigation tasks (open and assigned)"
- **Cədvəl sütunları:** "Təchizatçı", "Bal", "Zolaq", "Risk səviyyəsi", "Task", "Son tarix"
- **Düymələr:** "Təchizatçı 360", "İxrac", "Yenidən hesabla", "İndi yenidən hesabla", "Bitmiş kimi qeyd et", "Təsdiqlə", "Sənəd istə", "Hazırdır", "Tapşırıq əlavə et", "Bağla"
- **Səhifədəki bölmələr:** "Açıq tapşırıqlar"

**Göstəriləcək heç nə olmadıqda**

- Risk is not scored yet: Run the first calculation to score every supplier from the records already on file.
- Nothing in this band: No suppliers match this risk band.
- No open tasks: Open a supplier and add a mitigation task, or request documents.

## Statuslar

Sistemdəki kod: `open`

## Görə biləcəyiniz mesajlar

- Supplier risk recalculated.
- Task closed.
- Alert acknowledged.

## Tez-tez verilən suallar

Q: Təchizatçı riski harada yerləşir?
A: İnzibatçı: menyu Təchizatçılar > Təchizatçı riski. Alıcı: menyu Təhlil > Təchizatçı riski.

Q: Təchizatçı riski bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Təchizatçı riski bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı.

Q: Təchizatçı riski bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı, Alıcı.

Q: Təchizatçı riski bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı.

Q: Təchizatçı riski səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Təchizatçı 360", "İxrac", "Yenidən hesabla", "İndi yenidən hesabla", "Bitmiş kimi qeyd et", "Təsdiqlə", "Sənəd istə", "Hazırdır", "Tapşırıq əlavə et", "Bağla".

Q: Təchizatçı riski siyahısı nəyi göstərir?
A: Sütunları: "Təchizatçı", "Bal", "Zolaq", "Risk səviyyəsi", "Task", "Son tarix".
