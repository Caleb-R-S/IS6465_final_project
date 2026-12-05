# UC-37: View operational summary metrics

**Primary actor:** Personnel or administrator  
**Operation:** Read / report  
**Implementation:** `reports.php`

## Goal

View operational summary metrics.

## Preconditions

The actor is signed in with the personnel or admin role.

## Main flow

1. Open Reports.
2. Optionally apply a date range or donor filter.
3. Review the donor profile count, donation count and volume, and compensation cards.

## Successful outcome

The system displays aggregate figures calculated from the database for the selected date range and donor filter (defaulting to all time when no dates are specified).

## Alternatives and limits

The total donor profile card reflects all donor records in the database, while the donation and compensation cards respect the active date-range and donor filters.
