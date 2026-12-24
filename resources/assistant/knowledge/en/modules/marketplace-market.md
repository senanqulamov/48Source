# Marketplace & catalogue

Categories group products and requests. They decide which suppliers are suggested for a request.

- **Module:** Marketplace
- **Permission area:** Marketplace orders

## Who can use it

| Role | View | Create | Edit | Approve |
|---|---|---|---|---|
| Administrator | yes | yes | yes | yes |
| Buyer | yes | yes | yes | no |
| Supplier | yes | yes | yes | yes |
| Seller | yes | yes | yes | yes |
| Market worker | yes | no | yes | no |
| Supplier field worker | no | no | no | no |

## Pages

### Categories

Two levels: groups and the categories inside them. Categories decide which suppliers are suggested for a request.

Categories group products and requests. They decide which suppliers are suggested for a request.

**What you can do here**

- Add, rename and nest categories

Categories decide which suppliers are suggested for a request.

- **Address:** `/categories`
- **Where to find it:** Administrator: Source > Categories
- **Permission area:** Products & markets (view)
- **Table columns:** "Category", "Suppliers", "Requests"
- **Buttons:** "Add category", "Edit …", "Cancel", "Save category"
- **Fields:** "Name", "Group"
- **Choices offered in lists:** "None - this is a group"

**Windows and side panels**

- Window "Edit category … Add category" - Fields: "Name", "Group" - Buttons: "Cancel", "Save category"

**When there is nothing to show**

- No categories yet: Add a group first, then the categories inside it.

**What each field must hold**

- `f.name: required|string|min:2|max:80`
- `f.parent_id: nullable|exists:categories,id`

### Products … Marketplace

Products you can see across the markets open to you. Compare the offers of each one, add what you need to the basket and place an order. … Search every seller and market at once. Open a product to compare its offers side by side, then take each item from the seller that suits you. One basket, as many sellers as you like.

**Marketplace.** Search every seller and market at once.

**What you can do here**

- Filter by category, seller, market and delivery time
- Switch between By product and All offers
- Compare the offers of one product and add to basket

**Tip:** Long filter lists show a few options; type in the small search box to find the rest.

The marketplace. Search products, compare the sellers of each one and fill your basket.

- **Address:** `/market`
- **Where to find it:** Buyer: Marketplace > Marketplace; Supplier: Marketplace > Buy products
- **Permission area:** Marketplace orders (view)
- **Figures at the top:** "Products", "In stock (can be ordered now)", "Out of stock (not orderable now)", "Stock value (at list prices)"
- **Table columns:** "Product", "Seller", "Market", "Price", "In stock", "Delivery", "Min. order", "SKU", "Category", "Sellers", "From", "Availability", "Fastest"
- **Buttons:** "Source a request", "Basket ($basket)…", "Showcase", "Table", "All …", "All categories…", "Clear all", "By product", "All offers", "Remove filter …", "Clear filters", "Compare", "Added / Add", "Compare … offer…", "Update / Add", "Open basket"
- **Choices offered in lists:** "Name A-Z", "Price: low to high", "Price: high to low", "Fastest delivery", "Any availability", "In stock", "Low stock", "Unavailable", "All markets", "Best match"

**Windows and side panels**

- Side panel "Compare offers" - Buttons: "Update / Add", "Open basket"

**When there is nothing to show**

- No offers match: Try another word or clear the filters.
- No products match: Try another word or clear the filters.
- Not available right now: No store has this product in stock at the moment.

### Products … Marketplace

Products you can see across the markets open to you. Compare the offers of each one, add what you need to the basket and place an order. … Search every seller and market at once. Open a product to compare its offers side by side, then take each item from the seller that suits you. One basket, as many sellers as you like.

**Products.** Every product the stores list, with sellers, lowest price and stock.

**What you can do here**

- Filter by category, availability and market
- Switch between Showcase and Table

Every product the stores list, with its sellers, lowest price and stock.

