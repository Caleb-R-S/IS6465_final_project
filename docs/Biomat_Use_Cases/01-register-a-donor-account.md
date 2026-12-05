# UC-01: Register a donor account

**Primary actor:** Visitor  
**Operation:** Create  
**Implementation:** `register.php; app/Database.php`

## Goal

Register a donor account.

## Preconditions

The visitor is not signed in.

## Main flow

1. Open Create an account.
2. Enter the required identity, contact, username, SSN, blood type, and password information.
3. Submit the registration form.

## Successful outcome

The system creates a donor login and linked donor profile in one transaction, signs the donor in, and opens My appointments.

## Alternatives and limits

The donor must be at least 18. An invalid field or a duplicate username or email prevents registration. The password must have at least seven characters; the SSN must be nine digits in an accepted format.

## Implementation notes

The password is hashed and the SSN is stored as a keyed digest. Registration connects the user and donor entities.
