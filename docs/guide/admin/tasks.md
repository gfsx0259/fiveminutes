---
role: admin
page: /tasks
title: Tasks
---
# Tasks
Tasks turns problems on the platform into work items. Each problem is given to one manager, who takes it, solves it and finishes it with a note.

## What you see
- A switch **Mine** and **My team**, each with the number of open tasks. **My team** appears when you lead people who have tasks.
- A switch **Open** and **Done**, a type filter (**Any type**) and, on My team, a manager filter (**Any manager**).
- Open tasks in three groups: **Nobody took it in time**, **New** and **In work**. The **Done** view has one group, **Last 7 days**.
- Each row has an icon, a title that links to the page where you fix the problem, the company (a link to its card) with details, the time ("waits 12 min", "in work 2 h"), and on My team the manager who holds it. Buttons: **Take**, **Finish**, **Hand over**.

Task types:
- **Failing CRM**: a partner CRM does not accept leads.
- **Low balance**: an active partner's balance is below its average daily spend of the last 7 full days.
- **Money request**: a top-up to check or a withdrawal to pay.
- **Cap request**: an affiliate cap waits for a decision.
- **Payout wallet**: a new payout wallet waits for approval.
- **Company overlap**: two companies share a wallet, Telegram, IP or e-mail domain and the pair is not checked yet.
- **Stopped company**: a company in the active stage has not bought or sent leads for over a day.
- **Stuck stage**: a company stays in a pipeline stage longer than its limit. The last stage (Stopped) never makes this task.
- **Set aside messages**: system messages failed three times.

## How the numbers are counted
- The system looks for problems every 30 seconds. A new task appears within about that time.
- Counts in the switches and the menu badge cover open tasks, which are New and In work.
- A task is red when it is urgent: failing CRM, low balance, set aside messages, an overlap with a blocked company, or a request that has waited more than 24 hours. The others are yellow.
- A New task moves to **Nobody took it in time** after 30 minutes if it is red, and after 4 hours if it is yellow.
- Done tasks stay in the list for 7 days.
- Companies with a blocked account get no Failing CRM, Low balance, Stopped company or Stuck stage tasks. Low balance and Stopped company are made only for active, not paused, accounts.

## How to …
**Work on a task**
1. Open **Tasks** (**Mine**) and click **Take**. The task moves to **In work**.
2. Click the title to open the page where the problem is fixed.
3. Click **Finish**, write what was done (5 characters or more) and confirm.

**Give a task to a colleague**
1. Click **Hand over**.
2. Choose a manager from the list. It lists the other managers who have the role the task needs and marks who is online. Managers who have not accepted their invitation are not listed.

## Rules and limits
- A task goes to a manager who has the matching role: **Money** for money requests, payout wallets and set aside messages, **Fraud** for overlaps, **Accounts** for everything else. If nobody has the role, it goes to a manager with all four roles.
- Among able managers the system prefers one who is online (seen in the admin in the last 5 minutes), then the company's own manager, then managers who do not lead others (a manager with all four roles counts as a leader), then the one with the fewest open tasks.
- If a New task is not taken for 15 minutes and its holder is offline, it moves to an online manager.
- Only the holder and the holder's head see a task. Others get "The task was not found". The head is set in Managers. Without a head, a manager with all four roles acts as head.
- Only the holder can **Take**. The holder or the head can **Finish** and **Hand over**.
- Finishing and handing over are written to Activity.
- When the reason disappears, the task closes by itself with the note "The reason is gone".
- If you finish a task but the problem is still there, a new task comes after 24 hours.

## Questions
**Why is a task gone without me finishing it?**
The problem was solved, so the task closed itself. Look in **Done**.

**Why don't I see a task my colleague mentioned?**
It belongs to another manager and you are not their head.

**Why did a task jump to someone else?**
Its first holder was offline for 15 minutes and did not take it.

**Where does the red number on Tasks come from?**
It counts open tasks that are yours. The colour is red if one of them is urgent.
