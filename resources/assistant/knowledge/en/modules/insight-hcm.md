# Workforce

The people of the organisation: where they sit, who they report to, what they may approve and when they are away.

- **Module:** Insight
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

- Workforce has seven pages: Overview, People, Org chart, Time off, Positions & authority, Joining & leaving and Settings.
- An employee has a number, a department, a position, a manager, a site, a kind of employment and contacts. Every employee is a user: a staff account added on the Users page appears in Workforce by itself.
- The org chart is drawn from who reports to whom. People without a manager are listed on the Overview page as needing attention.
- Time off has types such as annual leave, sick leave, unpaid leave and business trip, a balance for each person and a calendar that shows who is away. Public holidays are not counted as days taken.
- A time-off request is approved or declined by the manager of the person or by an administrator. A stand-in can be named for the days away.
- A position has a grade and can carry an approval limit or no limit. A person in the position approves documents up to that amount; a limit set on the person replaces it. Administrators have no limit.
- When an employee joins or leaves, a checklist starts with the usual steps. The steps are ticked on the Joining & leaving page, and the lists of steps are set on the Settings page of Workforce.
- Documents of an employee can be kept with an expiry date. The Overview page lists documents that expire within 30 days or have expired, and probation periods that end within 14 days.

## Pages

### Workforce

The people of the organisation: where they sit, who they report to, what they may approve and when they are away.

**What you can do here**

- Add an employee with a department, a position and a manager
- See the organisation chart and who has no manager
- Request, approve and plan time off on a shared calendar
- Set positions with a grade and an approval limit
- Follow joining and leaving checklists and keep employee documents

**Tip:** An approval limit on a position applies to everybody in it unless the person has a limit of their own.

The workforce: departments, approval authority and leave.

- **Address:** `/workforce`
- **Where to find it:** Administrator: People > Workforce
- **Permission area:** Users & roles (view)
- **Buttons:** "Add employee", "Add from staff accounts", "Add"
- **Sections on the page:** "Needs your attention", "People by department", "Away today", "Joined and left, last 6 months"

**When there is nothing to show**

- No employees yet: Add the first employee, or make a record for every staff account in one step.
- Nothing waits for you: Requests, stand-ins, documents and checklists are all in order.

### People

Every employee with their position, department and manager. Open a person for everything about them.

- **Address:** `/workforce/people`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Users & roles (view)
- **Table columns:** "Employee", "Number", "Position", "Department", "Manager", "Site", "Started", "Status", "Account"
- **Search box:** "Search name, email, position or number"
- **Buttons:** "Add employee"

**When there is nothing to show**

- No employees yet: Add the first employee to start the org chart.

### Add employee

The person, their job and the account they sign in with. Every person in Workforce is a user.

- **Address:** `/workforce/people/create`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Users & roles (create)
- **Buttons:** "Add employee", "Cancel"
- **Sections on the page:** "1. User account", "2. Job", "3. Access"
- **Fields:** "Full name", "Work email", "Work phone", "Mobile", "Emergency contact", "Position", "Department", "Manager", "Site", "Employment", "First day", "Probation", "Own approval limit"
- **Choices offered in lists:** "Choose the position", "Choose the department", "Nobody", "Choose the site", "None", "1 month", "2 months", "3 months", "6 months"

**Notes on the page**

- There are no positions yet. Add positions

### Employee

- **Address:** `/workforce/people/{employee}`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Users & roles (view)
- **Table columns:** "Dates", "Kind", "Working days", "Status", "Decided by", "Stand-in", "Document", "Added", "Valid until"
- **Buttons:** "Message", "Edit", "Add time off", "Cancel departure", "Record departure", "Open", "Open account", "Give an account", "Start", "Earlier year", "Later year", "Decide", "Cancel", "Add document", "Download", "Remove", "Save", "Positions", "Add"
- **Sections on the page:** "Job", "Reporting line", "Contact", "User account", "Away", "Joining checklist … Leaving checklist", "Joining checklist", "The year at a glance", "Requests", "Documents", "What this person may approve", "Stand-in while away", "Employment history"
- **Fields:** "Full name", "Work email", "Work phone", "Mobile", "Emergency contact", "Position", "Department", "Manager", "Site", "Employment", "First day", "Probation until", "Own approval limit", "Kind", "Last day", "Note", "File", "Valid until", "Name", "Who stands in", "Reason", "Last working day", "Existing account", "Role of the new account"
- **Choices offered in lists:** "None", "Nobody", "Choose a person", "Create a new account", "… (…)"

