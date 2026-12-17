# Registration & qualification

Field assessments assigned to you.

- **Module:** Suppliers
- **Permission area:** Field assessments

## Who can use it

| Role | View | Create | Edit | Approve |
|---|---|---|---|---|
| Administrator | yes | yes | yes | yes |
| Buyer | yes | no | no | yes |
| Supplier | yes | yes | yes | no |
| Seller | no | no | no | no |
| Market worker | no | no | no | no |
| Supplier field worker | yes | yes | yes | no |

## Pages

### Field assessments

Site checks you asked suppliers to carry out. Approve them or return them for correction. … Site checks the buyer asked for. Answer the checklist, write the findings and submit.

**Assigned RFQs.** Field assessments assigned to you.

**What you can do here**

- Open an assessment, record findings, submit

Site checks asked by the buyer and carried out by the supplier.

- **Address:** `/assessments`
- **Where to find it:** Supplier field worker: My work > Assigned RFQs
- **Permission area:** Field assessments (view)
- **Table columns:** "Reference", "Assessment", "Request", "Assigned to", "Status", "Due"
- **Search box:** "Search reference, title or supplier"

**When there is nothing to show**

- No field assessments yet: Request one from a request for quotation or from a supplier profile. … When a buyer asks for a site check, it appears here.

### Field assessment

- **Address:** `/assessments/{number}`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Field assessments (view)
- **Buttons:** "Save progress", "Submit", "Return for correction", "Approve", "Yes", "No", "Cancel", "Return to supplier"
- **Sections on the page:** "Checklist", "Findings"
- **Fields:** "What was found on site", "What has to be corrected"

**Windows and side panels**

- Window "Return for correction?" - Opened with: "Return for correction" - Fields: "What has to be corrected" - Buttons: "Cancel", "Return to supplier"

**Questions the page asks before an action**

- Approve this assessment?

### Supplier registration

Suppliers that registered and sent the qualification form. Review the answers and documents, then approve, return for changes or reject.

Qualification forms of suppliers that wait for review, and the questions of the form.

**What you can do here**

- Read the answers and files of a supplier
- Approve, or send back with a comment
- Set the questions of the form

Suppliers that sent the qualification form, and the form itself.

- **Address:** `/supplier-registration`
- **Where to find it:** Administrator: Suppliers > Supplier registration; Buyer: Network > Supplier registration
- **Permission area:** Suppliers (view)
- **Tabs:** "Applications"
- **Figures at the top:** "Waiting for review", "Qualified suppliers (passed the form)", "Registered, form not sent (pending suppliers)", "Qualification"
- **Table columns:** "Supplier", "City", "Sent", "Score", "Reviewed by", "Status", "Question", "Section", "Answer", "Weight"
- **Search box:** "Search company, email or city"
- **Buttons:** "Add question", "Add the usual questions", "Move up", "Move down", "Edit", "Switch off / Switch on", "Delete question", "Supplier page", "Fine", "Not fine", "Reject", "Return for changes", "Approve", "Cancel", "Save"
- **Sections on the page:** "Rule", "Questions - In the order the supplier sees them"
- **Fields:** "Note for the supplier", "Question", "Hint under the question", "Section", "Kind of answer", "Choices, one per line", "Weight in the score"

**Windows and side panels**

- Window "Edit question … Add question" - Fields: "Question", "Hint under the question", "Section", "Kind of answer", "Choices, one per line", "Weight in the score" - Buttons: "Cancel", "Save"

**When there is nothing to show**

- No applications yet: When a registered supplier sends the qualification form, it is listed here and you are told.
- The form is empty: Add the questions and documents a new supplier has to give you.

**Questions the page asks before an action**

- Delete this question? Answers already given are kept.

### Qualification

Answer the questions and upload the documents the buyer asks for. 

The form a supplier fills in to be approved.

**What you can do here**

- Answer the questions and upload files
- Save and continue later
- Submit for review

The questions and documents the buyer asks from your company.

- **Address:** `/qualification`
- **Where to find it:** Supplier: Company > Qualification
- **Buttons:** "Save for later", "Send for review"
- **Choices offered in lists:** "Choose", "Yes", "No"

**When there is nothing to show**

- Nothing to fill in: The buyer has not set up a qualification form. Your company is reviewed from its profile.

**Notes on the page**

- Returned for changes. …
- Rejected. …
- Qualified. Your answers were approved….
- Your answers are with the buyer. They cannot be changed while they are reviewed.

**What each field must hold**

- `files.*: nullable|file|mimes:`

## How to

### Field assessments

When prices are not enough, a person checks on site and the result is attached to the request.

1. **Buyer:** On the request page, ask for a field assessment from a supplier.
2. **Supplier:** Assign one of your field workers on the Field workers page.
3. **Field worker:** Open Assigned RFQs, carry out the check and submit the findings.
4. **Buyer:** Read the assessment on the request page, on the Overview and Quotations tabs.

**Good to know**

- The mark "Requires field assessment" is shown on the request. It does not block the award.

### Supplier registration and qualification

A new supplier answers a qualification form. A buyer reviews the answers and files before the supplier is approved.

1. **Administrator:** Open Supplier registration, tab Form, and set the questions: text, yes or no, a choice, or a file.
2. **Supplier:** Open Qualification, answer every required question, upload the files and submit.
3. **Buyer:** Open Supplier registration, read the answers and approve, or send the form back with a comment.
4. **Supplier:** When the form comes back, correct the answers and submit again.

**Good to know**

