# UC-22: Create a appointment record

**Primary actor:** Personnel Or Administrator  
**Operation:** Create  
**Implementation:** `staff.php?entity=appointments; app/Database.php`

## Goal

Create a appointment record.

## Preconditions

The actor is signed in as personnel or administrator. Personnel and administrators can access this record type.

## Main flow

1. Open Staff workspace and select appointments.
2. Enter donor, active center, date/time in UTC, and status; provide an optional related donation as needed.
3. Select Add record.

## Successful outcome

The system inserts a appointment record and displays a success message.

## Alternatives and limits

The status is booked, cancelled, or completed. Unlike donor self-service, this staff form does not require a future time. Missing or invalid values and database constraint failures prevent the record from being saved.
