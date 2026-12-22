# Users & roles and activity log

Accounts, roles and what each role is allowed to do.

- **Module:** People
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

## How it works

- Users & roles has five pages: Users, Awaiting approval, Roles & permissions, Security policy and Sign-in history.
- A role has permissions for each area of the application: View, Create, Edit, Approve, Export and Delete.
- Besides the built-in roles an administrator can make roles of their own on the Roles & permissions page, and compare two roles; the differences are highlighted.
- One person can get an exception to their role: one permission more or one permission less, set on the page of that person.
- Security policy sets the password rules (shortest password, a symbol, well-known passwords refused, expiry, no reuse of the last passwords), the sign-in code (for which roles, remembering a device), sessions (sign out after no activity, the longest session, one session per person), the lock after wrong passwords, and the rules for registration and invitations.
- Sign-in history lists every sign-in and every failed attempt with its time, device and address. On the page of a person an administrator sees where they are signed in now and can sign them out everywhere.
- A person who registered themself waits on the Awaiting approval page until an administrator approves or rejects them, when the security policy asks for that.
- An account locked after wrong passwords opens again after the time set in the security policy, or at once when an administrator unlocks it.

## Pages

### Users & roles

Everyone who can sign in, what they may do, and how their accounts are protected.

Accounts, roles and what each role is allowed to do.

**What you can do here**

- Add a person in three parts and invite them by email
- Open a person: who they are, what they may do, where they are signed in and what they did
- Approve or reject people who registered themselves
- Deactivate an account and hand its open documents to a colleague
- Set what each role may view and edit, module by module
- Make roles of your own and give one person an exception to their role
- Set the password and sign-in rules and read the sign-in history

**Tip:** Bulk actions: send invitation again, deactivate, export.

Accounts, roles and what each role is allowed to do.

- **Address:** `/users`
- **Where to find it:** Administrator: People > Users & roles
- **Permission area:** Users & roles (view)
- **Table columns:** "User", "Role", "Department", "Status", "2-step", "Last active", "Person", "Registers as", "Company", "Checks", "Registered"
- **Search box:** "Search name, email, phone or department"
- **Buttons:** "Add user", "Send invitation again", "Deactivate", "Export", "Approve", "Ask for more", "Reject", "Cancel", "Send"
- **Fields:** "Reason", "Your question"

**Windows and side panels**

- Window "Reject the registration" - Opened with: "Reject" - Fields: "Reason" - Buttons: "Cancel", "Reject"
- Window "Ask for more" - Opened with: "Ask for more" - Fields: "Your question" - Buttons: "Cancel", "Send"

**When there is nothing to show**

- Nobody is waiting: People who register themselves appear here until an administrator approves or rejects them.

**Questions the page asks before an action**

- Deactivate the selected accounts? They will not be able to sign in.

**Notes on the page**

- Approval of registrations is switched off. People who register can sign in at once. Switch it on under Feature flags.
- Asked before: …

### Roles & permissions

A role is a set of permissions. Change it here and everyone with that role gets the change at once.

- **Address:** `/users/roles`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Users & roles (view)
- **Table columns:** "Area"
- **Buttons:** "Compare roles", "New role", "People", "History", "Copy as new role", "Delete", "Discard", "Save role", "Cancel", "Create role"
- **Fields:** "Name", "Copy from", "Description", "Compare with"
- **Choices offered in lists:** "Choose a role"

**Windows and side panels**

- Window "New role" - Fields: "Name", "Copy from", "Description" - Buttons: "Cancel", "Create role"
- Window "Compare roles" - Opened with: "Compare roles" - Fields: "Compare with"

**When there is nothing to show**

- No difference: Both roles may do exactly the same.

**Questions the page asks before an action**

- Delete this role? This cannot be undone.

### Security policy

The rules every account follows. A change applies from the next sign-in and is written to the log.

- **Address:** `/users/security`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Users & roles (view)
- **Buttons:** "' . e($label) . '", "Discard", "Save policy"
- **Sections on the page:** "Passwords", "Sign-in code", "Sessions and lockout", "Registration and invitations"

