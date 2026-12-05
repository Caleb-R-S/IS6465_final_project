# UC-29: Delete a compensation record

**Primary actor:** Personnel Or Administrator  
**Operation:** Delete  
**Implementation:** `staff.php?entity=compensations; app/Database.php`

## Goal

Delete a compensation record.

## Preconditions

The actor is signed in as personnel or administrator. Personnel and administrators can access this record type. A compensation record is available in the displayed list.

## Main flow

1. Open Staff workspace and select compensations.
2. Expand the record.
3. Select Delete record and confirm.

## Successful outcome

The system removes the selected compensation record.

## Alternatives and limits

Deleting compensation does not delete the linked donation. A missing record or database error is reported.
