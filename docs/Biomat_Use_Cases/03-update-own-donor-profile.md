# UC-03: Update own donor profile

**Primary actor:** Donor  
**Operation:** Update  
**Implementation:** `account.php`

## Goal

Update own donor profile.

## Preconditions

The donor is signed in and has a linked donor profile.

## Main flow

1. Open My account.
2. Change contact information, blood type, optional measurements, or emergency contact information.
3. Select Save changes.

## Successful outcome

The donor profile is updated and its email is also updated on the linked login account.

## Alternatives and limits

Required fields and email and blood type must be valid; supplied height and weight must be positive. A duplicate login email prevents the change. Date of birth and SSN cannot be changed here.