**Notes on the page**

- …% of active users sign in with a code.
- … accounts are locked now. Show them

**What each field must hold**

- `p.password_min: required|integer|min:8|max:64`
- `p.password_history: required|integer|min:0|max:24`
- `p.lock_after: required`

### Sign-in history

Every sign-in and every failed try, kept for 12 months.

- **Address:** `/users/sign-ins`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Users & roles (view)
- **Table columns:** "When", "Person", "Result", "Device", "From", "Note"
- **Search box:** "Search person, email, device or address"

**When there is nothing to show**

- No sign-ins recorded yet: They appear here from the next sign-in on.

### Add user

Three short parts on one page. Nothing is sent until you press the button on the right.

- **Address:** `/users/create`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Users & roles (create)
- **Buttons:** "Send invitation / Add user", "Cancel"
- **Sections on the page:** "1 · Person", "2 · Role and access", "3 · Invitation"
- **Fields:** "Full name", "Work email", "Phone", "Language", "Department", "Position", "Supplier company", "Reports to", "Approval limit", "Welcome note"
- **Choices offered in lists:** "English", "Azərbaycanca", "Русский", "Choose the company", "Nobody"

**What each field must hold**

- `f.name: required|string|min:2|max:120`
- `f.email: required`
- `f.phone: nullable|string|max:40`
- `f.locale: required|in:en,az,ru`
- `f.department: nullable|string|max:80`
- `f.position: nullable|string|max:120`
- `f.manager_id: nullable|exists:users,id`
- `f.role: required`
- `f.limit: nullable`
- `f.note: nullable|string|max:500`

### Users Show

- **Address:** `/users/{user}`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Users & roles (view)
- **Tabs:** "Overview", "Access", "Security", "Activity"
- **Table columns:** "Area"
- **Buttons:** "Message", "Edit", "Send invitation again", "Send set-password link", "Reactivate", "Deactivate", "Approve", "Reject", "Change role", "Open the role", "Add exception", "Remove", "Change", "Sign out everywhere", "Sign out", "Unlock", "Turn off", "Send link", "All", "Cancel", "Save", "Save exception"
- **Sections on the page:** "This person registered and waits for approval", "Person", "Account", "Work in 48Source", "Stand-in", "What the role allows", "What this means", "Exceptions for this person", "Approval limit", "Signed in now", "Protection", "Latest sign-ins", "Everything this person did, and everything done to the account"
- **Fields:** "Full name", "Work email", "Phone", "Language", "Department", "Position", "Role", "Supplier company", "Approval limit", "Area", "Permission", "What happens", "Until", "Reason", "Who takes over"
- **Choices offered in lists:** "English", "Azərbaycanca", "Русский", "Choose the company", "Choose the area", "Give it on top of the role", "Take it away from the role", "Choose a colleague"

**Windows and side panels**

- Window "Edit user" - Fields: "Full name", "Work email", "Phone", "Language", "Department", "Position", "Role", "Supplier company", "Approval limit" - Buttons: "Cancel", "Save"
- Window "Add exception" - Fields: "Area", "Permission", "What happens", "Until", "Reason" - Buttons: "Cancel", "Save exception"
- Window "Deactivate the account" - Fields: "Who takes over" - Buttons: "Cancel", "Deactivate"
- Window "Reject the registration" - Opened with: "Reject" - Fields: "Reason" - Buttons: "Cancel", "Reject"

**When there is nothing to show**

- Not signed in anywhere: Devices appear here while the person is signed in.

**Questions the page asks before an action**

- Reactivate this account? The person will be able to sign in again.
- Remove this exception? The role decides again.
- Sign this person out on every device?
- Turn 2-step sign-in off for this person?

**Notes on the page**

- The registration was rejected. … ($u->decider) … ($u->decided_at)…
- The invitation link has expired. Send the invitation again so that the person can set a password.
- Deactivating this account asks who takes over the open documents.
- This person still owns open documents. Choose who takes them over.

