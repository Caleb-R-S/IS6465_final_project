# UC-26: Create a compensation record

**Primary actor:** Personnel Or Administrator  
**Operation:** Create  
**Implementation:** `staff.php?entity=compensations; app/Database.php`

## Goal

Create a compensation record.

## Preconditions

The actor is signed in as personnel or administrator. Personnel and administrators can access this record type.

## Main flow

1. Open Staff workspace and select compensations.
2. Enter a donation, dollar amount (with up to two decimal places, stored in `amount_cents`), and payment date/time; provide no additional fields as needed.
3. Select Add record.

## Successful outcome

The system inserts a compensation record and displays a success message.

## Alternatives and limits

Amount must be nonnegative; the database permits only one compensation per donation. Missing or invalid values and database constraint failures prevent the record from being saved.

## Implementation notes

Only donations without existing compensation are offered by the donation selector.
