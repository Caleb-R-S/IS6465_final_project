# UC-04: Delete own donor account

**Primary actor:** Donor  
**Operation:** Delete  
**Implementation:** `account.php; app/Database.php`

## Goal

Delete own donor account.

## Preconditions

The donor is signed in and has a linked donor profile.

## Main flow

1. Open My account.
2. Enter the current password under Delete your account.
3. Select Delete my account and confirm.

## Successful outcome

The donor profile and user account are deleted, the session is cleared, and the visitor returns to the home page.

## Alternatives and limits

An incorrect password prevents deletion. Related donor appointments and donations are deleted by database cascade; compensation for those donations is also deleted.
