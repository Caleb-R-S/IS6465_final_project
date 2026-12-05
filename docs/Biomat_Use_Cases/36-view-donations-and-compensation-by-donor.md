# UC-36: View donations and compensation by donor

**Primary actor:** Personnel or administrator  
**Operation:** Read / interactive report  
**Implementation:** `reports.php`

## Goal

View donations and compensation by donor.

## Preconditions

The actor is signed in with the personnel or admin role.

## Main flow

1. Open Reports.
2. Review the Donations and compensation by donor table.

## Successful outcome

The report joins donors, donations, and compensation and shows each donor’s all-time donation count and compensation total.

## Alternatives and limits

Only the first 100 donors by name are displayed. There is no donor or date filter and no day, month, or year breakdown for an individual donor.
