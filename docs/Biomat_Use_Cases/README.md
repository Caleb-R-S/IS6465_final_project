# Biomat website use cases

These use cases describe the supplied PHP/SQLite implementation as inspected, not an independent test of every workflow. Each numbered file covers one use case. Staff CRUD uses the same database-backed workspace for six entities. Donor appointment cancellation changes status; it is separate from staff deletion. Reports are database reads and are listed separately from the CRUD sets.

## CRUD set coverage

| Record type | Create | Read | Update | Delete | Actor |
|---|---|---|---|---|---|
| Donor | [UC-10](10-create-a-donor-record.md) | [UC-11](11-view-donor-records.md) | [UC-12](12-update-a-donor-record.md) | [UC-13](13-delete-a-donor-record.md) | Personnel Or Administrator |
| Medical Personnel | [UC-14](14-create-a-medical-personnel-record.md) | [UC-15](15-view-medical-personnel-records.md) | [UC-16](16-update-a-medical-personnel-record.md) | [UC-17](17-delete-a-medical-personnel-record.md) | Personnel Or Administrator |
| Donation | [UC-18](18-create-a-donation-record.md) | [UC-19](19-view-donation-records.md) | [UC-20](20-update-a-donation-record.md) | [UC-21](21-delete-a-donation-record.md) | Personnel Or Administrator |
| Appointment | [UC-22](22-create-a-appointment-record.md) | [UC-23](23-view-appointment-records.md) | [UC-24](24-update-a-appointment-record.md) | [UC-25](25-delete-a-appointment-record.md) | Personnel Or Administrator |
| Compensation | [UC-26](26-create-a-compensation-record.md) | [UC-27](27-view-compensation-records.md) | [UC-28](28-update-a-compensation-record.md) | [UC-29](29-delete-a-compensation-record.md) | Personnel Or Administrator |
| Login Account | [UC-30](30-create-a-login-account-record.md) | [UC-31](31-view-login-account-records.md) | [UC-32](32-update-a-login-account-record.md) | [UC-33](33-delete-a-login-account-record.md) | Administrator |

The six sets above exceed the rubric’s five-set minimum and include administrator-only user management. The rubric separately asks for two interactive use cases connecting multiple entities; UC-35 (center/donation report) and UC-36 (donor/donation/compensation report) are candidate examples. UC-01 also creates a linked user and donor profile. Confirm suitability with the instructor or reviewing group.

## Complete index

| ID | Use case | Operation | Actor |
|---|---|---|---|
| [UC-01](01-register-a-donor-account.md) | Register a donor account | Create | Visitor |
| [UC-02](02-view-own-donor-profile.md) | View own donor profile | Read | Donor |
| [UC-03](03-update-own-donor-profile.md) | Update own donor profile | Update | Donor |
| [UC-04](04-delete-own-donor-account.md) | Delete own donor account | Delete | Donor |
| [UC-05](05-view-own-appointments.md) | View own appointments | Read | Donor |
| [UC-06](06-request-an-appointment-as-a-donor.md) | Request an appointment as a donor | Create | Donor |
| [UC-07](07-update-own-appointment.md) | Update own appointment | Update | Donor |
| [UC-08](08-cancel-own-appointment.md) | Cancel own appointment | Update (cancellation) | Donor |
| [UC-09](09-view-donation-centers.md) | View donation centers | Read | Visitor, donor, personnel, or administrator |
| [UC-10](10-create-a-donor-record.md) | Create a donor record | Create | Personnel Or Administrator |
| [UC-11](11-view-donor-records.md) | View donor records | Read | Personnel Or Administrator |
| [UC-12](12-update-a-donor-record.md) | Update a donor record | Update | Personnel Or Administrator |
| [UC-13](13-delete-a-donor-record.md) | Delete a donor record | Delete | Personnel Or Administrator |
| [UC-14](14-create-a-medical-personnel-record.md) | Create a medical personnel record | Create | Personnel Or Administrator |
| [UC-15](15-view-medical-personnel-records.md) | View medical personnel records | Read | Personnel Or Administrator |
| [UC-16](16-update-a-medical-personnel-record.md) | Update a medical personnel record | Update | Personnel Or Administrator |
| [UC-17](17-delete-a-medical-personnel-record.md) | Delete a medical personnel record | Delete | Personnel Or Administrator |
| [UC-18](18-create-a-donation-record.md) | Create a donation record | Create | Personnel Or Administrator |
| [UC-19](19-view-donation-records.md) | View donation records | Read | Personnel Or Administrator |
| [UC-20](20-update-a-donation-record.md) | Update a donation record | Update | Personnel Or Administrator |
| [UC-21](21-delete-a-donation-record.md) | Delete a donation record | Delete | Personnel Or Administrator |
| [UC-22](22-create-a-appointment-record.md) | Create a appointment record | Create | Personnel Or Administrator |
| [UC-23](23-view-appointment-records.md) | View appointment records | Read | Personnel Or Administrator |
| [UC-24](24-update-a-appointment-record.md) | Update a appointment record | Update | Personnel Or Administrator |
| [UC-25](25-delete-a-appointment-record.md) | Delete a appointment record | Delete | Personnel Or Administrator |
| [UC-26](26-create-a-compensation-record.md) | Create a compensation record | Create | Personnel Or Administrator |
| [UC-27](27-view-compensation-records.md) | View compensation records | Read | Personnel Or Administrator |
| [UC-28](28-update-a-compensation-record.md) | Update a compensation record | Update | Personnel Or Administrator |
| [UC-29](29-delete-a-compensation-record.md) | Delete a compensation record | Delete | Personnel Or Administrator |
| [UC-30](30-create-a-login-account-record.md) | Create a login account record | Create | Administrator |
| [UC-31](31-view-login-account-records.md) | View login account records | Read | Administrator |
| [UC-32](32-update-a-login-account-record.md) | Update a login account record | Update | Administrator |
| [UC-33](33-delete-a-login-account-record.md) | Delete a login account record | Delete | Administrator |
| [UC-34](34-view-donations-by-blood-type.md) | View donations by blood type | Read / report | Personnel or administrator |
| [UC-35](35-view-donation-totals-by-center.md) | View donation totals by center | Read / interactive report | Personnel or administrator |
| [UC-36](36-view-donations-and-compensation-by-donor.md) | View donations and compensation by donor | Read / interactive report | Personnel or administrator |
| [UC-37](37-view-operational-summary-metrics.md) | View operational summary metrics | Read / report | Personnel or administrator |

## Notable limits and gaps

- Donor self-service cancels an appointment by updating its status; staff can delete appointment rows.
- The code does not provide donation center CRUD, report date filters, previous-week reporting, or individual donor compensation breakdowns by day/month/year. Reports include a donor table and center/blood-type summaries.
- Staff records are limited to 100 per entity. The donor report is limited to 100 donors.
- The compensation edit selector excludes the donation already associated with the compensation. Review UC-28 before demonstrating that update flow.
- Report date queries have no upper bound and can include future-dated records.
- The scenario mentions identifying staff who attended a donation; the donation record links a doctor and nurse, but has no general staff-attendee field. A donation record shows IDs and the edit form offers names; there is no dedicated donor/date attendance report.
- This is a source-code review, not proof that all database connections or CRUD workflows pass testing. The rubric also calls for peer-reviewed and blank checklists, updated proposal artifacts, security/authorization, database population, and presentation preparation. The blank checklist is included; the peer-reviewed version requires another group’s actual review.