**Windows and side panels**

- Window "Edit employee" - Fields: "Full name", "Work email", "Work phone", "Mobile", "Emergency contact", "Position", "Department", "Manager", "Site", "Employment", "First day", "Probation until", "Own approval limit" - Buttons: "Cancel", "Save"
- Window "Add time off" - Fields: "Kind", "First day", "Last day", "Note" - Buttons: "Cancel", "Save"
- Window "Add document" - Fields: "File", "Kind", "Valid until", "Name" - Buttons: "Cancel", "Add document"
- Window "Add a stand-in" - Fields: "Who stands in", "First day", "Last day", "Reason" - Buttons: "Cancel", "Save"
- Window "Record departure" - Fields: "Last working day", "Reason" - Buttons: "Cancel", "Record departure"
- Window "Give an account" - Fields: "Existing account", "Role of the new account" - Buttons: "Cancel", "Save"

**When there is nothing to show**

- No time off yet: Requests and recorded absences appear here.
- No documents yet: Add the contract, certificates and other papers of this person.

**Questions the page asks before an action**

- Cancel the departure of this person?
- Cancel this time off?
- Remove this document? The file is deleted.
- Remove this stand-in?

**Notes on the page**

- Last working day … · …. After that day the person leaves the workforce and the account is closed. Open the checklist
- (! $e->user)This person has no account, so they approve nothing. (! $approver)The role of the account does not approve documents. The limit applies once it does. Which documents they approve comes from the role …. A document above the limit waits for somebody with a higher limit or an administrator.
- Identity and medical documents are opened only by people with Approve on Users & roles.

**What each field must hold**

- `file: required|file|mimes:`
- `doc.kind: required|in:`
- `doc.name: nullable|string|max:160`
- `doc.valid_until: nullable|date`

### Org chart

Departments and who reports to whom. It is drawn from the manager of each person, so it is never out of date.

- **Address:** `/workforce/org`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Users & roles (view)
- **Table columns:** "Department", "Part of", "Head", "People", "Cost centre", "Away today"
- **Buttons:** "New department", "Open all", "Close all", "Open People", "Edit", "Delete", "Cancel", "Save"
- **Sections on the page:** "Reporting lines", "Departments"
- **Fields:** "Name", "Part of", "Head", "Cost centre"
- **Choices offered in lists:** "Nothing", "Nobody", "None", "… …"

**Windows and side panels**

- Window "Edit department … New department" - Fields: "Name", "Part of", "Head", "Cost centre" - Buttons: "Delete", "Cancel", "Save"

**When there is nothing to show**

- No reporting lines yet: Set the manager of each person and the chart draws itself.
- No departments yet: Add the departments, then put people in them.

**Questions the page asks before an action**

- Delete this department? This cannot be undone.

**Notes on the page**

- … people have no manager and lead nobody, so they are not in the chart. Show them

### Time off

Requests that wait, who is away, and what each absence means for approvals.

- **Address:** `/workforce/time-off`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Users & roles (view)
- **Buttons:** "Add time off", "Earlier", "Today", "Later", "Decline", "Approve", "Cancel", "Save"
- **Sections on the page:** "Waiting for a decision"
- **Fields:** "Reason", "Person", "Kind", "First day", "Last day", "Note"
- **Choices offered in lists:** "People who are away", "Choose the stand-in", "Choose the person", "… ($emp->position) (…)"

**Windows and side panels**

- Window "Decline the request" - Fields: "Reason" - Buttons: "Cancel", "Decline"
- Window "Add time off" - Fields: "Person", "Kind", "First day", "Last day", "Note" - Buttons: "Cancel", "Save"

**When there is nothing to show**

- Nothing waits: New requests appear here with what each absence means for the team.

**Notes on the page**

- This person approves documents. … wait for them now. ($in['standIn'])Stand-in: …. No stand-in is set for these days.
- Away on the same days in this team: ….

### Positions & authority

Each position carries an approval limit. A person gets it with the position, so limits follow the org chart and not a list of names.

