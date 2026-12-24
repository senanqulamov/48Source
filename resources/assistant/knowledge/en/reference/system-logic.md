# How the system works: services and their rules

Each part below is one area of logic in 48Source: what it does, its operations and every refusal message it can give.

## Account Security

Applies the security policy: passwords, the account lock, sign-in codes, known devices and the sign-in history.

- **base**: The part of the password rule that does not depend on the person: length, letters, digits and, when asked for, a symbol.
- **password rules**: Everything a new password has to pass. Give the person when there is one, so that their own name and
- **well known**: A password from the well-known list, or one built on the person's own name, email or the product name.
- **set password**: Saves a password the person chose, remembers that it was used, and opens a locked account.
- **locked for**: Minutes until a locked account opens by itself; 0 when only an administrator can open it; null when it is not locked.
- **wrong password**: Counts a wrong password and locks the account when the policy says so.
- **code required**: Whether the policy makes this person type a sign-in code whatever they chose themselves.
- **trusted**: Whether this browser was marked "do not ask here" by the person and the mark is still good.
- **forget devices**: Every device asks for the code again.
- **complete**: Signs the person in after the password, and the code when one was asked for, were right.
- **prune**: The history is kept for twelve months.

## Approval Service

Approval steps on purchase orders, contracts and invoices.
Rules say which document, from which amount, needs which role. Without a matching rule nothing changes:
the order is issued, the contract activated and the invoice approved as before.

- **amount**: The amount the rules look at: net order value, contract ceiling, net invoice value.
- **rules for**: The rules this document has to pass, lowest amount first. @return Collection<int, ApprovalRule>
- **steps**: Steps of the latest round. @return Collection<int, Approval>
- **status**: none: never sent. pending: steps are open. approved: every step approved for the amount the document has now.
- **assert cleared**: Stop an action that needs approval first.
- **request**: 
  - Refused with: It is too late to ask for approval of this document.
  - Refused with: No approval is needed for this document.
  - Refused with: This invoice does not match. Explain why it should be paid anyway, in at least 15 characters.
  - Refused with: Choose a cost centre before sending the order for approval. Missing on:
- **can decide**: May this user decide the step: right role, not the requester, or standing in for someone who may.
- **within limit**: The approval limit of the person, from the Workforce: their own, or the one of their position.
- **decide**: 
  - Refused with: This step was already decided.
  - Refused with: You cannot approve what you sent for approval yourself. Another approver has to decide.
  - Refused with: This step is waiting for another approver.
  - Refused with: Say why it is rejected, in at least 5 characters.
  - Refused with: The document has moved on and can no longer be decided.
- **approvers**: Everyone who may decide a step right now. @return Collection<int, User>
- **pace**: How fast approvals move: decisions of the last 90 days and what is waiting now.
- **save rule**: 
  - Refused with: Only an administrator can change approval rules.
  - Refused with: Choose the document the rule is for.
  - Refused with: Choose who approves.
  - Refused with: Name the step in 3 to 80 characters, for example
  - Refused with: The amount is not a number, or is below zero.
- **add usual rules**: The rules most companies start with. Only when there are none yet.
  - Refused with: There are rules already. Change them one by one.
- **save delegation**: 
  - Refused with: Choose an active buyer or administrator as the stand-in.
  - Refused with: The stand-in has to be another person.
  - Refused with: Give the first and the last day. The last day cannot be before the first.
  - Refused with: The last day is already in the past.
- **remove delegation**: 
  - Refused with: You can remove only your own stand-in.
- **panel**: Everything the approval box on a document page needs.

## Ask Service

The built-in helper. It understands a question in English, Azerbaijani or Russian and answers in the same language,
from the handbook, from answers an administrator taught it and from the person's own records.
It is a search and rule engine that runs inside the application: no AI model, no outside service.

- **plain**: A question as plain folded words with a space on both sides, for phrase checks.
- **language**: Which of the three languages a question is written in.
- **smart**: Whether the newer understanding is on (config services.assistant.smart, on by default).
- **understand**: The question as the helper reads it, and its language: Azerbaijani typed in Cyrillic and Russian typed in
- **phrase**: A sentence of the application in the language of the answer (for the parts of Ask outside this class).
- **documents**: The topics this person may read, in one language, as plain text: for the semantic index (assistant:export-handbook).
- **topic answer**: The answer of one topic of this person's handbook, as the helper shows it; null when it is not theirs to read.
- **expansions**: Questions people might ask for each topic, in everyday words, by topic id (resources/assistant/expansions/<lang>.json).
- **search**: The topics that fit a question best.
- **acting**: Whether the person wants to do something: "how do I", "I want to", "create an RFQ".
- **ask**: Answer a question for one person, and remember the exchange.
  - Refused with: Type a question first.
- **page at**: The page of the application behind an address, as this person knows it: its handbook id, its name in $lang and
- **path of**: The address the person is on: the one the chat sent, else the page its request came from when that page is of
- **answer**: $path: the address of the page the person is looking at while asking, when the chat knows it.
- **about page**: "What can I do on this page?", asked from the panel on any page.
- **record card**: The card of one record of the knowledge database, as a question naming it would get: a document by its number
- **previous number**: The document a follow-up is about: the number of the last question or of its answer's title; when the follow-up
- **record**: "Where is PO-2026-0007?"
- **starters**: A few first questions for this role.
- **urgent**: The documents that wait for this person, each with what to do, by when and a link, the most urgent first: past
- **queue**: Work that waits for this person, with the numbers of today. @return array<int, array{0:string,1:int,2:string}>
- **from handbook**: The best topic of the handbook, or an honest "I do not know" with the closest topics.
- **probability**: P(right) of a handbook answer from its features, by the logistic model of its search route; null without one, or when the meaning was not compared.
- **overview subject**: The asking words of an overview, in three languages: "what can you tell me about X", "tell me about X", "explain
- **place of**: Where a topic of this person's handbook belongs, for evaluations: its chapter as a page or process, the chapter
- **compose overview**: An overview: what it is, what this role can do, the main steps, then up to three related questions.
  - Refused with: Only an administrator can teach the helper.
- **save note**: 
  - Refused with: Write both the question and the answer for a language, or leave both empty.
  - Refused with: A question has 5 to 300 characters and an answer 5 to 4,000.
  - Refused with: Write the question and the answer in at least one language.
- **forget**: Forget the cached index, for tests and after the handbook changes.

## Assessment Service

Field assessments: the buyer asks, the supplier's field worker answers a checklist, the buyer approves or returns it.

- **request**: 
  - Refused with: Only an active supplier can be asked for a field assessment.
  - Refused with: A field assessment needs a title and at least one checklist point.
  - Refused with: The assessment can only be assigned to a user of that supplier.
  - Refused with: Only the supplier asked for this assessment can fill it in.
  - Refused with: This assessment is assigned to a colleague.
  - Refused with: This assessment was already submitted.
- **submit**: 
  - Refused with: Answer every checklist point with yes or no before submitting.
  - Refused with: Add a note to explain the "no" on: …
  - Refused with: Write the findings in at least 10 characters.
- **decide**: 
  - Refused with: Only a submitted assessment can be approved or returned.
  - Refused with: Say what has to be corrected, in at least 10 characters.

## Assistant Service

Three rule-based helpers. They read text and data and make a proposal; they never save, send or award anything.
There is no language model behind them.

- **draft from sentence**: Turn a sentence such as "40 t rebar 16 mm and 200 sheets welded mesh for the bridge deck, needed in 3 weeks"
- **review quotations**: Plain sentences about the quotations on a request. @return array<int, array{kind:string,text:string}>
- **unusual prices**: Unit prices more than 20% from their item median, with no float arithmetic.
- **suggest suppliers**: Active suppliers for a category, best first, each with the reasons for its place.

