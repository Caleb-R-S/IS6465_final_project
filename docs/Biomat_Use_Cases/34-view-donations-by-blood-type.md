# UC-34: View donations by blood type

**Primary actor:** Personnel or administrator  
**Operation:** Read / report  
**Implementation:** `reports.php`

## Goal

View donations by blood type.

## Preconditions

The actor is signed in with the personnel or admin role.

## Main flow

1. Open Reports.
2. Review the Donations by blood type table.

## Successful outcome

The report shows donation counts and volumes grouped by blood type for dates from six days ago onward.

## Alternatives and limits

The query has no upper date bound, so future-dated records can be included. There is no previous-week selector.