- **Address:** `/market/catalogue`
- **Where to find it:** Administrator: Marketplace > Products; Buyer: Network > Products; Supplier: Marketplace > Products
- **Permission area:** Marketplace orders (view)
- **Figures at the top:** "Products", "In stock (can be ordered now)", "Out of stock (not orderable now)", "Stock value (at list prices)"
- **Table columns:** "Product", "Seller", "Market", "Price", "In stock", "Delivery", "Min. order", "SKU", "Category", "Sellers", "From", "Availability", "Fastest"
- **Buttons:** "Source a request", "Basket ($basket)…", "Showcase", "Table", "All …", "All categories…", "Clear all", "By product", "All offers", "Remove filter …", "Clear filters", "Compare", "Added / Add", "Compare … offer…", "Update / Add", "Open basket"
- **Choices offered in lists:** "Name A-Z", "Price: low to high", "Price: high to low", "Fastest delivery", "Any availability", "In stock", "Low stock", "Unavailable", "All markets", "Best match"

**Windows and side panels**

- Side panel "Compare offers" - Buttons: "Update / Add", "Open basket"

**When there is nothing to show**

- No offers match: Try another word or clear the filters.
- No products match: Try another word or clear the filters.
- Not available right now: No store has this product in stock at the moment.

### Markets

Marketplaces where sellers list products, with the stores and workers attached to each. … Markets open to you. Open one to see its stores and what is sold there.

The markets, what is sold in each, and how many stores and workers they have.

**What you can do here**

- Open a market to see its products
- Administrator: manage markets and stores

The markets, what is sold in each, and how many stores and workers they have.

- **Address:** `/market/markets`
- **Where to find it:** Administrator: Marketplace > Markets & stores; Buyer: Network > Markets; Supplier: Marketplace > Markets; Seller: Marketplace > Markets
- **Permission area:** Marketplace orders (view)
- **Figures at the top:** "Markets", "Products listed (across all markets)", "Open orders (being prepared or shipped)", "Market workers (assigned to stores)"
- **Table columns:** "Product", "Category", "Price", "Lead", "Stock"
- **Buttons:** "Manage markets and stores", "……No city", "Open market", "Browse all products in this market", "Back to …", "Browse this store in the marketplace"

**When there is nothing to show**

- No markets yet: Add a market first, then its stores. … No market is open to you at the moment.
- No active stores: This market has no stores open right now.
- No offers: This store has nothing listed right now.

### Basket

One order is placed for each store. Stock is reserved when you place the orders. … Nothing here yet.

Products you picked in the marketplace.

**What you can do here**

- Change quantities, remove lines
- Place the order: one order per store

Products you picked in the marketplace. One order is placed per store.

- **Address:** `/market/basket`
- **Where to find it:** Buyer: Marketplace > Basket; Supplier: Marketplace > Basket
- **Permission area:** Marketplace orders (view)
- **Table columns:** "Product", "Unit price", "Quantity", "Total"
- **Buttons:** "Add more products", "Open marketplace", "Source a request", "Remove …", "Place …"
- **Sections on the page:** "Place the orders"
- **Fields:** "Deliver to", "Note to the stores"

**When there is nothing to show**

- Your basket is empty: Browse the marketplace, or let the sourcing page find sellers for a request.

**Notes on the page**

- Each store confirms its own order. You can cancel an order until its store confirms it.

### Source a request

For each item of a request, see which stores sell it and at what price. Buy every item from the seller you choose.

Pick a request and see, item by item, which stores sell it and at what price.

- **Address:** `/market/sourcing/{number?}`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Marketplace orders (view)
- **Table columns:** "Product and store", "Unit price", "Smallest order", "In stock", "Ready in", "For …"
- **Buttons:** "Basket ($basket)…", "Add cheapest mix", "Add"
- **Choices offered in lists:** "Choose a request", "… - …"

**When there is nothing to show**

