# UC-32: Update a login account record

**Primary actor:** Administrator  
**Operation:** Update  
**Implementation:** `staff.php?entity=users; app/Database.php`

## Goal

Update a login account record.

## Preconditions

The actor is signed in as administrator. Only administrators can access this record type. A login account record is available in the displayed list.

## Main flow

1. Open Staff workspace and select users.
2. Expand the record and edit its fields.
3. Select Save changes.

## Successful outcome

The system saves the submitted changes to the login account record.

## Alternatives and limits

Roles are donor, personnel, or admin. The server requires at least seven password characters, while the browser form requires at least ten. Usernames and emails must be unique. Invalid values or database constraint failures prevent saving. An administrator cannot change their own administrator role or remove the last administrator role. Leave the password blank to keep it.
