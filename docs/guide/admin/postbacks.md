---
role: admin
page: /integration
title: Postbacks
---
# Postbacks

A postback is a call that Rider makes to your tracker or CRM when something happens to a lead. As a manager you set up your own postbacks here. Open it from **Setup → Postbacks**. The page is titled **Postbacks**.

## What you see

At the top, a **New postback** button.

**When we call you** lists the four events, one per row:
- **Lead rejected**: the lead failed validation and was not stored.
- **Lead accepted**: the lead passed validation and entered the market.
- **Lead sold**: the lead was sold into an order.
- **Conversion received**: the partner's CRM reported the result of the lead, deposit yes or no.

Each row shows your postbacks for that event, an **Add a postback** or **Add another** button, and, once there are deliveries, a figure such as "95% delivered · 24h".

Below are cards, one per postback: the method (GET or POST), the name, a **paused** tag when it is off, the event, the address, the last result ("200 · 5 min ago", "queued", "error" or "No deliveries yet"), the number of conditions and a red **N failed** chip.

Click a card to open the postback panel. It has three tabs:
- **Request**: **Start from** templates (Keitaro, Binom, Voluum, Webhook (JSON); shown for a new postback), **Choose event**, **HTTP method**, **Your URL**, clickable macros, **Body** (POST only), **Headers**, **Conditions**, and a **Preview** with a sample lead. The switch at the top sets the postback active or paused.
- **Test**: **Send test**. Available once the postback is saved.
- **Log**: the latest deliveries with status, time and details.

## How the numbers are counted

- **delivered · 24h** is the share of sent deliveries among the finished deliveries of the last 24 hours, for that event. It uses the latest deliveries the page loads (up to 30 per postback). Test deliveries and deliveries still waiting are not counted. No figure shows when there is nothing to count.
- **N failed** on a card is the number of failed deliveries of that postback in the last 24 hours (test deliveries included).
- The log shows the latest deliveries of the postback (up to 30). A delivery has a state: queued, sent or failed, and a try number.

## How to …

**Create a postback**
1. Click **New postback**, or **Add a postback** in an event row.
2. Optionally pick a template under **Start from**.
3. Pick the event, the method and write **Your URL**. Click a macro to insert it where the cursor is. Macros are written like `{{lead.uuid}}`.
4. For POST, write the **Body** as JSON. If you leave it empty, every field of the event is sent as JSON.
5. Add **Headers** and **Conditions** if needed.
6. Click **Save**.

**Limit a postback to some leads**
Under **Conditions** click **Add condition**. Choose a field (Country, Vertical, Traffic source, Gender, Status, Deposit (yes / no)), an operator (**is**, **is not**, **is one of**) and a value. For "is one of", separate values with commas, for example `DE, AT, CH`. The postback fires only when all conditions pass.

**Test it**
1. Save the postback, then open **Test**.
2. Choose **Sample lead** or one of the recent leads in the list.
3. Click **Send test**. It fires now with real values and shows the answer code, the time and what your server returned. Unsaved edits are saved first.

**Send a failed delivery again**
Open **Log**, open the failed delivery and click **Send again**.

**Pause or delete**
Use the switch at the top of the panel to pause. **Delete** removes the postback and its delivery log.

## Rules and limits

- Postbacks belong to your own manager account. Other managers do not see them.
- A manager's postback hears about every lead of the organization that passes its conditions. All four events are available to a manager.
- The URL must start with http:// or https:// and point to a public address. Addresses inside a private network, and hosts that cannot be resolved, are refused when sending.
- A macro that the chosen event does not have is refused. When you change the event, the starter name and body change with it.
- The event "Lead rejected" has no lead id, because a rejected lead is never stored.
- Method is GET or POST. The name can be up to 80 characters. A postback holds at most 10 conditions.
- A delivery is sent as soon as the event happens. A 2xx answer counts as sent. If your server answers 5xx or 429, or does not answer at all, Rider tries once more after one minute. Other answers (for example 404, or a redirect) fail at once without a retry. A failed delivery stays failed until you send it again.
- A body is up to 10 000 characters. A postback holds up to 10 headers.
- A test with a real lead needs the right to see lead contacts.

## Questions

**Why does Test look disabled?** The postback must be saved first. The Test and Log tabs open after the first save.

**Why did my postback not fire?** Check that it is not paused, that the event matches, and that every condition passes. Look at **Log** for a failed delivery.

**Can I send a postback only for deposits?** Yes. Use the event "Conversion received" with the condition Deposit is yes.
