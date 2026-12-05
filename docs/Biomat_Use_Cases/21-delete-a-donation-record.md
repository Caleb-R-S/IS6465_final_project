# UC-21: Delete a donation record

**Primary actor:** Personnel Or Administrator  
**Operation:** Delete  
**Implementation:** `staff.php?entity=donations; app/Database.php`

## Goal

Delete a donation record.

## Preconditions

The actor is signed in as personnel or administrator. Personnel and administrators can access this record type. A donation record is available in the displayed list.

## Main flow

1. Open Staff workspace and select donations.
2. Expand the record.
3. Select Delete record and confirm.

## Successful outcome

The system removes the selected donation record.

## Alternatives and limits

Deleting a donation deletes its compensation and clears its association from any appointment. A missing record or database error is reported.
