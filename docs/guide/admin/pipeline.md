---
role: admin
page: /pipeline
title: Pipeline
---
# Pipeline
The Pipeline is a board that shows where every partner and affiliate is on the way from KYC to steady work. It also shows who is stuck and who stopped and can be won back.

## What you see
- Buttons **Edit stages** and **Add company** at the top right.
- Four cards:
  - **Partners in the funnel** (or **Affiliates in the funnel**), with how many are still in KYC.
  - **Stuck too long**: companies that stay in a stage longer than its limit. Click it to show only those.
  - **Worth winning back**: companies in the last stage (Stopped buying or Stopped sending), with what they did in the last 30 days. Click it to jump to that column.
  - **Reached active stage**: the share of all companies in the funnel that reached the active stage (Buying or Sending traffic), stopped ones included.
- A switch **Partners / Affiliates**, a manager filter (**All managers**, **Only mine** or a name) and a search box for company name or Telegram. When filters are on, a line says "Showing X of Y" with **Reset filters**.
- One column per stage. The default stages are:
  - Partners: KYC, Invited, CRM connected, First order, Buying, Stopped buying.
  - Affiliates: KYC, Invited, API connected, First traffic, Sending traffic, Stopped sending.
  
  Each column header shows the count, a summary of the last 7 days, how many are stuck and what share moved on to the next stage.
- A card shows the name, a figure (for partners the spend in 7 days or the balance, for affiliates the leads in 7 days or the time of the last lead), the manager's initials, and badges: days in the stage, risk level (Low risk, Medium risk or High risk), the number of overlaps with other companies, and Blocked or Paused. In the Stopped column a card has a **Win back** button.
- Some cards show a suggestion such as "Bought leads on 5 of the last 7 days: Move to Buying". One click moves the company.

## How the numbers are counted
- A company is **stuck** when the full days since its last move are above the limit of its stage. A limit of 0 (shown as "Never") means no limit. With the default limits this count also includes companies in the Stopped column.
- "Spent in 7 d" and "leads in 7 d" use the last 7 days of daily totals.

## How to …
**Add a company**
1. Click **Add company**.
2. Choose the type, **Start with KYC** or **Create the owner account now**, and fill in name, owner e-mail, optional Telegram, manager and note.
3. Click **Check and continue**, read the matches with other companies, then confirm.
With KYC the company is a prospect without an account. With the account option the owner gets an invitation e-mail at once.

**Create the account for a prospect**
Open the card, click **Create owner account**, read the matches and confirm. The owner gets an e-mail with a link to set a password and the company moves from KYC to Invited.

**Move a company**
Drag the card to another column, or open the card menu (three dots) and choose **Move to …**. Stages go in order: you can move to the next stage after the furthest one reached, to any earlier stage, and to the last stage (Stopped) at any time. Moving to Stopped asks for a reason of at least 5 characters. A toast offers **Undo**.

**Win back a stopped company**
Click **Win back** on the card, write what happened (at least 3 characters) and click **Save note**. The note is saved on the company card, and Activity records that an agreement note was added.

**Change stages**
Click **Edit stages**. Rename a stage, move it up or down, set the days limit (empty or 0 means "Never"), add a stage or **Reset to default**. Click **Save stages**.

## Rules and limits
- Any manager can open the board. Adding companies, moving cards, changing a prospect's manager or note, and win-back notes need the **Accounts** or **Fraud** role.
- **Edit stages** needs a manager who has all four roles. Others get an error.
- You cannot remove KYC, Invited or the last stage (Stopped), and the dialog also keeps the Active stage. A stage with companies in it cannot be removed. If a stage disappears anyway, its companies go back to KYC.
- A KYC prospect has no account yet, so it can only stay in KYC until you create the owner account.
- Pausing or blocking a company moves it to Stopped by itself. Resuming it brings it back to the previous stage when the last move was that automatic one. An approved cap moves an affiliate from KYC, Invited or API connected to First traffic.
- Every move, with its reason, is saved in the company's history and in Activity. Saving stages writes a Settings event.
- The Pipeline menu item shows the number of companies over their limit.

## Questions
**Why can't I drag a card to a later stage?**
Stages go in order. Move the company one step beyond the furthest stage it reached.

**Why is the company still in KYC after I added it?**
It has no account yet. Use **Create owner account**.

**Where do I see why a company stopped?**
On its card, in the Overview tab under "How they got here", and in Activity.
