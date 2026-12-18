---
role: admin
page: /deliveries
title: Deliveries
---
# Deliveries

Deliveries shows every lead that Rider pushed to a partner's CRM: what was sent, what came back, and whether the lead arrived. Use it to find partners whose CRM does not take leads, pause deliveries to them, and resend leads that did not go through.

## What you see

The menu item is **Deliveries** in the **Traffic** group. The switch at the top picks the window: **Last hour**, **6 hours**, **24 hours** (the default) or **3 days**. The page never loads more than the last 3 days.

**Connections with problems** appears above the figures when a partner CRM needs attention. Each partner shows one of three tags:
- **Failing**: Rider marked the connection as failing.
- **Unstable**: at least 3 pushes in the window failed or are retrying, and that is at least 20% of the partner's pushes.
- **Paused**: deliveries to this partner are paused.

A card shows the adapter and host, the partner's manager, the share of failed pushes, how long it has been failing, the money at stake (today's failed or retrying pushes, valued at the partner's average price per lead), the last delivery, and the last error. Buttons: **Resend N failed**, **Pause deliveries**, **Resume deliveries**, **Show pushes** (filters the table to this partner), **Message to the partner** (copies a ready text to paste into the partner chat) and **CRM settings**. When nothing is wrong, a green line says that all partner CRMs are taking leads.

**Figure cards**: **Pushes**, **Delivered**, **Failed**, **Retrying**, **Duplicates**, **Response time**. Click a card to filter the table by that result. Click **Pushes** to clear it.

**Pushes** table, one row per lead. Columns: **Time**, **Lead**, **Partner**, **Affiliate**, **Country**, **Result**, **Response**. A multiplier like ×2 means the lead was tried twice. Search by lead id (starting with LD-) or by the lead id in the partner's CRM. The filter menu has **Result**, **Partner**, **Adapter**, **Country**, **Payment model**. There is a CSV export.

Click a row to open the push: the result, the tries one by one, the exact **Request** that was sent and the **Response**. Secret headers such as tokens are hidden.

## How the numbers are counted

- A push is one lead sent to one CRM. If a lead was tried several times, the row shows the newest try and its result.
- **Delivered** is the share of pushes the CRM accepted. **Failed**: the CRM refused the lead or did not answer after every try. **Retrying**: waiting for the next try, or held because deliveries are paused. **Duplicates**: the CRM already had this lead. Rider does not resend duplicates and does not count them as failures.
- **Response time** shows the median CRM answer time and the time 95% of answers beat. Answers slower than 3 seconds are marked in the table.
- Rider tries a push right away. If the try fails in a way that can be retried, it tries once more after one minute. After that, or when the failure cannot be retried, the push is failed.
- A connection becomes **Failing** after 5 pushes in a row fail. Duplicates are skipped in that count. It clears after the next delivered push. The partner gets a notice, and Activity gets a system entry.
- Figures follow the window and the filters you chose, except that the problem cards use the window only.

## How to …

**Resend failed leads**
1. Click the **Failed** card, or use **Show pushes** on a problem card and then the **Failed** card.
2. Tick the rows, or leave all unticked.
3. Click **Resend N** or **Resend all N** and confirm. Up to 50 leads go in one request. Larger lists are sent in batches of 50.

For one lead, click the resend icon on its row or **Resend now** in the push details.

**Pause deliveries to a partner**
1. On the partner's card, click **Pause deliveries** and confirm.
2. New leads are no longer pushed to that CRM. The partner still sees the leads in **My leads**. You can click **Undo** in the message that appears.

**Resume deliveries**
1. Click **Resume deliveries** and confirm.
2. Leads held during the pause are queued for sending by themselves, up to 1,000 per connection. Pushes that already failed stay failed until you resend them.

**Tell the partner**
Click **Message to the partner**, then paste the copied text into their chat.

## Rules and limits

- Any manager can open the page. Resending and pausing need the manager role **Accounts** or **Fraud**. A manager without role limits has both.
- Only failed and retrying pushes can be resent. A lead that was already delivered is never resent. A lead is skipped if its connection is paused or switched off. Resend is blocked while the connection is paused. Resume first.
- Pausing needs the partner to have at least one CRM connection.
- Pause, resume and resend are written to **Activity** in the Integrations category, for example "Paused the CRM of Acme" or "Resent 12 leads to partner CRMs".

## Questions

**Why does Resend say a partner is paused?**
Resume deliveries for that partner first, then resend.

**A push failed with a 422 or 400. Will resending help?**
Not by itself. The CRM refused the data. Check the field mapping in the adapter first.

**I paused a partner. Did their leads get lost?**
No. The leads wait and go out when you resume.

**Why do I not see pushes older than 3 days?**
The page loads 3 days at most.
