# UC-18: Create a donation record

**Primary actor:** Personnel Or Administrator  
**Operation:** Create  
**Implementation:** `staff.php?entity=donations; app/Database.php`

## Goal

Create a donation record.

## Preconditions

The actor is signed in as personnel or administrator. Personnel and administrators can access this record type.

## Main flow

1. Open Staff workspace and select donations.
2. Enter donor, active center, blood type, positive volume in mL, and donation date/time in UTC; provide optional doctor and nurse as needed.
3. Select Add record.

## Successful outcome

The system inserts a donation record and displays a success message.

## Alternatives and limits

Donor and center records must exist. The form offers doctors and nurses by personnel type. Missing or invalid values and database constraint failures prevent the record from being saved.
