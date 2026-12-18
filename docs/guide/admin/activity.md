---
role: admin
page: /activity
title: Activity
---
# Activity
Activity is the log of who changed what and when: money, accounts, settings, access and integrations. Use it to check what a colleague did, why a balance changed or what happened to one company.

## What you see
- The page title, a **period picker** and **Export CSV**.
- A row of categories with counts: **All**, **Money**, **Accounts**, **Marketplace**, **Settings**, **Security**, **Integrations**. On a phone this is a select.
- Three quick views with counts: **Sign-ins as accounts** (a manager opened a partner or affiliate cabinet), **Changes by admins** (edits that show a value before and after) and **System alerts** (events the platform raised by itself). Click one to filter, click again to clear.
- A **Who** select: each manager by name, **Partner and affiliate accounts**, or **System**.
- A search box ("Text, account or IP") and a filter menu with **Account**. Active filters show as chips with a clear option.
- The list itself, newest first. Each entry has the time, a category icon, the text, who did it (manager, partner account, affiliate account or system), and a link to what it concerns, such as a company. Edits show each field with the old value, an arrow and the new value. Entries made while a manager was signed in as an account carry "as <account>". Some security entries show an IP address. Fresh entries are marked **New**.
- Similar entries by the same person in the same category, each within 10 minutes of the one before, are folded into one group that you can open.

## How the numbers are counted
- The page loads the last 30 days and at most the 1000 newest entries. A longer period shows only that part. Within a busy period the oldest entries can be missing.
- Category and quick-view counts follow the period and the other filters you set.
- The list merges three sources: manager and system events, actions in partner and affiliate teams (invitations, removals, budget changes) and the outcome of top-up and withdrawal requests. A request outcome is shown on its own only when no manager entry exists for it.
- Times follow your browser's time zone.

## How to …
**See what happened to one company**
1. Open the company card and the **Activity** tab, then click **Open in Activity**.
2. Or use the filter menu here and pick the **Account**.

**See what a colleague did**
1. Choose the person in **Who**.
2. Add a category or a period to narrow the list.

**Find who changed a balance or a fee**
1. Click **Money** or **Accounts**.
2. Turn on **Changes by admins**. Each entry shows the field, the old value and the new one.

**Check who looked inside a cabinet**
Turn on **Sign-ins as accounts**. Each sign-in and each end of session is listed with the manager and the account.

**Export**
Click **Export CSV**. The file `activity.csv` has Time, Category, Who, Who kind, Signed in as, What, Target, Changes and IP, for the entries currently shown.

## Rules and limits
- Any manager can read Activity. Nobody can edit or delete entries.
- Exporting is itself logged as a Security entry such as "Exported 120 activity entries to CSV". The same holds for exports from Transactions and Deliveries.
- The text is cut at 500 characters.
- Reasons and notes that managers write in dialogs are part of the text, so keep them factual.
- While the tab is visible, the admin data, including this list, is reloaded about once a minute when it is older than 30 seconds.

## Questions
**Why can't I see something from two months ago?**
The page keeps the last 30 days only.

**Does Activity show what partners and affiliates do?**
Only team actions (for example invitations, removals, budget changes, opened or moved orders and demands) and the outcome of their money requests. They are marked as partner or affiliate accounts.

**What does "as" mean next to a name?**
That manager was signed in as the account at the time.

**Why does one entry stand for many?**
Similar entries by the same actor, each within 10 minutes of the previous one, are grouped. Open the group to see each one.
