# UC-25: Delete a appointment record

**Primary actor:** Personnel Or Administrator  
**Operation:** Delete  
**Implementation:** `staff.php?entity=appointments; app/Database.php`

## Goal

Delete a appointment record.

## Preconditions

The actor is signed in as personnel or administrator. Personnel and administrators can access this record type. A appointment record is available in the displayed list.

## Main flow

1. Open Staff workspace and select appointments.
2. Expand the record.
3. Select Delete record and confirm.

## Successful outcome

The system removes the selected appointment record.

## Alternatives and limits

This action physically deletes the appointment. It does not delete the donor or associated donation. A missing record or database error is reported.
