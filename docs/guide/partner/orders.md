---
role: partner
page: /orders
title: My orders
---
# My orders

My orders lists the day orders and stock purchases you opened. Use it to follow how many leads each order has received, pause or finish orders, and change the volume or hours of a day order. New day orders are created on **Buy leads**, not here.

## What you see

The page says "Day and stock orders you opened. Create new day orders from Buy leads." Above the table are filters:
- **Order ID**: type a short ID like OR-12AB3 or part of the full ID.
- **Scope**: **Active** (default), **Past** or **All**. Active means orders that are not finished. Past means finished orders.
- **Country** and **Payment model**.
- **More filters**: **Vertical**, **Traffic source** and **Type** (**Live** or **Stock**).
- A period picker with a time zone choice and **All time**. The default is Last 7 days.
- **Reset** clears everything.

The table card **Orders** has a **More** menu with **Export**. Export needs the right **Export CSV**. Columns:
- **Order ID**, **Vertical**, **Country**, **Traffic source**, **Payment model**.
- **Type**: **Live** (a day order for today, inside its hours right now), **Wait** (a day order for another day, or today outside its hours) or **Stock**.
- **Date**: the service day of a day order, or the day a stock order was opened.
- **Status**: **In progress**, **Paused** or **Finished**.
- **Order cost**: what the leads received so far cost you. It is a dash until the first lead arrives.
- **Team** and **Opened by**.
- **Supplied**: a bar with leads received and the volume.

Each row ends with a list icon, **My leads**, that opens your leads of this order, and a menu (three dots) with **My leads**, **Copy order UUID**, **Move to team**, **Edit quantity and hours**, **Pause**, **Resume** and **Finish**. Only the actions that fit the order are shown.

A paused order that stopped because of money shows **Stopped: the balance is empty** with a **Top up** button.

## How the numbers are counted

- **Supplied** counts leads sold into the order. A stock order is full at once. A day order fills as leads arrive.
- **Order cost** adds up the price you pay for each lead received, after your personal discount. For stock it includes the zone discounts.
- The period filter looks at the service day of a day order and the opening day of a stock order. When the period reaches today, later day orders that are not finished are included too.
- A day order finishes by itself when its volume is reached. It also finishes when its day is over in the order time zone.

## How to …

**Pause an order.** Open the row menu and press **Pause**. The order gets no new leads. Leads already received stay yours.

**Resume an order.** Press **Resume**. It works only if the day is not over and your available balance covers at least one more lead. Otherwise the message tells you to top up first.

**Finish an order.** Press **Finish** and confirm. A finished order cannot be started again. Open a new order instead.

**Change volume or hours.** Press **Edit quantity and hours** on a day order that is not finished. You can change **Quantity**, **Opens** and **Closes**. Quantity cannot be below the leads already delivered. A higher quantity must fit your balance and your team budget. Closes must be later than Opens. Hours are in the time zone of the order, which is shown in the dialog.

**See the leads of an order.** Press the list icon. **My leads** opens filtered by that order.

**Move an order to another team.** Team leads can press **Move to team** and pick a team. The order, its leads and its spend move there and count against that team budget.

**Resume after a low balance.** Top up first. Orders stopped for a low balance do not start again by themselves. Press **Resume** on each one.

## Rules and limits

- You see the orders of your own team and everything below it. Account-level people see all orders.
- Pause, Resume, Finish and Edit need the right **Buy leads and manage orders**. **See orders and stock** only lets you look.
- Both CPL and CPA leads are charged when the lead is sold into the order. If the available balance cannot pay for the next lead, the order is paused automatically and you get a notification.
- Stock orders cannot be edited. They are already filled.
- Setting a status on a lead does not give the charge back by itself.
- The balance on the Balance page can lag a little behind the leads, because charges are posted through a queue.

## Questions

**Why is my order paused?** You paused it, a manager paused your account, or the balance did not cover the next lead. A balance pause shows **Stopped: the balance is empty**.

**Why are no leads coming?** Check the status is **In progress**, the Type is **Live**, and the hours are right. Leads arrive only inside Opens and Closes in the order time zone.

**Why can I not edit a stock order?** It was filled when you bought it.

**What does Wait mean?** It is a day order whose day has not come, or whose hours are not open now.

**Where do I create an order?** On **Buy leads**, **Orders** tab, with the **Order** button.
