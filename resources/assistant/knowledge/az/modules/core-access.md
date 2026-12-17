# Sign-in and account

Öz hesabınız.

- **Modul:** Core

## Kim istifadə edə bilər

| Rol | Baxış | Yaratma | Redaktə | Təsdiq |
|---|---|---|---|---|
| İnzibatçı | xeyr | xeyr | xeyr | xeyr |
| Alıcı | xeyr | xeyr | xeyr | xeyr |
| Təchizatçı | xeyr | xeyr | xeyr | xeyr |
| Satıcı | xeyr | xeyr | xeyr | xeyr |
| Bazar işçisi | xeyr | xeyr | xeyr | xeyr |
| Təchizatçının sahə işçisi | xeyr | xeyr | xeyr | xeyr |

## Səhifələr

### Giriş kodu

- **Ünvan:** `/two-factor`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **Düymələr:** "Daxil ol", "Yeni kod göndər"
- **Sahələr:** "Kod"

### Daxil ol

- **Ünvan:** `/login`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **Düymələr:** "Sign inSigning in…"
- **Sahələr:** "İş e-poçtu", "Parol"

**Hər sahədə nə olmalıdır**

- `email: required|email`
- `password: required|string`

### Təchizatçı kimi qeydiyyatdan keç

- **Ünvan:** `/register`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **Düymələr:** "Hesab yarat"
- **Sahələr:** "Şirkətin adı", "Adınız", "İş e-poçtu", "Şəhər", "Əsas kateqoriya", "Parol", "Parolu təkrarlayın"
- **Siyahılarda təklif olunan seçimlər:** "Seçin…"

**Hər sahədə nə olmalıdır**

- `company: required|string|min:2|max:120`
- `name: required|string|min:2|max:120`
- `email: required|email|max:190|unique:users,email`
- `city: nullable|string|max:120`
- `category_id: nullable|exists:categories,id`
- `password: required`

### Parolu sıfırlayın

- **Ünvan:** `/forgot-password`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **Düymələr:** "Sıfırlama keçidini göndər"
- **Sahələr:** "İş e-poçtu"

**Səhifədəki qeydlər**

- If an account uses …, a link to choose a new password is on its way. It works for 60 minutes.

**Hər sahədə nə olmalıdır**

- `email: required|email`

### Yeni parol seçin

- **Ünvan:** `/reset-password/{token}`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **Düymələr:** "Parolu yadda saxla"
- **Sahələr:** "İş e-poçtu", "Yeni parol", "Yeni parolu təkrarlayın"

**Hər sahədə nə olmalıdır**

- `email: required|email`
- `password: required`

### E-poçtunuzu təsdiqləyin

- **Ünvan:** `/email/verify`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **Düymələr:** "Keçidi yenidən göndər", "Çıxış"

**Səhifədəki qeydlər**

- Yeni keçid göndərildi.

### Parametrlər

Profiliniz və giriş məlumatlarınız.

Öz hesabınız.

**Burada nə edə bilərsiniz**

- "Profil" bölməsində adınızı, telefon nömrənizi və dilinizi dəyişin
- İkiaddımlı girişi yandırın və ya söndürün və hansı bildirişləri alacağınızı seçin
- Parolunuzu dəyişin: ən azı 10 simvol, hərf və rəqəmlərlə

- **Ünvan:** `/settings`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **Düymələr:** "Profili yadda saxla", "Seçimləri yadda saxla", "Parolu dəyiş"
- **Səhifədəki bölmələr:** "Profil", "Giriş təhlükəsizliyi və bildirişlər", "Password - At least 10 characters, with letters and numbers"
- **Sahələr:** "Tam ad", "İş e-poçtu", "Telefon", "Dil", "Saat qurşağı", "Cari parol", "Yeni parol", "Yeni parolu təkrarlayın"
- **Siyahılarda təklif olunan seçimlər:** "Automatic (…)"

**Hər sahədə nə olmalıdır**

- `name: required|string|min:2|max:120`
- `phone: nullable|string|max:40`
- `locale: required|in:`
- `timezone: required`
- `current: required`
- `password: required`

## Görə biləcəyiniz mesajlar

- Profil saxlanıldı.
- Seçimlər saxlanıldı.
- Parol dəyişdirildi.

## Tez-tez verilən suallar

Q: Sign-in and account harada yerləşir?
A: Standart olaraq heç bir rolun menyusunda yoxdur.

Q: Sign-in and account bölməsində "baxış" icazəsi kimdədir?
A: Heç bir rol.

Q: Giriş kodu səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Daxil ol", "Yeni kod göndər".

Q: Daxil ol səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Sign inSigning in…".

Q: Təchizatçı kimi qeydiyyatdan keç səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Hesab yarat".

Q: Parolu sıfırlayın səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Sıfırlama keçidini göndər".

Q: Yeni parol seçin səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Parolu yadda saxla".

Q: E-poçtunuzu təsdiqləyin səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Keçidi yenidən göndər", "Çıxış".

Q: Parametrlər səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Profili yadda saxla", "Seçimləri yadda saxla", "Parolu dəyiş".
