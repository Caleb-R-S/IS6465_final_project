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
2. Optionally set a start date, end date, quick range preset, or donor filter.
3. Review the Donations and compensation by donor table, export Donors CSV, or select PDF for a specific donor.

## Successful outcome

The report joins donors, donations, and compensation and shows each donor’s donation count and compensation total for the selected date range, with a direct link to generate a single-donor PDF report (including profile, emergency contacts, and attending doctor/nurse visits).

## Alternatives and limits

The on-screen table displays up to 100 donors by name, while `Donors CSV` and `Donor PDF` include all matching records for the selected filters.