- Choose a request: You have no open or won requests to source for. … Pick a request above to see matching products for each of its items.

### Sales … Marketplace orders

Orders buyers placed with your store. Confirm them, then pick and deliver. … What you bought in the marketplace, one order per store.

**Marketplace orders.** Marketplace orders and their status.

**What you can do here**

- Buyer: follow your orders
- Seller: confirm new orders
- Worker: mark Ready and Delivered
- Export the list

Marketplace orders, one per store.

- **Address:** `/market/orders`
- **Where to find it:** Administrator: Marketplace > Marketplace orders; Buyer: Marketplace > My marketplace orders; Supplier: Marketplace > Marketplace orders; Seller: Marketplace > Orders; Market worker: My work > Orders
- **Permission area:** Marketplace orders (view)
- **Table columns:** "Order", "Buyer / Store", "For request", "Lines", "Amount", "Placed", "Status"
- **Search box:** "Search order, store or product"
- **Buttons:** "Open marketplace", "Export"

**When there is nothing to show**

- No sales yet … No marketplace orders yet: Orders appear here as soon as a buyer places one. … Put products in the basket and place your first order.

### Marketplace order

- **Address:** `/market/orders/{number}`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Marketplace orders (view)
- **Table columns:** "Product", "Quantity", "Unit price", "Total"
- **Buttons:** "PDF", "Cancel order", "Open …", "Keep the order"
- **Sections on the page:** "Items", "Store tasks", "History"
- **Fields:** "Reason"

**Windows and side panels**

- Window "Cancel this order?" - Opened with: "Cancel order" - Fields: "Reason" - Buttons: "Keep the order", "Cancel order"

**Notes on the page**

- Cancelled on …. …

### My products

**Products (seller price list).** Your price list: prices, stock, delivery time and smallest order.

**What you can do here**

- Add or change an offer
- Import the whole list from Excel

Your price list: prices, stock and smallest order. Import it from Excel.

- **Address:** `/market/products`
- **Where to find it:** Seller: Marketplace > Products
- **Permission area:** Marketplace orders (view)
- **Table columns:** "Product", "Category", "Price", "Smallest order", "Stock", "Ready in", "Status", "Actions"
- **Search box:** "Search product or SKU"
- **Buttons:** "Import price list", "Add product", "Pause / Resume", "Edit …", "Cancel", "Save", "Template", "Close", "Import"
- **Fields:** "SKU", "Name", "Unit", "Category", "Price per unit", "Stock", "Smallest order", "Ready in, days"
- **Choices offered in lists:** "No category"

**Windows and side panels**

- Window "Edit product … Add product" - Fields: "SKU", "Name", "Unit", "Category", "Price per unit", "Stock", "Smallest order", "Ready in, days" - Buttons: "Cancel", "Save"
- Window "Import a price list" - Opened with: "Import price list" - Buttons: "Template", "Close", "Import"

**When there is nothing to show**

- No products yet: Add your first product, or import your whole price list from Excel.

**Notes on the page**

- … offer(s) saved. ($report['errors']) … row(s) were skipped: ($report['errors'] as $e)…

**What each field must hold**

- `file: required|file|mimes:xlsx,csv,txt|max:2048`

### Tasks

Pick the goods for confirmed orders, then deliver them. Finishing a task moves the order on and tells the buyer.

**Today / Worker tasks.** The goods of confirmed orders to pick and deliver.

**What you can do here**

- See what to pick for each order
- Mark an order Ready, then Delivered

Pick and deliver the goods of confirmed orders.

- **Address:** `/market/tasks`
- **Where to find it:** Seller: Team > Worker tasks; Market worker: My work > Today
- **Permission area:** Marketplace orders (view)
- **Tabs:** "To do", "Done"
- **Table columns:** "Product", "SKU", "Quantity"
- **Buttons:** "Picked / Delivered"

**When there is nothing to show**

- Nothing to do right now … No finished tasks yet: Tasks appear when the store confirms an order.

### Stock control

