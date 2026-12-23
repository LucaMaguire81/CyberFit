# Quality

Quality in CyberFit comes from a defensive approach to the web stack and a small continuous integration pipeline.

## Security

- **SQL injection:** every query uses PDO prepared statements with bound parameters.
- **Cross-site request forgery:** state-changing requests carry a CSRF token that is validated on the server before any write.
- **Cross-site scripting:** user content is escaped on output, and rich text is sanitised with HTMLPurifier.
- **Path traversal:** uploaded files and paths are validated so they cannot escape their directory.
- **Sessions and transport:** cookies are HttpOnly, Secure and SameSite, and responses set strict security headers such as `X-Content-Type-Options`, `X-Frame-Options` and HSTS.
- **Passwords:** stored as bcrypt hashes through PHP's password hashing functions.

## Database

- The schema is normalised to Boyce-Codd Normal Form.
- Foreign keys are enforced (`PRAGMA foreign_keys = ON`).
- The database is provisioned by idempotent migrations and a seed script, so it can always be recreated from the SQL files.

## Continuous integration

GitHub Actions runs on every push and pull request:

- **PHP lint:** `php -l` on every application PHP file.
- **Composer validation:** `composer validate`.
- **Smoke test:** the app is served with PHP's built-in server, the home page is requested, and the pipeline checks for an HTTP 200. This exercises the bootstrap, the database migration and the seed end to end.
- **Markdown lint and link check:** keep the documentation readable and its links alive.

## Manual checks

- CSS was validated across the pages.
- The main flows (signup, login, enroll, reserve, book, admin actions, reviews) were exercised by hand across the three roles using the seeded test accounts.
