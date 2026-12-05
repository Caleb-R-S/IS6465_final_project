# UC-33: Delete a login account record

**Primary actor:** Administrator  
**Operation:** Delete  
**Implementation:** `staff.php?entity=users; app/Database.php`

## Goal

Delete a login account record.

## Preconditions

The actor is signed in as administrator. Only administrators can access this record type. A login account record is available in the displayed list.

## Main flow

1. Open Staff workspace and select users.
2. Expand the record.
3. Select Delete record and confirm.

## Successful outcome

The system removes the selected login account record.

## Alternatives and limits

An administrator cannot delete their own login or the last administrator. Deleting a login clears its links from donor or personnel records; it does not delete those records. A missing record or database error is reported.