Stock of every seller on the marketplace: what is on hand, what is reserved for orders, what moved and why. … What you have on hand in each warehouse, what is reserved for orders and what is free to sell. Every change is a movement with a reason.

**Stock.** Stock of your products per warehouse, with every movement.

**What you can do here**

- Record a receipt, an adjustment, a write-off or a transfer
- Set the smallest and largest level
- Add warehouses
- Count stock and post the differences
- Export balances and movements

**Tip:** The tab Movements shows who changed what and why.

Stock in every warehouse: on hand, reserved, movements, counts and what to reorder.

- **Address:** `/market/stock`
- **Where to find it:** Administrator: Marketplace > Stock; Seller: Marketplace > Stock
- **Permission area:** Marketplace orders (view)
- **Figures at the top:** "Stock value", "Reserved for orders", "Low stock", "Out of stock"
- **Table columns:** "Product", "Warehouse", "On hand", "Reserved", "Available", "Reorder at", "Value", "Status", "Fill up to", "Suggested order", "Cost", "Date", "Type", "Quantity", "Stock after", "Document", "Posted by", "Count", "Started", "Started by", "Counted", "Differences", "Class", "Products", "Free", "Sold in 30 days", "Days left", "In the system", "Difference"
- **Search box:** "Search product or SKU", "Search product, document or note", "Search count or warehouse"
- **Buttons:** "Transfer", "Adjust", "Stock count", "Receive stock", "Receive", "Start a count", "Add warehouse", "Show stock", "Edit", "Make main", "Close / Open again", "Cancel", "Receive / Post adjustment / Transfer / Write off", "Reorder levels", "Write off", "Save", "Cancel count", "Save for later", "Post differences"
- **Sections on the page:** "Where the value is - ABC classes", "Largest stock positions", "Runs out first - Free stock divided by what sold per day in the last 30 days", "Not sold for 90 days - Money that sits on the shelf", "Value by warehouse"
- **Fields:** "Product", "From warehouse … Warehouse", "To warehouse", "Change, + or - … Quantity", "Cost per unit", "Delivery note", "Note … Reason", "Reorder at", "Fill up to", "Seller", "Name", "Code", "Address", "Storekeeper"
- **Choices offered in lists:** "Choose a product", "… (…) ($admin) - …", "Choose a warehouse", "… ($admin) - …", "Choose a seller"

**Windows and side panels**

- Window "Reorder levels" - Fields: "Reorder at", "Fill up to" - Buttons: "Cancel", "Save"
- Window "Edit warehouse … Add warehouse" - Fields: "Seller", "Name", "Code", "Address", "Storekeeper" - Buttons: "Cancel", "Save"

**When there is nothing to show**

- Nothing to reorder: Every product with a reorder level is above it. Set reorder levels on the Stock levels tab.
- No stock yet: Stock appears here as soon as a product is on the price list. Receive stock to add to it.
- No movements yet: Every receipt, sale, transfer and correction is listed here with who posted it.
- No stock counts yet: Count a warehouse to compare the shelf with the system. Differences are posted in one step.
- Nothing to analyse yet: The analysis appears when products have stock.
- No sales in the last 30 days: Days of cover appear when marketplace orders are delivered.
- Everything in stock has sold recently: Products with stock and no sale for 90 days are listed here.
- No warehouses yet: A warehouse is any place you keep goods: a store room, the shop floor, a depot.

**Questions the page asks before an action**

- Cancel this count? Nothing is posted and stock stays as it is.

**Notes on the page**

- Products in stock without a cost: …. Their value counts as zero. Record a receipt with a cost to value them. ($canEdit) Receive stock
- The saved count differs from the system for some products.

### Catalogue

Items your company has under contract, ready to order at the agreed price.

**What you can do here**

- Search the items of all contracts open to the catalogue
- Enter quantities and place the order in one step
- See the limit per order under each item

**Tip:** A buyer decides on the contract page which contracts appear here.

