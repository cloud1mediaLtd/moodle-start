# Moodle development guide

This repository provides a vanilla Moodle development environment based on
Moodle 5.2.1. It is intentionally organisation-neutral so the repository can be
transferred, renamed and branded later without changing the development model.

## What this repository contains

Moodle core and the official Moodle Docker tooling are reproducible upstream
dependencies. They are downloaded locally and are not committed.

| Path | Purpose | Committed? |
| --- | --- | --- |
| `core/` | Official Moodle source | No |
| `vendor/moodle-docker/` | Official development runtime | No |
| `docker/` | Local Docker overrides and development configuration | Yes |
| `plugins/` | Future custom plugins | Yes |
| `themes/` | Future custom themes | Yes |
| `scripts/` | Developer commands | Yes |
| `course-backups/` | Optional Moodle course exports | Normally no |
| `.moodle-release` | Pinned Moodle and Docker-tooling versions | Yes |

Do not edit `core/` for project features. Core is replaceable and will be
overwritten during a clean installation or upgrade. Custom behaviour belongs in
a supported Moodle plugin or theme.

## Requirements

- macOS, Linux or Windows with a POSIX-compatible shell;
- Docker Desktop or Docker Engine with Compose;
- Git, `curl` and `unzip`;
- approximately 20 GB of free disk space.

A host PostgreSQL installation is not required. Development uses an isolated
PostgreSQL 16 container.

## First-time setup

From the repository root:

```bash
./scripts/bootstrap
./scripts/start
```

`bootstrap` downloads and verifies the pinned Moodle release, checks out the
pinned official Moodle Docker tooling and prepares the local configuration.
`start` creates the containers, installs Moodle when the database is empty, runs
pending Moodle upgrades and purges caches.

Open <http://localhost:8000>.

Default local administrator:

```text
Username: admin
Password: ChangeMe-Local-Only-2026!
```

These are development-only credentials. Copy `.env.example` to `.env` before
changing credentials or ports. `.env` is ignored by Git.

Mail generated locally is captured by Mailpit at
<http://localhost:8000/_/mail/>.

## Everyday commands

```bash
./scripts/start             # Start containers and apply upgrades
./scripts/stop              # Stop containers and preserve local data
./scripts/logs              # Follow Moodle, PostgreSQL and mail logs
./scripts/watch             # Watch and compile Moodle frontend assets
./scripts/purge-caches      # Clear Moodle caches
./scripts/test              # Lint owned PHP and verify the DB schema
./scripts/cli <path>        # Run a Moodle CLI script
./scripts/reset --yes       # Delete local data and reinstall Moodle
```

Examples:

```bash
./scripts/cli admin/cli/cron.php
./scripts/cli admin/cli/checks.php
```

Stopping Moodle does not remove the PostgreSQL or `moodledata` volumes. The next
`start` restores the same site. `reset --yes` is destructive and should only be
used when local data can be discarded.

## How Moodle development works

Moodle is not a React application. It is mainly a server-rendered PHP
application with:

- PHP controllers, forms, renderers and APIs;
- Mustache templates for HTML;
- Bootstrap and SCSS through Moodle themes;
- JavaScript modules for browser interactions;
- Node.js and Grunt for frontend builds.

React may be embedded in a custom component when justified, but it is not the
standard Moodle application model.

Choose an extension type based on the responsibility:

| Requirement | Moodle extension |
| --- | --- |
| Branding, layout or visual system | Theme plugin |
| Site-wide behaviour or integration | Local plugin |
| New learning activity | Activity plugin (`mod`) |
| Dashboard or page widget | Block plugin |
| New question type or behaviour | Question plugin |
| Custom report | Report plugin |

Prefer Moodle configuration and standard activities before writing custom code.
Keep each plugin small, independently versioned and compatible with Moodle's
public APIs.

## Adding a plugin or theme

Owned source belongs outside `core/`, for example:

```text
themes/example/
plugins/local/example/
plugins/mod/example/
plugins/qtype/example/
```

