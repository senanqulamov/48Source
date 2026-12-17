# Requisitions

Internal requests to buy something, with their approval status.

- **Module:** Orders & delivery
- **Permission area:** Requisitions

## Who can use it

| Role | View | Create | Edit | Approve |
|---|---|---|---|---|
| Administrator | yes | yes | yes | yes |
| Buyer | yes | yes | yes | yes |
| Supplier | no | no | no | no |
| Seller | no | no | no | no |
| Market worker | no | no | no | no |
| Supplier field worker | no | no | no | no |

## Pages

### Purchase requisitions

Anyone can ask for something to be bought. The request is approved along a chain set by its amount, and then turned into a request for quotation.

**Requisitions.** Internal requests to buy something, with their approval status.

**What you can do here**

- Create, save as draft, submit for approval
- Approve or reject requisitions waiting for you
- Convert an approved requisition to a request for quotation

**Tip:** The black band at the top shows totals: drafts, waiting, approved.

Internal requests to buy. They pass an approval chain before becoming a request for quotation.

- **Address:** `/requisitions`
- **Where to find it:** Administrator: Buy > Requisitions; Buyer: Sourcing > Requisitions
- **Permission area:** Requisitions (view)
- **Figures at the top:** "Waiting for my approval", "In approval (across all approvers)", "Approved, not yet ordered (ready to source)", "Rejected this month (with a reason recorded)"
- **Table columns:** "Reference", "Title", "Requester", "Status", "Approval", "Estimated", "Needed by", "Created"
- **Search box:** "Search reference, title or requester"
- **Buttons:** "New requisition"

**When there is nothing to show**

- No requisitions yet: Raise a requisition when a team needs something bought.

### Edit  … New requisition

Say what is needed and why. The estimated total decides who has to approve it.

- **Address:** `/requisitions/create`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Requisitions (view), Requisitions (create)
- **Table columns:** "#", "Item", "Quantity", "Unit", "Est. unit price"
- **Buttons:** "Discard", "Add item", "Remove item …", "Save draft", "Submit for approval"
- **Sections on the page:** "What is needed", "Items - Estimated prices are optional but decide the approval chain", "Approval chain - From the estimated total"
- **Fields:** "Title", "Category", "Needed by", "Why it is needed"
- **Choices offered in lists:** "No category", "Choose / None", "… - …", "None"

**Notes on the page**

- Nobody approves their own requisition.

### Requisition

- **Address:** `/requisitions/{number}`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Requisitions (view)
- **Table columns:** "Item", "Quantity", "Est. unit price", "Est. total"
- **Buttons:** "Edit", "Submit for approval", "Reject", "Approve", "Create RFQ", "Cancel", "Open …", "Not yet", "Keep it", "Cancel requisition"
- **Sections on the page:** "Why it is needed", "Items", "Approval chain - Built when the requisition is submitted", "History"
- **Fields:** "Comment", "Reason"

**Windows and side panels**

- Window "Approve this requisition?" - Opened with: "Approve" - Fields: "Comment" - Buttons: "Not yet", "Approve"
- Window "Reject this requisition?" - Opened with: "Reject" - Fields: "Reason" - Buttons: "Keep it", "Reject"
- Window "Cancel this requisition?" - Opened with: "Cancel" - Buttons: "Keep it", "Cancel requisition"

**Notes on the page**

- …. …

### Edit  … New requisition

Say what is needed and why. The estimated total decides who has to approve it.

- **Address:** `/requisitions/{number}/edit`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Requisitions (view), Requisitions (edit)
- **Table columns:** "#", "Item", "Quantity", "Unit", "Est. unit price"
- **Buttons:** "Discard", "Add item", "Remove item …", "Save draft", "Submit for approval"
- **Sections on the page:** "What is needed", "Items - Estimated prices are optional but decide the approval chain", "Approval chain - From the estimated total"
- **Fields:** "Title", "Category", "Needed by", "Why it is needed"
- **Choices offered in lists:** "No category", "Choose / None", "… - …", "None"

**Notes on the page**

- Nobody approves their own requisition.

## How to

### From a need to a request for quotation

Someone in the company needs something. A requisition says what and why, gets approved, and becomes a request for quotation.

1. **Buyer:** Open Requisitions and choose New requisition. Enter a title, the reason, and the items with quantities. Estimated prices are optional, but they decide who must approve.
2. **Buyer:** If your company uses cost centres, choose a cost centre and a project on each line. They travel with the line to the request and then to the order.
3. **Buyer:** Choose Submit for approval. The approval chain is built from the estimated total.
4. **Approver:** Procurement review approves or rejects with a comment. Above the limit shown below, the Head of procurement approves as a second step. Nobody approves their own requisition.
5. **Buyer:** On the approved requisition choose Convert to RFQ. The items are copied into a new draft request.