- **Address:** `/catalogue`
- **Where to find it:** Administrator: Buy > Catalogue; Buyer: Sourcing > Catalogue
- **Permission area:** Requisitions (create)
- **Table columns:** "Item", "Supplier", "Quantity", "Unit price", "Total"
- **Buttons:** "isEmpty())>Order …", "Back", "Place the order"
- **Fields:** "Needed by", "Note for the supplier"

**Windows and side panels**

- Window "Your order" - Opened with: "isEmpty())>Order …" - Fields: "Needed by", "Note for the supplier" - Buttons: "Back", "Place the order"

**When there is nothing to show**

- Nothing in the catalogue: A buyer opens a contract to the catalogue on the contract page. Its items then appear here.

## How to

### Buying on the marketplace

For everyday goods, buy directly from the stores without a request for quotation.

1. **Buyer:** Open Marketplace. Search or filter by category, seller, market and delivery time. Switch between By product and All offers.
2. **Buyer:** Open a product to compare its sellers: price, stock, delivery time and smallest order. Add the offer you want to the basket.
3. **Buyer:** Open Basket, check quantities and place the order. One order is created for each store.
4. **Seller:** Open Orders and confirm the new order.
5. **Worker:** The order appears under Today. Pick the goods, mark the order Ready, then Delivered when handed over.
6. **Buyer:** Follow the status under My marketplace orders: Placed, Confirmed, Ready, Delivered.

**Good to know**

- Source a request shows, item by item, which stores sell the items of a request and at what price.
- A seller keeps the price list under Products and can import it from Excel.

### Stock control in the marketplace

Stock is kept per warehouse. Every change is a movement with a reason, so the balance can always be explained.

1. **Seller:** Open Stock and record a receipt with quantity and cost. The average cost of the product is recalculated.
2. **Seller:** Set the smallest and largest level of a product. Products below the smallest level are shown as Low.
3. **Buyer:** A marketplace order reserves the stock. When it is delivered, the stock is issued.
4. **Seller:** Start a stock count, enter what is on the shelf and post it. Differences become adjustments.

**Good to know**

- A write-off and an adjustment need a reason.
- Stock moves between warehouses with a transfer.

### Ordering from the catalogue

Items under a contract can be ordered straight from the catalogue. The price and the supplier are already agreed, so no new request is needed.

1. **Buyer:** On an active contract choose Open to the catalogue. You can set the most a person may order at a time.
2. **Buyer:** Open Catalogue, enter quantities next to the items you need and choose Order. Add the date you need them by and a note for the supplier.
3. **Supplier:** Accept the release order on the contract page. It becomes a purchase order.
4. **Buyer:** Record the goods receipt on the purchase order when the goods arrive.

**Good to know**

- An order above the limit, or above what is left of the contract, is refused with the reason.

### Edit category … Add category

1. Open Categories (Source > Categories).
2. Fill in: Name, Group.
3. Choose "Save category" to finish.

### Cancel this order?

1. Open Marketplace order.
2. Choose "Cancel order".
3. Fill in: Reason.
4. Choose "Cancel order" to finish.

### Edit product … Add product

1. Open My products (Marketplace > Products).
2. Fill in: SKU, Name, Unit, Category, Price per unit, Stock, Smallest order, Ready in, days.
3. Choose "Save" to finish.

### Reorder levels

1. Open Stock control (Marketplace > Stock).
2. Fill in: Reorder at, Fill up to.
3. Choose "Save" to finish.

### Edit warehouse … Add warehouse

1. Open Stock control (Marketplace > Stock).
2. Fill in: Seller, Name, Code, Address, Storekeeper.
3. Choose "Save" to finish.

### Your order

1. Open Catalogue (Buy > Catalogue).
2. Choose "isEmpty())>Order …".
3. Fill in: Needed by, Note for the supplier.
4. Choose "Place the order" to finish.

## Statuses

**Marketplace order**

