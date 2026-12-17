# Vergi və hesablar

Vergi kodları, xərc mərkəzləri, layihələr və mühasibat hesabları, eləcə də onlardan istifadə qaydaları.

- **Modul:** Maliyyə
- **İcazə sahəsi:** Sistem ayarları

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

### Vergi və hesab təyinatı

Hər sifariş və faktura sətri vergi kodu daşıyır və xərcin hara aid olduğunu göstərir. Yekunlarda xalis məbləğ, vergi və ödəniləcək məbləğ görünür.

**Vergi və hesablar.** Vergi kodları, xərc mərkəzləri, layihələr və mühasibat hesabları, eləcə də onlardan istifadə qaydaları.

**Burada nə edə bilərsiniz**

- İstifadə olunmayan sətri əlavə edin, redaktə edin, söndürün və ya silin
- Yeni sifarişlər üçün standart vergi kodunu seçin
- Hər sətirdə xərc mərkəzi tələb edin
- Hər kateqoriyanın hansı hesabı təklif etdiyini göstərin
- Hər xərc mərkəzinin büdcəsi üzrə nə qədər öhdəlik götürüldüyünə baxın

**Məsləhət:** Standart vergi kodu seçilənə qədər vergi tətbiq olunmur.

- **Ünvan:** `/finance`
- **Harada yerləşir:** İnzibatçı: Maliyyə > Vergi və hesablar
- **İcazə sahəsi:** Sistem ayarları (baxış)
- **Tablar:** "Vergi kodları"
- **Yuxarıdakı göstəricilər:** "Standart vergi kodu", "Xərc mərkəzləri", "Requisition lines without a cost centre (on drafts and requests in approval)", "Categories without an account (no account is proposed)"
- **Cədvəl sütunları:** "Kateqoriya", "Qrup", "Təklif olunan mühasibat hesabı", "Kod", "Ad", "Dərəcə", "Tətbiq", "Büdcə sahibi", "Büdcə", "Bu il öhdəlik götürülüb", "Rəhbər", "Bitir", "Növ", "Used / Lines", "Status"
- **Axtarış sahəsi:** "Search category … Search code or name"
- **Düymələr:** "Add …", "Qaydaları yadda saxla", "Xərc mərkəzi əlavə et", "Layihə əlavə et", "Mühasibat hesabı əlavə et", "Redaktə et", "Switch off / Switch on", "Delete …", "Ləğv et", "Yadda saxla"
- **Səhifədəki bölmələr:** "Rules - Used when a new order is raised"
- **Sahələr:** "Standart vergi kodu", "Kod", "Ad", "Necə tətbiq olunur", "Dərəcə, %", "Büdcə sahibi", "İllik büdcə", "Rəhbər", "Bitmə tarixi", "Növ"
- **Siyahılarda təklif olunan seçimlər:** "Yoxdur - sifarişlərdə vergi olmur", "… - …", "Yoxdur", "ledger_account_id === $a->id)>… - …", "Heç kim"

**Pəncərələr və yan panellər**

- Pəncərə "Edit  … Add " - Sahələr: "Kod", "Ad", "Necə tətbiq olunur", "Dərəcə, %", "Büdcə sahibi", "İllik büdcə", "Rəhbər", "Bitmə tarixi", "Növ" - Düymələr: "Ləğv et", "Yadda saxla"

**Göstəriləcək heç nə olmadıqda**

- No tax codes yet: Add the tax rates your company uses.
- No cost centres yet: A cost centre says which part of the company pays for a purchase.
- No projects yet: A project is an optional second dimension next to the cost centre.
- No ledger accounts yet: Add the accounts from your chart of accounts that purchases are posted to.
- No categories yet: Categories are added under Marketplace.

**Əməliyyatdan əvvəl verilən suallar**

- Delete …? This cannot be undone.

**Səhifədəki qeydlər**

- ($form['kind'] === 'reverse')Reverse charge: the tax is shown and declared by the buyer. It is not added to what the supplier is paid. ($form['kind'] === 'standard')The tax is added to the net amount and paid to the supplier. No tax is added. The code still appears on the line and in the accounting export.

### Mühasibat ixracı

Sifarişləri, qəbulları, hesab-fakturaları, təchizatçıları və müqavilələri ERP və ya mühasibat sisteminizin idxal edə biləcəyi fayllar kimi yükləyin.

Sifarişləri, qəbulları və hesab-fakturaları mühasibat sisteminiz üçün fayl kimi ixrac edin.

**Burada nə edə bilərsiniz**

- Məlumat dəstini və fayl formatını seçin
- İxracların tarixçəsinə baxın

Təsdiqlənmiş hesab-fakturaları mühasibat sisteminiz üçün jurnal sətirləri kimi ixrac edin.

- **Ünvan:** `/accounting`
- **Harada yerləşir:** İnzibatçı: Sistem > Mühasibat ixracı
- **İcazə sahəsi:** Hesab-fakturalar və qəbullar (təsdiq)
- **Cədvəl sütunları:** "Tarix", "Sənəd", "Təchizatçı", "Sifariş", "Status", "Məbləğ", "Əvvəl ixrac edilib"
- **Düymələr:** "isEmpty())>CSV", "isEmpty())>Excel", "CSV yüklə", "JSON yüklə"
- **Səhifədəki bölmələr:** "Invoices in this export - USD", "Export history - Every download is recorded"

