---
role: admin
page: /managers
title: Managers
---
# Managers

Invite managers, give each one roles by function, choose who sees whose tasks, and remove people who leave. Open it from **Setup → Managers**.

## What you see

At the top, **Add manager** and four cards:
- **Managers**: how many people are on the team, with a note of how many have the Accounts role.
- **Companies covered**: companies that have a responsible manager, out of all companies. The note says how many have none.
- **Work waiting**: approvals and checks that nobody has decided yet. Click it to open **Approvals**.
- **Stuck companies**: companies that stayed in a pipeline stage longer than the stage limit. Click it to open **Pipeline** filtered to stuck companies.

Below the cards is the **role coverage** block. It shows the four roles, who holds each one, and a yellow banner for every role that nobody has, with what will wait because of it.

Then there is one card per manager:
- Avatar (a green mark means online), name and e-mail. An **Invited** tag means the person has not accepted yet.
- Role buttons: **Accounts**, **Money**, **Fraud**, **Presets**. Click one to give or take the role. A card without roles shows "No roles: this person gets no work."
- **Head: also sees their tasks**: pick another manager who will also see this person's tasks. The default is "Admins with every role". Not shown while the person is only invited.
- **Companies**: companies where this person is the responsible manager, with a link to the filtered list.
- **Waiting for them**: counts of cap requests, stuck companies, KYC, wallets to verify, risky cap requests and open checks that fit their roles.
- The last action of this person in Activity.
- A remove button (or **Cancel invitation** for invited people). You do not get it on your own card.

## How the numbers are counted

- **Companies covered** counts companies whose responsible manager is one of the listed managers.
- **Waiting for them** depends on the roles. Accounts: cap requests of their own companies, their stuck companies, and their companies in KYC. Money: payout wallets to verify. Fraud: high-risk cap requests and open company checks. Rows with zero are hidden.
- **Stuck** means the company is not blocked and has stayed in its stage longer than that stage's limit in days.

## How to …

**Add a manager**
1. Click **Add manager**.
2. Enter **Name** (at least 2 characters), **Work email** and choose at least one role.
3. Click **Add manager**. An invitation is sent to that e-mail. The manager appears with the **Invited** tag.

**Change roles**
Click the role buttons on the card. The change is saved at once. If the person is the only holder of a role, you are asked to confirm, because after that nobody has the role.

**Choose a head**
Open the **Head** list on the card and pick a person. That person also sees the tasks of this manager. Clear it to go back to "Admins with every role".

**Remove a manager or cancel an invitation**
Click the remove button on the card and confirm. The manager loses access at once. Their companies stay without a responsible manager until you assign someone. For an invitation, the link in the e-mail stops working and you can invite the person again.

## Rules and limits

- Only a manager who has **all four roles** can add, change or remove managers. Others can open the page.
- At least one manager must keep the **Accounts** role. You cannot take it away from the last holder or remove that person.
- You cannot remove yourself.
- A manager cannot report to themselves or to someone in their own team.
- The e-mail must be new. It cannot belong to an existing account, an invitation or a company.
- What each role does:
  - **Accounts**: onboards companies and works with them. Decides cap requests together with Fraud.
  - **Money**: handles top-ups and withdrawals, adjusts balances, verifies payout wallets.
  - **Fraud**: reviews risky cap requests, company checks and companies that share wallets, IPs or Telegram.
  - **Presets**: owns the catalog of presets, prices and declared conversion rates.
- Activity records these under Settings: inviting a manager (with the roles), changing roles, changing a head, and removing a manager.

## Questions

**Why can I not add a manager?** Adding needs all four roles. Ask a manager who has them.

**Why can I not remove the Accounts role?** You are the last holder, or the person is. Give the role to someone else first.

**What happens to the companies of a removed manager?** They stay and show no responsible manager. Assign a new one on the company card.

**What does "Head" do?** The head also sees the tasks of this manager, in addition to admins who hold every role.

**A banner says nobody has a role. What now?** Give that role to a manager. Until then the related work waits, for example payout wallets without Money or checks without Fraud.
