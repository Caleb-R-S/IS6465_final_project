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
2. Optionally set a start date, end date, quick range preset (This week, Last week, This month, This year, All time), or donor filter.
3. Review the Donations by blood type table or export it as CSV.

## Successful outcome

The report shows donation counts and volumes grouped by blood type for the selected date range and donor filter.

## Alternatives and limits

If no date range is selected, all recorded donations are included. A CSV export (`Blood types CSV`) downloads all matching rows.
