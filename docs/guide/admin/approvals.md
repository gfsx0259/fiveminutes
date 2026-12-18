---
role: admin
page: /approvals
title: Approvals
---
# Approvals
Approvals is the queue of decisions that wait for a manager: affiliate cap requests, new payout wallets and pairs of companies that look alike. A risk score helps you decide, but it never blocks anything.

## What you see
Four tabs: **Cap requests**, **New payout wallets**, **Checks** (each with the number waiting) and **Decided**. A button **All offers** opens the offers list.

**Cap requests**
- Cards: **Waiting now**, **Average risk** (with how many are high), **Approved this week**, **Rejected this week**, **Oldest waiting**.
- A sort switch: **Highest risk** or **Waiting longest**.
- Each request shows the company, how long it has been with you, how long the request waits, country, vertical and model (CPL or CPA), **Cap per day**, **Price**, **Declared CR** (with the preset CR and the real CR when known), the last finished caps as small bars, the risk gauge with up to five reasons, the people who usually decide, and the buttons **Reject** and **Approve**. Click "Why N%?" for the full risk breakdown.

**New payout wallets**: cards **Waiting now**, **Used by others**, **Verified this week**, **Oldest waiting**. A request shows the company, network, address, and whether another company uses the same address. Buttons: **Details**, **Reject**, **Approve**.

**Checks**: cards **Open checks**, **Linked to blocked**, **New companies**, **Checked**. A pair shows both companies with **Open card** links, what they share (wallet, Telegram, IP, e-mail domain) and chips **Blocked** or **New**. Buttons: **Add note** and **Mark as checked**.

**Decided**: the last 20 decisions of all kinds, filtered by All, Caps, Wallets or Checks, each with **Undo** when it can still be undone.

## How the numbers are counted
- **Approved this week** and **Rejected this week** count cap decisions of the last 7 days, but only among the 20 latest decisions listed in **Decided**. In a busy week they can show less than the real total.
- **Average risk** is the mean score of the requests waiting now.
- **New companies** counts pairs where the newer company is under 2 weeks old or added a wallet in the last 3 days.
- **Risk score** starts at 20 and is limited to 0 to 100. Under 35 is Low, 35 to 59 Medium, 60 and more High. It adds: account under 3 days old +30, under 30 days +15, older −10; a blocked account +60; no finished caps +15, or up to +40 for the share of finished caps not filled to 90% (if under 15% were missed, 10 is taken off); real CR more than 2 points below declared up to +25; shares data with a blocked company +40, with another company +15; an unverified payout wallet +10; a cap of 150 or more a day on an account under 30 days +10.
- Marking a pair as checked removes the pair from the queue but does not change the score.

## How to …
**Approve a cap**
1. Click **Approve**. If the risk is High you must write a reason (5 characters or more). Otherwise a note is optional.
2. To start lower, switch on **Approve with a smaller cap** and enter a number below the request.
3. Confirm. The affiliate is notified. If it was in KYC, Invited or API connected, it moves to First traffic.

**Reject a cap**: click **Reject**, write a reason (5 characters or more) and confirm. The affiliate sees the reason.

**Approve or reject a payout wallet**: click **Approve** and confirm, or **Reject** and give a reason of 5 characters or more. The company is notified. After approval it can withdraw to this address without more checks.

**Close a check**: open both cards, then click **Mark as checked** and write what you found (5 characters or more). **Add note** saves a note on the newer company's card instead.

**Undo a decision**: open **Decided** and click **Undo**. The item returns to the queue. A cap can be undone only until the first lead is delivered into it.

## Rules and limits
- Any manager can open Approvals. Decisions need roles: cap decisions and undo **Accounts** or **Fraud**; wallet decisions **Money** or **Fraud**; checks **Accounts** or **Fraud**. Without a matching role you get "Your manager role does not allow this".
- Every decision is written to Activity with your name and the reason.
- The menu badge on Approvals is the sum of waiting caps, new payout wallets and open checks.
- A wallet marked as suspicious stays usable. Other managers see the mark.

## Questions
**Can I approve a request with a high risk score?** Yes. The score is a hint. You only have to write a reason.
**Why can't I approve a smaller cap equal to the request?** Use plain **Approve** for the full size. A smaller cap must be below it.
**Why does a wallet show "Used by others"?** The same address is on another company's card.
**What happens if a check pair gets a new overlap later?** A pair that is already checked stays checked.
**Who decides if nobody has the role?** The card warns "Nobody has the … role, so this will wait". Give the role in Managers.
