# UC-08: Cancel own appointment

**Primary actor:** Donor  
**Operation:** Update (cancellation)  
**Implementation:** `appointments.php`

## Goal

Cancel own appointment.

## Preconditions

The donor is signed in and owns an upcoming booked appointment.

## Main flow

1. Open My appointments.
2. Select Cancel for an eligible appointment and confirm.

## Successful outcome

The appointment status changes to cancelled.

## Alternatives and limits

The appointment stays in the database; this is not a physical delete. Past, already cancelled, completed, or another donor’s appointments cannot be cancelled through this action.
