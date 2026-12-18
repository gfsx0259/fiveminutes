---
role: all
page: ""
title: How Rider works
---
# How Rider works

Rider is a marketplace for leads. Affiliates send leads, partners buy them, and the platform team runs the marketplace and the money.

## Roles

- **Affiliate** (the person or company that sends leads). Works in the affiliate cabinet: Dashboard, Performance, Demands, My leads, Balance, Transactions, Integration, Team. Earns money for leads.
- **Partner** (the company that buys leads, usually a call center or advertiser). Buys leads from stock or through orders, gets them in their CRM, tops up the balance, and approves or rejects CPA leads.
- **Admin / manager** (the platform team). Approves affiliate offers, checks withdrawals and payout wallets, and can pause or block accounts.

Inside an affiliate or partner account, the owner can create teams and invite people with limited rights. Every team sees only its own data and what is below it.

## How a lead moves

1. **Intake.** The affiliate sends a lead by API, postback or CSV. Rider checks the fields: phone, e-mail, names, vertical, country and traffic source must be valid. A lead with a wrong field is refused and not stored, and the affiliate's postback **Lead rejected** fires. An accepted lead fires **Lead accepted**.
2. **Duplicate check.** If the same phone number or e-mail already came in within the last 7 days in the same vertical, the lead is refused. Test leads skip the check and are never sold.
3. **Matching.** Rider looks for a preset with the same vertical, country, traffic source, age and gender. Then it looks for an open partner order for that preset that is inside its hours. Rider picks one of the matching orders. The lead is sold only if the affiliate has an approved offer with room (a daily cap) for that preset, country and day, and the partner's balance covers the price.
4. **Stock.** If nobody can take the lead now, it goes to stock with the status **In stock**. A partner can buy it from stock later. By default a lead leaves stock after 48 hours and becomes **Expired**. An expired lead is not sold or paid.
5. **Sale.** When a lead is sold its status is **Sold**. The affiliate's postback **Lead sold** fires. The partner is charged at the sale, for both CPL and CPA.
6. **Delivery.** The lead is pushed to the partner's CRM. For CPA leads Rider may ask the CRM what happened, and a deposit reported by the CRM approves the lead on its own.
7. **Decision and payout.** See below.

## CPL and CPA

- **CPL** (cost per lead). No partner decision is needed. The affiliate is credited right after the sale.
- **CPA** (cost per action). The partner is charged at the sale, but the affiliate is paid only when the partner confirms the deposit, either by pressing approve or through the CRM. A rejected CPA lead is not paid to the affiliate, and the partner stays charged.

## The money

- The partner pays the catalog price of the order, less a personal discount if the platform gave one. The order price is never below the preset's minimum.
- The platform keeps a **platform fee** (a percentage, 10% unless your manager set another). The affiliate gets the rest.
- Affiliates withdraw money by request. The amount is held at once. A manager checks the payout address and the request and sends the money. A rejected or cancelled request returns the money.
- A partner's balance is topped up by request. Each lead is charged when it is sold.

## Words you will see

- **Approved**: the partner confirmed the deposit for a sold lead.
- **Rejected**: the partner rejected a sold CPA lead and gave a reason. It is not paid.
- **Waiting**: a CPA lead that is sold, not yet approved or rejected. Money for the affiliate is pending.
- **In stock**: accepted but not sold yet. It waits for a matching partner order or for a partner buying from stock.
- **Test**: a lead sent with the test flag. It checks the integration only.

## Offers and demands

Partners' open orders create **demands**: country, vertical, traffic source, day, price, payment model. An affiliate **accepts** a demand with a daily cap. A manager approves it. Leads that are matched to a partner order need an approved offer with room; a lead without one goes to stock, where a partner can still buy it later. Offers last one UTC day.

## Time

Cabinets show days in the browser's time zone, except the Demands page and offers, which use UTC days. The My leads date filter has its own time zone setting.

## Questions

**When is an affiliate paid?** CPL leads right after the sale, CPA leads when the partner confirms the deposit (by approving the lead or through the CRM).

**Why is a lead In stock?** No matching order or offer room was available at that moment.

**Is a lead sold to the partner who asked for the demand?** A lead goes to a partner order that matches its preset. It is not tied to one partner.

**Can an affiliate see the partner?** No. The partner's name is hidden.
