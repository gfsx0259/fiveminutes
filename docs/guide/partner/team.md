---
role: partner
page: /team
title: Team
---
# Team

Team is where you split the account into teams, invite people, decide what each person may do and give teams a spending budget. Every team sees only its own orders, leads and spend, and everything below it.

## What you see

Buttons **New team** and **Invite person** show for people who may build teams. Team leads also see two tabs: **Structure** and **Activity**.

**Structure** is a tree. The top row is **Whole account** with the owner and people placed directly on the account. Teams and sub-teams are below. Columns:
- **Name** and **Role**. A person shows their role: **Owner**, **Viewer**, **Editor**, **Finance**, **Team lead**, or "Custom" with the number of rights.
- **Leads**, **Spent**, **Approved** and **CR**, for people who may see reports. A team row adds up everything below it. The period picker above the tree sets the period.
- **Budget**: a bar with the share used and "$X left of $Y" per week or month, or "No limit" with a **Set limit** link. The account row shows the balance.

A person who has not joined yet shows an invite label, or **Invite expired** with **Resend**. A search box finds a team or a person.

Row menus (three dots) offer:
- Team: **Invite person here**, **Add sub-team**, **Budget**, **Rename or move**, **Delete team**.
- Person: **Copy sign-up link**, **Send the invite again**, **Access and team**, **Remove from team** (or **Revoke invite**), and **Make account owner** for the real owner.

**Activity** logs who changed what: teams, people, budgets, orders and data exports. Filters: **All**, **People and teams**, **Budgets**, **Orders**.

## How the numbers are counted

- **Budget** has a period: **Never** (a total that does not reset), **Monthly** or **Weekly**. Monthly starts on the first day of the month and weekly on Monday, at 00:00 UTC.
- The used part is money spent on leads bought in the period plus **Reserved by open orders**: the leads still to come in open day orders times their price. A team's figure includes all teams below it.
- **Left** is the budget minus the used part. It can go below zero.
- Alerts come at 80% and 100% of a budget, once for each period.

## How to …

**Create a team.** Press **New team**, enter a **Name** and choose where it lives (**Inside**). Names must differ inside one parent.

**Invite a person.**
1. Press **Invite person**.
2. Enter the e-mail, pick the **Team**, pick a **Role** (**Viewer**, **Editor**, **Finance**, **Team lead**).
3. To fine-tune, press **Customize rights** and tick single rights.
4. Press **Send invite**. An e-mail goes out and the sign-up link is copied. The link works for 7 days. **Send the invite again** renews it.

**Change access or team.** Row menu, **Access and team**, then **Save access**.

**Set a budget.** Row menu, **Budget**. Untick "No limit, the team spends from the account balance", enter **Budget, $**, choose **Resets**, press **Save budget**. The dialog shows the history of changes.

**Hand over the account.** The owner picks **Make account owner** on an active person.

**Delete a team.** Move or remove its people and sub-teams first. Its orders move one level up.

## Rules and limits

Roles on a partner account and their rights:
- **Viewer**: sees everything in the team, changes nothing. **See lead contacts**, **See orders and stock**, **See dashboard and reports**, **See balance and transactions**.
- **Editor**: Viewer rights plus **Work with leads**, **Buy leads and manage orders** and **Export CSV**. Cannot add funds.
- **Finance**: **See orders and stock**, **See dashboard and reports**, **Export CSV**, **See balance and transactions**, **Add funds**. Lead contacts stay hidden.
- **Team lead**: every right, including **Lead the team**: invite people, build sub-teams and hand out budgets below.

What a right opens:
- **See lead contacts**: phone and e-mail of bought leads.
- **Work with leads**: approve, reject, request again, and the Integration page.
- **See orders and stock**: My orders and Buy leads.
- **Buy leads and manage orders**: buy from stock, create, pause, resume and finish orders.
- **See dashboard and reports**: Dashboard and Reports.
- **See balance and transactions**: Balance and Transactions.
- **Add funds**: top-ups and withdrawals.

Limits:
- You can grant only rights you have yourself, and at least one. A team lead appoints leads only in teams below their own.
- People who work inside a team do not see Balance and Transactions: the wallet is kept at account level. Their top bar shows the team budget left when the team has a limit.
- A team cannot open an order or buy from stock that does not fit what is left of its budget, or of a budget above it.
- Only the owner, or a lead above the team, sets its budget. Budgets exist for partner teams only.
- The owner and the team leads of that team get an e-mail at 80% and 100% of a budget. The Team page and the bell show a warning.

## Questions

**Why can a person not see Balance?** They work inside a team. Only people placed on the whole account see the wallet.

**Why was my order refused by the budget?** The order cost, price times volume, is more than what is left of the team budget or of a budget above it.

**Who can add funds?** The owner and people with the **Add funds** right, for example the Finance role.
