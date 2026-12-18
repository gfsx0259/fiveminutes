---
role: partner
page: /integration
title: Integration
---
# Integration

Integration connects Rider to your own systems. In **Lead distribution** you connect a CRM that receives every lead you buy and can report deposits back. In **Postbacks** you tell your tracker when a lead is sold or converted.

## What you see

The page says "Connect external platforms" and has two sections.

**Lead distribution** has the button **New connection**.
- **Where your leads go** shows one line for **CPL orders** and one for **CPA orders**. Each line names the connection that takes the leads, or says "Not connected, nothing is sent".
- A card for every connection with its logo, name and CRM. Tags show the orders it takes (**All orders**, **CPL** or **CPA**) and **reads deposits** or **no deposits**. A health line shows the last push or deposit check, for example "last push ok", with the time. A paused connection is marked **paused**. **Pause** and **Resume** are on the card.

Click a card to open its panel. The panel has a name field, an active switch and three tabs:
- **Setup**: step 1 **Choose your CRM**, step 2 **Choose the payment model to set up** (**All**, **CPL**, **CPA**), step 3 **Enter the connection details**. Details a CRM must have are on top. The rest are under **Optional settings**. Secret values are masked.
- **Test**: **Preview request** shows what your CRM would get for a sample lead and sends nothing. **Push lead** really sends it, so it may show up in your CRM.
- **Log**: what was sent to the CRM and what it answered. A button **Check status now** asks the CRM for deposits right away.

The panel footer has **Delete**, **Close** and **Save**.

**Postbacks** has the button **New postback**.
- **When we call you** shows two events: **Lead sold** ("The lead was sold into an order") and **Conversion received** ("The partner's CRM reported the result of the lead: deposit yes or no"). Each event lists your postbacks and **Add a postback**. A delivery rate for the last 24 hours is shown.
- Cards show the method, name, event, URL, the last delivery and the number of failed deliveries.

The postback panel has tabs **Request**, **Test** and **Log**. On Request you can start from **Keitaro**, **Binom**, **Voluum** or **Webhook (JSON)**, then set the event, **HTTP method**, **Your URL**, **Body** (POST only), **Headers** and **Conditions**. Click a macro name to insert it.

## How the numbers are counted

- The delivery rate is sent postbacks divided by finished ones in the last 24 hours. Tests are not counted.
- Macros are written like `{{lead.uuid}}`. The panel lists them for the chosen event: lead contacts, country, traffic source, vertical, UUID, status, price, order ID and times. **Conversion received** adds the deposit flag and the client status.
- The **price** macro is the sale price of the lead in its order. It does not include your personal discount. What you were charged is in Transactions.
- Conditions use **Country**, **Vertical**, **Traffic source**, **Gender**, **Status** and **Deposit (yes / no)** with **is**, **is not** or **is one of**. A postback fires only when all conditions hold.

## How to …

**Connect a CRM.**
1. Press **New connection** and pick your CRM.
2. Choose which orders it takes.
3. Fill in the details and press **Save**. The button stays off until the required fields are filled. Save closes the panel.
4. Click the new card to open it again. The **Test** and **Log** tabs work only for a saved connection. Open **Test**, press **Preview request**, then **Push lead**. The result should say **accepted**.

**Check deposits now.** In **Log** press **Check status now**. It works for a saved connection that reads deposits and takes CPA orders.

**Add a postback.** Press **New postback**, pick a template and the event, paste your tracker URL with macros and press **Save**. Open the postback again, go to **Test** and press **Send test**. To retry a failed delivery open the postback **Log** and press **Send again**.

## Rules and limits

- The page needs the right **Work with leads**.
- Active connections must not overlap: either one connection for **All** orders, or at most one for **CPL** and one for **CPA**. You pause or narrow the other first.
- You cannot change the CRM of a saved connection. Make a new connection.
- Leads are sent right after purchase. A failed push is tried again once after a minute. Deposits are checked about every 10 minutes for connections that take CPA orders.
- A deposit found in the CRM approves the CPA lead and pays the affiliate. A CRM tagged **no deposits** cannot do this: you approve or reject in My leads by hand.
- After five failed pushes in a row the account owner gets a notification "Your CRM is not accepting leads".
- Deleting a connection stops sending. Leads already sent stay in the CRM.
- A failed postback is retried once after a minute. The server waits up to 5 seconds, does not follow redirects and counts only a 2xx answer as success. 3xx and 4xx answers (except 429) are not retried. The URL must be a public http or https address.
- A test postback with a real lead needs the right **See lead contacts**.

## Questions

**Why does nothing reach my CRM?** Check the line **Where your leads go**. A paused connection or no connection means nothing is sent. Then read the connection **Log**.

**Why is my connection tagged no deposits?** That CRM cannot report deposits. Approve CPA leads by hand.

**Which events can I subscribe to?** **Lead sold** and **Conversion received**. Conversion fires when a lead is approved, rejected or requested again.

**My tracker redirects. Is that a problem?** Yes. Redirects are not followed. Give the final URL.
