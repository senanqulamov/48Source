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

### Daxil ol

- **Ünvan:** `/login`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **Düymələr:** "Sign inSigning in…"
- **Sahələr:** "İş e-poçtu"

**Hər sahədə nə olmalıdır**

- `email: required|email`
- `password: required|string`

### Təchizatçı kimi qeydiyyatdan keç

- **Ünvan:** `/register`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **Düymələr:** "Geri", "Continue / Create account"
- **Sahələr:** "Adınız", "İş e-poçtu", "Şirkətin adı", "Şəhər", "Əsas kateqoriya", "Təkrar yazın"
- **Siyahılarda təklif olunan seçimlər:** "Seçin…"

**Səhifədəki qeydlər**

- Yeni hesablar daxil olmazdan əvvəl administrator tərəfindən yoxlanılır. Nəticəni sizə e-poçtla bildiririk.

**Hər sahədə nə olmalıdır**

- `name: required|string|min:2|max:120`
- `email: required|email|max:190|unique:users,email`
- `company: required|string|min:2|max:120`
- `city: nullable|string|max:120`
- `category_id: nullable|exists:categories,id`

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
- **Sahələr:** "İş e-poçtu", "Təkrar yazın"

**Hər sahədə nə olmalıdır**

- `email: required|email`

### E-poçtunuzu təsdiqləyin

- **Ünvan:** `/email/verify`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **Düymələr:** "Keçidi yenidən göndər", "Çıxış"

**Səhifədəki qeydlər**

- Yeni keçid göndərildi.

### Yeni parol vaxtıdır

- **Ünvan:** `/password/expired`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **Düymələr:** "Yadda saxla və davam et"
- **Sahələr:** "Cari parol", "Təkrar yazın"

**Hər sahədə nə olmalıdır**

- `current: required`

### Az qaldı

- **Ünvan:** `/registered/{user}`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **Düymələr:** "Sign in / Back to sign in"

### Ayarlar

Profiliniz və giriş məlumatlarınız.

Öz hesabınız.

**Burada nə edə bilərsiniz**

- "Profil" bölməsində adınızı, telefon nömrənizi və dilinizi dəyişin
- İkiaddımlı girişi yandırın və ya söndürün və hansı bildirişləri alacağınızı seçin
- Parolunuzu dəyişin: ən azı 10 simvol, hərf və rəqəmlərlə

- **Ünvan:** `/settings`
- **Harada yerləşir:** Menyuda yoxdur: başqa səhifədən açılır
- **Düymələr:** "Profili yadda saxla", "Seçimləri yadda saxla", "Parolu dəyiş"
- **Səhifədəki bölmələr:** "Profil", "Giriş təhlükəsizliyi və bildirişlər", "Parol"
- **Sahələr:** "Tam ad", "İş e-poçtu", "Telefon", "Dil", "Saat qurşağı", "Cari parol", "Yeni parolu təkrarlayın"
- **Siyahılarda təklif olunan seçimlər:** "Automatic (…)"

**Hər sahədə nə olmalıdır**

- `name: required|string|min:2|max:120`
- `phone: nullable|string|max:40`
- `locale: required|in:`
- `timezone: required`
- `current: required`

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
A: Bu düymələrdən istifadə edə bilərsiniz: "Geri", "Continue / Create account".

Q: Parolu sıfırlayın səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Sıfırlama keçidini göndər".

Q: Yeni parol seçin səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Parolu yadda saxla".

Q: E-poçtunuzu təsdiqləyin səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Keçidi yenidən göndər", "Çıxış".

Q: Yeni parol vaxtıdır səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Yadda saxla və davam et".

Q: Az qaldı səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Sign in / Back to sign in".

Q: Ayarlar səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "Profili yadda saxla", "Seçimləri yadda saxla", "Parolu dəyiş".
