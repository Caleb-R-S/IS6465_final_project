# UC-11: View donor records

**Primary actor:** Personnel Or Administrator  
**Operation:** Read  
**Implementation:** `staff.php?entity=donors; app/Database.php`

## Goal

View donor records.

## Preconditions

The actor is signed in as personnel or administrator. Personnel and administrators can access this record type.

## Main flow

1. Open Staff workspace and select donors.
2. Review record summaries and expand a record to see its editable fields.

## Successful outcome

The system displays up to the 100 most recent donor records by ID.

## Alternatives and limits

If no records exist, an empty state is shown. Passwords and SSNs are not displayed. The page has no pagination or search.
