# UC-12: Update a donor record

**Primary actor:** Personnel Or Administrator  
**Operation:** Update  
**Implementation:** `staff.php?entity=donors; app/Database.php`

## Goal

Update a donor record.

## Preconditions

The actor is signed in as personnel or administrator. Personnel and administrators can access this record type. A donor record is available in the displayed list.

## Main flow

1. Open Staff workspace and select donors.
2. Expand the record and edit its fields.
3. Select Save changes.

## Successful outcome

The system saves the submitted changes to the donor record.

## Alternatives and limits

Donors must be at least 18; SSN, if supplied, must have nine digits in an accepted format. Email and blood type must be valid. Invalid values or database constraint failures prevent saving. Blank optional text fields are omitted by the handler and may not clear existing values.

## Implementation notes

Staff changes to a donor email do not automatically update the linked login email.
