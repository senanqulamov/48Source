# Sign-in and account

Your own account.

- **Module:** Core

## Who can use it

| Role | View | Create | Edit | Approve |
|---|---|---|---|---|
| Administrator | no | no | no | no |
| Buyer | no | no | no | no |
| Supplier | no | no | no | no |
| Seller | no | no | no | no |
| Market worker | no | no | no | no |
| Supplier field worker | no | no | no | no |

## Pages

### Sign-in code

- **Address:** `/two-factor`
- **Where to find it:** Not in the menu: opened from another page
- **Buttons:** "Sign in", "Send a new code"

### Sign in

- **Address:** `/login`
- **Where to find it:** Not in the menu: opened from another page
- **Buttons:** "Sign inSigning in…"
- **Fields:** "Work email"

**What each field must hold**

- `email: required|email`
- `password: required|string`

### Register as a supplier

- **Address:** `/register`
- **Where to find it:** Not in the menu: opened from another page
- **Buttons:** "Back", "Continue / Create account"
- **Fields:** "Your name", "Work email", "Company name", "City", "Main category", "Repeat it"
- **Choices offered in lists:** "Choose…"

**Notes on the page**

- An administrator checks new accounts before they can sign in. We email you the result.

**What each field must hold**

- `name: required|string|min:2|max:120`
- `email: required|email|max:190|unique:users,email`
- `company: required|string|min:2|max:120`
- `city: nullable|string|max:120`
- `category_id: nullable|exists:categories,id`

### Reset your password

- **Address:** `/forgot-password`
- **Where to find it:** Not in the menu: opened from another page
- **Buttons:** "Send reset link"
- **Fields:** "Work email"

**Notes on the page**

- If an account uses …, a link to choose a new password is on its way. It works for 60 minutes.

**What each field must hold**

- `email: required|email`

### Choose a new password

- **Address:** `/reset-password/{token}`
- **Where to find it:** Not in the menu: opened from another page
- **Buttons:** "Save password"
- **Fields:** "Work email", "Repeat it"

**What each field must hold**

- `email: required|email`

### Confirm your email

- **Address:** `/email/verify`
- **Where to find it:** Not in the menu: opened from another page
- **Buttons:** "Send the link again", "Sign out"

**Notes on the page**

- A new link has been sent.

### Time for a new password

- **Address:** `/password/expired`
- **Where to find it:** Not in the menu: opened from another page
- **Buttons:** "Save and continue"
- **Fields:** "Current password", "Repeat it"

**What each field must hold**

- `current: required`

### Almost there

- **Address:** `/registered/{user}`
- **Where to find it:** Not in the menu: opened from another page
- **Buttons:** "Sign in / Back to sign in"

### Settings

Your profile and sign-in details.

Your own account.

**What you can do here**

- Change your name, phone number and language under Profile
- Turn two-step sign-in on or off and choose which notifications you get
- Change your password: at least 10 characters, with letters and numbers

- **Address:** `/settings`
- **Where to find it:** Not in the menu: opened from another page
- **Buttons:** "Save profile", "Save preferences", "Change password"
- **Sections on the page:** "Profile", "Sign-in security and notifications", "Password"
- **Fields:** "Full name", "Work email", "Phone", "Language", "Time zone", "Current password", "Repeat new password"
- **Choices offered in lists:** "Automatic (…)"

**What each field must hold**

- `name: required|string|min:2|max:120`
- `phone: nullable|string|max:40`
- `locale: required|in:`
- `timezone: required`
- `current: required`

## Messages you may see

- Profile saved.
- Preferences saved.
- Password changed.

## FAQ

Q: Where do I find Sign-in and account?
A: It is not in the menu of any role by default.

Q: Who has the "view" permission in Sign-in and account?
A: No role.

Q: What can I do on the Sign-in code page?
A: You can use these buttons: "Sign in", "Send a new code".

Q: What can I do on the Sign in page?
A: You can use these buttons: "Sign inSigning in…".

Q: What can I do on the Register as a supplier page?
A: You can use these buttons: "Back", "Continue / Create account".

Q: What can I do on the Reset your password page?
A: You can use these buttons: "Send reset link".

Q: What can I do on the Choose a new password page?
A: You can use these buttons: "Save password".

Q: What can I do on the Confirm your email page?
A: You can use these buttons: "Send the link again", "Sign out".

Q: What can I do on the Time for a new password page?
A: You can use these buttons: "Save and continue".

Q: What can I do on the Almost there page?
A: You can use these buttons: "Sign in / Back to sign in".

Q: What can I do on the Settings page?
A: You can use these buttons: "Save profile", "Save preferences", "Change password".
