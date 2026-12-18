---
role: partner
page: /account
title: User settings
---
# User settings

User settings holds your profile, the e-mails you get, your password, two-factor sign-in and the devices that are signed in. Open it with the cog icon next to your name in the side menu.

## What you see

The page title is **User settings** with the line "Manage your account and security". On the left a summary shows your initials, your e-mail address, your role with the company name, and a **Logout** button. On the right are four cards.

**Profile** ("Your name, time zone and the e-mails you get"):
- **Name** and **Time zone**.
- **E-mails**, three switches:
  - **Money**: top-ups, payouts, balance changes.
  - **Orders and deliveries**: stopped orders, CRM failures.
  - **Decisions**: offers and wallets.
- **Save**.

**Change password**: one field, **Password**, with an eye icon to show it, and **Save**.

**Two-factor authentication** ("A code from an authenticator app on top of your password"). The state is **On** or **Off**.
- When it is off, the button **Set up** opens the steps: open an authenticator app such as Google Authenticator or 1Password, scan the QR code or type the key by hand, enter the 6-digit code and press **Turn on**.
- When it is on, every sign-in asks for a code from the app. The button **Turn off** switches it off after a confirmation. Admins do not get this button.
- Under it, **Recovery codes** (shown only while two-factor sign-in is on) are one-time codes for the day the phone is lost. Press **Create and download**, and keep the file safe.

**Active sessions** ("Devices and browsers currently signed in to your account"): a table with **Device**, **Location**, **IP** and **Last active**. Your own is marked **Current session**. Each row has a log out icon. Under the table is **Log out all other sessions**.

## How the numbers are counted

This page has no figures. Two things are worth knowing:
- Pages that count days, such as the Dashboard, Reports and Transactions, use the time zone of your browser. Orders and My leads have their own time zone choice in the period picker.
- The e-mail switches only decide which e-mails you get. They do not hide anything from the bell.

## How to …

**Change your name or e-mail switches.** Edit the fields and press **Save** in **Profile**.

**Change your password.** Type the new password in **Change password** and press **Save**. If your sign-in is old, you are sent to sign in again first and then come back.

**Turn on two-factor sign-in.**
1. Press **Set up**.
2. Scan the QR code with your authenticator app.
3. Enter the 6-digit code and press **Turn on**.
4. Press **Create and download** under **Recovery codes** and keep the file.

**Sign in with a recovery code.** At the sign-in code step enter a recovery code instead of the app code. Each code works once.

**Remove an unknown device.** In **Active sessions** press the log out icon on that row. For all other devices press **Log out all other sessions**. If you remove the current session you are logged out.

**Log out.** Press **Logout** in the summary.

## Rules and limits

- Only the account owner can change the **Profile** card. Other people see it greyed out with the note "Only the account owner changes these settings."
- When a manager looks at your account on your behalf, the profile card is read-only.
- Some e-mails are always sent whatever the switches say: a change of your account status, a reset of your two-factor sign-in and the issuing of an API key.
- For partners two-factor sign-in is optional.
- If a manager resets your two-factor sign-in, you sign in with the password and turn it on again here.

## Questions

**I lost my phone. How do I sign in?** Use a recovery code instead of the app code. If you have none, ask your manager to reset your two-factor sign-in.

**Why can I not edit my name?** Only the account owner can edit the profile card. Ask the owner.

**I switched off Money e-mails. Do I still get the bell notices?** Yes. The switch stops only the e-mails.

**Is the session I use now in the list?** Yes, it is marked **Current session**.

**Which e-mails can I not switch off?** Account status changes, two-factor resets and API key issuing.
