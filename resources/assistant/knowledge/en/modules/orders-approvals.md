# My work

This page was called Approvals before. It lists the documents that wait for your approval and the purchase steps that are yours, and it holds Who does what, the approval rules and the stand-ins.

Orders, contracts, contract amendments and invoices that wait for a decision, and the rules behind them.

- **Module:** Orders & delivery
- **Permission area:** System settings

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

### My work

Purchase orders, contracts and invoices that need a second pair of eyes before they go out. The rules say which document, from which amount, needs whom.

Orders, contracts, contract amendments and invoices that wait for a decision, and the rules behind them.

**What you can do here**

- Approve or reject what waits for you
- See what you sent and how far it is
- Name a stand-in while you are away
- Administrator: set the rules

**Tip:** The document itself also shows its approval steps.

Orders, contracts and invoices waiting for approval, the rules and the stand-ins.

- **Address:** `/approvals`
- **Where to find it:** Administrator: Buy > My work; Buyer: Sourcing > My work
- **Figures at the top:** "Waiting for me", "Sent by me, still open", "Approved this month (steps)", "Active rules"
- **Table columns:** "Step", "Decided", "Rejected", "Average time", "Waiting", "Approver", "Document", "What", "Supplier", "Amount", "Sent by", "Sent", "Status", "From amount", "Approved by", "Who", "Stand-in", "From", "Until", "Reason"
- **Search box:** "Search document, supplier or step"
- **Buttons:** "Add rule", "Add stand-in", "Add the usual rules", "Add step", "Edit", "Switch off / Switch on", "Delete rule", "Remove stand-in", "Open document", "Reject", "Approve", "Cancel", "Save"
- **Sections on the page:** "Decisions per week - Last 8 weeks", "Waiting now, by age", "By step - Slowest first", "By approver - Decisions in the last 90 days", "Stand-ins - While an approver is away, the stand-in decides in their place"
- **Fields:** "Comment", "Document", "From amount", "Name of the step", "Approved by", "Approver who is away", "Stand-in", "First day", "Last day", "Reason"
- **Choices offered in lists:** "Choose a person"

**Windows and side panels**

- Window "Edit approval rule … Add approval rule" - Fields: "Document", "From amount", "Name of the step", "Approved by" - Buttons: "Cancel", "Save"
- Window "Add stand-in" - Fields: "Approver who is away", "Stand-in", "First day", "Last day", "Reason" - Buttons: "Cancel", "Save"

**When there is nothing to show**

- No decisions yet: Steps appear here once documents are approved or rejected.
- Nothing is waiting for you: When a document reaches a step you approve, it is listed here and you are told.
- You have not sent anything for approval: Open a draft order, a draft contract or an invoice and choose Send for approval.
- No approvals yet: Add a rule on the Rules tab. Documents that match it then need approval.
- No approval rules yet: Without a rule, orders are issued, contracts activated and invoices approved by the buyer alone, as before.
- Nobody is standing in: Add a stand-in before you go on leave, so approvals do not wait for you.

**Questions the page asks before an action**

- Delete this approval rule?
- Remove this stand-in?

**Notes on the page**

- Requisitions waiting for your approval: …. Open requisitions
- A document passes every active step whose amount it reaches, lowest amount first. Nobody approves what they sent themselves. Buyers need the Approve permission on the document type; administrators always have it.
- Does not match the order: ((array) $doc->issues as $issue)…

## How to

### Approval of orders, contracts and invoices

An administrator sets rules: which document, from which amount, who approves. A document that falls under a rule waits until every step is approved.

1. **Administrator:** Open My work, tab Who does what, and add an approval rule: the document, the amount it starts from, who approves and the name of the step.
2. **Buyer:** On the order, contract, contract amendment or invoice choose Send for approval. You can add a note for the approvers.
3. **Approver:** Open My work, read the document and approve or reject. A rejection needs a reason. Nobody approves their own document.
4. **Buyer:** When every step is approved, issue the order, activate the contract, put the amendment in force or approve the invoice as usual.

