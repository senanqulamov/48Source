# Users, roles and activity log

Hesablar, rollar və hər rola nə icazə verilir.

- **Modul:** İnzibatçılıq
- **İcazə sahəsi:** İstifadəçilər və rollar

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

### İstifadəçilər və rollar

Kim daxil ola bilər, hansı rolu daşıyır və hər rola nə icazə verilir.

Hesablar, rollar və hər rola nə icazə verilir.

**Burada nə edə bilərsiniz**

- İstifadəçi dəvət edin, rolu dəyişin, hesabı söndürün
- Dəvəti yenidən göndərin
- Hər rolun nəyə baxa və nəyi dəyişə biləcəyini modul-modul təyin edin

**Məsləhət:** Toplu əməliyyatlar: söndürmək, dəvəti yenidən göndərmək, ixrac.

Hesablar, rollar və hər rola nə icazə verilir.

- **Ünvan:** `/users`
- **Harada yerləşir:** İnzibatçı: İnsanlar > İstifadəçilər və rollar
- **İcazə sahəsi:** İstifadəçilər və rollar (baxış)
- **Cədvəl sütunları:** "İstifadəçi", "Rol", "Təşkilat", "Status", "Son aktivlik", "Sahə"
- **Axtarış sahəsi:** "Ad və ya e-poçt üzrə axtar"
- **Düymələr:** "İstifadəçi dəvət et", "Deaktiv et", "Dəvəti yenidən göndər", "İxrac", "…… user(s)", "Redaktə et", "Parol təyin etmə keçidini göndər", "Reactivate / Deactivate", "Ləğv et", "Save user / Send invitation"
- **Səhifədəki bölmələr:** "- What this role may do in each area"
- **Sahələr:** "Tam ad", "İş e-poçtu", "Rol", "Təchizatçı şirkət", "Şöbə"
- **Siyahılarda təklif olunan seçimlər:** "Seçin…"

**Pəncərələr və yan panellər**

- Pəncərə "Edit user … Invite user" - Sahələr: "Tam ad", "İş e-poçtu", "Rol", "Təchizatçı şirkət", "Şöbə" - Düymələr: "Ləğv et", "Save user / Send invitation"

**Əməliyyatdan əvvəl verilən suallar**

- Seçilmiş hesablar deaktiv edilsin? Onlar sistemə daxil ola bilməyəcək.
- Reactivate / Deactivate …?

**Səhifədəki qeydlər**

- Şəxs öz parolunu təyin etmək üçün keçidi olan məktub alır. Parolu başqa heç kim bilmir.
- These permissions are enforced everywhere. View opens the pages and shows the menu item. Create, Edit and Approve decide which buttons a role sees and which actions the system accepts. A change takes effect at once for every user with that role.
- Bu şəxs hələ parol təyin etməyib.

**Hər sahədə nə olmalıdır**

- `f.name: required|string|min:2|max:120`
- `f.email: required`
- `f.role: required`
- `f.department: nullable|string|max:80`

### Activity logs … My activity

Who did what and when. Every business action is recorded and cannot be edited. … What you did in 48Source and when. The record cannot be edited.

**Jurnallar.** Kim nə vaxt nə edib.

**Burada nə edə bilərsiniz**

- Sahə və şəxs üzrə axtarın və filtrləyin
- İxrac

**Məsləhət:** İnzibatçıdan başqa hər kəs yalnız öz fəaliyyətini görür.

Kim nə vaxt nə edib.

- **Ünvan:** `/logs`
- **Harada yerləşir:** İnzibatçı: Sistem > Jurnallar; Alıcı: Qeydlər > Fəaliyyət jurnalları; Təchizatçı: Qeydlər > Fəaliyyət jurnalları; Satıcı: Qeydlər > Fəaliyyət jurnalları; Təchizatçının sahə işçisi: İşim > Fəaliyyətim
- **Cədvəl sütunları:** "Vaxt", "İstifadəçi", "Sahə", "Hadisə", "Qeyd"
- **Axtarış sahəsi:** "Əməliyyat, şəxs və ya qeyd üzrə axtar"

**Göstəriləcək heç nə olmadıqda**

- Nothing recorded yet: Actions appear here as people work.

## Necə etməli

### Edit user … Invite user

1. İstifadəçilər və rollar səhifəsini açın (İnsanlar > İstifadəçilər və rollar).
2. Bu sahələri doldurun: Tam ad, İş e-poçtu, Rol, Təchizatçı şirkət, Şöbə.
3. Bitirmək üçün "Save user / Send invitation" düyməsini seçin.

## Görə biləcəyiniz mesajlar

- … saved.
- Invitation sent to ….
- A set-password link was sent to ….
- Öz hesabınızı deaktiv edə bilməzsiniz.
- Bu, sonuncu aktiv inzibatçıdır. Əvvəlcə başqasını əlavə edin.
- … is now
- İnzibatçılar İstifadəçilər və rollar üzərində həmişə tam nəzarəti saxlayır, ona görə heç kim kənarda qala bilməz.

## Tez-tez verilən suallar

Q: Users, roles and activity log harada yerləşir?
A: İnzibatçı: menyu İnsanlar > İstifadəçilər və rollar. İnzibatçı: menyu Sistem > Jurnallar. Alıcı: menyu Qeydlər > Fəaliyyət jurnalları. Təchizatçı: menyu Qeydlər > Fəaliyyət jurnalları. Satıcı: menyu Qeydlər > Fəaliyyət jurnalları. Təchizatçının sahə işçisi: menyu İşim > Fəaliyyətim.

Q: Users, roles and activity log bölməsində "baxış" icazəsi kimdədir?
A: İnzibatçı.

Q: Users, roles and activity log bölməsində "yaratma" icazəsi kimdədir?
A: İnzibatçı.

Q: Users, roles and activity log bölməsində "redaktə" icazəsi kimdədir?
A: İnzibatçı.

Q: Users, roles and activity log bölməsində "təsdiq" icazəsi kimdədir?
A: İnzibatçı.

Q: İstifadəçilər və rollar səhifəsində nə edə bilərəm?
A: Bu düymələrdən istifadə edə bilərsiniz: "İstifadəçi dəvət et", "Deaktiv et", "Dəvəti yenidən göndər", "İxrac", "…… user(s)", "Redaktə et", "Parol təyin etmə keçidini göndər", "Reactivate / Deactivate", "Ləğv et", "Save user / Send invitation".

Q: İstifadəçilər və rollar siyahısı nəyi göstərir?
A: Sütunları: "İstifadəçi", "Rol", "Təşkilat", "Status", "Son aktivlik", "Sahə".

Q: "Edit user … Invite user" pəncərəsindən necə istifadə edim?
A: 1) İstifadəçilər və rollar səhifəsini açın (İnsanlar > İstifadəçilər və rollar). 2) Bu sahələri doldurun: Tam ad, İş e-poçtu, Rol, Təchizatçı şirkət, Şöbə. 3) Bitirmək üçün "Save user / Send invitation" düyməsini seçin.

Q: Activity logs … My activity siyahısı nəyi göstərir?
A: Sütunları: "Vaxt", "İstifadəçi", "Sahə", "Hadisə", "Qeyd".