## Attachment Service

Files on requests and quotations. Stored on the private disk and only served through an access check.

- **add to rfq**: 
  - Refused with: Only the buyer of this request can add files to it.
  - Refused with: Files can be added while the request is a draft or open.
- **add to quote**: 
  - Refused with: Only the supplier that owns this quotation can add files to it.
  - Refused with: Files can be added until the quotation deadline.
  - Refused with: There are already
- **remove**: 
  - Refused with: This file can no longer be removed by you.

## Auction Service

Reverse auction on a closed request: suppliers lower their totals against each other for a short, fixed time.

- **eligible**: Complete, valid quotations that may take part.
- **open**: 
  - Refused with: An auction can only run on a request that is closed and not yet awarded.
  - Refused with: This request already had an auction.
  - Refused with: A best-and-final round is still open on this request.
  - Refused with: The auction lasts between 5 and 240 minutes.
  - Refused with: The smallest step is between 0.01% and 10%.
  - Refused with: An auction needs at least two complete, valid quotations.
  - Refused with: The quotations are in different currencies and cannot be auctioned against each other.
- **standing**: Current standing: supplier id => ['total' => cents, 'at' => time of the last change, 'bids' => count], best first.
- **ceiling for**: The highest total this supplier may bid now.
- **bid**: 
  - Refused with: Only suppliers can bid.
  - Refused with: The bid is not a valid amount.
  - Refused with: Enter your new total.
  - Refused with: The auction has ended.
  - Refused with: Your company does not take part in this auction.
  - Refused with: Your new total must be
- **end**: Close the auction and write each supplier's final total into its quotation, spread over the lines in proportion.
  - Refused with: This auction has already ended.
- **rescale**: Spread a new total over the quotation lines with whole cents; the last line takes the remainder so the sum is exact.

## Award Service



- **rfq blockers**: Reasons the request as a whole cannot be awarded yet.
- **lowest complete**: Lowest total among quotations that price every item.
- **award**: Award the whole request to one quotation and raise a draft purchase order.
  - Refused with: This quotation cannot be awarded.
  - Refused with: This quotation does not price every item, so it cannot be awarded the whole request.
  - Refused with: This quotation expired on
  - Refused with: The supplier is not active and cannot be awarded.
  - Refused with: This is not the lowest complete quotation. Explain the choice in at least
- **split plan**: The cheapest supplier for every item, grouped by supplier.
  - Refused with: No valid quotation prices "…". The request cannot be split.
- **split award**: Award item by item: one draft purchase order per winning supplier.
  - Refused with: Split awards are switched off.

## Bafo Service

Best-and-final rounds: after closing, the buyer lets the suppliers that quoted revise once more until a deadline.

- **open**: 
  - Refused with: A best-and-final round can only be opened on a closed request that is not yet awarded.
  - Refused with: A round is already open.
  - Refused with: An auction is running on this request.
  - Refused with: The deadline must be in the future.
  - Refused with: No supplier has a quotation to improve.
- **close**: 
  - Refused with: This round is already closed.

## Budget Service

Yearly budgets by category, and what they do when a document would go over them.

A budget covers its category and every category under it. Committed spend is the value of
purchase orders that are issued or later, in the currency of the budget, of everyone in the company.

- **set mode**: 
  - Refused with: Choose what happens when a budget would be exceeded.
- **family**: The category with every category under it.
- **budget for**: The budget that covers a category: its own, or the one of the nearest category above it.
- **used**: Committed spend against a budget, in cents of its currency. Orders in other currencies count at the exchange rate.
- **rows**: One line per budget of the year, fullest first.
- **look**: What an amount would do to the budget of its category.
- **guard**: Called before a document commits money. In "block" mode an overrun is refused;
- **alert**: After money is committed: tell the people who look after budgets when one passes 80% or 100%, once for each mark.
- **lines**: Budgets of cost centres and projects against the order lines booked on them this year, in the base currency.
- **guard lines**: The same control as for categories, for the cost centres and projects on the lines of an order that is about to be issued.
- **set project budget**: 
  - Refused with: Enter a budget of zero or more.
- **set centre budget**: 
  - Refused with: Enter a budget of zero or more.
- **set**: 
  - Refused with: Choose a category and a year.
  - Refused with: Enter a budget above zero.
  - Refused with: Choose the currency of the budget.

## Buying Guide

Guided buying: for a need, the policy says which channel to use, the preferred supplier and the
contract to release against, and whether competition is required. It also finds off-policy buying,
where an order went to a supplier other than the one the policy names.

- **guide**: The channel a request should use, given its amount and the policy; a large request is sent to competition.
- **off policy**: Orders of the last 90 days that went to a supplier the category's policy does not name.

## Catalogue Service

Catalogue buying: people who may raise requisitions call off items of contracts that a buyer opened to the catalogue.
The price and the supplier are fixed by the contract, so no buyer is needed for the order itself.

- **items**: Items a person can order today.
- **open**: 
  - Refused with: You cannot change this contract.
  - Refused with: Only an active contract can be opened to the catalogue.
  - Refused with: The limit per order is above zero, or empty for no limit.
- **order**: One release order per contract for what a person picked.
  - Refused with: You cannot order from the catalogue.
  - Refused with: Enter a quantity for at least one item.
  - Refused with: The quantity for "…" is not a number.
  - Refused with: Your order on … is

## Category Strategy

Category management: each spend category placed on the Kraljic grid from how much it spends
(impact) and how many suppliers serve it (supply risk), with a strategy and savings target.

- **risk score**: Supply risk 0..1 for a category: fewer suppliers means higher risk.
- **matrix svg**: The Kraljic portfolio matrix as an SVG: spend impact up the side, supply risk across.

## Checklist Service

The steps for a person who joins or leaves. Some steps are ticked by people, others by the system when
the thing they stand for has really happened (the account exists, the open documents are handed over).

- **save steps**: 
  - Refused with: Choose joining or leaving.
- **sync**: Ticks the system steps that are done by now, and closes the checklist when nothing is left.
- **toggle**: 
  - Refused with: The system ticks this step itself when it is done.
- **open**: Open checklists of one kind, the nearest first day or last day on top.
- **run due**: What the calendar does by itself, once a day: sends the invitation on the first day, and after the last

## Company Service

Companies and delivery sites, and choosing them on requisitions, requests and orders.

- **save company**: 
  - Refused with: Give the company its legal name, 2 to 160 characters.
  - Refused with: The currency is a three-letter code, for example AZN.
  - Refused with: Another company already has this tax number.
- **make default**: 
  - Refused with: A company that is switched off cannot be the default.
- **toggle company**: 
  - Refused with: Choose another default company first.
- **usage**: How many requisitions, requests and orders name each company or site. @return array<int, int>
- **delete company**: 
  - Refused with: … is on documents. Switch it off instead of deleting it.
  - Refused with: Delete or move the sites of this company first.
- **save site**: 
  - Refused with: Choose the company the site belongs to.
  - Refused with: Give the site a name of 2 to 160 characters.
  - Refused with: Give the delivery address: suppliers deliver to it.
  - Refused with: Choose the kind of site.
- **delete site**: 
  - Refused with: … is on documents. Switch it off instead of deleting it.
- **assigned**: Companies a buyer is limited to. Empty means no limit: administrators, and buyers who were not assigned to any company.
- **set users**: Say which buyers work for a company. A buyer assigned to at least one company can choose only among those.
- **options**: Active companies with their active sites, for the selects on forms. @return Collection<int, Company>
- **defaults**: What a new document starts with: the default company, and its site when it has only one. @return array{company_id:string,site_id:string}
- **pick**: The company and site typed on a form, checked. Both may be empty while no company is set up.
  - Refused with: Choose an active delivery site.
  - Refused with: Choose an active company.
  - Refused with: … does not belong to …. Choose one of its sites.
  - Refused with: You are not assigned to …. Choose one of your companies.