- **Placed**: Sent to the store.
- **Confirmed**: Accepted by the seller.
- **Ready**: Picked and ready to hand over.
- **Delivered**: Handed over.
- **Cancelled**: Stopped.

Code in the system: `active`, `cancelled`, `confirmed`, `counting`, `delivered`, `placed`, `ready`

## Rules the system enforces

- The quantity for … is not a number.
- Enter a quantity above zero for ….
- "…" from … is no longer on sale.
- "…" from …: the smallest order is
- "…" from …: only
- Your role cannot buy in the marketplace.
- Your supplier account is not active.
- Your basket is empty.
- Say where the goods should be delivered.
- {…[
- You cannot move this order to its next step.
- This order can no longer be cancelled by you.
- Give a short reason for cancelling.
- No store has a matching product in stock for any item of this request.
- You cannot change this contract.
- Only an active contract can be opened to the catalogue.
- The limit per order is above zero, or empty for no limit.
- You cannot order from the catalogue.
- Enter a quantity for at least one item.
- The quantity for "…" is not a number.
- Your order on … is
- The SKU needs 2 to 40 letters, digits, dots or dashes.
- …: price, smallest order or stock is not a number.
- …: the price must be above zero.
- …: the smallest order must be above zero and stock cannot be negative.
- …: lead time is between 0 and 365 days.
- This offer belongs to another store.
- … is a new product: it needs a name and a unit.
- The file needs at least the columns
- You cannot change the stock of this store.
- … is not a number.
- … must be above zero.
- This warehouse belongs to another store.
- Give the warehouse a name of 2 to 120 characters.
- The code needs 2 to 20 letters, digits, dots or dashes.
- Code … is already used by another warehouse.
- A closed warehouse cannot be the main one.
- Choose another main warehouse first.
- Move or write off the stock of this warehouse first.
- Finish the stock count of this warehouse first.
- … is closed.
- There is not that much on hand.
- There is not that much reserved.
- Only … are free. The rest is reserved for orders.
- The cost is not a number.
- The cost cannot be below zero.
- Write the reason. It stays in the movement history.
- Choose a different warehouse to move the stock to.
- The fill-up level cannot be below the reorder level.
- "…": only
- A count of … is already open. Finish or cancel it first.
- … holds no products to count.
- This count is already closed.
- A counted quantity is not a number, or is below zero.
- Count every product first. Type 0 for a product that is not there.
- "…": the counted quantity is below what is reserved for orders. Cancel or deliver those orders first.

## Messages you may see

- … saved.
- Removed from the basket.
- Cheapest offer added for … of … items. Check the basket before ordering.
- {…[
- Choose the product and the warehouse.
- Choose the seller the warehouse belongs to.
- Choose the warehouse to count and press
- Ordered:

## FAQ

Q: Where do I find Marketplace & catalogue?
A: Administrator: menu Source > Categories. Buyer: menu Marketplace > Marketplace. Supplier: menu Marketplace > Buy products. Administrator: menu Marketplace > Products. Buyer: menu Network > Products. Supplier: menu Marketplace > Products. Administrator: menu Marketplace > Markets & stores. Buyer: menu Network > Markets. Supplier: menu Marketplace > Markets. Seller: menu Marketplace > Markets. Buyer: menu Marketplace > Basket. Supplier: menu Marketplace > Basket. Administrator: menu Marketplace > Marketplace orders. Buyer: menu Marketplace > My marketplace orders. Supplier: menu Marketplace > Marketplace orders. Seller: menu Marketplace > Orders. Market worker: menu My work > Orders. Seller: menu Marketplace > Products. Seller: menu Team > Worker tasks. Market worker: menu My work > Today. Administrator: menu Marketplace > Stock. Seller: menu Marketplace > Stock. Administrator: menu Buy > Catalogue. Buyer: menu Sourcing > Catalogue.

Q: Who has the "view" permission in Marketplace & catalogue?
A: Administrator, Buyer, Supplier, Seller, Market worker.

Q: Who has the "create" permission in Marketplace & catalogue?
A: Administrator, Buyer, Supplier, Seller.

Q: Who has the "edit" permission in Marketplace & catalogue?
A: Administrator, Buyer, Supplier, Seller, Market worker.

Q: Who has the "approve" permission in Marketplace & catalogue?
A: Administrator, Supplier, Seller.

Q: What can I do on the Categories page?
A: You can use these buttons: "Add category", "Edit …", "Cancel", "Save category".

Q: What does the Categories list show?
A: Its columns are: "Category", "Suppliers", "Requests".

Q: How do I use "Edit category … Add category"?
A: 1) Open Categories (Source > Categories). 2) Fill in: Name, Group. 3) Choose "Save category" to finish.

Q: What can I do on the Products … Marketplace page?
A: You can use these buttons: "Source a request", "Basket ($basket)…", "Showcase", "Table", "All …", "All categories…", "Clear all", "By product", "All offers", "Remove filter …", "Clear filters", "Compare", "Added / Add", "Compare … offer…", "Update / Add", "Open basket".

Q: What does the Products … Marketplace list show?
A: Its columns are: "Product", "Seller", "Market", "Price", "In stock", "Delivery", "Min. order", "SKU", "Category", "Sellers", "From", "Availability", "Fastest".

Q: What can I do on the Products … Marketplace page?
A: You can use these buttons: "Source a request", "Basket ($basket)…", "Showcase", "Table", "All …", "All categories…", "Clear all", "By product", "All offers", "Remove filter …", "Clear filters", "Compare", "Added / Add", "Compare … offer…", "Update / Add", "Open basket".

Q: What does the Products … Marketplace list show?
A: Its columns are: "Product", "Seller", "Market", "Price", "In stock", "Delivery", "Min. order", "SKU", "Category", "Sellers", "From", "Availability", "Fastest".

Q: What can I do on the Markets page?
A: You can use these buttons: "Manage markets and stores", "……No city", "Open market", "Browse all products in this market", "Back to …", "Browse this store in the marketplace".

Q: What does the Markets list show?
A: Its columns are: "Product", "Category", "Price", "Lead", "Stock".

Q: What can I do on the Basket page?
A: You can use these buttons: "Add more products", "Open marketplace", "Source a request", "Remove …", "Place …".

Q: What does the Basket list show?
A: Its columns are: "Product", "Unit price", "Quantity", "Total".

Q: What can I do on the Source a request page?
A: You can use these buttons: "Basket ($basket)…", "Add cheapest mix", "Add".

Q: What does the Source a request list show?
A: Its columns are: "Product and store", "Unit price", "Smallest order", "In stock", "Ready in", "For …".

Q: What can I do on the Sales … Marketplace orders page?
A: You can use these buttons: "Open marketplace", "Export".

Q: What does the Sales … Marketplace orders list show?
A: Its columns are: "Order", "Buyer / Store", "For request", "Lines", "Amount", "Placed", "Status".

Q: What can I do on the Marketplace order page?
A: You can use these buttons: "PDF", "Cancel order", "Open …", "Keep the order".

Q: What does the Marketplace order list show?
A: Its columns are: "Product", "Quantity", "Unit price", "Total".

Q: How do I use "Cancel this order?"?
A: 1) Open Marketplace order. 2) Choose "Cancel order". 3) Fill in: Reason. 4) Choose "Cancel order" to finish.

