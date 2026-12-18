---
role: admin
page: /presets
title: Presets
---
# Presets

A preset is a catalog item: one combination of vertical, country, traffic source, age, gender and payment model, with a base price and a declared conversion rate. Leads are matched to presets, and orders, offers and stock are built on them. This page is where managers create and price the catalog.

## What you see

The menu item is **Presets** in the **Setup** group. The **Create** button is at the top right.

The filter panel has **Vertical**, **Country**, **Traffic source**, **Payment model** and **Status**. Status shows **Active** by default. Switch it to **Archived** or **All** to see archived presets. **Reset** clears the filters.

The **Presets** table has these columns:
- **Vertical**: Gambling, Betting, Crypto, Forex, Dating, Nutra, Finance or Other.
- **Country**.
- **Traffic**: Facebook, Google or TikTok.
- **Model**: CPL or CPA.
- **Age**: the age range, or **Any age** when empty.
- **Gender**: Male, Female or Any gender.
- **Declared CR**: the conversion rate set on the preset.
- **Price**: the base price. Archived presets carry an **Archived** tag.

Each row has a pencil to edit price and CR, and a menu with **Archive** (or **Restore**) and **Delete**. The toolbar has refresh and CSV export of the filtered rows.

## How the numbers are counted

- **Price** is the catalog base price in US dollars. It is the minimum price for day orders and the starting point for the stock price.
- **Declared CR** is what you declare, not a measurement. It is shown next to the real conversion rate of an affiliate on the **Offers** page.
- Presets of the whole organization are shown. Nothing here depends on a period.

## How to …

**Create a preset**
1. Click **Create**.
2. Pick **Country**, **Vertical**, **Traffic source** and **Payment model**.
3. Optionally fill **Age (optional)**: a range such as 25-34, or * or empty for no age. Pick **Gender**.
4. Enter **CR, %** (a whole number from 0 to 100) and **Base price, USD** (whole dollars, at least 1).
5. Click **Save**.

One preset has one payment model. If you sell the same segment as CPL and CPA, create two presets.

**Change the price or CR**
1. Click the pencil on the row.
2. Change **Declared CR, %** and **Base price, USD**. The price can have cents.
3. Click **Save**. Orders and offers that already exist keep their prices.

**Archive or restore a preset**
Open the row menu and choose **Archive** or **Restore**, then confirm. An archived preset takes no new orders or offers and matches no new leads. Existing orders and offers keep working. Restoring brings it back to the pickers and it matches leads again.

**Delete a preset**
Open the row menu, choose **Delete** and confirm. If the preset already has orders or offers, it cannot be deleted. The page then offers to archive it instead.

**Create a preset for leads in the Review queue**
On the **Leads** page, the **Review** tab lists leads that matched no preset. Its **Create preset** dialog takes the vertical, country and traffic source from the lead. You pick the payment model, CR and price. The new preset is then stamped on every unmatched lead of that vertical in the queue, whatever its country.

## Rules and limits

- Creating, changing, archiving, restoring and deleting presets needs the manager role **Presets**. A manager without role limits has it. Without the role the buttons show but the action fails with "Your manager role does not allow this".
- A lead matches only an active preset with the same vertical, country and traffic source.
- Age: a preset with an age range matches a lead whose age falls in that range. A preset with no age (empty or *) matches only leads that have no age.
- Gender: a preset with **Male** or **Female** matches leads of that gender. A preset with **Any gender** matches only leads that have no gender.
- A lead that matches no preset goes to the Review queue.
- Creating and deleting a preset are written to **Activity** in the Marketplace category. Creating shows the base price. Edits and archiving are not written.
- Money. The base price is the catalog price. The partner pays the catalog price minus their personal discount, if any. The platform fee is a share of what the partner paid, and the affiliate gets the rest. The fee is the organization's fee, or an individual fee set on the affiliate's company. See **Settings**. For stock, age-zone discounts are taken off the catalog price first. See **Stock**.
- Only managers see archived presets. Partners and affiliates never see them.

## Questions

**Why can't I delete a preset?**
It has orders or offers. Archive it instead.

**Does changing the price change orders I already have?**
No. Existing orders and offers keep their prices.

**Can I enter 12.50 as the price when creating?**
No. Creating takes whole dollars. Edit the preset afterwards to set cents.

**Why did a lead go to Review?**
No active preset fits its vertical, country, traffic source, age and gender, or one of these is missing on the lead.

**Where do I set the platform fee?**
In **Settings**, under platform fee.