- **set order site**: The buyer changes where a draft order is delivered.
  - Refused with: Only the buyer of this order can change where it is delivered.
  - Refused with: The delivery site can be changed only while the order is a draft.

## Contract Document Service

Files on a contract, kept in versions, and amendments that change the contract while keeping what it said before.

- **upload**: Add a file. With $replaces it becomes the next version of that document.
  - Refused with: Choose the file to upload.
  - Refused with: Upload a PDF, Word, JPG or PNG file of up to
  - Refused with: That document belongs to another contract.
  - Refused with: Choose what kind of document it is.
  - Refused with: Give the document a title of 2 to 160 characters.
- **remove**: Remove one version. The version before it becomes the current one again.
  - Refused with: The signed copy of a contract in force is kept. Upload a new version instead.
- **draft amendment**: Only values that differ from the contract are kept.
  - Refused with: Only a draft amendment can be changed.
  - Refused with: Say why the contract is amended, in at least 10 characters.
  - Refused with: The new end date cannot be in the past or before the contract starts.
  - Refused with: The new ceiling is not a valid amount above zero.
  - Refused with: The new ceiling is below what was already released:
  - Refused with: The new price of "…" is not a valid amount above zero.
  - Refused with: Nothing changes. Enter a new end date, ceiling, payment terms or price.
- **apply amendment**: Put the amendment in force: the contract takes the new values and its version goes up by one.
  - Refused with: This amendment was already decided.
  - Refused with: Only a contract in force can be amended.
  - Refused with: The new ceiling is below what was already released. Change the amendment first.
  - Refused with: The new end date is already in the past. Change the amendment first.
- **cancel amendment**: 
  - Refused with: Only a draft amendment can be cancelled.
- **describe**: The changes of an amendment as readable rows: [what, before, after]. @return array<int, array{0:string,1:string,2:string}>

## Contract Service

Framework contracts with a price list, a value ceiling and release orders drawn against them.

- **save**: 
  - Refused with: Only a draft contract can be edited.
  - Refused with: Choose a supplier.
  - Refused with: Only an active supplier can hold a contract.
  - Refused with: Give the contract a title.
  - Refused with: The end date must be on or after the start date.
  - Refused with: The value ceiling is not a valid amount.
  - Refused with: The value ceiling must be above zero, or left empty for no ceiling.
  - Refused with: The price of item … is not a valid amount.
  - Refused with: Item … needs a name and a price above zero.
  - Refused with: Add at least one priced item.
- **activate**: 
  - Refused with: Only a draft contract can be activated.
  - Refused with: The end date is already in the past.
- **terminate**: 
  - Refused with: Only an active contract can be terminated.
  - Refused with: Give a reason of at least 10 characters.
- **release**: 
  - Refused with: Release orders can only be placed on an active contract.
  - Refused with: Today is outside the contract period.
  - Refused with: The quantity for "…" is not a number.
  - Refused with: The quantity for "…" cannot be negative.
  - Refused with: Enter a quantity for at least one item.
  - Refused with: This release of
- **move release**: Supplier accepts an issued release; the buyer side confirms delivery. A cancelled release gives its value back.
  - Refused with: This release order cannot be moved to that step by you.
- **release delivered**: Called when the order of a release is fully received.
- **expire ended**: Run by the scheduler: contracts past their end date stop accepting releases.
- **from order**: Start a draft contract from a delivered order: same supplier, the order's items as the price list.
  - Refused with: This order already belongs to a contract.
  - Refused with: A contract can be started from an order once it is delivered.
  - Refused with: The supplier of this order is not active.

## Contract Text Service

The clause library, contract templates built from clauses, and the confirmation of contract documents by both parties.
A confirmation records who agreed, when and to exactly which file. It is not a qualified electronic signature.

- **save clause**: 
  - Refused with: Give the clause a title of 3 to 160 characters.
  - Refused with: Write the text of the clause, 10 to 10,000 characters.
- **delete clause**: 
  - Refused with: This clause is used in a template. Take it out of the template first, or switch it off.
- **save template**: 
  - Refused with: Name the template in 3 to 160 characters.
  - Refused with: Choose at least one clause for the template.
- **add usual**: A starting set: eight usual clauses and one supply template. Clauses that already exist by title are left alone.
- **compose**: The text a template gives for a contract: its clauses in order, numbered, with the placeholders filled in.
- **apply template**: Put the template's text into the terms of a draft contract.
  - Refused with: The text can be replaced only while the contract is a draft. Use an amendment afterwards.
  - Refused with: This template is switched off.
  - Refused with: The template has no active clauses.
- **confirm**: Confirm the current version of a signed copy or an annex. The password proves it is this person.
  - Refused with: Only the owner of the contract and the supplier can confirm its documents.
  - Refused with: Only a signed copy or an annex is confirmed. Drafts are not shared with the supplier.
  - Refused with: A newer version of this document exists. Confirm the current version.
  - Refused with: Your side has already confirmed this document.
  - Refused with: The password is not correct.
  - Refused with: The file is missing. Upload the document again.

## Control Service

Controlling depth: for each cost centre and project, the budget against open commitment
(ordered, not yet received) and actual (received or invoiced), with what is left and the variance.
All amounts are converted to the base currency, like the rest of the budget figures.

- **monthly**: Twelve months of committed spend for one cost centre or project.
- **by category**: Committed spend by category inside one cost centre or project.

## Credit Note Service

Credit notes. The buyer asks for one (or the supplier sends one unasked), the supplier gives its document number,
the buyer applies it and the amount to pay on the invoice goes down. A credit note never reopens order quantities.

- **credited**: Net amount and tax already credited or being credited per invoice item id. @return array<int, int> net cents
- **applied cents**: What applied credit notes take off the amount payable.
- **create**: 
  - Refused with: Only the buyer or the supplier of this invoice can raise a credit note.
  - Refused with: Your role cannot raise a credit note.
  - Refused with: A rejected invoice is not paid, so there is nothing to credit.
  - Refused with: Say what the credit note is for, in at least 10 characters.
  - Refused with: Give the number of your credit note.
  - Refused with: A quantity or price for "…" is not a number.
  - Refused with: "…": credit between 0 and
  - Refused with: "…": the price to credit is above zero and not above
  - Refused with: "…": together with earlier credit notes this is more than the line was invoiced for.
  - Refused with: Enter a quantity to credit on at least one line.
- **submit**: The supplier answers a request with the number and date of its credit note.
  - Refused with: Only the supplier can send its credit note.
  - Refused with: This credit note was already sent.
  - Refused with: Give the number of your credit note.
  - Refused with: The date of the credit note cannot be in the future.
- **apply**: 
  - Refused with: Only the buyer of this order can apply a credit note.
- **cancel**: 
  - Refused with: You cannot cancel this credit note.
  - Refused with: This credit note was already decided.
  - Refused with: Give a short reason for cancelling.

## Data Exchange

Every list that can leave 48Source as a file, and every list that can come in from one.

A set has a label, the module whose permission it needs, the page where its rows are seen, and for an import the
columns of its template. Documents with a workflow (requests, orders, invoices, contracts, requisitions) are only
exported: they are created in 48Source, where their rules and approvals apply.

- **sets**: The sets a person may use: export needs V on the module, import needs C.
- **columns**: The columns of an import template.
- **export**: 
  - Refused with: Choose what to export.
- **read**: Reads the sheet of an import: checks its first row against the template and returns the rows by column name.
  - Refused with: This list cannot be imported.
  - Refused with: The first row of the file needs the column
  - Refused with: The file has no rows under its first row.
  - Refused with: The file has more than