**Göstəriləcək heç nə olmadıqda**

- Nothing to export: No approved or paid invoice in this period is waiting. Tick the box to export earlier ones again.

## Necə etməli

### Edit  … Add 

1. Vergi və hesab təyinatı səhifəsini açın (Maliyyə > Vergi və hesablar).
2. Bu sahələri doldurun: Kod, Ad, Necə tətbiq olunur, Dərəcə, %, Büdcə sahibi, İllik büdcə, Rəhbər, Bitmə tarixi, Növ.
3. Bitirmək üçün "Yadda saxla" düyməsini seçin.

## Sistemin tətbiq etdiyi qaydalar

- Vergi kodlarını və hesabları yalnız administrator dəyişə bilər.
- Enter a code of up to … letters, digits, dots or hyphens.
- Code … is already used.
- 160 simvola qədər ad daxil edin.
- Öz təşkilatınızdan bir nəfər seçin.
- Unknown list.
- Verginin necə tətbiq olunduğunu seçin.
- Dərəcəni 0 ilə 100 arasında faizlə daxil edin, məsələn 18.
- This kind of tax needs a rate above zero. Use
- … is already used on orders. Add a new code for the new rate and switch this one off.
- Büdcə rəqəm deyil.
- Büdcə mənfi ola bilməz.
- Hesabın növünü seçin.
- … is the default tax code. Choose another default first.
- … is used on documents. Switch it off instead of deleting it.
- Standart olaraq aktiv vergi kodu seçin.
- Məcburi etməzdən əvvəl ən azı bir xərc mərkəzi əlavə edin.
- Aktiv xərc mərkəzi seçin.
- Aktiv layihə seçin.
- Bu sifarişin vergi və hesab təyinatını dəyişə bilməzsiniz.
- Choose an active ….
- Bu sifariş üzrə faktura alındıqdan sonra vergi kodu dəyişə bilməz.
- Aktiv vergi kodu seçin.

## Görə biləcəyiniz mesajlar

- Dövr seçin: bitmə tarixi başlama tarixindən əvvəl ola bilməz.
- Bu dövrdə ixrac gözləyən təsdiqlənmiş və ya ödənilmiş hesab-faktura yoxdur.

## Tez-tez verilən suallar

Q: Vergi və hesablar harada yerləşir?
A: İnzibatçı: menyu Maliyyə > Vergi və hesablar. İnzibatçı: menyu Sistem > Mühasibat ixracı.

Q: Vergi və hesablar bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı.

Q: Vergi və hesablar bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı.

Q: Vergi və hesablar bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı.

Q: Vergi və hesablar bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı.

Q: Vergi və hesab təyinatı səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Add …", "Qaydaları yadda saxla", "Xərc mərkəzi əlavə et", "Layihə əlavə et", "Mühasibat hesabı əlavə et", "Redaktə et", "Switch off / Switch on", "Delete …", "Ləğv et", "Yadda saxla".

Q: Vergi və hesab təyinatı siyahısı nəyi göstərir?
A: Sütunları: "Kateqoriya", "Qrup", "Təklif olunan mühasibat hesabı", "Kod", "Ad", "Dərəcə", "Tətbiq", "Büdcə sahibi", "Büdcə", "Bu il öhdəlik götürülüb", "Rəhbər", "Bitir", "Növ", "Used / Lines", "Status".

Q: "Edit  … Add " pəncərəsindən necə istifadə edim?
A: 1) Vergi və hesab təyinatı səhifəsini açın (Maliyyə > Vergi və hesablar). 2) Bu sahələri doldurun: Kod, Ad, Necə tətbiq olunur, Dərəcə, %, Büdcə sahibi, İllik büdcə, Rəhbər, Bitmə tarixi, Növ. 3) Bitirmək üçün "Yadda saxla" düyməsini seçin.

Q: Mühasibat ixracı səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "isEmpty())>CSV", "isEmpty())>Excel", "CSV yüklə", "JSON yüklə".

Q: Mühasibat ixracı siyahısı nəyi göstərir?
A: Sütunları: "Tarix", "Sənəd", "Təchizatçı", "Sifariş", "Status", "Məbləğ", "Əvvəl ixrac edilib".

Q: Vergi və hesablar bölməsində sistem əməliyyatı niyə rədd edir?
A: Qayda pozulduqda rədd edir. Mesajlar: Vergi kodlarını və hesabları yalnız administrator dəyişə bilər. | Enter a code of up to … letters, digits, dots or hyphens. | Code … is already used. | 160 simvola qədər ad daxil edin. | Öz təşkilatınızdan bir nəfər seçin. | Unknown list. | Verginin necə tətbiq olunduğunu seçin. | Dərəcəni 0 ilə 100 arasında faizlə daxil edin, məsələn 18. | This kind of tax needs a rate above zero. Use | … is already used on orders. Add a new code for the new rate and switch this one off. | Büdcə rəqəm deyil. | Büdcə mənfi ola bilməz.
