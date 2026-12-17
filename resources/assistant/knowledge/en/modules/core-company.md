# Companies, sites and markets

The legal entities that buy, and their delivery addresses.

- **Module:** Administration
- **Permission area:** Products & markets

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

### Markets & stores

The markets, the stores that stand in them, and which seller and worker accounts belong to each store.

Markets, stores and which accounts belong to each store.

- **Address:** `/markets`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Products & markets (approve)
- **Table columns:** "Store", "Market", "People", "Products", "Status", "SKU", "Product", "Category", "Sellers", "From", "Orders", "Price", "Stock", "Lead"
- **Buttons:** "Add market", "Add store", "Edit …", "Retire / Restore", "Cancel", "Save market", "Save store", "Close market / Reopen market", "Edit details", "Suspend / Activate", "Close", "Suspend store / Activate store", "Edit & sellers", "Retire from the marketplace / Restore to the marketplace", "Remove …", "Add"
- **Sections on the page:** "Markets", "Stores", "Products", "Stores in this market", "Seller and worker accounts", "Price list - Top lines by stock", "Recent orders", "Specification - Product characteristics - the detail buyers see", "Sellers and prices - Every store that lists this product"
- **Fields:** "Name", "City", "Address", "Status", "Market", "Stall", "Phone", "Group", "Label", "Value", "Unit"
- **Choices offered in lists:** "Active", "Closed", "Choose a market", "Paused"

**Windows and side panels**

- Window "Edit market … Add market" - Fields: "Name", "City", "Address", "Status" - Buttons: "Cancel", "Save market"
- Window "Edit store … Add store" - Fields: "Name", "Market", "Stall", "Phone", "Status" - Buttons: "Cancel", "Save store"

**When there is nothing to show**

- No markets yet: Add the first market, then its stores.
- No stores yet: A store needs a market and at least one seller account.
- No products yet: Stores add products when they build their price list.

**Questions the page asks before an action**

- Close this market? / Reopen this market?
- Remove this specification?

### Companies and sites

The legal entities that buy, and the places goods are delivered to. A requisition, a request and an order can name one company and one delivery site; the printed order then shows who is billed and where to deliver.

**Companies & sites.** The legal entities that buy, and their delivery addresses.

**What you can do here**

- Add a company with its tax number and address
- Add sites: offices, warehouses, construction sites
- Choose the default company
- Say which buyers work for a company

**Tip:** A buyer assigned to a company can choose only among their companies.

The legal entities that buy and the sites goods are delivered to.

- **Address:** `/companies`
- **Where to find it:** Administrator: System > Companies & sites
- **Permission area:** System settings (view)
- **Tabs:** "Companies"
- **Figures at the top:** "Companies (legal entities that buy)", "Delivery sites (active)", "Default company (new documents start with it)", "Documents with a site (requisitions, requests and orders)"
- **Table columns:** "Code", "Site", "Company", "Type", "Contact", "Documents", "Status"
- **Search box:** "Search site, address or contact"
- **Buttons:** "Add site", "Add company", "Edit", "Buyers", "Make default", "Switch off / Switch on", "Delete …", "Cancel", "Save"
- **Fields:** "Legal name", "Code", "Tax number", "Address", "City", "Currency", "Company", "Type", "Name", "Delivery address", "Contact on site", "Phone", "Receiving hours"

**Windows and side panels**

- Window "Edit company … Add company" - Fields: "Legal name", "Code", "Tax number", "Address", "City", "Currency" - Buttons: "Cancel", "Save"
- Window "Edit site … Add site" - Fields: "Company", "Type", "Name", "Code", "Delivery address", "Contact on site", "Phone", "Receiving hours" - Buttons: "Cancel", "Save"
- Window "Who may use this company" - Buttons: "Cancel", "Save"

**When there is nothing to show**

- No companies yet: Add the legal entity that buys. Until then documents work as before, with a free-text delivery location.
- No delivery sites yet: A site has an address, a contact and the company it belongs to. Suppliers deliver to it.

**Questions the page asks before an action**

- Delete …? This cannot be undone.

## How to

### Edit market … Add market

1. Open Markets & stores.
2. Fill in: Name, City, Address, Status.
3. Choose "Save market" to finish.

### Edit store … Add store