Q: What can I do on the My products page?
A: You can use these buttons: "Import price list", "Add product", "Pause / Resume", "Edit …", "Cancel", "Save", "Template", "Close", "Import".

Q: What does the My products list show?
A: Its columns are: "Product", "Category", "Price", "Smallest order", "Stock", "Ready in", "Status", "Actions".

Q: How do I use "Edit product … Add product"?
A: 1) Open My products (Marketplace > Products). 2) Fill in: SKU, Name, Unit, Category, Price per unit, Stock, Smallest order, Ready in, days. 3) Choose "Save" to finish.

Q: What can I do on the Tasks page?
A: You can use these buttons: "Picked / Delivered".

Q: What does the Tasks list show?
A: Its columns are: "Product", "SKU", "Quantity".

Q: What can I do on the Stock control page?
A: You can use these buttons: "Transfer", "Adjust", "Stock count", "Receive stock", "Receive", "Start a count", "Add warehouse", "Show stock", "Edit", "Make main", "Close / Open again", "Cancel", "Receive / Post adjustment / Transfer / Write off", "Reorder levels", "Write off", "Save", "Cancel count", "Save for later", "Post differences".

Q: What does the Stock control list show?
A: Its columns are: "Product", "Warehouse", "On hand", "Reserved", "Available", "Reorder at", "Value", "Status", "Fill up to", "Suggested order", "Cost", "Date", "Type", "Quantity", "Stock after", "Document", "Posted by", "Count", "Started", "Started by", "Counted", "Differences", "Class", "Products", "Free", "Sold in 30 days", "Days left", "In the system", "Difference".

