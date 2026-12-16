---
role: admin
page: /ledger
title: Transactions
---
# Transactions
Transactions is the ledger of the whole organization: every money movement on every partner and affiliate balance, and what the platform earned from them. In the menu it is called **Transactions** and sits under Finance.

## What you see
- A **period picker**, **Export CSV** and **New adjustment** at the top.
- When you pick one account, a statement strip appears: **Balance now**, for a partner **Spends a day** and **Lasts**, for an affiliate **Held for withdrawal**, with **Adjust balance** and a cross to show all accounts again.
- Six cards that also filter the list when you click them: **Platform fee**, **Partner charges**, **Paid to affiliates**, **Top-ups**, **Withdrawals**, **Adjustments**. The fee card also shows its share of the charges or payouts. A chart under them shows the same figures over the period.
- The table **Transactions · N** with a search box ("Account, reference or reason"), a switch **Each entry**, **By hour**, **By day** and a filter menu:
  - **Type**: Partner charges, Paid to affiliates, Top-ups, Withdrawals, Returned withdrawals, Adjustments, Platform fee on charges.
  - **Accounts**: All, Partners or Affiliates.
  - **Account**: one company.
- Columns: **Time**, **Account**, **Transaction**, **Amount**, **Fee**, **Balance after**.
- Click a row to open the entry: type, number of leads and average price, partner discount, platform fee, the wallet used, the account's manager, the reason or note, who did it, and the entry ID, with links to the account's transactions, the wallet, Balances and Activity.

Entry types are **Lead charge**, **Lead payout**, **Top-up**, **Withdrawal**, **Withdrawal returned** and **Adjustment**.

## How the numbers are counted
- The page holds the last 30 days and at most 10,000 entries. Choose a period inside that window.
- Charges to partners and payouts to affiliates are not shown lead by lead. They are added up per account: per hour for the last 3 days and per day before that. The entry says "N leads delivered" or "N leads paid". **By hour** and **By day** group them further.
- A CPL lead is charged and paid on delivery. A CPA lead is charged when sold and paid to the affiliate when the partner approves it. A partner discount is taken off the catalog price first, and the entry shows it.
- The **Fee** column and the **Platform fee** card show the platform fee kept on those leads. When the list is limited to partners (**Accounts: Partners**, or one partner picked) it is counted on charges, otherwise on payouts, so the fee is not counted twice.
- **Amount** is signed: plus for money in, minus for money out. **Balance after** is the balance right after that entry.
- A withdrawal shows up when the account asks for it, because the amount leaves the balance and is held at that moment. A rejected or cancelled withdrawal returns as **Withdrawal returned**.
- **Adjustments** is the net total of hand changes. The note says how many were added and subtracted.
- Dates follow your browser's time zone.

## How to …
**Adjust a balance**
1. Click **New adjustment**.
2. Choose the **Account**, **Add** or **Subtract** under **Change**, and the **Amount, $** from $0.01 to $1,000,000.
3. Write the **Reason** (5 characters or more). The account sees it. A **Reference (optional)** can hold a ticket, lead IDs or a payment hash.
4. Check the preview of the new balance and confirm.

**See everything about one account**
Pick it in **Account**, or click **All transactions of this account** in an entry.

**Find money that went through a wallet**
Open the wallet card in Wallets and click **All transactions of this wallet**.

**Export**
Click **Export CSV**. The file `transactions.csv` has the rows currently shown with Time, Account, Role, Type, Details, Amount, Platform fee, Balance after, By, Reference, Note and Entry ID.

## Rules and limits
- Any manager can read Transactions. **New adjustment** and **Adjust balance** need the **Money** role.
- A subtraction cannot take a balance below zero. For a partner, money kept for sold leads that are not charged yet cannot be subtracted either.
- Adjustments are written to Activity under Money. Exports are written under Security.
- Entries cannot be edited or deleted. To correct a mistake, add an opposite adjustment with a reason.
- Lead charges and lead payouts show "System" as who did them, because the platform makes them by itself.

## Questions
**Why do I see one line for many leads?** Lead charges and payouts are grouped by hour or day.
**Why is the fee empty on a top-up?** Fees belong to lead charges and payouts only.
**Why does my filter hide the adjustment I just made?** The toast says "your filters hide it". Reset the filters.
**Why is there nothing older than a month?** The page loads 30 days.
