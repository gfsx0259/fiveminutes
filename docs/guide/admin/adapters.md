---
role: admin
page: /adapters
title: Adapters
---
# Adapters

An adapter is a recipe for one CRM that partners can connect: how a sold lead is pushed to it, how its answer is read, and how a deposit is seen later. Open it from **Setup → Adapters**. Partners only pick an adapter when they connect their CRM. They never edit it.

## What you see

At the top, a **New adapter** button.

On the left is the list of adapters with a **Search adapters** box. Each row shows the logo, the name and a short line such as "POST · JSON · deposit", "no deposit rule" or "push only". A paused adapter is dimmed.

On the right is the editor of the selected adapter. Its header has **Name**, **Slug**, a **Paused** tag when it is off, **Save**, and a **More actions** menu with **Deactivate** or **Activate** and **Delete**. Under the header are five tabs:
- **Flow**: a picture of how the adapter works. Push shows "Lead sold", the request, and what makes the answer "accepted". Pull shows the check "Every 10 min", the request, how a row is matched to our lead, and which rules count as a deposit. It also shows the fields and warns about fields that no template uses.
- **Push**: the push schema, a JSON text.
- **Pull**: the pull schema, a JSON text. Empty means the adapter only pushes.
- **Fields**: the list of settings a partner fills in when connecting.
- **Try it**: a test with a sample lead.

## How the numbers are counted

How a lead is judged by a push:
- The lead is accepted when the HTTP answer is 2xx and the condition under the response settings is true.
- The CRM lead id, the autologin link and the error text are taken from the paths you set in the response settings.

How a deposit is seen by a pull:
- The platform asks the CRM about the leads it pushed, in a window of the last days. The window (1 to 60 days) and the date format come from the schema. The Flow tab shows the check as "Every 10 min".
- Rows are found at the "rows" path. A row belongs to our lead when its id equals the CRM lead id from the push, or our own lead id (the "match" setting).
- A row is a deposit when any one deposit rule is true. A second request can also be used to list deposit rows.
- When a deposit is seen on a sold CPA lead, the lead is approved. Without a deposit rule or a second request, no deposit is seen.

## How to …

**Create an adapter**
1. Click **New adapter**. It opens with a starter push schema and two fields (API address and token).
2. Fill **Name** and **Slug** (lowercase letters, digits and dashes).
3. Edit **Push**, optionally **Pull**, and **Fields**.
4. Click **Save**.

**Write the templates**
- In URLs, headers and bodies use `{{lead.*}}` for lead values (id, email, first_name, last_name, phone, ip, country_code, language, traffic_source, vertical, age, gender) and `{{static.KEY}}` for what the partner filled in.
- Filters can follow a macro: digits, national, dial_code, upper, lower.
- In the Pull schema you can also use `{{poll.from}}`, `{{poll.to}}` and `{{poll.page}}`.
- A field default that contains a lead macro is calculated for every lead.

**Test it**
1. Open **Try it**.
2. Fill the fields as a partner would. Required fields are marked. Optional ones sit under **Show N optional fields**.
3. Read the **Push request** (and **Pull request**) preview. It updates as you type and sends nothing. Secret values are hidden in it.
4. Click **Send**. A sample lead (Ada Lovelace) is sent to the CRM for real, so it may create a lead there.
5. Read the **Response**: HTTP status, time, body, and the verdict **Accepted** or **Not accepted** with the CRM id, autologin and error.

**Switch an adapter off**
Choose **Deactivate** in the menu and save. Partners can no longer pick it for a new connection.

## Rules and limits

- Any manager can manage adapters. No manager role is required.
- The editor stops saving while any of the three JSON texts is broken. The server checks the rest and shows its message.
- Slug: lowercase letters, digits and dashes, at most 64 characters, unique in the organization. Name: 1 to 80 characters.
- Field keys are CAPITAL_LETTERS, digits and underscores, at most 40 characters. An adapter holds up to 40 fields. A field can be marked secret and required.
- Method is GET or POST. Encoding is json, form or query (GET always uses query). A request has up to 20 headers.
- A pull window is from 1 to 60 days. A pull has up to 10 deposit rules.
- You cannot delete an adapter that partners already use. Switch it off instead.
- Activity records creating, updating (with name, slug, active and "request settings" changes) and deleting an adapter under Integrations.

## Questions

**Does "Send" create a real lead?** It can. It sends a sample lead to the CRM address you typed.

**Why is Save disabled?** One of the JSON texts is not valid. The error is shown above the tabs.

**Why can I not delete an adapter?** Partners use it. Deactivate it instead, so nobody can connect it anew.

**Will a partner who already connected stop working if I deactivate the adapter?** The adapter list for new connections hides it. Leads keep going to existing connections that are active.