1. Open Markets & stores.
2. Fill in: Name, Market, Stall, Phone, Status.
3. Choose "Save store" to finish.

### Edit company … Add company

1. Open Companies and sites (System > Companies & sites).
2. Fill in: Legal name, Code, Tax number, Address, City, Currency.
3. Choose "Save" to finish.

### Edit site … Add site

1. Open Companies and sites (System > Companies & sites).
2. Fill in: Company, Type, Name, Code, Delivery address, Contact on site, Phone, Receiving hours.
3. Choose "Save" to finish.

## Rules the system enforces

- Give the market a name that is not used yet.
- Give the store a name that is not used yet.
- Choose the market the store stands in.
- A specification needs both a label and a value.
- Only an administrator can change companies and sites.
- The code needs 2 to 20 letters, digits, dots or dashes.
- Code … is already used.
- Give the company its legal name, 2 to 160 characters.
- The currency is a three-letter code, for example AZN.
- Another company already has this tax number.
- A company that is switched off cannot be the default.
- Choose another default company first.
- … is on documents. Switch it off instead of deleting it.
- Delete or move the sites of this company first.
- Choose the company the site belongs to.
- Give the site a name of 2 to 160 characters.
- Give the delivery address: suppliers deliver to it.
- Choose the kind of site.
- Choose an active delivery site.
- Choose an active company.
- … does not belong to …. Choose one of its sites.
- You are not assigned to …. Choose one of your companies.
- Only the buyer of this order can change where it is delivered.
- The delivery site can be changed only while the order is a draft.

## Messages you may see

- Specification added.
- Removed ….

## FAQ

Q: Where do I find Companies, sites and markets?
A: Administrator: menu System > Companies & sites.

Q: Who has the "view" permission in Companies, sites and markets?
A: Administrator.

Q: Who has the "create" permission in Companies, sites and markets?
A: Administrator.

Q: Who has the "edit" permission in Companies, sites and markets?
A: Administrator.

Q: Who has the "approve" permission in Companies, sites and markets?
A: Administrator.

Q: What can I do on the Markets & stores page?
A: You can use these buttons: "Add market", "Add store", "Edit …", "Retire / Restore", "Cancel", "Save market", "Save store", "Close market / Reopen market", "Edit details", "Suspend / Activate", "Close", "Suspend store / Activate store", "Edit & sellers", "Retire from the marketplace / Restore to the marketplace", "Remove …", "Add".

Q: What does the Markets & stores list show?
A: Its columns are: "Store", "Market", "People", "Products", "Status", "SKU", "Product", "Category", "Sellers", "From", "Orders", "Price", "Stock", "Lead".

Q: How do I use "Edit market … Add market"?
A: 1) Open Markets & stores. 2) Fill in: Name, City, Address, Status. 3) Choose "Save market" to finish.

Q: How do I use "Edit store … Add store"?
A: 1) Open Markets & stores. 2) Fill in: Name, Market, Stall, Phone, Status. 3) Choose "Save store" to finish.

Q: What can I do on the Companies and sites page?
A: You can use these buttons: "Add site", "Add company", "Edit", "Buyers", "Make default", "Switch off / Switch on", "Delete …", "Cancel", "Save".

Q: What does the Companies and sites list show?
A: Its columns are: "Code", "Site", "Company", "Type", "Contact", "Documents", "Status".

Q: How do I use "Edit company … Add company"?
A: 1) Open Companies and sites (System > Companies & sites). 2) Fill in: Legal name, Code, Tax number, Address, City, Currency. 3) Choose "Save" to finish.

Q: How do I use "Edit site … Add site"?
A: 1) Open Companies and sites (System > Companies & sites). 2) Fill in: Company, Type, Name, Code, Delivery address, Contact on site, Phone, Receiving hours. 3) Choose "Save" to finish.

Q: Why does the system refuse an action in Companies, sites and markets?
A: It refuses when a rule is broken. The messages are: Give the market a name that is not used yet. | Give the store a name that is not used yet. | Choose the market the store stands in. | A specification needs both a label and a value. | Only an administrator can change companies and sites. | The code needs 2 to 20 letters, digits, dots or dashes. | Code … is already used. | Give the company its legal name, 2 to 160 characters. | The currency is a three-letter code, for example AZN. | Another company already has this tax number. | A company that is switched off cannot be the default. | Choose another default company first.