- **Address:** `/workforce/positions`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Users & roles (view)
- **Table columns:** "Position", "Grade", "People", "Approval limit"
- **Buttons:** "New position", "Edit", "Add", "Remove", "Set", "Delete", "Cancel", "Save"
- **Sections on the page:** "Positions", "Stand-ins, now and coming", "Away with no stand-in"
- **Fields:** "Name", "Grade", "Approval limit", "Who is away", "Who stands in", "First day", "Last day", "Reason"
- **Choices offered in lists:** "Choose a person"

**Windows and side panels**

- Window "Edit position … New position" - Fields: "Name", "Grade", "Approval limit" - Buttons: "Delete", "Cancel", "Save"
- Window "Add a stand-in" - Fields: "Who is away", "Who stands in", "First day", "Last day", "Reason" - Buttons: "Cancel", "Save"

**When there is nothing to show**

- No positions yet: Add the positions of the organisation with the amount each may approve.
- Everybody is covered: Approvers who are away today all have a stand-in.

**Questions the page asks before an action**

- Remove this stand-in?
- Delete this position? This cannot be undone.

### Joining & leaving

A checklist for each person who starts or leaves, so that accounts, handovers and equipment are not forgotten.

- **Address:** `/workforce/joining`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Users & roles (view)
- **Buttons:** "Joining steps", "Leaving steps", "Start", "Remove", "Add a step", "Cancel", "Save"

**Windows and side panels**

- Window "Joining steps … Leaving steps" - Buttons: "Remove", "Add a step", "Cancel", "Save"

### Workforce settings

Kinds of time off, the working week and the days nobody works.

- **Address:** `/workforce/settings`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Users & roles (view)
- **Table columns:** "Kind", "Days a year", "Paid", "Needs approval", "Carries over"
- **Buttons:** "Add", "Edit", "Save", "Remove", "Delete", "Cancel"
- **Sections on the page:** "Kinds of time off", "Working week", "Days nobody works"
- **Fields:** "Name", "Days a year", "Carries over", "First day", "Last day"

**Windows and side panels**

- Window "Edit the kind of time off … New kind of time off" - Fields: "Name", "Days a year", "Carries over" - Buttons: "Delete", "Cancel", "Save"
- Window "Add a day nobody works" - Fields: "Name", "First day", "Last day" - Buttons: "Cancel", "Save"

**Questions the page asks before an action**

- Remove this day?
- Delete this kind of time off?

## How to

### Edit employee

1. Open Employee.
2. Fill in: Full name, Work email, Work phone, Mobile, Emergency contact, Position, Department, Manager, Site, Employment, First day, Probation until, Own approval limit.
3. Choose "Save" to finish.

### Add time off

1. Open Employee.
2. Fill in: Kind, First day, Last day, Note.
3. Choose "Save" to finish.

### Add document

1. Open Employee.
2. Fill in: File, Kind, Valid until, Name.
3. Choose "Add document" to finish.

### Add a stand-in

1. Open Employee.
2. Fill in: Who stands in, First day, Last day, Reason.
3. Choose "Save" to finish.

### Record departure

1. Open Employee.
2. Fill in: Last working day, Reason.
3. Choose "Record departure" to finish.

### Give an account

1. Open Employee.
2. Fill in: Existing account, Role of the new account.
3. Choose "Save" to finish.

### Edit department … New department

1. Open Org chart.
2. Fill in: Name, Part of, Head, Cost centre.
3. Choose "Save" to finish.

### Decline the request

1. Open Time off.
2. Fill in: Reason.
3. Choose "Decline" to finish.

### Add time off

1. Open Time off.
2. Fill in: Person, Kind, First day, Last day, Note.
3. Choose "Save" to finish.

### Edit position … New position

1. Open Positions & authority.
2. Fill in: Name, Grade, Approval limit.
3. Choose "Save" to finish.

### Add a stand-in

1. Open Positions & authority.
2. Fill in: Who is away, Who stands in, First day, Last day, Reason.
3. Choose "Save" to finish.

### Edit the kind of time off … New kind of time off

1. Open Workforce settings.
2. Fill in: Name, Days a year, Carries over.
3. Choose "Save" to finish.

### Add a day nobody works

1. Open Workforce settings.
2. Fill in: Name, First day, Last day.
3. Choose "Save" to finish.

## Statuses

Code in the system: `active`, `approved`, `pending`

## Rules the system enforces

