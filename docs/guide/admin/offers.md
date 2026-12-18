---
role: admin
page: /offers
title: Offers
---
# Offers

Offers are the volume requests that affiliates open against a preset: "I can send this many leads of this kind, per day or to stock." Leads are accepted against an offer only after a manager approves it. This page lists every offer of the organization and lets you approve or reject the pending ones.

## What you see

The **Offers** page has no item in the admin menu. Open it by its address (/offers) or from the **All offers** button on the **Approvals** page.

Filter panel:
- **Offer ID**: type the short id such as OF-1A2B3, the part after OF-, or part of the full id.
- **Status**: Pending, Approved, Rejected, Finished. You can pick several.
- **Vertical** and **Country**: pick one or more.
- **Affiliate**: pick one affiliate from the list of affiliates in the offers loaded.
- A period picker with a time zone. It starts on **Today**. You can choose **All** to drop the period.
- **Reset** returns every filter to its start value.

The table has these columns:
- **Offer ID**: short id starting with OF-.
- **Vertical**, **Traffic**, **Geo**: the preset segment the offer is for.
- **Status**: pending, approved, rejected or finished.
- **Date**: the service day of a day offer, or **Stock** for a stock offer.
- **Supplied**: a bar with leads delivered so far against the approved daily cap.
- **Preset CR**: the conversion rate declared on the preset.
- **Affiliate CR**: the real conversion rate of this affiliate for this vertical, country and traffic source.
- **Affiliate**: the company. Click it to open its card.
- **Approve** and **Reject** buttons, shown only on pending offers.

The toolbar above the table has refresh and CSV export. Export takes the rows left after filtering. Pages hold 100, 200 or 500 rows.

## How the numbers are counted

- **Supplied** counts leads already delivered against the offer. The bar is full when it reaches the cap.
- **Affiliate CR** is approved leads divided by sold leads, rounded to a whole percent. "Approved" means the partner reported a deposit. Hover the chip to see approved, rejected and waiting counts and the sold total. A dash means none of that affiliate's leads in this segment have been sold yet.
- The period filter applies to the **Date** column. Stock offers have no date, so any period other than **All** hides them.
- A day offer is always dated today or tomorrow in UTC.

## How to …

**Approve an offer**
1. Set **Status** to Pending and clear the period (choose **All**) if you want to see offers for any day.
2. Check **Affiliate CR** against **Preset CR**. If the declared rate is far from the real one, think twice.
3. Click **Approve** on the row.

**Reject an offer**
1. Click **Reject** on the row.
2. Write a note of at least 5 characters. The affiliate sees it next to the rejected offer.
3. Click **Reject offer**.

**Find an offer by id**
Type its OF- id into **Offer ID**.

## Rules and limits

- Approving and rejecting needs the manager role **Accounts** or **Fraud**. A manager without role limits has both. Other managers get "Your manager role does not allow this".
- Only a pending offer can be decided. Deciding it the same way twice changes nothing. To change a decision, undo it first on the **Approvals** page, which returns the offer to the queue. The Approvals page also lets you approve with a different daily cap.
- The **Approve** button here keeps the volume the affiliate asked for.
- When you approve the first offer of a company that is still at the **KYC**, **Invited** or **API connected** stage, the company moves to **First traffic**. Undoing that approval moves it back.
- The affiliate gets a notice that the cap was approved or rejected.
- Every decision is written to **Activity** in the Marketplace category, for example "Approved cap DE Crypto CPL, 200 a day", with the note if there is one.
- Day offers close by themselves after their service day ends in UTC: a pending offer becomes rejected, an approved offer becomes finished even if it was not filled. Stock offers do not expire this way.

## Questions

**Why is the Offers page missing from the menu?**
It is hidden on purpose. Open the Offers address (/offers) directly or use **All offers** on Approvals.

**Why do I see no stock offers?**
The period filter hides them. Choose **All** in the period picker.

**What does Affiliate CR show when it is a dash?**
None of that affiliate's leads in this vertical, country and traffic source has been sold yet, so there is nothing to measure.

**Can I reject without a reason?**
No. The note must have at least 5 characters.

**An offer is Finished but was not filled. Is that a bug?**
No. An approved day offer finishes when its day ends, whatever was supplied.
