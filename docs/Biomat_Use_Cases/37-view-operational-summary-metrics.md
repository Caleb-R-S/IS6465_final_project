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
2. Review the donor count, recent donation count and volume, and current-month compensation cards.

## Successful outcome

The system displays aggregate figures calculated from the database.

## Alternatives and limits

The recent donation query starts six days ago and has no upper bound; the month compensation query starts on the first of the current month and has no upper bound. Future-dated records can therefore be included.
