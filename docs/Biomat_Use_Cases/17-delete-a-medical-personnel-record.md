# UC-17: Delete a medical personnel record

**Primary actor:** Personnel Or Administrator  
**Operation:** Delete  
**Implementation:** `staff.php?entity=personnel; app/Database.php`

## Goal

Delete a medical personnel record.

## Preconditions

The actor is signed in as personnel or administrator. Personnel and administrators can access this record type. A medical personnel record is available in the displayed list.

## Main flow

1. Open Staff workspace and select personnel.
2. Expand the record.
3. Select Delete record and confirm.

## Successful outcome

The system removes the selected medical personnel record.

## Alternatives and limits

Deleting personnel clears doctor or nurse references in related donation records; it does not delete the linked user account. A missing record or database error is reported.