- **save**: Saves one row. Returns null when it was saved, or the reason it was skipped.

## Finance Service

Tax codes and account assignment.
Amounts on documents stay net (total_cents); tax is kept beside them. The rate is copied onto each line,
so changing a tax code later never changes a document that already exists.

- **save**: Creates or changes a row of one of the four lists.
  - Refused with: Unknown list.
  - Refused with: Choose how the tax is applied.
  - Refused with: Enter the rate as a percentage between 0 and 100, for example 18.
  - Refused with: This kind of tax needs a rate above zero. Use
  - Refused with: … is already used on orders. Add a new code for the new rate and switch this one off.
  - Refused with: The budget is not a number.
  - Refused with: The budget cannot be negative.
  - Refused with: Choose the type of account.
- **toggle**: Switches a row on or off. A row in use is never deleted, only switched off.
  - Refused with: Unknown list.
  - Refused with: … is the default tax code. Choose another default first.
- **delete**: Removes a row that no document uses.
  - Refused with: Unknown list.
  - Refused with: … is used on documents. Switch it off instead of deleting it.
  - Refused with: … is the default tax code. Choose another default first.
- **usage**: How many document lines use each row. @return array<int, int>
- **save rules**: The organisation-wide choices: default tax code and whether a cost centre is required.
  - Refused with: Choose an active tax code as the default.
  - Refused with: Add at least one cost centre before making it required.
- **category account**: Sets which ledger account a category proposes.
- **line assignment**: Values a line of a requisition may carry. Throws when a value is not an active row. @return array{cost_center_id:?int,project_id:?int}
  - Refused with: Choose an active cost centre.
  - Refused with: Choose an active project.
- **apply defaults**: Fills a new order's lines: the default tax code, the cost centre and project carried from the request,
- **retotal**: Recomputes the order's tax from its lines.
- **tax locked**: The tax code can change only while nothing has been invoiced on the order.
- **assign**: Sets tax and account assignment on order lines.
  - Refused with: You cannot change the tax and account assignment of this order.
  - Refused with: Choose an active ….
  - Refused with: The tax code cannot change after an invoice was received for this order.
  - Refused with: Choose an active tax code.
- **missing cost centers**: The lines that still need a cost centre, when the organisation requires one. @return array<int, string>
- **invoice line tax**: Tax of an invoice line: the order line's code and rate, applied to what was invoiced.
- **committed by cost center**: Net ordered per cost centre this year, on orders that are not cancelled. @return array<int, int>
- **requisition lines without cost center**: Lines of requisitions in progress that still lack a cost centre.

## Integration Service

Other systems: API keys, outgoing notifications and the log. Amounts leave as decimal strings ("1250.00"),
quantities as decimal strings with up to three places, so the receiver never has to guess a scale.

- **create key**: Create a key. The plain key is returned once and never stored. @return array{0:ApiKey,1:string}
  - Refused with: Say what the key is for, in 3 to 120 characters, for example
  - Refused with: The expiry date cannot be in the past.
- **authenticate**: The key a request signed in with, or null. Counts the call.
  - Refused with: Give a full address that starts with https://
  - Refused with: The address must be a public https:// address.
- **save webhook**: 
  - Refused with: Name the receiver in 3 to 120 characters.
  - Refused with: Choose at least one event to be told about.
- **sign**: The signature header value for a message body.
- **emit**: Something happened: queue one message for every receiver that listens for it. Never throws.
- **flush**: Send what is due. Run every minute by the scheduler, and by "Send now". @return array{sent:int,failed:int}
- **retry**: 
  - Refused with: Only a message that was not delivered can be sent again.
- **log call**: A line in the log for a call that changed something, or failed.

## Inventory Service

Inventory management across every warehouse: value, ABC classification, turnover and days of
cover, the reorder worklist with a suggested quantity, slow-moving and dead stock, and movements.
Value uses the average cost held on each offer, or its price when no cost is recorded.

- **abc**: ABC classification by value: A are the few lines that hold most of the value.
- **slow moving**: On hand but not sold recently: candidates to clear or write down.

## Invoice Service

Supplier invoices and the three-way match: order, receipt, invoice.

- **invoiced**: Quantity already invoiced per order item id (rejected invoices do not count). @return array<int, int>
- **submit**: 
  - Refused with: Only the supplier of this order can send an invoice for it.
  - Refused with: An invoice can be sent once the order is acknowledged.
  - Refused with: Enter your invoice number.
  - Refused with: Invoice number … was already sent. Each invoice number can be used once.
  - Refused with: The invoice date must be today or earlier.
  - Refused with: The due date cannot be before the invoice date.
  - Refused with: The quantity or price for "…" is not a number.
  - Refused with: "…" needs a quantity and a unit price above zero.
  - Refused with: Invoice at least one item.
- **issues**: The three-way match. Each difference is one plain sentence. @return array<int, string>
- **rematch**: Run the match again, for example after a new receipt was recorded.
  - Refused with: Only an invoice that is still being checked can be matched again.
- **approve**: 
  - Refused with: This invoice was already decided.
  - Refused with: This invoice does not match. To approve it anyway, explain why in at least 15 characters.
- **reject**: 
  - Refused with: This invoice was already decided.
  - Refused with: Tell the supplier why, in at least 10 characters.
- **mark paid**: 
  - Refused with: Only an approved invoice can be marked as paid.
  - Refused with: Only the buyer of this order can decide on its invoices.

## Market Service

The marketplace: a basket that can hold offers from several stores, one order per store at checkout,
and the store-side steps (confirm, pick, deliver). Kept apart from purchase orders on purpose.

- **add**: Put an offer in the basket, or change its quantity when it is already there.
  - Refused with: Your role cannot buy in the marketplace.
