# UC-16: Update a medical personnel record

**Primary actor:** Personnel Or Administrator  
**Operation:** Update  
**Implementation:** `staff.php?entity=personnel; app/Database.php`

## Goal

Update a medical personnel record.

## Preconditions

The actor is signed in as personnel or administrator. Personnel and administrators can access this record type. A medical personnel record is available in the displayed list.

## Main flow

1. Open Staff workspace and select personnel.
2. Expand the record and edit its fields.
3. Select Save changes.

## Successful outcome

The system saves the submitted changes to the medical personnel record.

## Alternatives and limits

The personnel type must be one of the listed options. Invalid values or database constraint failures prevent saving.
