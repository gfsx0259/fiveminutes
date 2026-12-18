---
role: admin
page: /tasks
title: Admin notifications, bell and menu badges
---
# Admin notifications, bell and menu badges
The bell in the top bar and the small numbers in the menu tell a manager what needs attention without opening each page. They are built from your tasks, the Approvals queue, the Pipeline limits, partner CRM health and money requests.

## What you see
**The bell** is at the top right of every admin page. A number on it counts the new tasks you have not seen yet (it shows 9+ above nine). Click it to open a panel:
- **New tasks**: up to 6 tasks with the title, the company and a detail, and a line under it. The line reads **Take the task** when the task is yours, or "<name> has not taken it" when it belongs to a colleague. Click a row to open Tasks.
- **Mark all read**: clears the number.
- **Latest activity**: the 5 newest entries from Activity, with "just now" or "N min ago". Click one to open what it concerns.
- Footer buttons **All tasks** and **Open Activity**.
The panel says "No new tasks" when nothing waits.

**Menu badges** are small numbers next to items:
- **Tasks**: how many open tasks are yours ("N tasks on you"). It is red when one of them is urgent, otherwise yellow.
- **Approvals**: cap requests, new payout wallets and open checks waiting for a decision ("N items waiting for a decision").
- **Pipeline**: companies over their stage limit.
- **Deliveries**: partners whose CRM is failing (red).
- **Balances**: top-up and withdrawal requests waiting.

**Page banners.** On Dashboard, Companies, Pipeline, Approvals, Wallets, Managers, Tasks, Stock, Deliveries, Transactions and Activity, if part of the admin data fails to load, a yellow banner reads "Not up to date", lists what failed and has **Try again**. If the companies themselves fail, the page shows "The admin data did not load" with **Try again**.

## How the numbers are counted
- The bell lists tasks that are **New**, not yet taken. It shows your own, and colleagues' tasks only when they are late: 30 minutes for urgent ones, 4 hours for the others. Only managers who lead a colleague see that colleague's tasks. Your own are listed first.
- The number on the bell counts listed tasks you have not seen. Closing the panel, or **Mark all read**, counts them as seen. This memory lasts until you reload the page.
- The **Tasks** badge counts New and In work tasks that are yours.
- The **Approvals** badge is the sum of the three Approvals tabs, not including Decided.
- The **Pipeline** badge counts companies and KYC prospects over the days limit of their stage. Any stage that has a limit counts, the last stage (Stopped) included.
- The **Deliveries** badge counts partners whose CRM state is Failing.
- Data is reloaded when it is older than 30 seconds. While the tab is visible this is checked every minute. The **Balances** badge is loaded when you open the admin and after you work with requests in Balances. Reload the page to refresh it.
- Tasks come from a check that runs every 30 seconds, so a new problem can take up to about half a minute to show.

## How to …
**Clear the bell**
Open it and click **Mark all read**, or close the panel.

**Go from a badge to the work**
Click the menu item. Tasks, Approvals, Pipeline, Deliveries and Balances each open the page the number belongs to.

**Take a new task from the bell**
1. Click the task row. Tasks opens on your list, or on My team for a late colleague task.
2. Click **Take**.

## Rules and limits
- Every manager sees the bell and the badges.
- The Balances badge and the money requests need the **Money** role to load. Without it the badge stays empty.
- Tasks are shown to the manager who holds the task and to that manager's head.
- The bell and badges only read data. They write nothing to Activity.

## Questions
**Why is the bell empty but my Tasks badge shows a number?**
The bell shows only tasks that are New. Tasks you already took are In work and count in the badge only.

**Why does a badge not drop right after I finish the work?**
The data refreshes about once a minute. Reload the page to refresh sooner.

**What do the colours mean?**
Red means something urgent: an urgent task on you or a failing partner CRM. Yellow is a normal item to handle.

**Why does Pipeline show a number although nothing is stuck for me?**
The badge counts all companies over their limit, not only yours.
