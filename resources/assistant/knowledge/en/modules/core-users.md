# Users, roles and activity log

Accounts, roles and what each role is allowed to do.

- **Module:** Administration
- **Permission area:** Users & roles

## Who can use it

| Role | View | Create | Edit | Approve |
|---|---|---|---|---|
| Administrator | yes | yes | yes | yes |
| Buyer | no | no | no | no |
| Supplier | no | no | no | no |
| Seller | no | no | no | no |
| Market worker | no | no | no | no |
| Supplier field worker | no | no | no | no |

## Pages

### Users & roles

Who can sign in, which role they hold and what each role is allowed to do.

Accounts, roles and what each role is allowed to do.

**What you can do here**

- Invite a user, change role, disable an account
- Resend an invitation
- Set what each role may view and edit, module by module

**Tip:** Bulk actions: disable, resend invitation, export.

Accounts, roles and what each role is allowed to do.

- **Address:** `/users`
- **Where to find it:** Administrator: People > Users & roles
- **Permission area:** Users & roles (view)
- **Table columns:** "User", "Role", "Organisation", "Status", "Last active", "Area"
- **Search box:** "Search name or email"
- **Buttons:** "Invite user", "Disable", "Resend invitation", "Export", "…… user(s)", "Edit", "Send set-password link", "Reactivate / Deactivate", "Cancel", "Save user / Send invitation"
- **Sections on the page:** "- What this role may do in each area"
- **Fields:** "Full name", "Work email", "Role", "Supplier company", "Department"
- **Choices offered in lists:** "Choose…"

**Windows and side panels**

- Window "Edit user … Invite user" - Fields: "Full name", "Work email", "Role", "Supplier company", "Department" - Buttons: "Cancel", "Save user / Send invitation"

**Questions the page asks before an action**

- Deactivate the selected accounts? They will not be able to sign in.
- Reactivate / Deactivate …?

**Notes on the page**

- The person gets an email with a link to set their own password. Nobody else ever knows it.
- These permissions are enforced everywhere. View opens the pages and shows the menu item. Create, Edit and Approve decide which buttons a role sees and which actions the system accepts. A change takes effect at once for every user with that role.
- This person has not set a password yet.

**What each field must hold**

- `f.name: required|string|min:2|max:120`
- `f.email: required`
- `f.role: required`
- `f.department: nullable|string|max:80`

### Activity logs … My activity

Who did what and when. Every business action is recorded and cannot be edited. … What you did in 48Source and when. The record cannot be edited.

**Logs.** Who did what and when.

**What you can do here**

- Search and filter by area and person
- Export

**Tip:** Everyone except the administrator sees only their own activity.

Who did what and when.

- **Address:** `/logs`
- **Where to find it:** Administrator: System > Logs; Buyer: Records > Activity logs; Supplier: Records > Activity logs; Seller: Records > Activity logs; Supplier field worker: My work > My activity
- **Table columns:** "When", "User", "Area", "Event", "Record"
- **Search box:** "Search action, person or record"

**When there is nothing to show**

- Nothing recorded yet: Actions appear here as people work.

## How to

### Edit user … Invite user

1. Open Users & roles (People > Users & roles).
2. Fill in: Full name, Work email, Role, Supplier company, Department.
3. Choose "Save user / Send invitation" to finish.

## Messages you may see

- … saved.
- Invitation sent to ….
- A set-password link was sent to ….
- You cannot deactivate your own account.
- This is the last active administrator. Add another one first.
- … is now
- Administrators always keep full control of Users & roles, so nobody can be locked out.

## FAQ

Q: Where do I find Users, roles and activity log?
A: Administrator: menu People > Users & roles. Administrator: menu System > Logs. Buyer: menu Records > Activity logs. Supplier: menu Records > Activity logs. Seller: menu Records > Activity logs. Supplier field worker: menu My work > My activity.

Q: Who has the "view" permission in Users, roles and activity log?
A: Administrator.

Q: Who has the "create" permission in Users, roles and activity log?
A: Administrator.

Q: Who has the "edit" permission in Users, roles and activity log?
A: Administrator.

Q: Who has the "approve" permission in Users, roles and activity log?
A: Administrator.

Q: What can I do on the Users & roles page?
A: You can use these buttons: "Invite user", "Disable", "Resend invitation", "Export", "…… user(s)", "Edit", "Send set-password link", "Reactivate / Deactivate", "Cancel", "Save user / Send invitation".

Q: What does the Users & roles list show?
A: Its columns are: "User", "Role", "Organisation", "Status", "Last active", "Area".

Q: How do I use "Edit user … Invite user"?
A: 1) Open Users & roles (People > Users & roles). 2) Fill in: Full name, Work email, Role, Supplier company, Department. 3) Choose "Save user / Send invitation" to finish.

Q: What does the Activity logs … My activity list show?
A: Its columns are: "When", "User", "Area", "Event", "Record".
