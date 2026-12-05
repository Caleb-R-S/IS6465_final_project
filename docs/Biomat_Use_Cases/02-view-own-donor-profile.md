# UC-02: View own donor profile

**Primary actor:** Donor  
**Operation:** Read  
**Implementation:** `account.php`

## Goal

View own donor profile.

## Preconditions

The donor is signed in and has a linked donor profile.

## Main flow

1. Open My account.
2. Review the populated personal, contact, blood type, and emergency contact fields.

## Successful outcome

The donor can see their own profile information.

## Alternatives and limits

If no profile is linked to the login, the page returns a profile-not-found response. Date of birth and SSN are not displayed on this page.