Q: How do I use "Reorder levels"?
A: 1) Open Stock control (Marketplace > Stock). 2) Fill in: Reorder at, Fill up to. 3) Choose "Save" to finish.

Q: How do I use "Edit warehouse … Add warehouse"?
A: 1) Open Stock control (Marketplace > Stock). 2) Fill in: Seller, Name, Code, Address, Storekeeper. 3) Choose "Save" to finish.

Q: What can I do on the Catalogue page?
A: You can use these buttons: "isEmpty())>Order …", "Back", "Place the order".

Q: What does the Catalogue list show?
A: Its columns are: "Item", "Supplier", "Quantity", "Unit price", "Total".

Q: How do I use "Your order"?
A: 1) Open Catalogue (Buy > Catalogue). 2) Choose "isEmpty())>Order …". 3) Fill in: Needed by, Note for the supplier. 4) Choose "Place the order" to finish.

Q: What does the status "Placed" mean for a marketplace order?
A: Sent to the store.

Q: What does the status "Confirmed" mean for a marketplace order?
A: Accepted by the seller.

Q: What does the status "Ready" mean for a marketplace order?
A: Picked and ready to hand over.

Q: What does the status "Delivered" mean for a marketplace order?
A: Handed over.

Q: What does the status "Cancelled" mean for a marketplace order?
A: Stopped.

Q: How do I count the stock in a warehouse?
A: Open Stock control, tab Stock counts, choose the warehouse and start a count. Type what is on the shelf and post it. Every difference becomes a movement in the history.

Q: Can I order without a request for quotation?
A: Yes, when the item is under a contract that is open to the catalogue. Open Catalogue, enter the quantity and choose Order. The supplier accepts it and it becomes a purchase order.

Q: Why does the system refuse an action in Marketplace & catalogue?
A: It refuses when a rule is broken. The messages are: The quantity for … is not a number. | Enter a quantity above zero for …. | "…" from … is no longer on sale. | "…" from …: the smallest order is | "…" from …: only | Your role cannot buy in the marketplace. | Your supplier account is not active. | Your basket is empty. | Say where the goods should be delivered. | {…[ | You cannot move this order to its next step. | This order can no longer be cancelled by you.

Q: Where do I add a user of a supplier, a seller or store staff?
A: A user of a supplier is added under Suppliers, Supplier users. A seller or store staff is added under Markets & stores, Sellers & store staff. In both the user account comes first, then the supplier or the store, then the role.

Q: Where are Stock control, Inventory and Warehouse management?
A: They are one page now: Stock, in the menu group Marketplace. Its row of tabs has the stock levels, movements, reorder list, counts and warehouses, then Value and ABC (the old Inventory) and Bins and tasks (the old Warehouse management). Markets is inside Markets & stores, and Categories moved to the group Source. Old links still open.