**Good to know**

- When the amount changes after approval, the approval is void and the document is sent again.
- An approver who is away names a stand-in for a period on the My work page.
- Without rules nothing changes: documents move as before.

### Edit approval rule … Add approval rule

1. Open My work (Buy > My work).
2. Fill in: Document, From amount, Name of the step, Approved by.
3. Choose "Save" to finish.

### Add stand-in

1. Open My work (Buy > My work).
2. Fill in: Approver who is away, Stand-in, First day, Last day, Reason.
3. Choose "Save" to finish.

## Statuses

Code in the system: `approved`, `pending`

## Rules the system enforces

- It is too late to ask for approval of this document.
- No approval is needed for this document.
- This invoice does not match. Explain why it should be paid anyway, in at least 15 characters.
- Choose a cost centre before sending the order for approval. Missing on:
- This step was already decided.
- You cannot approve what you sent for approval yourself. Another approver has to decide.
- This step is waiting for another approver.
- Say why it is rejected, in at least 5 characters.
- The document has moved on and can no longer be decided.
- Only an administrator can change approval rules.
- Choose the document the rule is for.
- Choose who approves.
- Name the step in 3 to 80 characters, for example
- The amount is not a number, or is below zero.
- There are rules already. Change them one by one.
- Choose an active buyer or administrator as the stand-in.
- The stand-in has to be another person.
- Give the first and the last day. The last day cannot be before the first.
- The last day is already in the past.
- You can remove only your own stand-in.

## Messages you may see

- Rule deleted. Approvals already sent keep their steps.

## FAQ

Q: Where do I find Approvals?
A: Administrator: menu Buy > My work. Buyer: menu Sourcing > My work.

Q: Who has the "view" permission in Approvals?
A: Administrator.

Q: Who has the "create" permission in Approvals?
A: Administrator.

Q: Who has the "edit" permission in Approvals?
A: Administrator.

Q: Who has the "approve" permission in Approvals?
A: Administrator.

Q: What can I do on the Approvals page?
A: You can use these buttons: "Add rule", "Add stand-in", "Add the usual rules", "Add step", "Edit", "Switch off / Switch on", "Delete rule", "Remove stand-in", "Open document", "Reject", "Approve", "Cancel", "Save".

Q: What does the Approvals list show?
A: Its columns are: "Step", "Decided", "Rejected", "Average time", "Waiting", "Approver", "Document", "What", "Supplier", "Amount", "Sent by", "Sent", "Status", "From amount", "Approved by", "Who", "Stand-in", "From", "Until", "Reason".

Q: How do I use "Edit approval rule … Add approval rule"?
A: 1) Open My work (Buy > My work). 2) Fill in: Document, From amount, Name of the step, Approved by. 3) Choose "Save" to finish.

Q: How do I use "Add stand-in"?
A: 1) Open My work (Buy > My work). 2) Fill in: Approver who is away, Stand-in, First day, Last day, Reason. 3) Choose "Save" to finish.

Q: How do I change a contract that is already active?
A: Open the contract, tab Amendments, and choose Amend contract. Enter only what changes: the end date, the ceiling, the payment terms or prices. Put the amendment in force; the contract gets a new version and keeps the old values.

Q: An order, contract or invoice says it needs approval. What now?
A: Choose Send for approval on the document. The approvers are told. When every step is approved you can issue the order, activate the contract or approve the invoice. The rules are on the My work page.

Q: Why does the system refuse an action in Approvals?
A: It refuses when a rule is broken. The messages are: It is too late to ask for approval of this document. | No approval is needed for this document. | This invoice does not match. Explain why it should be paid anyway, in at least 15 characters. | Choose a cost centre before sending the order for approval. Missing on: | This step was already decided. | You cannot approve what you sent for approval yourself. Another approver has to decide. | This step is waiting for another approver. | Say why it is rejected, in at least 5 characters. | The document has moved on and can no longer be decided. | Only an administrator can change approval rules. | Choose the document the rule is for. | Choose who approves.
