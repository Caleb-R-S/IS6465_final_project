# UC-31: View login account records

**Primary actor:** Administrator  
**Operation:** Read  
**Implementation:** `staff.php?entity=users; app/Database.php`

## Goal

View login account records.

## Preconditions

The actor is signed in as administrator. Only administrators can access this record type.

## Main flow

1. Open Staff workspace and select users.
2. Review record summaries and expand a record to see its editable fields.

## Successful outcome

The system displays up to the 100 most recent login account records by ID.

## Alternatives and limits

If no records exist, an empty state is shown. Passwords and SSNs are not displayed. The page has no pagination or search.
