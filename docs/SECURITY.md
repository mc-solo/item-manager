# Security and credential handling

This document covers repository secrets, local setup, and the production
credential rotation runbook. It does not contain real credentials. Never add
real values to this file, an issue, a pull request, a commit message, a
screenshot, or a log.

## Repository rules

- `.env.example` contains placeholders and safe local defaults only.
- Real `.env` files are never committed. Production values live only in the
  server environment or approved secret storage.
- Tenant database credentials, platform keys, mail passwords, API tokens, and
  private keys are never committed.
- Demo seed data is local and testing only. The database seeder refuses to
  create demo users or demo devices outside those environments.
- Run the secret scanner before pushing:

  ```bash
  php scripts/check-secrets.php
  ```

  The same scanner runs in GitHub Actions on pushes and pull requests to
  `main` and `develop`. Findings are redacted to file, line, rule, key name,
  and value length. The scanner is a guardrail, not proof that every possible
  secret format is detected.

## Local setup

```bash
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

The example environment defaults to local SQLite, file sessions, file cache,
and a synchronous queue. To use local MySQL or MariaDB instead, edit only the
untracked `.env`: set `DB_CONNECTION=mysql` and replace the database name,
username, and password with local values.

The seeded demo admin exists only for local and testing environments. Set
`SEED_ADMIN_PASSWORD` in the untracked local `.env` if a different local demo
password is needed. Do not seed demo users or demo devices in staging or
production.

## Current checked finding

The checked `.env.example` contained an outdated application key value and an
empty database password. The production application key was rotated on
2026-11-11 after the repository became public, so that same outdated key does
not need to be rotated again. The removed value remains in Git history and
must never be reused in any environment.

## Exposed credential rule

Removing a secret from the current working tree does not remove it from Git
history, forks, clones, caches, or screenshots. If an exposed value was ever
used in staging or production, treat it as compromised and rotate it. History
rewriting is not a substitute for rotation and needs a separate decision
because it disrupts clones and deployment references.

The repository visibility decision also needs to be recorded before tenant
launch: keep the repository public only if the team accepts that source code,
host names in deployment configuration, and historical commits are visible.
Making the repository private does not undo prior exposure and does not remove
the need to rotate live credentials.

## Production rotation runbook

Do this during a planned maintenance window. Do not paste old or new values
into chat, issues, pull requests, terminal recordings, or screenshots.

### Before rotation

1. Confirm which environments used the exposed `APP_KEY` or database
   password. Check staging and production separately.
2. Back up the database, uploaded files, and the current server `.env` through
   the approved private backup route. Verify the backup can be read.
3. Check whether any database columns, files, queued jobs, or integrations
   store values encrypted with the current `APP_KEY`. Search the codebase for
   encrypted casts and direct encrypt or decrypt calls. If encrypted data
   exists, plan a decrypt-with-old-key and re-encrypt-with-new-key migration
   before changing the key. Do not rotate first and discover this afterward.
4. Notify users that web sessions will be invalidated and mobile API tokens
   may need a fresh login.
5. Prepare the new database password in the hosting control panel or approved
   secret storage. Do not commit it.
6. Confirm how to restart PHP or clear opcode and Laravel caches on the
   server, and how to roll back the `.env` change if verification fails.

### Rotate the database password

1. Change the database user password in the hosting control panel.
2. Update `DB_PASSWORD` in the server `.env` only.
3. Clear Laravel configuration cache and restart PHP if the host requires it:

   ```bash
   php artisan config:clear
   php artisan cache:clear
   ```

4. Verify a database-backed page loads and a test login succeeds.
5. If verification fails, restore the previous server `.env` from the private
   backup, restore the old database password only as a temporary rollback,
   and investigate before trying again. A rollback does not cancel the need to
   rotate an exposed password.

### Rotate `APP_KEY`

1. If encrypted data exists, complete the planned re-encryption migration in
   the same maintenance window. Keep the old key only in approved secret
   storage until the migration and verification are complete.
2. Generate a new key on the server without printing it into shared logs. Use
   the hosting file editor or a private terminal session to place the new
   value in the server `.env`. Avoid commands or screenshots that display the
   full value.
3. Clear configuration, application, route, and view caches as applicable:

   ```bash
   php artisan config:clear
   php artisan cache:clear
   php artisan route:clear
   php artisan view:clear
   ```

4. Restart PHP or the web worker if the host caches environment values.
5. Expect existing web sessions, remember-me cookies, signed URLs, and
   password reset links created before rotation to stop working. Users log in
   again and request fresh password reset links.
6. Sanctum personal access tokens are stored as hashes and are not encrypted
   with `APP_KEY`, so token rows are not automatically invalidated by key
   rotation. Still verify API login and an authenticated API request. If there
   is any doubt about token exposure, revoke tokens and require mobile users
   to log in again.
7. Delete the old key from temporary storage after encrypted-data migration
   and verification are complete, following the approved secret-retention
   policy.

### Verification after rotation

Record pass or fail only, never credential values:

- [ ] Web login with username succeeds.
- [ ] Web login with email succeeds.
- [ ] Logout and fresh login succeed.
- [ ] Password reset request creates a fresh working link.
- [ ] An old password reset link is rejected.
- [ ] API login returns a token.
- [ ] Authenticated API request succeeds with the new token.
- [ ] Dashboard, orders, inventory, attendance, and reports load.
- [ ] Inventory photo upload and display work.
- [ ] Queue, scheduler, mail, and cache checks pass for enabled services.
- [ ] Error logs show no database authentication or decryption failures.
- [ ] Secret scanner passes on the repository.
- [ ] Repository visibility decision is recorded.
- [ ] Rotation date, operator, environments rotated, and verification result
      are recorded without credential values.

## If a new secret is committed

1. Stop sharing the value and do not copy it into another issue or message.
2. Rotate or revoke it first if it was ever live.
3. Remove it from the working tree and replace it with a placeholder.
4. Run `php scripts/check-secrets.php`.
5. Decide separately whether Git history rewriting is worth the disruption.
   Rotation remains required either way.
