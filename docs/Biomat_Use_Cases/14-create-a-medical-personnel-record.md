# UC-14: Create a medical personnel record

**Primary actor:** Personnel Or Administrator  
**Operation:** Create  
**Implementation:** `staff.php?entity=personnel; app/Database.php`

## Goal

Create a medical personnel record.

## Preconditions

The actor is signed in as personnel or administrator. Personnel and administrators can access this record type.

## Main flow

1. Open Staff workspace and select personnel.
2. Enter first name, last name, job title, and personnel type (doctor, nurse, or staff); provide an optional linked personnel login as needed.
3. Select Add record.

## Successful outcome

The system inserts a medical personnel record and displays a success message.

## Alternatives and limits

The personnel type must be one of the listed options. Missing or invalid values and database constraint failures prevent the record from being saved.