- **basket**: Basket lines grouped by store, with totals. @return Collection<int, array{store:\App\Models\Store,lines:Collection,total:int}>
- **checkout**: One order per store. Stock is reserved at this moment and leaves the warehouse on delivery; if any line fails, nothing is ordered. @return Collection<int, MarketOrder>
  - Refused with: Your role cannot buy in the marketplace.
  - Refused with: Your supplier account is not active.
  - Refused with: Your basket is empty.
  - Refused with: Say where the goods should be delivered.
  - Refused with: {…[
- **next for**: The step this user may take on the order now, or null. @return array{to:string,label:string}|null
- **advance**: 
  - Refused with: You cannot move this order to its next step.
- **cancel**: The buyer may cancel until the store confirms; the store may cancel until the goods are ready. The reserved stock is free again.
  - Refused with: This order can no longer be cancelled by you.
  - Refused with: Give a short reason for cancelling.
- **keywords**: Words and sizes of an item name worth searching for. @return array<int, string>
- **matches**: How many of the key words appear in a product name, as whole words.
- **offers for**: Live offers that could cover one request item: same unit, and at least half of the item's key words in the product name.
- **sourcing plan**: For every item of the request: the matching offers and the cheapest one that has the stock.
- **add cheapest mix**: Put the cheapest offer for every coverable item into the basket. Returns how many items were covered.
  - Refused with: No store has a matching product in stock for any item of this request.

## Message Service

The messenger. Four kinds of conversation: a direct chat with one colleague, a group, a conversation with a
supplier (the supplier reads it, internal notes excepted) and a thread about a document.
Direct chats and groups are read only by the people in them.

- **start**: 
  - Refused with: You can only write on behalf of your own company.
  - Refused with: Your role cannot send messages.
  - Refused with: Only the buyer opens a conversation. You can answer in the ones you have.
  - Refused with: A message needs a subject and a text.
- **direct**: The direct chat of two colleagues. There is one per pair; it is made the first time it is opened.
  - Refused with: Direct chats are between people of your own organisation.
  - Refused with: Choose somebody else to write to.
  - Refused with: This account is not active.
- **group**: 
  - Refused with: Only administrators make groups here.
  - Refused with: Give the group a name.
  - Refused with: Add at least one person to the group.
- **about**: The thread about one document. Whoever on the buyer side may open the document can join it.
  - Refused with: Threads about a document are for the buyer side.
  - Refused with: This document has no thread.
  - Refused with: You cannot open this document.
- **mark**: A line of the program in the thread of a document, when that thread exists. Never stops the business action.
- **colleagues**: Colleagues this person can write to.
- **post**: 
  - Refused with: You are not part of this conversation.
  - Refused with: Internal notes belong to conversations with a supplier.
  - Refused with: Write a message first.
  - Refused with: A message can be 5,000 characters long. Shorten it or attach a file.
  - Refused with: Files in messages are switched off.
  - Refused with: A message carries up to
  - Refused with: This kind of file cannot be sent. Use PDF, an image, Excel, Word, CSV or text.
  - Refused with: A file can be up to 10 MB.
- **nameable**: People who can be named with @ in this conversation, as this person sees them.
- **followed**: Conversations in this person's list: every one they may read.
- **unread**: Conversations holding a message from someone else that this person has not opened yet. Muted ones are left out.
- **latest unread**: The newest message this person has not opened, for the notice next to the Messages island. Muted conversations stay quiet.
  - Refused with: You are not part of this conversation.
- **edit**: 
  - Refused with: This message can no longer be changed.
  - Refused with: Write a message first.
  - Refused with: A message can be 5,000 characters long. Shorten it or attach a file.
- **delete**: 
  - Refused with: This message can no longer be deleted.
- **pin**: 
  - Refused with: Pinning is for the buyer side.
  - Refused with: This message was deleted.
  - Refused with: A conversation holds up to
- **react**: 
  - Refused with: This reaction is not on the list.
  - Refused with: You are not part of this group.
  - Refused with: Only the owner of the group can do this.
- **remove**: 
  - Refused with: To go yourself, leave the group.
- **rename**: 
  - Refused with: Give the group a name.
- **hand over**: 
  - Refused with: Choose somebody of the group.
- **mute**: Muted: no bell and no count in the menu for this conversation, unless you are mentioned.
  - Refused with: You are not part of this conversation.
- **unfollow**: Stop following the thread of a document.
- **refs**: Document numbers found in these texts that this person may open: number => [url, icon].
- **document**: The document behind a number, when this person may open it.
- **card**: What the card of a document shows: [name, number, url, icon].
- **digest**: One email with everything a person has not read in direct chats, groups and threads, after the wait they chose.
- **prune**: Direct chats and groups older than the time the organisation keeps them. Supplier and document conversations stay.
- **figures**: How much is written, for administrators. Numbers only: nobody outside a chat reads it.

## Network Service

The business network: the buyer's trading partners and the documents that flow between them.
Orders go out, invoices and quotations come in; the feed is read from those records so it is
always in step with the rest of the system, and connections are stored per supplier.

- **directory**: Partner directory: every supplier with its connection status and a little activity.
- **feed**: The document exchange: orders sent, invoices and quotations received, most recent first.

## Payment Run Service

Payment runs: approved invoices paid together on one day.
One person puts the run together, another approves it, the bank file is exported, and the run is marked paid.

- **candidates**: Approved invoices in a currency that are due by a day and are not in another open run.
- **discount**: The early-payment discount an invoice earns when it is paid on a day: the supplier's terms, counted from the invoice date.
- **create**: 
  - Refused with: Choose the day the run is paid.
  - Refused with: The payment day cannot be in the past.
  - Refused with: Choose at least one approved invoice.
- **approve**: 
  - Refused with: Only a draft run can be approved.
  - Refused with: A payment run is approved by someone other than the person who created it.
- **cancel**: 
  - Refused with: A paid run cannot be cancelled.
- **bank file**: The file for the bank: one line per supplier, the invoices of a supplier added together.
  - Refused with: Approve the run before exporting the bank file.
- **mark paid**: The bank has paid: every invoice of the run becomes Paid and its supplier is told.
  - Refused with: Only an approved run can be marked as paid.
- **set terms**: 
  - Refused with: Give both the discount and the number of days, or neither.
  - Refused with: The discount is a percentage above 0 and up to 20, for example 2.
  - Refused with: The number of days is between 1 and 120.

## Purchase Order Service



- **next for**: The next step this user may take on the order, or null.
- **advance**: 
  - Refused with: You cannot move this order to its next step.
  - Refused with: Choose a cost centre before issuing the order. Missing on:
- **cancel**: 
  - Refused with: You cannot cancel this order.
  - Refused with: An order can be cancelled only before the supplier acknowledges it.
  - Refused with: Give a short reason for cancelling.

## Qa Service

Questions suppliers ask about a request. Answers are shown to every invited supplier, without naming who asked.

- **ask**: 
  - Refused with: Only an active supplier can ask a question.
  - Refused with: Questions can only be asked while the request is open.
  - Refused with: Your company is not taking part in this request.
  - Refused with: Write the question in at least 10 characters.
- **answer**: 
  - Refused with: Only the buyer of this request can answer.
  - Refused with: Write an answer.

## Qualification Service

The supplier qualification form: its questions, a supplier's answers and the buyer's review.

- **required**: True when a pending supplier can only become active through an approved qualification.
  - Refused with: Your role cannot change the qualification form.
- **save question**: 
  - Refused with: Write the question in 5 to 300 characters.
  - Refused with: Choose the kind of answer.
  - Refused with: Give at least two choices, one per line.
  - Refused with: The weight is a number from 0 to 10. Zero means the answer is not scored.
- **add usual questions**: The questions most buyers start with. Only when the form is empty.
  - Refused with: The form already has questions. Change them one by one.
- **sheet**: The supplier's sheet with one answer row per active question. Rows for questions added later are created here.
- **answers**: Answer rows in form order, with the live question when it still exists. @return Collection<int, QualificationAnswer>
  - Refused with: This is the form of another company.
  - Refused with: The form was sent and can no longer be changed. You are told if something is missing.
- **save**: 
  - Refused with: "…": upload a PDF, JPG or PNG file of up to
  - Refused with: "…" needs a number.
  - Refused with: "…" needs yes or no.
  - Refused with: "…": choose one of the listed answers.
- **submit**: 
  - Refused with: Still missing:
  - Refused with: There is nothing to send yet.
  - Refused with: Your role cannot review supplier qualifications.
- **score**: Share of the scored weight that was marked as fine, 0 to 100; null while nothing is scored.
- **mark**: 
  - Refused with: Only a form that waits for review can be marked.
- **decide**: approved: the supplier is qualified and becomes active. returned: the supplier may change and send again. rejected: the supplier is blocked.
  - Refused with: Choose approve, return or reject.
  - Refused with: Only a form that waits for review can be decided.
  - Refused with: Tell the supplier what is missing or why, in at least 10 characters.

## Quote Evaluator

Weighted scoring of the quotations on one request.
Scores are a ranking aid (0-100); they never change a monetary amount.

- **term days**: "Net 45" -> 45. Longer payment terms score better for the buyer.

## Quote Service



- **invitation**: The supplier's invitation, creating one when it joins a public tender.
- **respond**: 
  - Refused with: Your company is not invited to this request.
  - Refused with: Withdraw your quotation before declining the invitation.
- **submit**: Submit or revise a quotation. Leaving an item's price empty means "not quoted".
  - Refused with: Your company is not invited to this request.
  - Refused with: You declined this invitation. Rejoin it before quoting.
  - Refused with: Choose a currency.
  - Refused with: Enter the delivery time in days, between 1 and 365.
  - Refused with: The quotation must be valid until today or later.
  - Refused with: The price for "…" is not a valid amount.
  - Refused with: The price for "…" must be above zero.
  - Refused with: Enter a price for at least one item.
- **withdraw**: 
  - Refused with: Only a submitted quotation can be withdrawn.
  - Refused with: The request is closed. The quotation can no longer be withdrawn.
  - Refused with: Your supplier account is
  - Refused with: This request is not open for quotations.
  - Refused with: The quotation deadline has passed.

## Rate Service

Exchange rates against one base currency, so amounts in different currencies can be added together.
A rate is "one unit of the currency in the base currency" and holds from its date until a newer one.

- **base**: The currency reports and budgets are added up in.
- **set base**: 
  - Refused with: Choose an active currency as the base currency.
- **set**: 
  - Refused with: The base currency needs no rate: it is always 1.
  - Refused with: Choose an active currency.
  - Refused with: Enter the rate as a number above zero with up to six decimals, for example 1.7.
- **rate**: The rate of a currency on a day, in millionths of the base currency; null when none is known.
- **to base**: An amount in the base currency, or null when the currency has no rate. Whole cents, rounded half up.
- **convert**: An amount from one currency in another, through the base currency.
- **sum**: Totals by currency added up in one currency.
- **table**: The latest rate of every active currency, for the rates page.

## Receipt Service

Goods receipts: what arrived against a purchase order, line by line.

- **received**: Accepted quantity so far per order item id, in thousandths. @return array<int, int>
- **percent**: Share of the ordered quantity that has arrived, 0 to 100.
- **record**: 
  - Refused with: Goods can be received once the supplier has acknowledged the order and before it is invoiced.
  - Refused with: Only the buyer of this order or the keeper of its site can record a receipt.
  - Refused with: The receipt date cannot be in the future.
  - Refused with: A quantity for "…" is not a number.
  - Refused with: Quantities for "…" cannot be negative.
  - Refused with: "…" is a service. It is accepted with an acceptance act, not received as goods.
  - Refused with: "…": only
  - Refused with: Enter a received or rejected quantity for at least one item.

## Reminder Service

Service-level reminders, run by the scheduler. Each reminder is sent once per record and recipient group.


## Report Service

Figures for the spend, budget, savings and KPI pages. All money stays in whole cents.

- **analysis**: Everything the Spend & budgets page shows for one year.
- **budgets**: Budget against committed spend for each category that has a budget. The figures are the company's, not one person's.
- **savings**: Savings on awarded requests of the year, measured two ways: against the budget, and against the average complete quotation.
- **kpi report**: The KPI reports page: the last 3, 6 or 12 months, month by month.
- **accounting**: Approved and paid invoices as journal lines for the accounting system. @return array{0:array<int,string>,1:array<int,array<int,mixed>>,2:Collection}

## Requisition Service

Internal purchase requests: draft, approval chain, conversion into a request for quotation.

- **save**: 
  - Refused with: Only a draft requisition can be edited.
  - Refused with: Only the requester can edit this requisition.
  - Refused with: Give the requisition a title.
  - Refused with: Item … needs a name.
  - Refused with: Item … has a quantity or price that is not a number.
  - Refused with: Item … needs a quantity above zero.
  - Refused with: Item … cannot have a negative price.
  - Refused with: Item …:
  - Refused with: Add at least one item.
- **chain for**: The approval levels this amount has to pass.
- **submit**: 
  - Refused with: This requisition was already submitted.
  - Refused with: Only the requester can submit this requisition.
  - Refused with: Add at least one item before submitting.
  - Refused with: Choose a cost centre for:
- **decide**: 
  - Refused with: This requisition is not waiting for approval.
  - Refused with: You cannot approve your own requisition. Another approver has to decide.
  - Refused with: This step is waiting for another approver.
  - Refused with: Say why the requisition is rejected, in at least 5 characters.
- **convert**: Turn an approved requisition into a draft request for quotation with the same items.
  - Refused with: Only an approved requisition can become a request for quotation.
- **cancel**: 
  - Refused with: Only a draft or pending requisition can be cancelled.
  - Refused with: Only the requester can cancel this requisition.

## Rfi Service

Requests for information: questions sent to suppliers before a request for quotation exists.

- **save**: 
  - Refused with: Only a draft can be edited.
  - Refused with: Give the information request a title.
- **publish**: 
  - Refused with: This information request was already sent.
  - Refused with: Add at least one question.
  - Refused with: Choose at least one active supplier.
  - Refused with: Set a deadline in the future.
- **answer**: 
  - Refused with: Your company was not asked.
  - Refused with: This information request is closed.
  - Refused with: Your supplier account is not active.
  - Refused with: Answer every question. Question
- **close**: 
  - Refused with: Only an open information request can be closed.
- **to rfq**: Start a draft request for quotation that invites the suppliers who answered.
  - Refused with: Send the information request first.
  - Refused with: A request for quotation was already created from this information request.
  - Refused with: No supplier has answered yet.

## Rfq Service



- **save**: Create or update a draft.
  - Refused with: Only a draft request can be edited.
- **publish blockers**: What still stops a draft from being published. Empty means ready.
- **publish**: 
  - Refused with: Only a draft request can be published.
- **close**: 
  - Refused with: Only an open request can be closed to quotations.
- **cancel**: 
  - Refused with: This request can no longer be cancelled.
  - Refused with: Give a short reason for cancelling.
- **close expired**: Close every open request whose deadline has passed. Run by the scheduler.

## Rfq Tools Service

Extra actions on a request: remind suppliers, duplicate, and the administrator-only corrections.

- **remind**: Remind invited suppliers that have not quoted. At most once every 12 hours per request.
  - Refused with: Reminders can only be sent while the request is open.
  - Refused with: Suppliers were reminded
  - Refused with: Every invited supplier has already quoted or declined.
- **remind one**: Remind one invited supplier that has not quoted. At most once every 12 hours per supplier and request.
  - Refused with: Reminders can only be sent while the request is open.
  - Refused with: This supplier is not invited to the request.
  - Refused with: This supplier declined the invitation.
  - Refused with: This supplier has already quoted.
  - Refused with: This supplier was reminded less than 12 hours ago.
- **invite**: Add one more supplier to a draft or open request. On an open request the supplier is told at once.
  - Refused with: Only the buyer of this request can invite suppliers.
  - Refused with: Suppliers can be invited while the request is a draft or open.
  - Refused with: Choose an active supplier.
  - Refused with: … is already invited.
- **set type**: Administrator: switch between invited-only and public while nobody has been awarded.
  - Refused with: Only an administrator can change the request type.
  - Refused with: Choose a request type.
  - Refused with: The type can be changed while the request is a draft or open.
- **require assessment**: Administrator: mark that quotations on this request need an approved field assessment.
  - Refused with: Only an administrator can change this.
  - Refused with: This request is finished.
- **duplicate**: A new draft with the same details, items and invited suppliers. Deadline and dates are left empty.
- **reopen**: Administrator: open a closed request again with a new deadline.
  - Refused with: Only a closed request that is not awarded can be opened again.
  - Refused with: This request already had a best-and-final round or an auction and cannot be opened again.
  - Refused with: The new deadline must be in the future.
- **reassign**: Administrator: hand the request to another buyer.
  - Refused with: Choose an active buyer.
  - Refused with: … already owns this request.
- **adjust quote**: Administrator: record a negotiated total on a quotation. The original total is kept, the reason is stored,
  - Refused with: Prices can only be adjusted on a submitted quotation of a closed request that is not yet awarded.
  - Refused with: The target total is not a valid amount.
  - Refused with: Enter the target total.
  - Refused with: The target is the same as the current total.
  - Refused with: The target is less than half of the original quotation. Ask the supplier to send a revised quotation instead.
  - Refused with: Only an administrator can do this.
  - Refused with: Give a reason of at least 10 characters. It is stored in the activity log.

## Risk Service

Supplier risk, scored from the records 48Source already holds: rating, delivery reliability,
invoice disputes, document and status compliance, and how much of the spend one supplier carries.
Each dimension is 0 (safe) to 100 (risky); the total is a weighted blend, banded low / medium / high.

- **recompute**: Score every supplier, store the snapshot and refresh the alerts. Returns the fresh scores.

## Role Service

Roles of your own, the permissions of every role, and the exceptions of one person. Every change is logged.

- **all**: Every role with its people: the six built-in ones, then your own.
- **create**: A new role that starts as a copy of another one.
  - Refused with: Choose the role to copy from.
  - Refused with: Give the role a name of 2 to 60 letters.
  - Refused with: Another role already has this name.
- **remove**: 
  - Refused with: People still have this role. Give them another role first.
- **toggled**: One permission switched in a set that is not saved yet; View comes and goes with the others.
- **warnings**: What a set of permissions would open that calls for a second look, compared with what is saved.
- **save**: Saves a whole set of permissions for a role and logs what changed, area by area.
  - Refused with: This role does not exist any more.
- **words**: "View, Create, Edit" for "VCE".
- **list**: The names of the permissions in a set, one by one, so a page can show each in the reader's language.
- **compare**: Where two roles differ.
- **except**: Gives one person a permission on top of the role, or takes one away, with a reason and an end date.
  - Refused with: Choose the area and the permission.
  - Refused with: You cannot change your own permissions.
  - Refused with: Say in a few words why this person is an exception.
  - Refused with: The end date cannot be in the past.

## Schedule Service

Several delivery dates for one order line. What has been received is counted against the dates in order,
so each date is delivered, due or late on its own.

- **save**: 
  - Refused with: You cannot change the delivery schedule of this order.
  - Refused with: Give every delivery of "…" a date and a quantity.
  - Refused with: Give every delivery of "…" a quantity above zero.
  - Refused with: The deliveries of "…" add up to
- **lines**: The schedule with what has arrived against each date.
- **remind**: Run by the scheduler: the supplier is reminded three days before a date, the buyer is told when a date is missed.

## Seller Service

What a store does with its own price list: add and change offers, pause them, import a file.

- **save offer**: 
  - Refused with: The SKU needs 2 to 40 letters, digits, dots or dashes.
  - Refused with: …: price, smallest order or stock is not a number.
  - Refused with: …: the price must be above zero.
  - Refused with: …: the smallest order must be above zero and stock cannot be negative.
  - Refused with: …: lead time is between 0 and 365 days.
  - Refused with: This offer belongs to another store.
  - Refused with: … is a new product: it needs a name and a unit.
- **toggle**: 
  - Refused with: This offer belongs to another store.
- **import**: Import a price list. The first row holds the headings: sku, name, unit, category, price, moq, stock, lead_days.
  - Refused with: The file needs at least the columns

## Service Act Service

Acceptance of services. The supplier reports the work done on the service lines of an order,
the buyer accepts all or part of it, and only the accepted quantity can be invoiced.

- **accepted**: Quantity accepted so far per order item id. @return array<int, int>
- **waiting**: Quantity reported and still waiting for a decision per order item id. @return array<int, int>
- **report**: Report work done (supplier) or record it directly (buyer; then it is accepted at once).
  - Refused with: Only the supplier or the buyer of this order can report work done.
  - Refused with: Your role cannot report work done.
  - Refused with: Work can be reported once the supplier has acknowledged the order and before it is fully invoiced.
  - Refused with: The period ends before it starts.
  - Refused with: The period cannot end in the future: report work that is done.
  - Refused with: Attach a PDF, JPG or PNG file of up to
  - Refused with: The quantity for "…" is not a number.
  - Refused with: The quantity for "…" cannot be negative.
  - Refused with: "…": only
  - Refused with: Enter the work done for at least one service line.
- **accept**: The buyer accepts what was done. Quantities left out are accepted as reported.
  - Refused with: Only the buyer of this order can accept the work.
  - Refused with: This act was already decided.
  - Refused with: The accepted quantity for "…" is not a number.
  - Refused with: "…": accept between 0 and
  - Refused with: Nothing is accepted. Reject the act instead and say why.
  - Refused with: Tell the supplier why not everything is accepted, in at least 10 characters.
- **reject**: 
  - Refused with: Only the buyer of this order can decide on the work.
  - Refused with: This act was already decided.
  - Refused with: Tell the supplier why, in at least 10 characters.

## Spend Analysis Service

Spend analysis on top of the committed-spend figures the ReportService already computes:
contract coverage, tail spend, supplier concentration, classification and savings leakage,
plus a breakdown by whichever dimension the page asks for.


## Stock Service

Stock of a store: what is on hand in each warehouse, what is reserved for marketplace orders and every movement that changed it.
The quantity buyers can order (offers.stock_milli) is always on hand minus reserved, added up over the store's warehouses.
All quantities are whole thousandths; costs are whole cents.

- **can manage**: Sellers manage the stock of their own store; an administrator may manage any store.
  - Refused with: You cannot change the stock of this store.
  - Refused with: … is not a number.
  - Refused with: … must be above zero.
- **main warehouse**: The warehouse a store uses when nothing else is said. Made on first use.
- **save warehouse**: 
  - Refused with: This warehouse belongs to another store.
  - Refused with: Give the warehouse a name of 2 to 120 characters.
  - Refused with: The code needs 2 to 20 letters, digits, dots or dashes.
  - Refused with: Code … is already used by another warehouse.
- **make default**: 
  - Refused with: A closed warehouse cannot be the main one.
- **close warehouse**: A warehouse can be closed once it is empty. Its history stays.
  - Refused with: Choose another main warehouse first.
  - Refused with: Move or write off the stock of this warehouse first.
  - Refused with: Finish the stock count of this warehouse first.
  - Refused with: This warehouse belongs to another store.
  - Refused with: … is closed.
- **adopt missing**: Every product with stock on its offer and no warehouse row gets one. Returns how many were fixed.
  - Refused with: There is not that much on hand.
  - Refused with: There is not that much reserved.
  - Refused with: Only … are free. The rest is reserved for orders.
- **sync**: Bring the quantity buyers can order in line with the warehouses.
- **mirror**: Called whenever an offer is saved. A stock number written straight onto the offer (price list, import, seeding)
- **set available**: Make the free stock of an offer equal to a number, by posting the difference as a movement.
- **receive**: Goods that arrived from the store's own supplier. A cost updates the average cost of the product.
  - Refused with: The cost is not a number.
  - Refused with: The cost cannot be below zero.
  - Refused with: Write the reason. It stays in the movement history.
- **adjust**: A correction up or down, typed with its sign: "-2" or "5".
- **write off**: Damaged, expired or lost goods leave stock.
- **transfer**: Stock leaves one warehouse and arrives in another. What buyers can order does not change.
  - Refused with: Choose a different warehouse to move the stock to.
- **set levels**: The level below which the product is on the reorder list, and the level to fill up to. Empty switches them off.
  - Refused with: The fill-up level cannot be below the reorder level.
- **reserve**: Keep goods for a marketplace order. Taken from the main warehouse first.
  - Refused with: "…": only
- **release**: The order was cancelled: the goods are free to sell again.
- **issue**: The order was delivered: the reserved goods leave the warehouse.
- **picked from**: Warehouse names an order is picked from, per offer. @return array<int, string>
- **start count**: Start counting a warehouse. The sheet lists what the system holds now.
  - Refused with: … is closed.
  - Refused with: A count of … is already open. Finish or cancel it first.
  - Refused with: … holds no products to count.
- **save count**: 
  - Refused with: This count is already closed.
  - Refused with: A counted quantity is not a number, or is below zero.
- **post count**: Close the count: every difference becomes one movement.
  - Refused with: This count is already closed.
  - Refused with: Count every product first. Type 0 for a product that is not there.
  - Refused with: "…": the counted quantity is below what is reserved for orders. Cancel or deliver those orders first.
- **cancel count**: 
  - Refused with: This count is already closed.
- **analysis**: What the stock is worth and how it behaves: the few products that carry most of the value,

## Supplier Insight Service

Supplier 360: documents, scorecards, action plans and a risk rating built from them.

- **add document**: 
  - Refused with: Choose the kind of document.
  - Refused with: Give the document a title.
  - Refused with: You can only add documents for your own company.
- **measured**: What the records say about a supplier in a quarter, with a mark from 1 to 5 for each of the four scorecard lines.
  - Refused with: The period looks like 2026-Q4.
- **alert risk**: Run by the scheduler: administrators hear once when a supplier becomes high risk, and again if it happens anew.
- **score**: 
  - Refused with: The period looks like 2026-Q4.
  - Refused with: Give each of the four marks a value from 1 to 5.
- **add action**: 
  - Refused with: An action needs a title and a due date.
- **complete action**: 
  - Refused with: This action is already closed.

## Supplier Lifecycle Service



- **change**: $qualified is set by the qualification review, which is the only way past a required qualification.
  - Refused with: Your role cannot change a supplier's status.
  - Refused with: A supplier cannot go from
  - Refused with: This supplier has not passed qualification yet. Review the form under Supplier registration.
  - Refused with: Give a reason. It is recorded in the supplier's history.

## System Service

Health checks for the system page, and the supplier import.

- **import suppliers**: Import suppliers. First row: name, email, city, contact, phone, category. New suppliers wait for approval.
  - Refused with: The file needs at least the column

## Time Off Service

Time off: asking, deciding, what is left of the year, who is away, and what an absence means for approvals.

- **balance**: What a person has of one kind of time off in a year, in working days.
- **request**: 
  - Refused with: Choose the kind of time off.
  - Refused with: This person has left the organisation.
  - Refused with: Give the first and the last day. The last day cannot be before the first.
  - Refused with: Time off cannot be longer than a year.
  - Refused with: There is no working day between these dates.
  - Refused with: This person already has time off on these dates.
  - Refused with: Not enough days left:
- **decide**: 
  - Refused with: This request was already decided.
  - Refused with: Say why the request is declined.
  - Refused with: Not enough days left: {…[
  - Refused with: This person approves documents. Choose who stands in while they are away.
- **cancel**: 
  - Refused with: Only time off that is waiting or still to come can be cancelled.
- **approves**: Whether this account decides approval steps of documents.
- **covered**: A stand-in that covers at least part of the days.
- **insight**: What somebody should know before deciding a request.
- **away on**: Approved time off that covers a day.
- **unattended**: Approvers who are away today and have nobody standing in.
- **calendar**: The "who is away" calendar: one row per person, one cell per day.
- **year**: One person's year at a glance: twelve months of days, each marked when the person is away.

## Transport Service

Transportation management: shipments built from inbound purchase orders, assigned to a carrier
and tracked to delivery, with carrier on-time performance and freight spend.

- **unassigned inbound**: Inbound purchase orders that are on the way but not yet on a shipment.

## User Accounts

The life of an account: invited, registered, approved or rejected, deactivated with a handover, reactivated,
and signed out of its devices. Every step is written to the activity log.

- **invite days**: Days an invitation link works (config auth.passwords.users.expire, in minutes).
- **invite expired**: An invitation whose link no longer works.
- **invite**: Adds a person. No password is chosen for them: they set their own through the emailed link.
  - Refused with: Choose the supplier company this person belongs to.
- **send invitation**: Sends (again) the link with which an invited person sets a password, with the note of the inviter.
- **checks**: What an administrator should know before approving a self-registered account.
- **reject**: 
  - Refused with: Say in a few words why the registration is rejected.
- **ask more**: Asks the person for something more; the account stays in the queue.
  - Refused with: Write what you need from the person.
- **work**: What a person holds that someone must take over when the account is closed.
- **stand in**: The stand-in that is in force today or comes next.
- **deactivate**: Closes an account. Open documents go to the person named; nobody keeps a session.
  - Refused with: You cannot deactivate your own account.
  - Refused with: This is the last active administrator. Add another one first.
  - Refused with: Choose who takes over the open documents of this person.
  - Refused with: Choose an active colleague of your own organisation.
- **reactivate**: 
  - Refused with: Only a deactivated account can be reactivated.
- **sessions**: Where a person is signed in. Known only when sessions are kept in the database.
- **sign out**: Ends one session of a person, or all of them; "remember me" stops working on every device.
- **device**: "Chrome on Windows" from a browser's own description of itself.
- **cents**: 
  - Refused with: This registration was already decided.

## Warehouse Ops

Extended warehouse management: storage bins and the tasks that move stock through them -
put away on receipt, pick for despatch, internal moves and counts.

- **generate putaway**: Create a put-away task for each recent receipt that does not have one yet.
- **label**: A distinguishing label, since many warehouses are named the same ("Main warehouse").
- **overview**: One row per warehouse: bins, utilisation, open tasks, stock lines and value.
- **warehouse detail**: Detail for one warehouse: its bins, open tasks and the stock it holds.

## Workforce Service

The workforce: employees with their department, position and reporting line, what they may approve,
and the people who join and leave. Time off is in TimeOffService, checklists in ChecklistService.

- **seed from users**: Create an employee for each active staff user that does not have one yet.
- **next number**: The next free employee number: the prefix from the settings and four digits.
- **save**: Adds an employee or changes one. Changes of position, department, manager and limit go to the history.
  - Refused with: An employee needs a name.
  - Refused with: The work email is not a valid address.
  - Refused with: Another employee already has this work email.
  - Refused with: The approval limit is not a valid amount.
  - Refused with: The … is not a valid date.
  - Refused with: Probation cannot end before the first day.
  - Refused with: Choose a manager who works here.
  - Refused with: This would make a circle: the manager you chose reports to this person.
- **depart**: Records that a person leaves. Until the last day has passed they stay active.
  - Refused with: This person has already left.
  - Refused with: Give the last working day. It cannot be before the first day.
  - Refused with: Say why the person leaves.
- **stay**: The person stays after all.
  - Refused with: No departure is recorded for this person.
- **finish**: The last day has passed: the person is no longer part of the workforce.
- **without manager**: Employees whose manager is missing: nobody set, or the manager has left. People at the top who lead others are not counted.
- **attention**: What an administrator should look at, most urgent first. Only lines with something behind them are returned.
- **flow**: People who joined and left in each of the last six months. @return array<int, array{0:string,1:int,2:int}>
- **tree**: The reporting lines as a tree. Children of a person are loaded only when the person is open.
- **save department**: 
  - Refused with: Give the department a name.
  - Refused with: A department with this name already exists.
  - Refused with: A department cannot be part of itself.
- **remove department**: 
  - Refused with: People still work in this department. Move them first.
  - Refused with: Other departments are part of this one. Move them first.
- **save position**: 
  - Refused with: Give the position a name.
  - Refused with: A position with this name already exists.
  - Refused with: The grade is a number from 1 to 20.
  - Refused with: The approval limit is not a valid amount.
- **remove position**: 
  - Refused with: People still hold this position. Give them another one first.
