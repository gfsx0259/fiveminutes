---
role: buyer
page: /integration
title: Integration
---
# Integration

Integration is where you copy your API key, send leads by API, postback or CSV, check them with a test lead, and set up postbacks that tell your tracker what happens to a lead.

## What you see

The page has two tabs, **Send lead** and **Subscribe**. You see the tab strip only if your role has both rights; with one right you see just that part.

**Send lead** starts with the **API key** card. The key is masked. The eye icon shows it and the copy icon copies it. **Regenerate** makes a new key and stops the old one at once. With no key yet, click **Generate API key**. One key works for every offer.

Under it is **Send your first lead** with four steps:

1. **Choose how you deliver**: **API** (recommended, one lead as JSON from your server), **Postback** (your tracker calls a URL for each lead) or **CSV** (upload many leads in a file).
2. **Prepare the lead**: a table of fields with type, required or optional, description and example. Click **Show N optional fields** to see the rest.
3. **Send a test lead**. For API: the address to send to with a copy button, a cURL example, an editable **Request body (JSON)** and a **Send test lead** button. For Postback: the full URL with sample values. For CSV: **Download CSV template**, a file picker and **Upload**.
4. **Verify the delivery**: the page waits for your test lead and checks every few seconds. When it arrives you see **Test lead received** with its details. Once the integration is complete, the steps give way to an **Integration is complete** card with an **Again** button.

**Subscribe** is the list of postbacks. See below.

## The lead fields

Send these fields (JSON names). Required: `phone`, `email`, `first_name`, `last_name`, `vertical`, `country_code`, `traffic_source`.

- `phone`: a valid number in international format, with a leading +, for example +4915112345678.
- `email`: a valid e-mail. Disposable e-mail domains are refused.
- `first_name`, `last_name`: up to 120 characters each.
- `vertical`: one of gambling, betting, crypto, forex, dating, nutra, finance, other.
- `country_code`: two-letter ISO code such as DE.
- `traffic_source`: 1 to 64 characters. Known values: facebook, google, tiktok.
- `age` (optional): one age such as 30. It must fall inside the age bracket of the offer. Leave it out if the offer's age is Any.
- `gender` (optional): m or f. Leave it out if the offer's gender is Any.
- `ip` (optional): the lead's IP address.
- `team_id` (optional): the team ID from the Team page, for leads of one team. Without it the lead belongs to the whole account.
- `is_test` (optional): true marks a test lead. Leave it out for real leads.
- `meta` (optional): extra key and value pairs, up to 32 pairs, keys up to 64 characters, values up to 120.

Leads are matched to partner orders by vertical, country, traffic source, age and gender. The exact values of each offer are in its **Details** on the Demands page.

## How the numbers are counted

- A test lead is stored in My leads and marked Test. It is never sold, never put on stock, never paid and never counted.
- A duplicate check refuses a lead whose phone number or e-mail already came in within the last 7 days in the same vertical, from any affiliate. Test leads skip it.
- The first test lead that arrives completes the integration.

## How to …

**Copy the API key.** Open **Send lead**, click the eye icon to show it, then the copy icon.

**Send the first lead.** Choose API, keep the sample JSON, click **Send test lead** and wait for step 4. The key goes in the Authorization header as a Bearer token.

**Send by postback.** Pick Postback, copy the URL, paste it into your tracker and replace the sample values with the tracker's macros. The key goes in the `api_key` parameter. Write a leading + in the phone as %2B.

**Upload a CSV.** Download the template, fill one lead per row, keep the header row, remove the `is_test` column or set it to false, and click **Upload**. The file must be UTF-8, up to 1 MB and 1000 leads. The page shows how many rows were accepted and lists the first five rejected lines with reasons. Line 1 is the header, so the first lead is line 2. Rejected rows are not stored.

**Set up a postback.** Open **Subscribe**, click **New postback**, pick an event, a method (GET or POST) and your URL. Body, headers and conditions are optional. Save it, then open it again and use the **Test** tab and **Send test**; the **Log** tab shows the deliveries. Events: **Lead rejected**, **Lead accepted**, **Lead sold**, **Conversion received**. Macros such as {{lead.uuid}} and {{lead.status}} insert lead values.

## Rules and limits

- **Send lead** needs the right **Run the integration**. **Subscribe** needs **Work with leads**.
- People who work inside a team can see and copy the key but cannot reissue it. Ask the account owner.
- A wrong key is refused. A paused or blocked account is refused. A lead with invalid fields is refused with a list of errors by field, and it is not stored.
- A lead with no matching offer is still accepted and goes to stock.
- A failed postback is tried once more after a minute, then dropped. You can send a failed delivery again from the **Log** tab with **Send again**.

## Questions

**Why was my lead refused with "already came in within the last 7 days"?** The same phone or e-mail was sent in that vertical before. Wait or send a different lead.

**My test lead does not arrive.** Check the key and the fields, send it again, then click **Check again**. The page stops waiting after 10 minutes.