**What each field must hold**

- `f.name: required|string|min:2|max:120`
- `f.email: required`
- `f.phone: nullable|string|max:40`
- `f.locale: required|in:en,az,ru`
- `f.department: nullable|string|max:80`
- `f.position: nullable|string|max:120`
- `f.role: required`
- `f.limit: nullable`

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

### Reject the registration

1. Open Users & roles (People > Users & roles).
2. Choose "Reject".
3. Fill in: Reason.
4. Choose "Reject" to finish.

### Ask for more

1. Open Users & roles (People > Users & roles).
2. Choose "Ask for more".
3. Fill in: Your question.
4. Choose "Send" to finish.

### New role

1. Open Roles & permissions.
2. Fill in: Name, Copy from, Description.
3. Choose "Create role" to finish.

### Compare roles

1. Open Roles & permissions.
2. Choose "Compare roles".
3. Fill in: Compare with.

### Edit user

1. Open Users Show.
2. Fill in: Full name, Work email, Phone, Language, Department, Position, Role, Supplier company, Approval limit.
3. Choose "Save" to finish.

### Add exception

1. Open Users Show.
2. Fill in: Area, Permission, What happens, Until, Reason.
3. Choose "Save exception" to finish.

### Deactivate the account

1. Open Users Show.
2. Fill in: Who takes over.
3. Choose "Deactivate" to finish.

### Reject the registration

1. Open Users Show.
2. Choose "Reject".
3. Fill in: Reason.
4. Choose "Reject" to finish.

## Rules the system enforces

- Choose the role to copy from.
- Give the role a name of 2 to 60 letters.
- Another role already has this name.
- People still have this role. Give them another role first.
- This role does not exist any more.
- Choose the area and the permission.
- You cannot change your own permissions.
- Say in a few words why this person is an exception.
- The end date cannot be in the past.

## Messages you may see

- Administrators always keep full control of Users & roles, so nobody can be locked out.
- A built-in role cannot be deleted.
- Nothing was changed.
- The policy was saved. It applies from the next sign-in.
- … saved.
- The exception was removed. The role decides again.
- Invitation sent again to ….
- Only an active or invited account can get a link.
- A set-password link was sent to ….
- To sign yourself out everywhere, use Settings.
- The account is unlocked. The person can sign in now.
- 2-step sign-in is off for …. They can turn it on again in Settings.

## FAQ

Q: Where do I find Users & roles and activity log?
A: Administrator: menu People > Users & roles. Administrator: menu System > Logs. Buyer: menu Records > Activity logs. Supplier: menu Records > Activity logs. Seller: menu Records > Activity logs. Supplier field worker: menu My work > My activity.

Q: Who has the "view" permission in Users & roles and activity log?
A: Administrator.

Q: Who has the "create" permission in Users & roles and activity log?
A: Administrator.

Q: Who has the "edit" permission in Users & roles and activity log?
A: Administrator.

Q: Who has the "approve" permission in Users & roles and activity log?
A: Administrator.

Q: What can I do on the Users & roles page?
A: You can use these buttons: "Add user", "Send invitation again", "Deactivate", "Export", "Approve", "Ask for more", "Reject", "Cancel", "Send".

Q: What does the Users & roles list show?
A: Its columns are: "User", "Role", "Department", "Status", "2-step", "Last active", "Person", "Registers as", "Company", "Checks", "Registered".

Q: How do I use "Reject the registration"?
A: 1) Open Users & roles (People > Users & roles). 2) Choose "Reject". 3) Fill in: Reason. 4) Choose "Reject" to finish.

Q: How do I use "Ask for more"?
A: 1) Open Users & roles (People > Users & roles). 2) Choose "Ask for more". 3) Fill in: Your question. 4) Choose "Send" to finish.

Q: What can I do on the Roles & permissions page?
A: You can use these buttons: "Compare roles", "New role", "People", "History", "Copy as new role", "Delete", "Discard", "Save role", "Cancel", "Create role".

