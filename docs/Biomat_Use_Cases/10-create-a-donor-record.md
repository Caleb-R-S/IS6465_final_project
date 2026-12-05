# UC-10: Create a donor record

**Primary actor:** Personnel Or Administrator  
**Operation:** Create  
**Implementation:** `staff.php?entity=donors; app/Database.php`

## Goal

Create a donor record.

## Preconditions

The actor is signed in as personnel or administrator. Personnel and administrators can access this record type.

## Main flow

1. Open Staff workspace and select donors.
2. Enter first name, last name, date of birth, email, phone, address, and blood type; provide optional linked donor login, SSN, emergency contacts, weight, and height as needed.
3. Select Add record.

## Successful outcome

The system inserts a donor record and displays a success message.

## Alternatives and limits

Donors must be at least 18; SSN, if supplied, must have nine digits in an accepted format. Email and blood type must be valid. Missing or invalid values and database constraint failures prevent the record from being saved.
