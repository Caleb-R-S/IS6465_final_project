# UC-06: Request an appointment as a donor

**Primary actor:** Donor  
**Operation:** Create  
**Implementation:** `appointments.php; app/Database.php`

## Goal

Request an appointment as a donor.

## Preconditions

The donor is signed in, has a linked profile, and an active center is available.

## Main flow

1. Open My appointments.
2. Select an active donation center and a future date and time in UTC.
3. Select Request appointment.

## Successful outcome

A booked appointment is created for the signed-in donor.

## Alternatives and limits

Invalid dates, a time that is not in the future, or an inactive center are rejected. The code does not check slot availability.
