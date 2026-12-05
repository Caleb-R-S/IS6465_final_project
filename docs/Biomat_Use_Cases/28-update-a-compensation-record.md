# UC-28: Update a compensation record

**Primary actor:** Personnel Or Administrator  
**Operation:** Update  
**Implementation:** `staff.php?entity=compensations; app/Database.php`

## Goal

Update a compensation record.

## Preconditions

The actor is signed in as personnel or administrator. Personnel and administrators can access this record type. A compensation record is available in the displayed list.

## Main flow

1. Open Staff workspace and select compensations.
2. Expand the record and edit its fields.
3. Select Save changes.

## Successful outcome

The system saves the submitted changes to the compensation record.

## Alternatives and limits

Amount must be nonnegative; the database permits only one compensation per donation. Invalid values or database constraint failures prevent saving. The current donation is excluded from the compensation dropdown; the edit form may offer a different donation or a text input instead, so editing can fail or unintentionally change the linked donation.
