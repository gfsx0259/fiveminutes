---
role: partner
page: /balance
title: Balance
---
# Balance

Balance is where you top up your account and withdraw money, and where you follow every request step by step. Leads you buy are charged from this balance.

## What you see

The page says "Top up your account and keep track of payments, requests and transactions." If your role may manage money you see two buttons at the top: **Add funds** and **Withdraw**.

Three figures:
- **Available balance**: the money on your account. The note says "Leads are charged from it as they arrive".
- **Pending requests**: top-ups in review plus withdrawals held, with the number "awaiting approval".
- **Last top-up**: the amount and time of your latest credited top-up.

While a request is open, a blue notice says so, for example "Your top-up of $500.00 is in review", with **View request**.

The **Requests** table has tabs **All**, **Top-ups** and **Withdrawals**, a search box and a status filter: **All statuses**, **In review or held**, **Credited or paid**, **Rejected**, **Cancelled**. Columns: **Date**, **Type**, **Amount**, **Details**, **Status**, **By** (shown when more than one person sent requests) and an actions menu.

Status names:
- Top-up: **In review**, **Credited**, **Rejected**, **Cancelled**.
- Withdrawal: **Held**, **Paid**, **Rejected**, **Cancelled**.

Click a row to open the request. You see the steps, the reference or wallet address, your comment, a note from the manager and, for a paid withdrawal, the **Payout reference**.

## How the numbers are counted

- **Available balance** is your wallet balance. Lead charges and withdrawals lower it. Credited top-ups raise it.
- A top-up changes the balance only when it is **Credited**. If the credited amount differs from what you sent, the request shows "credited of … sent" and the balance gets the credited amount.
- A withdrawal is taken from the balance as soon as you send it (**Held**). It returns if the request is rejected or cancelled.
- Part of the balance can be kept for leads already sold to you and not charged yet. You cannot withdraw that part, and it counts when the system checks if you can open an order.
- Open day orders do not hold money. They are charged lead by lead.

## How to …

**Top up.**
1. Press **Add funds**.
2. Under "1 Send the money" pick **Pay with**: **USDT (TRC20)**, **USDT (ERC20)** or **Bank wire**. The payment details are shown with a copy button. Only methods your manager opened are listed. If none, the form says top-ups are not open yet.
3. Send the money. For USDT use only the network named in the form.
4. Under "2 Tell us about the payment" enter the amount you sent in the field **Amount (USDT)** or **Amount (USD)** (from $1 to $1,000,000) and the **Transaction hash** (USDT) or **Payment reference** (wire). For USDT you can add **Your wallet address (optional)** and a comment.
5. Press **Send request**.

A manager checks the payment and credits it. The reference must be new: a reference that was already sent is refused.

**Withdraw.**
1. Press **Withdraw**. It is off when the balance is below $1.
2. Pick **Receive with**, enter the amount in the field **Amount (USDT)** or **Amount (USD)** (its label shows how much is available; **Max** fills it) and the **Wallet address** or **Bank details**. Add a comment if you like.
3. Press **Request withdrawal**.

The amount is held at once. A manager checks the request and sends the money, then marks it **Paid** with a payout reference. A new payout address is checked by a manager first. A rejected address cannot be used again; pick another.

**Cancel a request.** Open the row menu, or the request, and press **Cancel request**. A cancelled withdrawal returns to your balance at once.

**Send again.** On a rejected request press **Send again** (top-up) or **Withdraw again**. The form opens filled.

**Copy details.** The row menu has copy actions for the reference, the address and the payout reference.

## Rules and limits

- **Add funds** and **Withdraw** need the right **Add funds**. Without it you see the page but cannot send requests.
- The page needs the right **See balance and transactions**. People who work inside a team do not see Balance or Transactions: the wallet belongs to the whole account.
- Amount: at least $1 and at most $1,000,000 per request.
- You can withdraw only what is not kept for uncharged leads. The form tells you the amount if you ask for more.
- A blocked account cannot withdraw.
- Only a request that is **In review** or **Held** can be cancelled.
- When the balance cannot pay for the next lead, orders stop. Top up and press **Resume** on My orders.

## Questions

**How long until my top-up is credited?** A manager credits it after the payment arrives. The request shows each step. The bell tells you when it is credited.

**Why was my top-up rejected?** Open the request. The reason is under **Reason**. Fix the data and press **Send again**.

**Where did my withdrawal money go?** It is held while the request is open. If it is rejected or cancelled it comes back.

**Why can I not withdraw all of my balance?** Part of it can be kept for leads sold to you and not yet charged.

**Can I top up with a card?** The methods are USDT (TRC20), USDT (ERC20) and Bank wire, and only those your manager opened.
