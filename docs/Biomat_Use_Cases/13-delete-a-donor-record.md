# UC-13: Delete a donor record

**Primary actor:** Personnel Or Administrator  
**Operation:** Delete  
**Implementation:** `staff.php?entity=donors; app/Database.php`

## Goal

Delete a donor record.

## Preconditions

The actor is signed in as personnel or administrator. Personnel and administrators can access this record type. A donor record is available in the displayed list.

## Main flow

1. Open Staff workspace and select donors.
2. Expand the record.
3. Select Delete record and confirm.

## Successful outcome

The system removes the selected donor record.

## Alternatives and limits

Deleting a donor cascades to that donor’s appointments and donations and those donations’ compensation. The linked user account is not deleted. A missing record or database error is reported.
