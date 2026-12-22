# Structure

The holding, its companies, the sites and departments of each, and the people in them, as one tree that can be edited.

- **Module:** People

## Who can use it

Administrators open and change it. Changing companies, sites and the holding needs the right to edit System; changing departments and people needs the right to edit Users.

## How it works

- The holding is the top. There is one holding; companies are part of it or stand alone.
- The holding and every company can have a head, chosen from the people in Workforce.
- A site (warehouse, office, store, depot) belongs to the holding or to one company and can have a keeper, who receives what is delivered there.
- A department belongs to the holding or to one company. A department inside another one follows it, also when the outer one moves to another company.
- The name of a department is unique inside one company, so two companies may each have Finance.
- People are placed into a department, a position and a site with Person and Move. The department and the position on the person and on the account follow.
- The chart shows the holding, its companies and, when a company is opened, its departments. Pressing a box shows its departments, sites and people below.
- The purchase rules read this tree: Who does what can name the head of the department, the head of the company and the head of the holding as the person who does or checks a step.
- The Org chart page shows the company of each department, and the requisition form lists the departments by company.

## Pages

### Structure

The holding, its companies, the sites and departments of each, and the people in them, as one tree that can be edited.

- **Address:** `/workforce/structure`
- **Where to find it:** Administrator: People > Workforce > Structure
- **Buttons:** "Set up the holding", "New company", "Department", "Site", "Edit", "Who does what", "Person", "Department inside", "Move"

## FAQ

Q: How do I set up the holding and its companies?
A: Open Workforce, Structure. Choose Set up the holding, give it a name and a head, and keep the tick that puts the existing companies under it. Add more companies with New company. Each company can have a head, and a company can stand alone outside the holding.

Q: How do I put departments, sites and people into a company?
A: On the Structure page press the box of the company. Department adds a department to it, Site adds a warehouse, an office or a store with its keeper. Press a department to see its people; Person adds somebody to it and Move puts a person into another department, position or site. Two companies may each have a department with the same name.

Q: Can I open the people and documents shown in the Document flow?
A: Yes. Every stage name and document number in the Document flow opens its document; a receipt opens the order it belongs to and a payment opens its invoice. The name under a stage, in With now and in Who does what opens that person in Workforce, or the account, or a chat with them when you may not open Workforce. A supplier name opens the supplier.

Q: How do I add a person to Workforce?
A: Every person in Workforce is a user. Use Add employee in Workforce: first the user account, then the company, the department and the position. The role comes from the position, and the person gets an invitation to set a password. Suppliers, sellers and store staff are not part of Workforce: they are added in Suppliers and under Markets & stores.
