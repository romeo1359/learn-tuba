# TOUBA — PHASE 2.5
## Shared Hosting Deployment & Secure Web Installer

Act as a Senior Laravel Engineer, DevOps Engineer and Application Security Architect.

Continue the existing Touba Academy project without rebuilding completed functionality.

Read AGENTS.md, project skills, PRD, architecture documents, composer.json, composer.lock, migrations and existing tests before making changes.

Repository:
https://github.com/romeo1359/learn-tuba

## 1. Mandatory deployment constraints

The final application MUST support DirectAdmin shared hosting with:

- PHP 8.3 or compatible higher version
- MySQL 8
- 20 GB hosting storage
- File Manager access
- No SSH access
- No terminal access
- No Composer execution on the hosting server
- No Node.js or npm execution on the hosting server
- No Docker
- No mandatory Redis
- No permanent queue worker
- DirectAdmin Cron Jobs when supported
- HTTPS

These constraints are permanent project requirements.

## 2. Git repository synchronization

Inspect the existing local Git repository and remote repository.

- Review all uncommitted Phase 1 and Phase 2 files.
- Ensure credentials, .env files, private keys, logs and database dumps are excluded.
- Run a secret scan before publishing.
- Commit all verified project source files.
- Configure the correct GitHub remote.
- Push to the appropriate branch after user authorization.
- Never force-push or overwrite remote history.
- Keep vendor and node_modules outside source control.

## 3. PHP compatibility and security

- Verify the locked dependencies on actual PHP 8.3.
- Also test PHP 8.4.
- Verify all required PHP extensions.
- Run composer validate.
- Run composer audit --locked.
- Run composer check-platform-reqs.
- Never bypass platform requirements.
- Never disable TLS verification.
- Do not report an unavailable security audit as successful.

## 4. Production release builder

Create a reproducible release-building workflow.

Provide a Windows PowerShell build script and optionally a GitHub Actions release workflow.

Build production dependencies using:

composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction

Build frontend assets locally when applicable.

Generate a versioned deployment ZIP containing:

- Laravel application
- Production vendor directory
- Compiled frontend assets
- Required public assets
- Database migrations
- Production configuration template
- Web installer
- Deployment documentation
- Release manifest
- SHA-256 checksum

Exclude development dependencies, tests, Git metadata, node_modules, secrets, logs, local databases and environment-specific cached configuration.

The release must not require internet access to install PHP dependencies.

## 5. Secure hosting directory layout

Support two deployment modes:

Mode A:
Document root points directly to Laravel public directory.

Mode B:
Application files reside in touba_app outside public_html.

Only public entry points and public assets may reside inside public_html.

Adapt bootstrap paths, public_path, asset URLs and storage handling correctly.

Never expose .env, vendor, private storage, database files or application source through HTTP.

Fail securely if the hosting environment cannot provide an acceptable directory layout.

## 6. Persian web installer

Implement a responsive, Persian RTL, mobile-first installation wizard.

The installer must work without SSH, Composer, npm, shell_exec or exec.

Required installation steps:

1. Welcome and installation authorization.
2. Hosting requirements and permissions check.
3. Database credentials and connection validation.
4. Website settings.
5. Secure administrator provisioning.
6. Application key generation.
7. Database migration execution.
8. Required initial data seeding.
9. Production configuration.
10. Installation verification and permanent installer lock.

Use a high-entropy, one-time installation token provided through a private file uploaded using File Manager.

Prevent unauthorized first-user takeover.

Implement CSRF protection, rate limiting, concurrency protection and secure error handling.

Never expose database credentials in URLs, responses or logs.

Do not execute migrate:fresh, database resets or destructive rollback during production installation.

Support safe recovery from interrupted installations.

Create the installation lock only after successful verification.

After installation, disable all installer routes.

## 7. Shared hosting background jobs

Use database-backed queues and cache where appropriate.

Support bounded queue processing through DirectAdmin Cron Jobs.

Prevent overlapping executions.

Implement retry limits, job timeouts, idempotency and failed-job monitoring.

Do not require Supervisor, systemd, Horizon or persistent processes.

Document how to verify the PHP CLI binary used by DirectAdmin Cron.

Do not create a publicly accessible arbitrary Artisan command endpoint.

## 8. Storage and uploads

Support secure file storage without requiring symbolic links.

Store private educational files and student submissions outside the public directory.

Serve protected files only after authorization.

Validate upload size, MIME type and file extension.

Prevent executable file uploads.

Keep video delivery delegated to SpotPlayer.

## 9. Backup and update architecture

Design and document safe File Manager based updates.

Requirements:

- Versioned releases
- Maintenance mode
- Database backup before schema changes
- Preservation of .env and user uploads
- Release integrity verification
- Non-destructive migrations
- Interrupted update recovery
- Documented rollback and restore procedure

Do not claim automatic rollback of irreversible database changes.

## 10. Hosting diagnostics

Provide an administrator-only system health page.

Check PHP version, required extensions, MySQL connectivity, writable directories, storage usage, cron heartbeat, queue health and application version.

Redact all secrets and sensitive server information.

## 11. Mandatory testing

Execute real tests for:

- PHP 8.3 compatibility
- PHP 8.4 compatibility
- Real MySQL integration
- Fresh installation
- Interrupted installation recovery
- Repeated installation prevention
- Unauthorized installer access
- Invalid database credentials
- Missing PHP extensions
- Unsafe directory layout
- HTTP access to sensitive files
- Release ZIP installation without Composer or Node
- Existing data preservation during updates

Use disposable testing databases only.

Test the actual packaged release, not only the development workspace.

## 12. Permanent documentation

Update AGENTS.md and the project skill with all shared hosting constraints.

Create:

- docs/DIRECTADMIN-INSTALL-FA.md
- docs/HOSTING-REQUIREMENTS.md
- docs/RELEASE-PROCESS.md
- docs/UPDATE-AND-ROLLBACK-FA.md
- docs/SECURITY-CHECKLIST.md

All future phases must preserve these deployment requirements.

## Definition of Done

Provide:

- Complete implementation summary
- Created and modified files
- Actual test results
- Git commit and push status
- Release ZIP path and size
- SHA-256 checksum
- Installation instructions in Persian
- Security audit results
- Remaining blockers
- Actual hosting compatibility status

Do not claim production readiness without evidence.

If actual DirectAdmin hosting is unavailable, clearly distinguish simulated deployment tests from real hosting verification.

Do not start Phase 3 until Phase 2.5 is reviewed.