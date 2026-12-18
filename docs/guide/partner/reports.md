---
role: partner
page: /reports
title: Reports
---
# Reports

Reports lets you group and filter the leads you bought and compare spend and quality by country, traffic source, day and more. The older address **/performance** sends a partner to this page.

## What you see

- A period picker and an **Export CSV** button at the top.
- The report builder:
  - **Preset**: a menu of saved setups, with a save icon next to it.
  - **Group by**: up to three levels, for example Country, then Traffic source, then Day.
  - **Add condition** and **Clear**. Without conditions the line says "All your leads are counted".
- Two blocks of figures for the period, each with a change against the previous period:
  - **Delivered by Rider**: **Leads**, **Spent**, **Avg cost**. This block does not depend on your statuses.
  - **Your statuses**: **CR**, **Approved**, **Rejected**, **Waiting**, **Per approved**. This block comes from the statuses you set on leads.
- The chart **CPA outcomes over time**: bars for your CPA outcomes, a line for CR.
- The table **Performance report**. Open a row to see the next grouping level.

Group levels you can pick: **Team**, **Opened by**, **Country**, **Traffic source**, **Vertical**, **Payment model**, **Status**, **Day** and **Hour of day**. A level can be used only once. Conditions can use every level except Day and Hour of day. A condition reads "Where / And", a field, **is** or **is not**, and one or more values. An empty value list means "Any value".

Standard presets: **Countries**, **Teams**, **Days**, **Traffic sources**, **Verticals**, **Statuses** and **Country by day**. Your own presets are listed under **My presets**.

Table columns. Under Delivered by Rider: **Leads**, **CPL leads**, **CPA leads**, **Spent**, **Avg cost / lead**, **Share of spend**. Under Your statuses: **Waiting**, **Approved**, **Rejected**, **CR**, **Cost / approved**. **CPL leads** counts delivered CPL leads and **CPA leads** counts all other leads. The **Columns** menu hides or shows each one. The last row is **Total**.

## How the numbers are counted

- The period uses the time zone of your browser. Default is Last 7 days. The period you pick is shared with the Dashboard, Transactions and Team.
- A lead belongs to the day you bought it. **Hour of day** groups by the hour in your browser time zone.
- **Spent** is the price of the leads for you, after your personal discount if you have one. **Avg cost** is Spent divided by Leads. **Share of spend** is the row's part of the spend in the report.
- **CR** is **Approved** divided by the leads that are approved, rejected or waiting. A CPL lead that was delivered is counted as a CPL lead and is not in CR. The CR cell shows a dash when a row has only delivered CPL leads.
- **Cost / approved** (and **Per approved**) is what you paid for the leads that are not delivered CPL leads, divided by approved leads.
- **Status** as a grouping level has four values: **Approved**, **Rejected**, **Delivered** (a delivered CPL lead, no status needed) and **Waiting for status**.
- The change chips compare with the previous period of the same length.

## How to …

**Build a report.**
1. Pick a period.
2. Under **Group by** choose the first level. Press **Add level** for a second or third level.
3. Press **Add condition** to keep only some leads, for example Country is DE.
4. Click a column title to sort. Click the plus sign on a row to open it. With two or more levels, **Expand all** and **Collapse all** work for every row.

**Save a preset.** Set grouping, conditions and columns, press the save icon, give a name (up to 40 characters) and press **Save as new preset**. If a preset is already active, the same dialog can **Save changes** to it. A mark **edited** shows when the screen differs from the active preset. Use the pencil to edit a preset and the cross to delete it. **Restore standard presets** brings back the standard list.

**Export.** Press **Export CSV**. The file has the grouping levels and the columns you see, for all levels of the tree.

**Copy a value.** Click a cell in the table to copy it.

## Rules and limits

- The page needs the right **See dashboard and reports**. **Export CSV** needs the right **Export CSV**. Exports are written to the team activity log.
- Presets, the last grouping and conditions, and the chosen columns are saved in your browser only. They do not follow you to another browser or computer.
- A team sees only the leads of its own orders and everything below it. **Team** shows the team path of the order, or **Whole account**.
- The Dashboard cards link here with the Statuses preset applied.

## Questions

**How do I see CR by country?** Open the **Statuses** preset or group by Country and look at the CR column.

**Why is a CR cell empty?** The row has only delivered CPL leads, so there is nothing to divide.

**Why did my preset disappear?** Presets live in your browser. Another browser, or cleared site data, starts with the standard presets.

**What is Opened by?** The person who opened the order the lead came from.

**Why does the report differ from the Dashboard?** Check that the period and conditions match first. The Dashboard leaves test leads out, while Reports uses every lead of your account.
