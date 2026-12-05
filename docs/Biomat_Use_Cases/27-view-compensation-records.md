# UC-27: View compensation records

**Primary actor:** Personnel Or Administrator  
**Operation:** Read  
**Implementation:** `staff.php?entity=compensations; app/Database.php`

## Goal

View compensation records.

## Preconditions

The actor is signed in as personnel or administrator. Personnel and administrators can access this record type.

## Main flow

1. Open Staff workspace and select compensations.
2. Review record summaries and expand a record to see its editable fields.

## Successful outcome

The system displays up to the 100 most recent compensation records by ID.

## Alternatives and limits

If no records exist, an empty state is shown. Passwords and SSNs are not displayed. The page has no pagination or search.

## Implementation notes

The current donation may be missing from the compensation edit selector because the selector only includes donations without compensation.
