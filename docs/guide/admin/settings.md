---
role: admin
page: /settings
title: Settings
---
# Settings

Organization-wide rules of the marketplace: the platform fee, partner discounts, how leads age on the shelf, and how the rotation tree is grouped. Open it from **Setup → Settings**.

## What you see

At the top are four cards: **Shelf zones** (how many zones, and where Live ends), **Platform fee** (the global percent, "withheld on sold leads"), **Grouping** (how many axes, shown as a chain such as Vertical → Country → Payment model) and **Live window** (the minutes a lead stays Live, "day orders only").

A line under the cards says **Changes save automatically**. At its right you see the save state: **Saving…**, **All changes saved**, **Up to date**, or **Fix the error to continue saving**. There is no Save button. A change is sent a moment after you stop typing or dragging.

Below are three blocks.

**Platform fee and discounts** has two tabs.
- **Global** holds the **Affiliate fee** (a whole number from 0 to 100, the default is 10) and shows the **Partner discount** as 0%. The global discount cannot be changed.
- **Individual** lists the companies that have their own rate. The number on the tab counts them. Affiliates with their own fee are listed under **Affiliate fee**, partners with a discount above 0 under **Partner discount**. Click a company to open its card on the **Settings** tab.

**Zones** is a bar of four shelf zones: **Live**, **Fresh**, **Aged** and **Expired**. Each zone shows its age range and a sample price for a $1 lead. Drag the handles between zones to move a boundary (**Live ends**, **Fresh ends**, **Aged ends**). With a handle focused, the arrow keys move it by 5 minutes. Fresh, Aged and Expired each have a **Stock price** field: the percent taken off the lead price (1 to 99). Live is fixed at 0% and "Day orders only".

**Grouping** has **Active order** (the list of axes with Move up, Move down and Remove buttons) and **Add to grouping** (buttons for axes not yet used).

## How the numbers are counted

- Lead age is counted from the moment the lead was created.
- The default zones are: Live 0–30 minutes, Fresh 30 minutes–2 hours (10% off), Aged 2–6 hours (30% off), Expired from 6 hours on (70% off).
- Boundaries move in steps of 5 minutes.
- A stock zone discount lowers the catalog price of the lead. The partner discount and the platform fee are applied after that.

## How to …

**Change the global platform fee**
1. Open the **Global** tab.
2. Type a whole number from 0 to 100 in **Affiliate fee**.
3. Wait for **Saved**. Companies without their own fee use the new value for leads sold from then on.

**Move a zone boundary**
1. In **Zones**, drag a handle, or focus it and press the arrow keys.
2. Change the **Stock price** percent of a zone if needed.
3. Wait for **Saved**.

**Regroup the rotation tree**
1. In **Grouping**, use the arrows to reorder axes, the cross to remove one, and the buttons on the right to add one.
2. The available axes are Vertical, Country, Traffic source, Payment model, Age and Gender. At least one axis must stay, and no axis can repeat.

**Give one company its own rate**
Open the company in **Companies**, go to its **Settings** tab, choose **Custom**, enter the percent and save. See the rules below.

## Rules and limits

**Who can change it.** Any manager can open and change this page. The manager roles (Accounts, Money, Fraud, Presets) do not limit it.

**How a lead's money is split.** The catalog price is the price on the lead (for stock leads, after the zone discount).
1. The partner pays the catalog price minus the partner discount.
2. The platform fee is a percent of what the partner paid.
3. The affiliate receives what the partner paid minus the fee.
Each share is rounded per lead to the cent.

**Individual rates.** A company page lets you set a custom rate from 0 to 50 percent with at most one decimal. A partner gets a discount. An affiliate gets a platform fee. "Default" means the company follows the global value (fee) or has no discount (partner). Saving a company rate needs the Accounts or Fraud manager role. A rate applies to leads sold after the change. Leads already charged keep their price.

**Payment model.** Payment model is not stored on a lead, so its folders are tried from the top: CPL first, then CPA.

**Zone rules.** There are always exactly four zones in the order Live, Fresh, Aged, Expired. Live is never sold from the shelf and always has 0% off. Each other zone needs at least 1% off.

**Activity.** Changes to the platform fee, the stock zones and the rotation grouping are recorded in Activity under Settings, with the old and new values.

## Questions

**Why did the fee not change on an old sale?** A rate applies to sales made after you saved it. A sale that was already charged keeps its split.

**Can I give all partners a discount at once?** No. The global partner discount is fixed at 0%. A discount is set per partner on the company card.

**Where do I set top-up payment details?** Not here. They are on the **Balances** page, under Payment details.

**Why can I not remove the last grouping axis?** The tree needs at least one axis, so the Remove button is disabled when one is left.