Q: What does the Roles & permissions list show?
A: Its columns are: "Area".

Q: How do I use "New role"?
A: 1) Open Roles & permissions. 2) Fill in: Name, Copy from, Description. 3) Choose "Create role" to finish.

Q: How do I use "Compare roles"?
A: 1) Open Roles & permissions. 2) Choose "Compare roles". 3) Fill in: Compare with.

Q: What can I do on the Security policy page?
A: You can use these buttons: "' . e($label) . '", "Discard", "Save policy".

Q: What does the Sign-in history list show?
A: Its columns are: "When", "Person", "Result", "Device", "From", "Note".

Q: What can I do on the Add user page?
A: You can use these buttons: "Send invitation / Add user", "Cancel".

Q: What can I do on the Users Show page?
A: You can use these buttons: "Message", "Edit", "Send invitation again", "Send set-password link", "Reactivate", "Deactivate", "Approve", "Reject", "Change role", "Open the role", "Add exception", "Remove", "Change", "Sign out everywhere", "Sign out", "Unlock", "Turn off", "Send link", "All", "Cancel", "Save", "Save exception".

Q: What does the Users Show list show?
A: Its columns are: "Area".

Q: How do I use "Edit user"?
A: 1) Open Users Show. 2) Fill in: Full name, Work email, Phone, Language, Department, Position, Role, Supplier company, Approval limit. 3) Choose "Save" to finish.

Q: How do I use "Add exception"?
A: 1) Open Users Show. 2) Fill in: Area, Permission, What happens, Until, Reason. 3) Choose "Save exception" to finish.

Q: How do I use "Deactivate the account"?
A: 1) Open Users Show. 2) Fill in: Who takes over. 3) Choose "Deactivate" to finish.

Q: How do I use "Reject the registration"?
A: 1) Open Users Show. 2) Choose "Reject". 3) Fill in: Reason. 4) Choose "Reject" to finish.

Q: What does the Activity logs … My activity list show?
A: Its columns are: "When", "User", "Area", "Event", "Record".

Q: How do I add a new user or change what a role may do?
A: Open Users & roles. Add the person with a role, or open the Roles & permissions tab and tick what each role may view, create, edit and approve.

Q: How do I give one person more or less access than their role?
A: Open Users & roles, open the person and add an exception under Exceptions. An exception gives or takes one permission for that person only. For several people make a role of your own on the Roles & permissions page.

Q: How do I set the password rules or a sign-in code for everybody?
A: Open Users & roles, Security policy. There you set the shortest password, when it expires, when an account locks after wrong passwords, how long a session lasts and which roles need a code at sign-in.

Q: Where do I see who signed in and from where?
A: Open Users & roles, Sign-in history. Every sign-in and every failed attempt is listed with its time, device and address. Open a person to see where they are signed in now and to sign them out everywhere.

Q: Why does the system refuse an action in Users & roles and activity log?
A: It refuses when a rule is broken. The messages are: Choose the role to copy from. | Give the role a name of 2 to 60 letters. | Another role already has this name. | People still have this role. Give them another role first. | This role does not exist any more. | Choose the area and the permission. | You cannot change your own permissions. | Say in a few words why this person is an exception. | The end date cannot be in the past.

Q: Why can I not find Add user on the Users page?
A: The Users & roles page shows every account but adds nobody. People are added in their module: employees in Workforce, supplier users in Suppliers, sellers and store staff under Markets & stores.

Q: How does somebody become an administrator?
A: An administrator or the owner opens the page of a company person and presses Give admin rights. The first administrator is created when the system is set up. Nobody can be added as an administrator directly.

Q: Who is the owner of the organisation?
A: The person who controls the application for the holding. The mark is shown on the page of the person. An owner can name another owner, and the last owner cannot be removed.

Q: How do I change what somebody may do?
A: Change their position in Workforce, or the role of that position under Positions & authority, or the permissions of the role under Workforce, Roles. For one person only, open their account and add an exception.
