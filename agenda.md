# Development Agenda & Guidelines

This document tracks development rules and best practices for the Masonry Voting System to ensure clean, error-free code as the project scales.

## PHP Session Management
To prevent `Notice: session_start(): Ignoring session_start() because a session is already active` errors:

**Rule:** Never call `session_start();` unconditionally if a file might be included/required by another file that also starts a session.

**Solution:** Always check the session status before starting a new session. Use this snippet:
```php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
```
This guarantees that the session is only started once per page load, regardless of how many files are included.