Moodle must also see the extension at its standard path under `core/public/`.
Add an explicit bind mount for each extension to `docker/local.yml`. Do not mount
over an entire core plugin category such as `public/mod` or `public/theme`,
because doing so would hide Moodle's bundled plugins.

Example local plugin mount:

```yaml
services:
  webserver:
    volumes:
      - "${MOODLE_PROJECT_ROOT}/plugins/local/example:/var/www/html/public/local/example:cached"
```

Example theme mount:

```yaml
services:
  webserver:
    volumes:
      - "${MOODLE_PROJECT_ROOT}/themes/example:/var/www/html/public/theme/example:cached"
```

When the extension contains SCSS or JavaScript source, add the equivalent mount
to `scripts/watch` so the Node build container can see it. Restart Moodle after
changing Compose mounts:

```bash
./scripts/stop
./scripts/start
```

Visit **Site administration → Notifications** or run `./scripts/start` to apply
new plugin database changes.

## Frontend feedback loop

Start Moodle in one terminal:

```bash
./scripts/start
```

Run the asset watcher in a second terminal when changing JavaScript or SCSS:

```bash
./scripts/watch
```

PHP, Mustache and language-string changes normally appear after refreshing the
browser because development caches are disabled. JavaScript and SCSS that need
compilation are rebuilt by the watcher. If output appears stale, run:

```bash
./scripts/purge-caches
```

## Testing

Run the repository check before committing:

```bash
./scripts/test
```

At minimum, each extension should add PHPUnit coverage for PHP behaviour and
appropriate Behat coverage for critical user journeys. Manually smoke-test both
an administrator and a learner role when changing permissions, navigation,
completion or grading.

Moodle's code-quality rules and APIs take precedence over general PHP framework
conventions. Avoid direct database writes when a Moodle API exists.

## Local data and backups

Development state is stored in Docker volumes:

- `moodle_local_pgdata` contains PostgreSQL data;
- `moodle_local_moodledata` contains uploaded and generated files.

These volumes are not source code. Do not use a developer volume as the only
copy of important course content. Export reviewed courses as `.mbz` backups and
store them in approved release or backup storage rather than committing large,
frequently changing binaries to Git.

## Upgrading Moodle

`.moodle-release` pins the Moodle release archive, its SHA-256 checksum and the
official Moodle Docker commit. Never upgrade by following a moving branch.

Recommended upgrade process:

1. Back up the database and `moodledata`.
2. Update `.moodle-release` to an official supported release and checksum.
3. Regenerate `core/` from the new release.
4. Start against a copy of production data.
5. Run the CLI upgrade and repository tests.
6. Review plugin compatibility, deprecations and learner/admin smoke journeys.
7. Promote the same pinned versions through test and production.

## Technical debt and pending decisions

This register records known gaps that must be resolved before departmental
self-service or production identity integration is enabled. It should be
reviewed during planning and updated when a decision is implemented.

| ID | Item | Current state | Required outcome |
| --- | --- | --- | --- |
| TD-001 | Department structure | Not configured | Represent each department as a course category and validate visibility boundaries with test accounts. |
| TD-002 | Delegated course creation | Not configured | Assign a category-scoped Course creator role to nominated department leads without granting system-wide administration. |
| TD-003 | Department management | Role design pending | Define a restricted category Manager role only if leads must manage courses created by other authors. |
| TD-004 | Course governance | Workflow pending | Decide between direct creation and Moodle's course-request approval flow; define naming, ownership, archival and review rules. |
| TD-005 | Course templates | Not configured | Create an approved vanilla template so departments start with consistent navigation, completion and accessibility settings. |
| TD-006 | Entra ID single sign-on | Not configured | Register a single-tenant application, enable Moodle's Microsoft OAuth 2 login and test account linking and recovery paths. |
| TD-007 | User and cohort provisioning | Integration decision pending | Decide whether login-time account creation is sufficient or whether the Microsoft 365 plugin suite will synchronise users and cohorts. |
| TD-008 | Entra-to-Moodle authorisation | No automated mapping | Map controlled Entra security groups to department cohorts and category roles; do not grant Moodle privileges from an unreviewed profile attribute alone. |
| TD-009 | Joiner/mover/leaver behaviour | Policy pending | Specify how disabled accounts, department moves, course enrolments and historical learning records are handled. |
| TD-010 | Tenant boundary | Architecture decision pending | Confirm whether category-level delegation is sufficient or whether departments require separate instances or true multi-tenancy. |
| TD-011 | Identity security | Production policy pending | Apply MFA and appropriate Entra Conditional Access, retain emergency administrator access and document secret rotation. |
| TD-012 | Privacy and retention | Governance decision pending | Agree who can view departmental learner data, how long records are retained and how access/export/deletion requests are handled. |

