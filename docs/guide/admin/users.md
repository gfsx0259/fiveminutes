---
role: admin
page: /users
title: Users
---
# Users
Users is a plain list of the people who own an account in your organization: partner and affiliate owners and the managers. Use it to open an owner's team or to sign in as an owner to see their cabinet.

## What you see
- A table named **Users** and an **Export** button that saves `users.csv` with what is on screen.
- Columns:
  - **Email**: the sign-in e-mail of the account owner or manager.
  - **Company**: the company name, empty for managers.
  - **Role**: **Partner**, **Affiliate** or **Admin**.
- Rows are sorted by e-mail. There is no search box or filter, so use your browser's find or the Companies page when the list is long.
- On each partner or affiliate row two buttons:
  - **Team** opens a window with the teams and people inside that account. Each person shows an access role (for example Viewer, Editor, Finance or Team lead) and a status.
  - **Sign in as** opens the cabinet of that owner.
- On a manager row the action cell shows a dash, because you cannot sign in as a manager.

The list shows only account owners and managers. People added later by an owner to their own team are not rows here. You see them through **Team**.

A profile page for one user also exists, but it only shows the e-mail and the role.

## How the numbers are counted
The page shows no figures. The list is loaded when you open the page and is not refreshed while you stay on it.

## How to …
**See who is in a company's team**
1. Find the owner row and click **Team**.
2. The window lists people without a team first, then each team with its people and sub-teams.

**Remove a person from a company's team**
1. Open **Team** for the owner.
2. Click **Remove** next to the person and confirm.
3. The person loses access to the account right away.

**Look at a cabinet as the owner sees it**
1. Click **Sign in as** on the owner row.
2. Work in the cabinet. A bar at the top reads "Viewing as …". Click **Stop impersonating** in that bar to return to your own cabinet.

## Rules and limits
- Any manager can open Users, whatever the role. No manager role is checked for **Team**, **Remove** or **Sign in as**.
- You can sign in only as a partner or an affiliate of your own organization. You cannot sign in as a manager or as yourself.
- Signing in as an owner is written to Activity as a Security event, and so is the end of the session.
- The same **Sign in as** is also on the company card in Companies.
- Removing someone from a team shows in the account's own team activity.

## Questions
**Why can't I find an employee of a partner here?**
Only the owner is a row. Employees are in the owner's **Team** window.

**Can I change a user's e-mail or role here?**
No. The page is read-only apart from Team removal and signing in.

**Why is there no Sign in as for some rows?**
Those rows are managers.

**Where do I add or block a company?**
In Companies and Pipeline. Users does not change companies.
