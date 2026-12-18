---
role: admin
page: /companies
title: Companies
---
# Companies
Companies lists every partner and affiliate with its stage, manager, money, problems and risk. Click a company to open its card with seven tabs, where you fix problems and change settings.

## What you see
- Top right: the period picker, **Export CSV** and **Add company**.
- A switch **All**, **Partners**, **Affiliates**, each with a count.
- Figure cards that also work as filters. The first card counts the active companies and clears the filter. Partners: **Low balance** (an active partner whose balance lasts under a day at the 7-day average spend) and **CRM failing**. Affiliates: **Silent over 24 h** (an active affiliate with no lead in the last 24 hours, or none yet). All: **Need attention**. All views also have **High risk** (score 60% or more), and there are spend and payout totals for the period.
- A table with search ("Name, email or ID") and a filter menu (Status, Manager, Country, Vertical). Columns: **Company**, **Type**, **Stage**, **Manager**, **Status**, **Risk**, **Balance**, **Spend** (partners), **Earned** (affiliates) or **Money** (all companies), **Last activity**. Companies with problems come first. Badges next to the status show Low balance, CRM failing, CRM paused and Silent (or No leads yet). The three dots on a row open quick actions.

**The company card** has the tabs **Overview**, **Money**, **Wallets**, **Team**, **CRM** (partners) or **API** (affiliates), **Settings** and **Activity**.
- Overview: the **Next step**, open problems, **How they got here** (stage history), **Decisions**, **Risk**, **Overlaps**, buying or selling figures, a daily chart and, for affiliates, **Caps**.
- Money: **Balance**, **Spends a day**, **Lasts** (partners) or **Held for withdrawal** and **Paid out in 30 days** (affiliates), and the 10 latest transactions.
- Wallets: top-up and payout addresses. A new payout wallet has **Approve** and **Reject**.
- Team: people, roles, last seen and who has no two-factor. Menu per person: **Reset two-factor…** (only for people who have two-factor on) and **Remove from account**. The owner cannot be removed.
- CRM: adapter, endpoint, state, last error, **Pause deliveries**, **Resend N not delivered**, and the deliveries of the last 24 hours. API: key date, last lead, leads today, **Issue new key**.
- Settings: **Accepted geos** and **Accepted verticals**, agreement notes, **Partner discount** or **Platform fee**, and an **Internal note** that only managers see.

## How the numbers are counted
- Figures follow the period picker and your browser's time zone.
- **Spends a day** is the average of the last 7 full days. **Lasts** is balance ÷ that average.
- **Risk** starts at 20. It adds: account under 3 days old +30, under 30 days +15, older −10; blocked +60; no finished caps +15 (affiliates), or up to +40 for the share of finished caps not filled to 90% (10 is taken off when fewer than 15% were missed); no top-ups seen in 30 days +10, regular top-ups −10 (partners); real CR more than 2 points under declared up to +25; shares a wallet, Telegram, IP or e-mail domain with a blocked company +40, with any company +15; a new unverified payout wallet +10. The score stays between 0 and 100. Under 35 is Low, 35 to 59 Medium, 60 and more High. It is a hint, never a block.
- **Overlaps** compare wallets, Telegram, sign-in IP addresses and e-mail domains. Common free mail domains are ignored.

## How to …
**Pause, resume or block**
1. Open the card, click **Pause** (partners: pause buying, affiliates: pause lead intake) or **More → Block…**.
2. A block needs a reason of 5 characters or more. Confirm.
Pausing a partner stops its open orders. A paused affiliate's leads are rejected, and the team can still sign in. Blocking also stops sign-in. The company moves to the Stopped stage. **Resume** or **Unblock** brings orders back when the balance allows.

**Adjust a balance**
1. Click **Adjust balance**, choose **Add money** or **Subtract money**, enter the amount.
2. Write a reason (5 characters or more). A reference is optional.
3. Confirm. The company is notified and sees the reason.

**Ask for a top-up**
When a partner has under a day of money or waits for the first top-up, and nothing more urgent comes first, the **Next step** block has **Ask for a top-up**. The partner gets a notification and an e-mail. You can ask once an hour.

**Issue a new API key** (affiliates): **More → Issue new API key…**. The old key stops at once.

**Reset two-factor**: Team tab, person menu, **Reset two-factor…**. Explain how you confirmed the person (5 characters or more). They set up a new code at the next sign-in.

**Set a fee or discount**: Settings tab, choose Default or Custom (0 to 50, one decimal), click **Save fee** or **Save discount**. It applies to leads from now on.

**Sign in as** the owner: use the button on the card. You see the cabinet as they see it.

## Rules and limits
- Any manager can read. Changes need roles: **Accounts** or **Fraud** for adding, editing, pause, block, stages, notes, API key, team changes, two-factor reset, CRM pause and resending. **Money** for **Adjust balance**. **Accounts** or **Money** for **Ask for a top-up**. **Money** or **Fraud** for wallet decisions.
- These changes are written to Activity under your name, with before and after values where they apply. Signing in as a company is recorded too.
- A subtraction cannot take the balance below zero. For a partner, money kept for sold leads not charged yet cannot be subtracted.

## Questions
**Can I delete a company?** No. Pause or block it.
**Why can't I find a company I just added?** If you chose KYC it has no account yet and lives in Pipeline.
**Why is the fee shown as Default?** For an affiliate the platform fee follows the organization fee. For a partner the discount default is 0%.