**Good to know**

- A rejected requisition can be corrected and submitted again.
- Approvers are reminded when a requisition waits longer than the time set in the SLA rules.

### Approve this requisition?

1. Open Requisition.
2. Choose "Approve".
3. Fill in: Comment.
4. Choose "Approve" to finish.

### Reject this requisition?

1. Open Requisition.
2. Choose "Reject".
3. Fill in: Reason.
4. Choose "Reject" to finish.

## Statuses

**Requisition**

- **Draft**: Not yet submitted.
- **Awaiting approval**: With an approver.
- **Approved**: Can be converted to a request.
- **Rejected**: Sent back with a comment.
- **Converted to RFQ**: A request was created from it.
- **Cancelled**: Stopped by the requester.

Code in the system: `approved`, `converted`, `draft`

## Rules the system enforces

- Only a draft requisition can be edited.
- Only the requester can edit this requisition.
- Give the requisition a title.
- Item … needs a name.
- Item … has a quantity or price that is not a number.
- Item … needs a quantity above zero.
- Item … cannot have a negative price.
- Item …:
- Add at least one item.
- This requisition was already submitted.
- Only the requester can submit this requisition.
- Add at least one item before submitting.
- Choose a cost centre for:
- This requisition is not waiting for approval.
- You cannot approve your own requisition. Another approver has to decide.
- This step is waiting for another approver.
- Say why the requisition is rejected, in at least 5 characters.
- Only an approved requisition can become a request for quotation.
- Only a draft or pending requisition can be cancelled.
- Only the requester can cancel this requisition.

## FAQ

Q: Where do I find Requisitions?
A: Administrator: menu Buy > Requisitions. Buyer: menu Sourcing > Requisitions.

Q: Who has the "view" permission in Requisitions?
A: Administrator, Buyer.

Q: Who has the "create" permission in Requisitions?
A: Administrator, Buyer.

Q: Who has the "edit" permission in Requisitions?
A: Administrator, Buyer.

Q: Who has the "approve" permission in Requisitions?
A: Administrator, Buyer.

Q: What can I do on the Purchase requisitions page?
A: You can use these buttons: "New requisition".

Q: What does the Purchase requisitions list show?
A: Its columns are: "Reference", "Title", "Requester", "Status", "Approval", "Estimated", "Needed by", "Created".

Q: What can I do on the Edit  … New requisition page?
A: You can use these buttons: "Discard", "Add item", "Remove item …", "Save draft", "Submit for approval".

Q: What does the Edit  … New requisition list show?
A: Its columns are: "#", "Item", "Quantity", "Unit", "Est. unit price".

Q: What can I do on the Requisition page?
A: You can use these buttons: "Edit", "Submit for approval", "Reject", "Approve", "Create RFQ", "Cancel", "Open …", "Not yet", "Keep it", "Cancel requisition".

Q: What does the Requisition list show?
A: Its columns are: "Item", "Quantity", "Est. unit price", "Est. total".

Q: How do I use "Approve this requisition?"?
A: 1) Open Requisition. 2) Choose "Approve". 3) Fill in: Comment. 4) Choose "Approve" to finish.

Q: How do I use "Reject this requisition?"?
A: 1) Open Requisition. 2) Choose "Reject". 3) Fill in: Reason. 4) Choose "Reject" to finish.

Q: What can I do on the Edit  … New requisition page?
A: You can use these buttons: "Discard", "Add item", "Remove item …", "Save draft", "Submit for approval".

Q: What does the Edit  … New requisition list show?
A: Its columns are: "#", "Item", "Quantity", "Unit", "Est. unit price".

Q: What does the status "Draft" mean for a requisition?
A: Not yet submitted.

Q: What does the status "Awaiting approval" mean for a requisition?
A: With an approver.

Q: What does the status "Approved" mean for a requisition?
A: Can be converted to a request.

Q: What does the status "Rejected" mean for a requisition?
A: Sent back with a comment.

Q: What does the status "Converted to RFQ" mean for a requisition?
A: A request was created from it.

Q: What does the status "Cancelled" mean for a requisition?
A: Stopped by the requester.

Q: Why does my requisition need a second approval?
A: The approval chain follows the estimated total. Above the limit set by your company, the Head of procurement approves after Procurement review.

Q: I cannot approve a requisition.
A: You cannot approve your own requisition, and you can only approve the step that belongs to your role.

Q: Why does the system refuse an action in Requisitions?
A: It refuses when a rule is broken. The messages are: Only a draft requisition can be edited. | Only the requester can edit this requisition. | Give the requisition a title. | Item … needs a name. | Item … has a quantity or price that is not a number. | Item … needs a quantity above zero. | Item … cannot have a negative price. | Item …: | Add at least one item. | This requisition was already submitted. | Only the requester can submit this requisition. | Add at least one item before submitting.
