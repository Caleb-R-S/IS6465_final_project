# UC-20: Update a donation record

**Primary actor:** Personnel Or Administrator  
**Operation:** Update  
**Implementation:** `staff.php?entity=donations; app/Database.php`

## Goal

Update a donation record.

## Preconditions

The actor is signed in as personnel or administrator. Personnel and administrators can access this record type. A donation record is available in the displayed list.

## Main flow

1. Open Staff workspace and select donations.
2. Expand the record and edit its fields.
3. Select Save changes.

## Successful outcome

The system saves the submitted changes to the donation record.

## Alternatives and limits

Donor and center records must exist. The form offers doctors and nurses by personnel type. Invalid values or database constraint failures prevent saving.
