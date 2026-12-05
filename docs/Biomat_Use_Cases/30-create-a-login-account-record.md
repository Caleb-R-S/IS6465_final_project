# UC-30: Create a login account record

**Primary actor:** Administrator  
**Operation:** Create  
**Implementation:** `staff.php?entity=users; app/Database.php`

## Goal

Create a login account record.

## Preconditions

The actor is signed in as administrator. Only administrators can access this record type.

## Main flow

1. Open Staff workspace and select users.
2. Enter username, email, role, and password; provide no additional fields as needed.
3. Select Add record.

## Successful outcome

The system inserts a login account record and displays a success message.

## Alternatives and limits

Roles are donor, personnel, or admin. The server requires at least seven password characters, while the browser form requires at least ten. Usernames and emails must be unique. Missing or invalid values and database constraint failures prevent the record from being saved.

## Implementation notes

Creating a login does not automatically create a linked donor or personnel profile.
