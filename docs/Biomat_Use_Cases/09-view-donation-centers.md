# UC-09: View donation centers

**Primary actor:** Visitor, donor, personnel, or administrator  
**Operation:** Read  
**Implementation:** `centers.php; app/Database.php`

## Goal

View donation centers.

## Preconditions

The site and database are available. Sign-in is not required.

## Main flow

1. Open Donation centers.
2. Review the active center names, addresses, and phone numbers.

## Successful outcome

The system displays active centers from the database.

## Alternatives and limits

Only active centers are listed. The center data is sample data; no center-management CRUD page was found.

## Implementation notes

The Request a visit link opens the appointment page, but the appointment code does not use the center_id query parameter to preselect the center.
