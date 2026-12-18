---
role: admin
page: /wallets
title: Wallets
---
# Wallets
Wallets lists every top-up source and payout address that partners and affiliates have used. Use it to approve new payout addresses, spot an address shared by several companies and trace money through a wallet.

## What you see
- A link at the top, "N waiting for approval", that opens the wallets tab of Approvals.
- Cards: **Known wallets** (split into payout and top-up), **Waiting** (new payout wallets), **Shared addresses** (used by several companies) and **Suspicious** (marked by managers). **Waiting** and **Shared addresses** are filters: click to switch them on or off.
- A search box ("Address or company") and three selects: state (**Waiting**, **Verified**, **Rejected**), direction (**Top-up source**, **Payout**) and network (**USDT TRC20**, **USDT ERC20**, **Bank wire**). Chips show an active **Company** or **Shared addresses** filter, and a line shows "N of M wallets".
- A table with **Address** (with network and direction), **Company**, **State**, **Added**, **Used by**, **Transactions**. A flag marks suspicious wallets. A new payout wallet has check and cross buttons for **Approve wallet** and **Reject wallet**. The dots menu has **Mark as suspicious** or **Clear suspicious mark**.
- Click a row to open the wallet card:
  - the state and, for a waiting wallet, **Approve** and **Reject**;
  - **Owner** and the date it was **Added**;
  - **Other companies on this address**, with a link to Checks;
  - **State history**;
  - **Transactions through this wallet**: count, total, last date and the latest entries, with a link to all of them in Transactions.

## How the numbers are counted
- **Used by** shows how many companies have the same address on their cards, yourself included.
- **Waiting** counts payout wallets only. A top-up source is not queued for approval.
- **Transactions** counts money movements of the last 30 days that went through the wallet. Older ones are not included.

## How wallets appear
- A **payout** wallet appears when a company asks for a withdrawal to a new address. It waits for a manager.
- A **top-up source** wallet appears when a partner names the sending address in a top-up request. When you credit that top-up in Balances, the sender wallet becomes verified.

## How to …
**Approve a payout wallet**
1. Click **Approve wallet** in the row, or open the card and click **Approve**.
2. Read the warning if another company uses the same address, then confirm.
The company can then be paid to this address without more approvals.

**Reject a payout wallet**
1. Click **Reject**.
2. Write the reason (5 characters or more) and confirm. The company is told and can add another wallet.

**Mark a wallet as suspicious**: use the dots menu or the card footer and confirm. The wallet stays usable and nothing is blocked. Other managers see the flag.

**Find all wallets of one company**: open the company card, go to **Wallets** and click **All wallets**. The list then shows a "Company: …" chip.

## Rules and limits
- Any manager can read the list. Approving, rejecting and marking need the **Money** or **Fraud** role.
- Approvals, rejections and marks are written to Activity (decisions under Money, suspicious marks under Security) with the shortened address.
- You can undo an approval or rejection in the **Decided** tab of Approvals. The wallet goes back to Waiting.
- While a payout wallet waits, a withdrawal to it stays held and cannot be marked paid. Balances shows **Check the wallet** instead of **Mark paid**.
- A company cannot start a new withdrawal to a rejected wallet. A request that already exists for it can only be rejected.

## Questions
**Why is a top-up wallet shown as Verified without anyone approving it?**
Crediting the top-up verified it.

**Does a suspicious mark block the company?**
No. It is only a note for managers.

**Why do two companies show the same address?**
They used the same address. Check the pair in Approvals under **Checks**.

**Why is the Transactions column empty for an old wallet?**
Only the last 30 days are counted.