### Recommended target model

Use Entra ID for authentication and controlled group membership, and use Moodle
for authorisation:

```text
Entra learner group  → Moodle department cohort → course enrolment
Entra creator group  → reviewed mapping         → category role
Moodle category      → department               → department courses
```

Suggested Entra groups:

```text
Moodle-Users
Moodle-<Department>-Learners
Moodle-<Department>-Course-Creators
```

The first implementation should use two sample departments and separate test
accounts for administrator, department lead, teacher and learner. Confirm what
each account can discover, create, edit, enrol and report before connecting live
directory groups.

Useful references:

- [Moodle course creator role](https://docs.moodle.org/501/en/Course_creator)
- [Moodle role contexts](https://docs.moodle.org/502/en/Assign_roles)
- [Moodle course requests and templates](https://docs.moodle.org/502/en/Course_request)
- [Moodle cohorts](https://docs.moodle.org/502/en/Cohorts)
- [Moodle Microsoft OAuth 2 setup](https://docs.moodle.org/502/en/OAuth_2_Microsoft_service)
- [Moodle Microsoft 365 integration](https://docs.moodle.org/502/en/Microsoft_365)
- [Microsoft Entra group access](https://learn.microsoft.com/en-us/entra/identity-platform/secure-group-access-control)
- [Microsoft Entra Conditional Access](https://learn.microsoft.com/en-us/entra/identity/conditional-access/overview)

## Git repository and organisation transfer

This directory is an independent Git repository. Its parent workspace ignores
the whole directory, so repository history and remotes do not depend on the
current parent folder.

Before the first publication, review the files and create an intentional initial
commit:

```bash
git status
git add .
git commit -m "chore: establish Moodle development environment"
```

After the organisation creates an empty remote repository:

```bash
git remote add origin <organisation-repository-url>
git push -u origin main
```

If a temporary remote is used first, transfer ownership through the Git hosting
provider or replace the remote URL:

```bash
git remote set-url origin <organisation-repository-url>
```

Never commit `.env`, production `config.php`, credentials, database dumps with
personal data, private keys or production course backups.

## Production boundary

The containers in this repository are for development and automated testing;
they are not a production topology. A production installation requires:

- an immutable, supported Moodle/PHP release;
- production configuration and secrets outside source control;
- managed or properly operated PostgreSQL with tested backups;
- durable shared `moodledata` storage;
- cron running every minute;
- SMTP, TLS, identity integration and least-privilege administration;
- monitoring, central logging and separate development/test/production data;
- an agreed security, privacy, retention and disaster-recovery model.

Those requirements apply whether Moodle is hosted on institutional servers,
Azure or another supported platform.

## Troubleshooting

Check container state and logs first:

```bash
./scripts/start
./scripts/logs
```

If port 8000 is already in use, copy `.env.example` to `.env` and change
`MOODLE_DOCKER_WEB_PORT`.

If Docker Desktop is installed but `docker` is not on the shell path, the helper
scripts automatically check the standard macOS Docker Desktop CLI location.

If the database reports that tables already exist, do not run Moodle's installer
manually. Use `./scripts/start`; it detects an installed database and only runs
required upgrades.

## Licence

GPL-3.0-or-later, matching Moodle. See [LICENSE](LICENSE). This applies to the
tooling and any owned plugins or themes in this repository; Moodle core under
`core/` carries its own upstream licence and is not committed here.