- An account needs the work email of the person.
- A user account with this email already exists. That person is already in Workforce, or gets there from the Users page.
- Choose the role of the account.
- The approval limit is not a valid amount.
- This employee already has an account.
- Choose an account that belongs to no employee yet.
- A user account with this email already exists. Choose it from the list instead.
- Give the kind of time off a name.
- A kind of time off with this name already exists.
- Days a year is a number from 1 to 366, or empty for no limit.
- Time off of this kind exists. Switch the kind off instead of deleting it.
- Give the day a name.
- Give the first and the last day. The last day cannot be before the first.
- An employee needs a name.
- The work email is not a valid address.
- Another employee already has this work email.
- The … is not a valid date.
- Probation cannot end before the first day.
- Choose a manager who works here.
- This would make a circle: the manager you chose reports to this person.
- This person has already left.
- Give the last working day. It cannot be before the first day.
- Say why the person leaves.
- No departure is recorded for this person.
- Give the department a name.
- A department with this name already exists.
- A department cannot be part of itself.
- People still work in this department. Move them first.
- Other departments are part of this one. Move them first.
- Give the position a name.
- A position with this name already exists.
- The grade is a number from 1 to 20.
- People still hold this position. Give them another one first.
- Choose the kind of time off.
- This person has left the organisation.
- Time off cannot be longer than a year.
- There is no working day between these dates.
- This person already has time off on these dates.
- Not enough days left:
- This request was already decided.
- Say why the request is declined.
- Not enough days left: {…[
- This person approves documents. Choose who stands in while they are away.
- Only time off that is waiting or still to come can be cancelled.
- Choose joining or leaving.
- The system ticks this step itself when it is done.

## Messages you may see

- Document added.
- Document removed.
- Approval limit saved.
- The joining checklist was started.
- At least one day has to be a working day.
- Working week saved. Time off asked for from now on is counted with it.
- Saved.
- Use up to 8 letters, digits or dashes.
- Saved. The next employee gets a number that starts with it.
- Removed.

## FAQ

Q: Where do I find Workforce?
A: Administrator: menu People > Workforce.

Q: Who has the "view" permission in Workforce?
A: Administrator.

Q: Who has the "create" permission in Workforce?
A: Administrator.

Q: Who has the "edit" permission in Workforce?
A: Administrator.

Q: Who has the "approve" permission in Workforce?
A: Administrator.

Q: What can I do on the Workforce page?
A: You can use these buttons: "Add employee", "Add from staff accounts", "Add".

Q: What can I do on the People page?
A: You can use these buttons: "Add employee".

Q: What does the People list show?
A: Its columns are: "Employee", "Number", "Position", "Department", "Manager", "Site", "Started", "Status", "Account".

Q: What can I do on the Add employee page?
A: You can use these buttons: "Add employee", "Cancel".

Q: What can I do on the Employee page?
A: You can use these buttons: "Message", "Edit", "Add time off", "Cancel departure", "Record departure", "Open", "Open account", "Give an account", "Start", "Earlier year", "Later year", "Decide", "Cancel", "Add document", "Download", "Remove", "Save", "Positions", "Add".

Q: What does the Employee list show?
A: Its columns are: "Dates", "Kind", "Working days", "Status", "Decided by", "Stand-in", "Document", "Added", "Valid until".

Q: How do I use "Edit employee"?
A: 1) Open Employee. 2) Fill in: Full name, Work email, Work phone, Mobile, Emergency contact, Position, Department, Manager, Site, Employment, First day, Probation until, Own approval limit. 3) Choose "Save" to finish.

Q: How do I use "Add time off"?
A: 1) Open Employee. 2) Fill in: Kind, First day, Last day, Note. 3) Choose "Save" to finish.

Q: How do I use "Add document"?
A: 1) Open Employee. 2) Fill in: File, Kind, Valid until, Name. 3) Choose "Add document" to finish.

Q: How do I use "Add a stand-in"?
A: 1) Open Employee. 2) Fill in: Who stands in, First day, Last day, Reason. 3) Choose "Save" to finish.

Q: How do I use "Record departure"?
A: 1) Open Employee. 2) Fill in: Last working day, Reason. 3) Choose "Record departure" to finish.

Q: How do I use "Give an account"?
A: 1) Open Employee. 2) Fill in: Existing account, Role of the new account. 3) Choose "Save" to finish.

Q: What can I do on the Org chart page?
A: You can use these buttons: "New department", "Open all", "Close all", "Open People", "Edit", "Delete", "Cancel", "Save".

