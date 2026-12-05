# UC-07: Update own appointment

**Primary actor:** Donor  
**Operation:** Update  
**Implementation:** `appointments.php`

## Goal

Update own appointment.

## Preconditions

The donor is signed in and owns an upcoming appointment with booked status.

## Main flow

1. Open My appointments and select Edit for the appointment.
2. Change the center or future date and time in UTC.
3. Select Save changes.

## Successful outcome

The center and time are updated on the donor’s appointment.

## Alternatives and limits

Only the donor’s future booked appointments can be changed. Invalid dates, past times, or inactive centers are rejected.
