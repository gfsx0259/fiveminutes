---
role: buyer
page: /demands
title: Demands
---
# Demands

Demands show what partners are buying right now: vertical, country, day, traffic source, payment model and minimum price. You accept a demand by promising a daily cap, and after a manager approves it, your leads for that preset can be sold.

## What you see

Four cards at the top:

- **Available demands**: partner requests that still need leads. Click it to open that tab.
- **My offers**: every demand you took, whatever its status. Click it to open that tab.
- **In progress**: approved offers that still receive leads. The note shows how many are under review.
- **Offers value**: your cap multiplied by the **Min price** of offers in review, in progress or finished. It is an estimate at the minimum price, before the platform fee. Rejected and cancelled offers are not counted. The cards follow the **Date scope** filter, so they count only the demands and offers the table shows.

Two tabs: **Available** and **My offers**, each with a count.

Filters: **Date scope** (**Active**, **Past**, **All**), **All verticals**, country, **All traffic sources** and **Any remaining cap** (up to 20, 40, 60, 80 or 100 percent remaining). Active means the day has not passed yet.

Table columns: **Vertical**, **Country**, **Date** (**Today**, **Tomorrow**, a date or **Stock**), **Traffic source**, **Payment model** (CPL or CPA), **Min price** and **Daily cap** (a progress bar). The last column has an **Accept** button on an available demand. On an offer it shows a status chip with an info icon, a **Details** button and, while the offer is under review or in progress, a cross to cancel.

On the Available tab the bar shows how much of the whole demand is already delivered. On the My offers tab it shows your own cap and your own deliveries.

Offer statuses:

- **Under Review**: waiting for a manager. No leads are sold yet.
- **In Progress**: approved, leads are being sold.
- **Finished**: you delivered the whole cap, or the day ended.
- **Rejected**: the manager declined it. The manager's note explains why.
- **Cancelled**: you cancelled it.
- **Expired**: shown on demands whose day has passed.

Click **Details** on an approved or finished offer to open the workspace: **General Information**, **My Report** (Daily Cap, Delivered, Remaining), **Time Left** and **Fields for this offer**, a ready JSON with **Copy JSON**.

## How the numbers are counted

- A demand's volume is the sum of the volumes of the partners' open orders for the same preset and day. Delivered is how many leads those orders already received.
- **Min price** is the lowest price an order can have for the preset. A partner's order can be priced higher but never lower. What you receive for a lead is the price the partner paid minus the platform fee.
- When you accept, the cap you can still take is the demand's remaining volume minus what your own open offers on it already hold.
- Days are UTC days, not your local days.

## How to …

**Accept a demand.**
1. On the **Available** tab, find a demand. Click **Accept**.
2. Enter **Your Daily Cap**: a whole number from 1 up to the remaining cap shown.
3. If your account has teams, pick the **Team** the offer belongs to.
4. Click **Accept**. The offer appears on **My offers** as **Under Review**.

**Send leads for an accepted offer.** After approval open **Details** and copy **Fields for this offer**. Send the same values with every lead (see Integration). If the offer's age or gender is Any, leave those fields out.

**Cancel an offer.** On **My offers**, click the cross or open **Details** and click **Cancel offer**. A cancelled offer under review leaves the review queue and its cap goes back to the available demands. For an approved offer, no more leads are sold to it. Leads already delivered stay delivered, and the unused cap goes back to the available demands.

## Rules and limits

- You need the right **Open demands** to accept or cancel an offer, and **See demands and caps** to open the page.
- A manager approves or rejects every offer. The manager can approve a lower cap than you asked. The Daily Cap in **My Report** then shows the approved number. You get a bell notification and, depending on your mail settings, an e-mail.
- An offer works only on its own date, in UTC. You can accept demands for today or tomorrow.
- When your cap is full, further leads are not sold under that offer. They wait in stock.
- A lead is matched to a partner order only if you have an approved offer with room for its preset and country. Without it, the lead is accepted but goes to stock, where a partner can still buy it later.
- At the end of the UTC day offers that were still under review become Rejected, and approved offers become Finished even if not full. Offers close in an hourly pass, so the change can come a little after midnight UTC.

## Questions

**Why can't I accept a demand?** Either its remaining cap is already held by your own offers, its day has passed (it shows Expired), or your role has no Open demands right.

**Why does my offer say Under Review?** A manager has not decided yet. Leads are not sold under it until it is In Progress.

**I sent leads but they are in stock. Why?** No approved offer with room covers them, or no partner order currently matches their fields and hours. Check the fields on the offer.

**Can I change my cap after accepting?** There is no edit button. Cancel the offer and accept again, if the demand still has room.
