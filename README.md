# php-auth-test

[![CI](https://github.com/okarabudka/php-auth-test/actions/workflows/ci.yml/badge.svg)](https://github.com/okarabudka/php-auth-test/actions/workflows/ci.yml)

An Ajax registration and login module in plain PHP, written as a junior test task in February 2017 and refactored
step by step to current security and code standards. Each step is one commit, so the history reads as a
refactoring case study: what was wrong, what changed, and why.

## Why it exists

The 2017 version worked, but it hashed passwords with nested MD5/SHA-1, let a cookie choose the session id, had no
CSRF protection, answered every outcome with HTTP 200 and had no tests. Rewriting it from scratch would hide the
interesting part. Real systems are refactored in place, with existing users and their existing password hashes, so
this repository does exactly that: small commits, each keeping the module working, starting from the original code
tagged [`2017-original`](https://github.com/okarabudka/php-auth-test/tree/2017-original).

The full diff: [2017-original...main](https://github.com/okarabudka/php-auth-test/compare/2017-original...main).

## What you get

**A working module in one command.** `make up` builds a PHP 8.5 Apache image, starts MariaDB 11.4, installs
dependencies, applies the migrations and seeds a demo user whose password is stored in the 2017 MD5 format.

**Registration, login and logout over Ajax.** A small `fetch()` script posts the forms to one JSON endpoint and shows
field errors; the server answers with `201`, `401`, `403`, `405`, `409`, `422`, `429` or `500` and a body of the form
`{"status", "message", "errors"}`.

**Current password storage with a migration path.** New passwords use Argon2id. Users with a 2017 hash log in as
before and are rehashed transparently on their first successful login.

**The usual protections.** Hardened session, CSRF tokens, login throttling, no user enumeration on login, input
validation, escaped output and a strict Content-Security-Policy.

**Tests and checks.** PHPUnit tests for password migration, throttling, validation, CSRF, sessions and the
repositories (on in-memory SQLite), PHPStan at level max with strict rules, PHP CS Fixer (PER-CS), and in GitHub
Actions a Docker smoke test and a secret scan.

## How to use it

```bash
git clone https://github.com/okarabudka/php-auth-test.git && cd php-auth-test
make up
```

Open http://localhost:8080 and sign in with the demo user, or create an account at
http://localhost:8080/register.php.

| Username | Password        |
|----------|-----------------|
| `demo`   | `demo-password` |

The demo user starts with a 2017-style MD5 hash. Sign in once and it is stored as Argon2id; `make seed` resets it to
the old format, so the migration can be watched again:

```bash
docker compose exec db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE" \
  -e "SELECT username, LEFT(password, 32) AS hash, salt FROM users"'
```

If port 8080 (app) or 3307 (MariaDB) is taken, change `HTTP_PORT` or `DB_PORT` in `.env` and run `make up` again.
`.env` is created from `.env.example` on the first run.

### Day-to-day work

| Target         | What it does                                                         |
|----------------|----------------------------------------------------------------------|
| `make up`      | Build and start containers, install dependencies, migrate and seed   |
| `make down`    | Stop and remove containers (the database volume is kept)             |
| `make logs`    | Follow the container logs                                            |
| `make sh`      | Open a shell in the app container                                    |
| `make migrate` | Apply database migrations                                            |
| `make seed`    | Create the demo user, or reset it to its 2017-style password hash    |
| `make test`    | Run the PHPUnit tests                                                |
| `make stan`    | Run PHPStan                                                          |
| `make cs`      | Check code style                                                     |
| `make fix`     | Fix code style                                                       |
| `make check`   | Code style, PHPStan and tests                                        |
| `make smoke`   | End-to-end check against the running stack (CSRF, register, rehash)  |
| `make help`    | List all targets                                                     |

## Refactoring steps

Each row is one commit on top of [`2017-original`](https://github.com/okarabudka/php-auth-test/tree/2017-original).

| # | Problem in 2017 | What was done | Why | Commit |
|---|-----------------|---------------|-----|--------|
| 1 | Setup meant a local PHP and MySQL, a manual schema import and editing credentials in code. | Docker Compose with PHP 8.5, Apache and MariaDB; `make up` migrates and seeds. The original schema became the first migration. | Anyone can run the module, and every later step can be checked against the same environment. | [`20f368b`](https://github.com/okarabudka/php-auth-test/commit/20f368b88f174fe13749a24d360f78e61f85763e) |
| 2 | Classes were loaded with relative `include`s, and the whole repository was the web root, so `db_auth.sql` and the classes were reachable over HTTP. | Composer with PSR-4 (`Okarabudka\AuthModule`), only `public/` is served. | Autoloading removes path bugs; a public web root keeps source, schema and configuration off the web. | [`0e9831a`](https://github.com/okarabudka/php-auth-test/commit/0e9831a401a41a6564a9c9addad0ac36dab6db0e) |
| 3 | Database settings fell back to `root` without a password, and database errors were `echo`ed to the client and ended with `die()`. | `DatabaseConfig::fromEnvironment()` requires all `DB_*` variables; PDO throws, uses utf8mb4 and native prepared statements; errors are logged and answered with a generic 500. | Fail fast on missing configuration instead of guessing; never leak SQL errors to users. | [`8d2c2c4`](https://github.com/okarabudka/php-auth-test/commit/8d2c2c44fd525682801956165793156ab17d1a8d) |
| 4 | One `User` class held the connection, hashing, SQL and the session; `AjaxRequest` dispatched through `call_user_func` on dynamic properties (deprecated since PHP 8.2); registration did a check-then-insert. | `UserRepository` (all SQL), `AuthService`, `LegacyPasswordHasher`, and a thin HTTP layer (`AuthController`, `Request`, `JsonResponse`, `Session`); `strict_types` and native types everywhere; duplicates are caught by the unique index. | Each part can be tested and changed alone. The 2017 code already used prepared statements for every query; they are kept, now in one place. | [`a628c2f`](https://github.com/okarabudka/php-auth-test/commit/a628c2f01f24310e2f8668b1a6a157812ec71129) |
| 5 | No tests, no static analysis, no code style. | PHPUnit with characterization tests (including a hash written by the 2017 code), PHPStan level max with strict rules, PHP CS Fixer. | The security changes that follow need a safety net first. | [`4bde990`](https://github.com/okarabudka/php-auth-test/commit/4bde99001e8efd9c1c8e1a1d03a01229819057ea) |
| 6 | Passwords were stored as `md5(md5($password . md5(sha1($salt))))` plus ten more MD5/SHA-1 rounds: fast to brute-force on a GPU. | Argon2id via `password_hash()` for new passwords; legacy hashes are verified once and rehashed on successful login; `password_needs_rehash()` upgrades modern hashes too. | Existing users keep working without a forced password reset. See [Password migration](#password-migration). | [`f50137a`](https://github.com/okarabudka/php-auth-test/commit/f50137ad610288068eb0da1a7c3fe519197c26b5) |
| 7 | The session id was taken from a `sid` cookie and passed to `session_id()` (session fixation); "remember me" was that id as a 7-day cookie. | Strict-mode, cookie-only session with HttpOnly, SameSite=Lax and Secure on HTTPS; new id on login and logout; remember-me removed. | Session ids the server did not issue are rejected, and an id seen before login is useless afterwards. | [`903fea6`](https://github.com/okarabudka/php-auth-test/commit/903fea64e66dc190c5a079b54b5b4a92d84b22da) |
| 8 | Any site could post to the login, logout and register actions (no CSRF protection). Logout was already POST-only. | Per-session synchronizer token in every form and in an `X-CSRF-Token` header, checked with `hash_equals()`, rotated on login. | Cross-site requests cannot log users in or out or create accounts. | [`aff2713`](https://github.com/okarabudka/php-auth-test/commit/aff271328c13be96b9fce0ef22e7bd3abfb64420) |
| 9 | jQuery 2.0.3 (known XSS issues) and Bootstrap 2.3.1 for two forms; server messages were inserted with `.html()`, so a username with markup was rendered as HTML. | A 50-line vanilla `fetch()` script using `textContent`, plain CSS, escaped templates with labels; Apache sends a strict CSP, `nosniff` and `Referrer-Policy`. | Fewer dependencies, no HTML injection, and no inline code means the CSP can forbid inline scripts. | [`5d01cbf`](https://github.com/okarabudka/php-auth-test/commit/5d01cbfdf6de2e574eea9f91b28e404242df4aa9) |
| 10 | Every outcome was HTTP 200, validation stopped at the first missing field, passwords were trimmed, and a missing user returned faster than a wrong password. | `InputValidator` reports all fields; responses use 201/401/403/405/409/422/500; one answer for unknown user and wrong password, and every failed login costs one Argon2id operation. | Clients can rely on status codes, and neither the message nor the response time reveals which usernames exist. | [`b58bb91`](https://github.com/okarabudka/php-auth-test/commit/b58bb9126dd575bd8dd63783734c217bf172e8be) |
| 11 | Unlimited login attempts. | After 5 failures per username and IP within 15 minutes, 429 with `Retry-After`; counters in `login_attempts` under a SHA-256 key; PSR-20 clock. | Slows online password guessing against one account; the clock lets tests move time instead of sleeping. | [`11da013`](https://github.com/okarabudka/php-auth-test/commit/11da013583bd625dae83fe07ea73ef2fa5949ab6) |
| 12 | Nothing checked the code automatically. | GitHub Actions: code style, PHPStan, PHPUnit, a Docker smoke test (`make up`, then register and log in with CSRF and check the rehash) and Gitleaks. Dependabot. | Every push proves the module still starts and the migration still works. | [`97b4cf8`](https://github.com/okarabudka/php-auth-test/commit/97b4cf81097768969f467c8d54bb88b5cf8dd889) |

### Password migration

This is the step that needs the most care in a real system, because the database already holds hashes for users who
are not going to change their password just because the code changed.

A hash cannot be converted into another hash: Argon2id needs the plain password, and the only moment the server sees
it is a login. So `AuthService::authenticate()` works like this:

1. A row with a `salt` still holds a 2017 hash. The password is checked with the old algorithm (`hash_equals()`, not
   `===`).
2. If it matches, the same plain password is immediately hashed with Argon2id and stored, and the `salt` is set to
   `NULL`. From then on the user is on the modern path and the legacy code is never used for them again.
3. A modern hash is checked with `password_verify()`; if `password_needs_rehash()` says the algorithm or cost has
   changed, it is upgraded the same way. Raising the cost later needs no migration.
4. A failed login never touches the stored hash.

Two details matter more than they look. Login validation stays lenient (presence and a maximum length only), because
2017 accounts may have passwords shorter than today's minimum; refusing them would lock those users out before they
can be migrated. And the legacy check is fast while Argon2id is deliberately slow, so a failed legacy check also
spends one Argon2id operation; otherwise the response time would reveal which accounts still have an old hash.

What this does not solve: accounts that never log in keep their MD5 hash. In a production system I would also wrap
the remaining legacy hashes, storing `argon2id(legacy_hash)` so no plain MD5 hash stays at rest, and, after a
deadline, require a password reset for accounts that are still not migrated. Both were left out here to keep the
example focused.

## Architecture

```
public/index.php, register.php ─▶ Session ─▶ View (templates/)
public/ajax.php ─▶ AuthController ─▶ InputValidator
                                  ├▶ LoginThrottle ─▶ LoginAttemptRepository
                                  └▶ AuthService ─▶ UserRepository
                                                 └▶ Argon2idPasswordHasher / LegacyPasswordHasher
```

| Path                  | Contents                                                                          |
|-----------------------|-----------------------------------------------------------------------------------|
| `public/`             | Login and register pages, the JSON endpoint `ajax.php`, and `assets/` (JS, CSS)   |
| `src/Http/`           | `AuthController`, `Request`, `JsonResponse`, `Session` (cookie flags, CSRF), `View` |
| `src/AuthService.php` | Registration and login, including the password migration                          |
| `src/Password/`       | `Argon2idPasswordHasher` and the 2017 `LegacyPasswordHasher`                      |
| `src/Throttle/`       | `LoginThrottle` and its repository                                                |
| `src/Validation/`     | `InputValidator`                                                                  |
| `templates/`          | Page templates; every value is printed through `View::e()`                        |
| `migrations/`         | Numbered SQL migrations, applied by `bin/migrate.php`                             |
| `bin/`                | Migration runner, demo seed and the smoke test                                    |
| `tests/`              | PHPUnit tests and the SQLite test schema                                          |
| `docker/`             | PHP 8.5 Apache image, Apache and PHP configuration                                |

## Security notes

Covered: Argon2id with transparent migration of legacy hashes, session fixation protection and cookie flags, CSRF
tokens, login throttling, generic login errors with equal work on every failed path, POST-only state changes, input
validation with a password length cap, escaped output, a strict Content-Security-Policy, and no database errors in
responses.

Known limits of this example:

- Registration says when a username is taken; that is hard to avoid with usernames and would need rate limiting or a
  CAPTCHA on registration.
- Throttling is per username and IP. Attacks spread over many IPs, or one IP trying many usernames, need rate limiting
  at the edge as well.
- The client IP is `REMOTE_ADDR`. Behind a reverse proxy, the proxy's address would be used unless a trusted
  forwarded header is configured.
- The local Docker setup runs plain HTTP; the session cookie gets the `Secure` flag automatically when the request
  comes in over HTTPS.
- There is no remember-me, password reset or email verification.

## Screenshots

| Sign in with the demo user | Validation errors (markup is shown as text) | Signed in, hash migrated to Argon2id |
|---|---|---|
| ![Sign in](docs/screenshots/login.png) | ![Registration errors](docs/screenshots/register.png) | ![Welcome page](docs/screenshots/welcome.png) |

## Testing

```bash
make test
```

The tests need neither MariaDB nor network: repositories and the controller run on an in-memory SQLite database
(`tests/schema.sqlite.sql` mirrors the migrations), time is a frozen PSR-20 clock, and a counting password hasher
proves that every failed login costs the same work. `make smoke` runs the end-to-end check against the Docker stack.

## Status

Maintained as a refactoring case study.

## License

MIT, see [LICENSE](LICENSE).