Q: What does the Org chart list show?
A: Its columns are: "Department", "Part of", "Head", "People", "Cost centre", "Away today".

Q: How do I use "Edit department … New department"?
A: 1) Open Org chart. 2) Fill in: Name, Part of, Head, Cost centre. 3) Choose "Save" to finish.

Q: What can I do on the Time off page?
A: You can use these buttons: "Add time off", "Earlier", "Today", "Later", "Decline", "Approve", "Cancel", "Save".

Q: How do I use "Decline the request"?
A: 1) Open Time off. 2) Fill in: Reason. 3) Choose "Decline" to finish.

Q: How do I use "Add time off"?
A: 1) Open Time off. 2) Fill in: Person, Kind, First day, Last day, Note. 3) Choose "Save" to finish.

Q: What can I do on the Positions & authority page?
A: You can use these buttons: "New position", "Edit", "Add", "Remove", "Set", "Delete", "Cancel", "Save".

Q: What does the Positions & authority list show?
A: Its columns are: "Position", "Grade", "People", "Approval limit".

Q: How do I use "Edit position … New position"?
A: 1) Open Positions & authority. 2) Fill in: Name, Grade, Approval limit. 3) Choose "Save" to finish.

Q: How do I use "Add a stand-in"?
A: 1) Open Positions & authority. 2) Fill in: Who is away, Who stands in, First day, Last day, Reason. 3) Choose "Save" to finish.

Q: What can I do on the Joining & leaving page?
A: You can use these buttons: "Joining steps", "Leaving steps", "Start", "Remove", "Add a step", "Cancel", "Save".

Q: What can I do on the Workforce settings page?
A: You can use these buttons: "Add", "Edit", "Save", "Remove", "Delete", "Cancel".

Q: What does the Workforce settings list show?
A: Its columns are: "Kind", "Days a year", "Paid", "Needs approval", "Carries over".

Q: How do I use "Edit the kind of time off … New kind of time off"?
A: 1) Open Workforce settings. 2) Fill in: Name, Days a year, Carries over. 3) Choose "Save" to finish.

Q: How do I use "Add a day nobody works"?
A: 1) Open Workforce settings. 2) Fill in: Name, First day, Last day. 3) Choose "Save" to finish.

Q: How do I request or approve time off?
A: Open Workforce, Time off, and choose New request: the person, the type and the dates. The page shows the balance and who else is away. The manager of the person or an administrator approves or declines it on the same page.

Q: What does the approval limit of a position do?
A: A position can carry an approval limit. A person in that position approves documents up to that amount. A limit set on the person replaces the limit of the position. Administrators have no limit.

Q: What happens in Workforce when an employee joins or leaves?
A: A checklist starts with the usual steps, such as creating the account or handing over open documents. Open Workforce, Joining & leaving to tick the steps. The steps of both checklists are set under Workforce, Settings.

Q: Why does the system refuse an action in Workforce?
A: It refuses when a rule is broken. The messages are: An account needs the work email of the person. | A user account with this email already exists. That person is already in Workforce, or gets there from the Users page. | Choose the role of the account. | The approval limit is not a valid amount. | This employee already has an account. | Choose an account that belongs to no employee yet. | A user account with this email already exists. Choose it from the list instead. | Give the kind of time off a name. | A kind of time off with this name already exists. | Days a year is a number from 1 to 366, or empty for no limit. | Time off of this kind exists. Switch the kind off instead of deleting it. | Give the day a name.

Q: How do I add an employee?
A: Open Workforce, People and press Add employee. First the user account, then the company, the department and the position, then the access. The role comes from the position. The person gets an invitation to set a password.

Q: Where is the role Buyer?
A: There is no single buyer role any more. Company people have the role of their position: Company director, Head of department, Procurement specialist, Finance, Storekeeper, Field worker or Employee.

Q: How do I change what somebody may do?
A: Change their position in Workforce, or the role of that position under Positions & authority, or the permissions of the role under Workforce, Roles. For one person only, open their account and add an exception.

Q: Why does the list behind Give show only a few people?
A: A step can be given only to somebody whose role does that job, in the company that buys or in the holding. A financial review is offered to Finance, a receipt to storekeepers, sourcing to procurement. Which steps a role can be given is set under Workforce, Roles.
