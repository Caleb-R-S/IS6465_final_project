# UC-24: Update a appointment record

**Primary actor:** Personnel Or Administrator  
**Operation:** Update  
**Implementation:** `staff.php?entity=appointments; app/Database.php`

## Goal

Update a appointment record.

## Preconditions

The actor is signed in as personnel or administrator. Personnel and administrators can access this record type. A appointment record is available in the displayed list.

## Main flow

1. Open Staff workspace and select appointments.
2. Expand the record and edit its fields.
3. Select Save changes.

## Successful outcome

The system saves the submitted changes to the appointment record.

## Alternatives and limits

The status is booked, cancelled, or completed. Unlike donor self-service, this staff form does not require a future time. Invalid values or database constraint failures prevent saving.