- While required questions exist, a supplier cannot be made Active before the qualification is approved.

### Return for correction?

1. Open Field assessment.
2. Choose "Return for correction".
3. Fill in: What has to be corrected.
4. Choose "Return to supplier" to finish.

### Edit question … Add question

1. Open Supplier registration (Suppliers > Supplier registration).
2. Fill in: Question, Hint under the question, Section, Kind of answer, Choices, one per line, Weight in the score.
3. Choose "Save" to finish.

## Statuses

**Field assessment**

- **Assigned**: Sent to the supplier. Nobody has started the checklist yet.
- **In progress**: The supplier has saved answers but has not submitted it yet.
- **Submitted**: Sent by the supplier and waiting for the buyer to approve it or return it for correction.
- **Approved**: Accepted by the buyer. Nothing more to do.
- **Rejected**: Returned for correction with a note. The supplier corrects it and submits it again.

Code in the system: `approved`, `draft`, `submitted`

## Rules the system enforces

- Your role cannot change the qualification form.
- Write the question in 5 to 300 characters.
- Choose the kind of answer.
- Give at least two choices, one per line.
- The weight is a number from 0 to 10. Zero means the answer is not scored.
- The form already has questions. Change them one by one.
- This is the form of another company.
- The form was sent and can no longer be changed. You are told if something is missing.
- "…": upload a PDF, JPG or PNG file of up to
- "…" needs a number.
- "…" needs yes or no.
- "…": choose one of the listed answers.
- Still missing:
- There is nothing to send yet.
- Your role cannot review supplier qualifications.
- Only a form that waits for review can be marked.
- Choose approve, return or reject.
- Only a form that waits for review can be decided.
- Tell the supplier what is missing or why, in at least 10 characters.
- Only an active supplier can be asked for a field assessment.
- A field assessment needs a title and at least one checklist point.
- The assessment can only be assigned to a user of that supplier.
- Only the supplier asked for this assessment can fill it in.
- This assessment is assigned to a colleague.
- This assessment was already submitted.
- Answer every checklist point with yes or no before submitting.
- Add a note to explain the "no" on: …
- Write the findings in at least 10 characters.
- Only a submitted assessment can be approved or returned.
- Say what has to be corrected, in at least 10 characters.

## Messages you may see

- Assessment submitted to the buyer.

## FAQ

Q: Where do I find Registration & qualification?
A: Supplier field worker: menu My work > Assigned RFQs. Administrator: menu Suppliers > Supplier registration. Buyer: menu Network > Supplier registration. Supplier: menu Company > Qualification.

Q: Who has the "view" permission in Registration & qualification?
A: Administrator, Buyer, Supplier, Supplier field worker.

Q: Who has the "create" permission in Registration & qualification?
A: Administrator, Supplier, Supplier field worker.

Q: Who has the "edit" permission in Registration & qualification?
A: Administrator, Supplier, Supplier field worker.

Q: Who has the "approve" permission in Registration & qualification?
A: Administrator, Buyer.

Q: What does the Field assessments list show?
A: Its columns are: "Reference", "Assessment", "Request", "Assigned to", "Status", "Due".

Q: What can I do on the Field assessment page?
A: You can use these buttons: "Save progress", "Submit", "Return for correction", "Approve", "Yes", "No", "Cancel", "Return to supplier".

Q: How do I use "Return for correction?"?
A: 1) Open Field assessment. 2) Choose "Return for correction". 3) Fill in: What has to be corrected. 4) Choose "Return to supplier" to finish.

Q: What can I do on the Supplier registration page?
A: You can use these buttons: "Add question", "Add the usual questions", "Move up", "Move down", "Edit", "Switch off / Switch on", "Delete question", "Supplier page", "Fine", "Not fine", "Reject", "Return for changes", "Approve", "Cancel", "Save".

Q: What does the Supplier registration list show?
A: Its columns are: "Supplier", "City", "Sent", "Score", "Reviewed by", "Status", "Question", "Section", "Answer", "Weight".

Q: How do I use "Edit question … Add question"?
A: 1) Open Supplier registration (Suppliers > Supplier registration). 2) Fill in: Question, Hint under the question, Section, Kind of answer, Choices, one per line, Weight in the score. 3) Choose "Save" to finish.

Q: What can I do on the Qualification page?
A: You can use these buttons: "Save for later", "Send for review".

Q: What does the status "Assigned" mean for a field assessment?
A: Sent to the supplier. Nobody has started the checklist yet.

Q: What does the status "In progress" mean for a field assessment?
A: The supplier has saved answers but has not submitted it yet.

Q: What does the status "Submitted" mean for a field assessment?
A: Sent by the supplier and waiting for the buyer to approve it or return it for correction.

Q: What does the status "Approved" mean for a field assessment?
A: Accepted by the buyer. Nothing more to do.

Q: What does the status "Rejected" mean for a field assessment?
A: Returned for correction with a note. The supplier corrects it and submits it again.

Q: Why does the system refuse an action in Registration & qualification?
A: It refuses when a rule is broken. The messages are: Your role cannot change the qualification form. | Write the question in 5 to 300 characters. | Choose the kind of answer. | Give at least two choices, one per line. | The weight is a number from 0 to 10. Zero means the answer is not scored. | The form already has questions. Change them one by one. | This is the form of another company. | The form was sent and can no longer be changed. You are told if something is missing. | "…": upload a PDF, JPG or PNG file of up to | "…" needs a number. | "…" needs yes or no. | "…": choose one of the listed answers.
