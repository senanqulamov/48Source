# Transportation

Shipments built from inbound orders, assigned to a carrier and tracked to delivery, with on-time performance and freight spend.

- **Module:** Orders & delivery
- **Permission area:** Purchase orders

## Who can use it

| Role | View | Create | Edit | Approve |
|---|---|---|---|---|
| Administrator | yes | yes | yes | yes |
| Buyer | yes | yes | yes | no |
| Supplier | no | no | no | no |
| Seller | no | no | no | no |
| Market worker | no | no | no | no |
| Supplier field worker | no | no | no | no |

## Pages

### Transportation

Shipments built from inbound orders, assigned to a carrier and tracked to delivery, with on-time performance and freight spend.

**What you can do here**

- Create a shipment from inbound orders and assign a carrier
- Mark a shipment in transit, then delivered
- Record the freight cost of a shipment
- Add carriers
- See on-time delivery and freight spend

Shipments from inbound orders, carriers and on-time delivery.

- **Address:** `/transport`
- **Where to find it:** Administrator: Buy > Transportation; Buyer: Sourcing > Transportation
- **Permission area:** Purchase orders (view)
- **Tabs:** "Shipments", "Carriers", "Load planning"
- **Figures at the top:** "Planned", "In transit", "Delivered", "On time", "Freight spend"
- **Table columns:** "Shipment", "Carrier", "Mode", "Orders", "Status", "On time", "Shipments", "Freight", "Order", "Supplier", "Expected"
- **Buttons:** "New carrier", "Create shipment", "Mark in transit / Mark delivered", "Save", "Close", "Cancel", "Add carrier"
- **Sections on the page:** "Inbound orders to ship - Issued but not yet on a shipment", "Orders on this shipment"
- **Fields:** "Freight cost", "Name", "Mode", "Code"
- **Choices offered in lists:** "Carrier (optional)"

**Windows and side panels**

- Window "New carrier" - Opened with: "New carrier" - Fields: "Name", "Mode", "Code" - Buttons: "Cancel", "Add carrier"

**When there is nothing to show**

- No shipments: Build a shipment from inbound orders on the Load planning tab.
- No carriers yet: Add a carrier to assign shipments and track performance.

## How to

### New carrier

1. Open Transportation (Buy > Transportation).
2. Choose "New carrier".
3. Fill in: Name, Mode, Code.
4. Choose "Add carrier" to finish.

## Statuses

Code in the system: `delivered`, `in_transit`, `planned`

## Messages you may see

- Shipment updated.

## FAQ

Q: Where do I find Transportation?
A: Administrator: menu Buy > Transportation. Buyer: menu Sourcing > Transportation.

Q: Who has the "view" permission in Transportation?
A: Administrator, Buyer.

Q: Who has the "create" permission in Transportation?
A: Administrator, Buyer.

Q: Who has the "edit" permission in Transportation?
A: Administrator, Buyer.

Q: Who has the "approve" permission in Transportation?
A: Administrator.

Q: What can I do on the Transportation page?
A: You can use these buttons: "New carrier", "Create shipment", "Mark in transit / Mark delivered", "Save", "Close", "Cancel", "Add carrier".

Q: What does the Transportation list show?
A: Its columns are: "Shipment", "Carrier", "Mode", "Orders", "Status", "On time", "Shipments", "Freight", "Order", "Supplier", "Expected".

Q: How do I use "New carrier"?
A: 1) Open Transportation (Buy > Transportation). 2) Choose "New carrier". 3) Fill in: Name, Mode, Code. 4) Choose "Add carrier" to finish.
