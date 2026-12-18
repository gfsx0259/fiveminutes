---
role: admin
page: /balances
title: Balances
---
# Balances
Balances is where you handle the money requests of partners and affiliates. A top-up is credited when you approve it. A withdrawal stays held until you mark it paid or reject it. It also holds the payment details partners see and the messages the system set aside.

## What you see
- A switch with **To review** (with the number waiting), **All requests**, **Accounts** and **Payment details**. A fifth view, **Set aside**, appears only when the system has set messages aside.
- Four cards: **Top-ups to check** (sum and count waiting), **Withdrawals to pay** (sum and count held), **Partner balances** and **Affiliate balances**.
- **To review** and **All requests** show a table with **Date**, **Company** (type and who asked), **Amount** (marked Top-up or Withdrawal), **Details** and **Status**. A select filters **Top-ups and withdrawals**, **Top-ups** or **Withdrawals**.
  - Status of a top-up: **In review**, then **Credited**. Of a withdrawal: **Held**, then **Paid**. Others: **Rejected**, **Cancelled**.
  - Details show the method, the transaction hash or payment reference, the payout address or bank details, the account's comment, the payout reference and your note.
  - A waiting top-up has **Credit** and **Reject**. A waiting withdrawal has **Mark paid** and **Reject**.
  - If the payout address is a new wallet that nobody approved, or a rejected one, **Mark paid** is replaced by **Check the wallet**, which opens that wallet. **Reject** stays.
- **Accounts**: **Company**, **Role**, **Balance**, **Top-ups in review**, **Held for withdrawal**.
- **Payment details**: one box for **USDT (TRC20)**, **USDT (ERC20)** and **Bank wire**. Click **Save details**.
- **Set aside**: messages that failed three times in a row (a charge, a payout or a delivery), with time, tries, error and a **Send again** button.

## How the numbers are counted
- When an account asks for a withdrawal, the amount leaves its balance at once and is held. Rejecting or cancelling returns it. **Held for withdrawal** is not part of **Balance**.
- Amounts must be from $1 to $1,000,000.
- **Credited** shows the amount you credited. If it differs from what was sent, the row shows "$X credited of $Y sent".
- **All requests** shows the 1000 latest requests, and all waiting ones.
- **Partner balances** and **Affiliate balances** are the sums of all account balances, not counting requests in review.

## How to …
**Credit a top-up**
1. Check in your bank or wallet that the payment arrived.
2. Click **Credit**. The amount is filled with what the partner sent. Change it to what really arrived.
3. Add a note if you want, then confirm. The balance grows at once and the partner is notified.
Crediting also verifies the sender wallet named in the request.

**Pay a withdrawal**
1. Send the money outside the platform first.
2. Click **Mark paid**, enter the transaction hash or reference (required), add a note if you want, and confirm.
3. The held money leaves the account for good and the account is notified.

**Reject a request**: click **Reject** and write the reason (required). The account sees it. A rejected withdrawal goes back to the balance. A rejected top-up credits nothing.

**Change payment details**: open **Payment details**, edit the box of a method and click **Save details**. A method with empty details is closed for top-ups.

**Send a set aside message again**: open **Set aside**, check the error, fix the cause and click **Send again**. If it fails again it returns to this list.

## Rules and limits
- The whole page needs the **Money** role. Managers without it see an error. The same role is needed to send set aside messages again.
- A credit, a payout and a rejection are written to Activity under Money, with the amount and your name.
- A reference or hash can be used for one top-up only.
- A decision on a request cannot be undone. To fix a mistake, use **Adjust balance** on the company card or in Transactions.
- The menu item **Balances** shows how many requests wait.

## Questions
**The partner sent less than they wrote. What do I do?** Credit the amount that arrived. The partner sees both amounts.
**Why is Mark paid missing?** The payout wallet is new or rejected. Approve it in Wallets first, or reject the withdrawal.
**Where did the withdrawn money go before payout?** It is held in "Held for withdrawal".
**What does Set aside mean?** The system tried three times and stopped, so the queue goes on. Send it again after the cause is fixed.
