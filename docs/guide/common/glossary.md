---
role: all
page: ""
title: Glossary
---
# Glossary

Short definitions of the terms used in the Rider cabinets.

## People and accounts

- **Affiliate**: sends leads and earns money.
- **Partner**: buys leads and receives them in a CRM.
- **Admin / manager**: the platform team. Approves offers, withdrawals and payout wallets.
- **Owner**: the person who holds the account. Only the owner changes the profile and hands over the account.
- **Team**: a group inside an account. It sees only its own data and what is below it.
- **Viewer, Editor, Finance, Team lead**: ready-made access roles. Viewer only looks. Editor works with leads, demands and the integration. Finance handles money and reports. Team lead has every right of the cabinet.
- **Account status**: **Active**, **Paused** or **Blocked**. A paused affiliate cannot send leads. A blocked one cannot send leads or withdraw.

## Leads

- **Lead**: one contact (name, phone, e-mail, country) that an affiliate sends.
- **Test lead**: a lead sent with the test flag. Stored and shown as **Test**, never sold, never paid, never counted.
- **Vertical**: the business area: gambling, betting, crypto, forex, dating, nutra, finance, other.
- **Traffic source**: where the lead came from. Known values: facebook, google, tiktok.
- **Country code**: two-letter ISO code of the lead's country.
- **Meta**: optional extra key and value pairs stored with a lead.
- **Lead ID**: the short code such as LD-1A2B3. The full ID is a UUID.
- **Duplicate**: a lead whose phone or e-mail already came in within 7 days in the same vertical. It is refused.
- **Delivery**: pushing a sold lead into the partner's CRM. **Delivered** or **Error** shows the result.
- **Client status**: the status label the partner's CRM reports.
- **Deposit**: the partner's confirmation that the lead made a deposit.

## Lead statuses

- **New**: accepted, not placed yet.
- **Sold**: matched to a partner order.
- **In stock**: not sold yet, waiting.
- **Expired**: left the stock before anyone bought it.
- **Waiting for partner**: a sold CPA lead without a decision.
- **Paid**: a sold lead that is paid, such as a CPL lead.
- **Approved**: the partner confirmed the deposit.
- **Rejected**: the partner rejected the lead with a reason.

## Market

- **Preset**: a combination of vertical, country, traffic source, age, gender and payment model with a catalog price. Partners see it as an **Offer**.
- **Order**: a partner's request for leads. A day order has a date, call-center hours and a time zone.
- **Stock**: leads already collected and waiting, which partners can buy.
- **Demand**: what partners ask for right now, built from their open orders. Shown on the Demands page.
- **Offer** (affiliate side): a demand you accepted with a daily cap. Statuses: **Under Review**, **In Progress**, **Finished**, **Rejected**, **Cancelled**.
- **Daily cap**: the number of leads you promise for an offer in one UTC day.
- **Min price**: the lowest price an order can have for a preset.
- **Catalog price**: the price of a lead before any fee or discount.
- **Shelf age / Age**: how long a lead has been in stock.
- **Call-center hours**: the hours an order accepts leads.

## Money

- **CPL**: cost per lead, paid right after the lead is sold.
- **CPA**: cost per action, paid when the partner confirms the deposit.
- **Platform fee**: the platform's share taken from each paid lead.
- **Payout** (a lead payout): what the affiliate earns for a paid lead: the price the partner paid minus the platform fee.
- **Awaiting partners**: money and count of CPA leads waiting for a decision.
- **Balance**: money in the wallet.
- **Withdrawal**: a request to move earnings out. Statuses: **Held**, **Paid**, **Rejected**, **Cancelled**.
- **Held**: money set aside for a withdrawal until it is paid or returned.
- **Payout wallet**: a crypto address or bank details you withdraw to. A new one is checked by a manager.
- **Payout reference**: the transaction hash or bank reference of a paid withdrawal.
- **Top-up**: money added to a partner's balance by request.
- **Budget**: a spending limit of a partner team. Affiliates have none.

## Numbers

- **Leads sent**: leads you sent, test leads excluded.
- **Sold to partners / Sold %**: leads matched to an order, and their share of leads sent.
- **Approval rate / CR**: Approved divided by Approved plus Rejected plus Waiting.
- **EPL**: earnings per lead: Paid divided by Leads sent.
- **Waiting $**: money you get if the waiting leads are approved.

## Integration

- **API key**: your secret key for sending leads. Copy it on Integration.
- **Postback**: a call Rider makes to your tracker when something happens to a lead. Events: **Lead rejected**, **Lead accepted**, **Lead sold**, **Conversion received**.
- **Macro**: a placeholder such as {{lead.uuid}} that Rider fills in a postback.
- **CSV import**: uploading up to 1000 leads in one UTF-8 file of up to 1 MB.
- **Bell**: the notification icon in the top bar.
