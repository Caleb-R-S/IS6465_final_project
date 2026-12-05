# UC-35: View donation totals by center

**Primary actor:** Personnel or administrator  
**Operation:** Read / interactive report  
**Implementation:** `reports.php`

## Goal

View donation totals by center.

## Preconditions

The actor is signed in with the personnel or admin role.

## Main flow

1. Open Reports.
2. Optionally set a start date, end date, quick range preset, or donor filter.
3. Review the Donation centers table or export it as CSV.

## Successful outcome

The report joins centers to donations and displays donation counts and volumes for each center within the selected date range (and optional donor filter), including centers with no donations.

## Alternatives and limits

If no date range is selected, all-time totals are displayed. A CSV export (`Centers CSV`) downloads the filtered center summary.
