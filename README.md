# FoxFire's Website

A personal web application built with Symfony, designed to serve as a developer portfolio and a platform for developing practical web application features.

**Live website:** https://foxfireworld.com

## Project Overview

This project is an independently developed web application that combines a personal portfolio with practical functionality. Its purpose is to demonstrate my experience with PHP and Symfony while continuously improving my skills in backend development, database management, application security, frontend development, and automated testing.

The application is actively maintained and gradually expanded with new features, improvements, and bug fixes.

## Key Features

### Personal Portfolio

- Personal introduction and contact information.
- Overview of technical skills, experience, and proficiency levels.
- Responsive user interface with custom styling.

### Website Development Roadmap

- Overview of planned, ongoing, and completed website features.
- Feature priorities, statuses, and deadlines.
- Database-driven feature management.
- Pagination of feature listings.

### Cooking Recipes

- Database-driven recipe collection.
- Ingredient lists and cooking instructions.
- Dedicated recipe pages.

### Personal Shopping List

A user-specific shopping list designed for managing everyday purchases.

- Personal shopping lists for registered users.
- Adding and removing products.
- Marking products as purchased or unpurchased.
- Visual shopping progress tracking.
- Clearing the entire list with a confirmation dialog.
- Dynamic updates without full page reloads.
- Automatic synchronization across multiple browser tabs and devices.
- Persistent storage of shopping list items in the database.
- User-specific access restrictions to prevent access to other users' shopping lists.
- CSRF protection for shopping list modifications.
- Dedicated login and registration options for unauthenticated visitors.

### User Authentication and Security

- User registration and authentication.
- Email verification.
- Secure password hashing.
- CSRF protection.
- Login rate limiting.
- Role-based access control.
- Terms and conditions acceptance tracking.
- User account management.

### User Profile Pictures

- Uploading, replacing, and removing personal profile pictures.
- Default profile picture for users without a custom image.
- Support for JPEG, PNG, and WebP image formats.
- Maximum upload size of 2 MB.
- Maximum image dimensions of 4096 × 4096 pixels.
- Automatic image cropping, resizing to 256 × 256 pixels, and WebP conversion.
- Secure image storage outside the public directory.
- Authenticated access to personal profile pictures.
- Immediate profile picture updates without manual page refreshes.
- Automatic removal of replaced images.
- Confirmation dialog before profile picture removal.
- CSRF protection for profile picture modifications.
- Automatic image cleanup when a user account is deleted through the administration interface.

### Administration

- Administration interface powered by EasyAdmin.
- User and role management.
- Protection of privileged user accounts.
- Restricted access based on user permissions.
- Dedicated activity statistics dashboard.
- Overview of daily and historical website visitor statistics.

### D&D Encounter Tracker

An interactive combat management tool designed for Dungeons & Dragons sessions.

- Management of allied and enemy combatants.
- Health point tracking with visual health bars.
- Damage and healing management.
- Initiative tracking.
- Armor Class tracking.
- Combat round tracking.
- Active combatant tracking.
- Dynamic interface updates without full page reloads.
- Separate permissions for Dungeon Masters and players.
- Character ownership-based health management permissions.
- Integration of persistent character profiles.
- Integration of user profile pictures with encounter combatants.
- Prevention of duplicate character entries within an encounter.
- Encounter reset functionality.

### D&D Character Profiles

A persistent character management system integrated with the D&D Encounter Tracker.

- Creation, editing, and deletion of personal character profiles.
- Character name, maximum health points, and Armor Class management.
- Character ownership associated with registered user accounts.
- User-specific character management permissions.
- Dungeon Master access to character overviews.
- Adding existing character profiles directly to encounters.
- Automatic initialization of combatant health points and Armor Class.
- Integration of character owner profile pictures.
- Database-level protection against duplicate character entries within an encounter.
- Preservation of existing encounter combatants when their associated character profile is deleted.

### Visitor Tracking and Activity Statistics

A visitor tracking system designed to provide approximate website activity statistics through the administration interface while minimizing stored visitor information.

- Approximate daily unique visitor tracking.
- Cookie-free visitor identification.
- Daily HMAC-based pseudonymous visitor identifiers.
- No storage of raw IP addresses or user-agent strings in visitor tracking records.
- Filtering of administrative routes, API requests, AJAX requests, and unsuccessful responses.
- Request filtering designed to exclude super administrator activity.
- Database-level protection against duplicate daily visitor records.
- Atomic visitor registration and daily statistic updates.
- Persistent daily visitor statistics.
- Activity statistics for today, the last 7 days, the last 30 days, and all time.
- Visual representation of daily visitor activity.
- Automatic cleanup of visitor identifiers older than 30 days through scheduled execution.
- Long-term preservation of aggregated visitor statistics.
- Dedicated Symfony Console command for visitor data cleanup.
- Graceful handling of visitor tracking failures without interrupting normal website functionality.

Visitor statistics are approximate and do not represent an exact number of individual people. Changes in network addresses or browser identification may affect the recorded visitor counts.

### Database Migration Management

- Database schema management using Doctrine Migrations.
- Five thematically organized baseline migrations.
- Consolidation of 21 historical migrations into five migration files.
- Support for fresh database installations.
- Preservation of existing database schemas and application data.
- Dedicated SQL script for converting historical migration metadata.
- Transactional migration history conversion.
- Validation of the exact expected historical migration versions.
- Protection against unexpected migration histories and repeated conversion attempts.

## Technology Stack

| Technology | Purpose |
|---|---|
| PHP 8.5 | Backend development |
| PHP GD | Image processing and WebP conversion |
| Symfony 7.4 LTS | Application framework |
| Doctrine ORM 3.6 | Object-relational mapping |
| Doctrine Migrations | Database schema version management |
| Doctrine DBAL | Database abstraction and direct SQL operations |
| PostgreSQL 16 | Local relational database |
| Twig | Template rendering |
| Tailwind CSS 4.1 | Frontend styling |
| JavaScript | Client-side functionality |
| Symfony UX Turbo | Enhanced navigation and interactions |
| Stimulus | JavaScript integration |
| Symfony AssetMapper | Frontend asset management |
| EasyAdmin | Administration interface |
| Pagerfanta | Pagination |
| Symfony Mailer | Email delivery |
| Symfony Console | Command-line application operations |
| PHPUnit | Automated testing |
| DAMA Doctrine Test Bundle | Database test isolation |
| PHPStan | Static code analysis |
| PHP CS Fixer | Code style consistency |
| Docker and Docker Compose | Local development infrastructure |
| Mailpit | Local email testing |
| Composer | Dependency management |
| Git and GitHub | Version control |
| Cron | Scheduled production maintenance |

## Application Architecture

The application follows Symfony's MVC architecture and separates application responsibilities into controllers, entities, repositories, forms, services, security components, event subscribers, console commands, and templates.

The project uses dependency injection, Doctrine entity mapping, database migrations, Symfony Forms, validation constraints, and role-based authorization.

Application services encapsulate business logic, while repositories are responsible for database queries and data retrieval.

Event subscribers handle application events and cross-cutting functionality, including visitor tracking.

Symfony Console commands provide dedicated entry points for maintenance operations such as expired visitor data cleanup.

Database operations use Doctrine ORM and Doctrine DBAL depending on their requirements.

## Project Structure

| Directory | Description |
|---|---|
| `assets/` | JavaScript, stylesheets, and frontend assets |
| `bin/` | Symfony console and executable scripts |
| `config/` | Application and package configuration |
| `migrations/` | Doctrine database migrations |
| `public/` | Public entry point and accessible assets |
| `scripts/` | Database maintenance and migration consolidation scripts |
| `src/Command/` | Symfony Console commands |
| `src/Controller/` | HTTP request handling |
| `src/Entity/` | Doctrine entities |
| `src/EventSubscriber/` | Application event subscribers |
| `src/Repository/` | Database queries and data retrieval |
| `src/Form/` | Symfony form definitions |
| `src/Security/` | Authentication and security components |
| `src/Service/` | Application services |
| `templates/` | Twig templates |
| `tests/` | Automated tests |

## System Requirements

Before installing the application, make sure the following software is available:

- PHP 8.5 recommended.
- Composer 2.x.
- PostgreSQL 16 or a compatible PostgreSQL version.
- Git.
- Symfony CLI recommended.
- Docker and Docker Compose recommended for local development.
- PHP extensions required by Composer dependencies, including PDO PostgreSQL, Ctype, Iconv, XML, DOM, Mbstring, and GD.
- GD support for JPEG, PNG, and WebP image processing.
- An SMTP server or local email testing service for email verification.

Node.js and npm are not required for the standard frontend build because the project uses Symfony AssetMapper and SymfonyCasts Tailwind Bundle.

## Installation

### 1. Clone the repository

```bash
git clone https://github.com/FireFennec/FoxFire-s-website.git
cd FoxFire-s-website
```

### 2. Install dependencies

```bash
composer install
```

Verify that the installed PHP version and extensions satisfy the project requirements:

```bash
composer check-platform-reqs
```

Verify GD support:

```bash
php --ri gd
```

### 3. Configure environment variables

Create a `.env.local` file in the root directory of the project.

```dotenv
APP_ENV=dev
APP_SECRET=replace_with_a_secure_random_secret

DATABASE_URL="postgresql://app:password@127.0.0.1:5432/app?serverVersion=16&charset=utf8"

MAILER_DSN=smtp://127.0.0.1:1025
APP_CONTACT_EMAIL=contact@example.com
```

Replace the example database credentials and application secret with your own values.

Local environment configuration and sensitive credentials must not be committed to version control.

Profile pictures are stored outside the public directory. By default, the application uses a separate storage directory for each Symfony environment.

```dotenv
PROFILE_PICTURES_DIR="%kernel.project_dir%/var/uploads/profile-pictures/%kernel.environment%"
```

The storage location can be customized using the `PROFILE_PICTURES_DIR` environment variable.

The configured directory must be writable by the application.

### 4. Start local development services

The project supports Docker Compose for running PostgreSQL and Mailpit locally.

Start the configured containers:

```bash
docker compose up -d
```

Verify that the containers are running:

```bash
docker compose ps
```

The application itself can run locally using PHP and the Symfony development server.

### 5. Set up the database

Make sure PostgreSQL is running and the configured database user has the required permissions.

For a new installation, create the database if it does not already exist:

```bash
php bin/console doctrine:database:create --if-not-exists
```

Execute the database migrations:

```bash
php bin/console doctrine:migrations:migrate --no-interaction
```

Validate the database schema:

```bash
php bin/console doctrine:schema:validate
```

Existing databases created before the migration consolidation require a one-time migration history conversion.

Do not execute the consolidated baseline migrations directly against an existing application database.

See the Database Migration Management section for the required conversion procedure.

### 6. Prepare frontend assets

Install Importmap dependencies:

```bash
php bin/console importmap:install
```

Build Tailwind CSS:

```bash
php bin/console tailwind:build
```

During frontend development, Tailwind can also run in watch mode:

```bash
php bin/console tailwind:build --watch
```

## Database Migration Management

Database schema changes are managed using Doctrine Migrations.

The original 21 historical migrations were consolidated into five thematically organized baseline migrations to simplify database installation and improve migration maintainability.

### Consolidated Migration Structure

| Migration | Responsibility |
|---|---|
| `Version20261209063735` | Core website functionality |
| `Version20261209063736` | User management and role-based access control |
| `Version20261209063737` | D&D characters and encounter management |
| `Version20261209063738` | Personal shopping lists |
| `Version20261209063739` | Visitor tracking and activity statistics |

The consolidated migrations preserve the existing database schema, including:

- Database tables.
- Column data types.
- Nullable and non-nullable columns.
- Primary keys.
- Foreign keys.
- Unique constraints.
- Database indexes.
- Identity columns.
- Default values.
- Custom database constraints.
- Required initial database records.

Historical migration files remain available in the Git history.

The consolidation does not introduce changes to the application's entity mappings or business logic.

### Fresh Database Installation

For a new, empty database, execute the standard Doctrine migration command:

```bash
php bin/console doctrine:migrations:migrate --no-interaction
```

The baseline migrations create the complete application database schema, initialize the required user roles, and create the initial D&D encounter state.

The following roles are initialized:

| Role | Responsibility |
|---|---|
| `ROLE_USER` | Standard registered user |
| `ROLE_SUPER_ADMIN` | Application administration |
| `ROLE_COOKING_ADMIN` | Cooking recipe management permissions |
| `ROLE_PERSONAL_SKILL_ADMIN` | Personal skill management permissions |
| `ROLE_FURRY` | Furry-related access permissions |
| `ROLE_DND_PLAYER` | D&D player functionality |
| `ROLE_DND_DM` | Dungeon Master functionality |

Validate the resulting database schema:

```bash
php bin/console doctrine:schema:validate
```

Check the migration status:

```bash
php bin/console doctrine:migrations:status
```

### Existing Database Migration History Consolidation

Existing databases that have already executed all 21 original migrations must not execute the consolidated baseline migrations again.

A dedicated SQL script is provided:

```text
scripts/consolidate_migrations.sql
```

The script replaces the original migration history with the five consolidated migration versions without modifying application tables or application data.

The consolidation process:

- Validates the exact list of previously executed migrations.
- Locks the migration metadata table during the operation.
- Executes all metadata changes within a single transaction.
- Removes the original migration metadata records.
- Registers the five consolidated migration versions as executed.
- Preserves application data and database sequences.
- Rejects unexpected migration histories.
- Prevents accidental repeated execution.

The recorded execution time of zero indicates that the consolidated migrations were registered through metadata conversion rather than executed against the existing database.

### Consolidation Prerequisites

Before running the consolidation script:

1. Create a complete and restorable database backup.
2. Prevent concurrent application writes and migration execution.
3. Verify that the database contains all 21 original migrations.
4. Validate the existing Doctrine entity mappings and database schema.
5. Verify the required database constraints and initial records.
6. Confirm that the script targets the correct database.
7. Ensure that the consolidated migration files are available in the application code.

The consolidation script validates migration metadata but does not independently validate the complete application database schema.

If the database contains an unexpected migration history or an incomplete schema, investigate and resolve the discrepancy before proceeding.

### Local Development Database Consolidation

For a local Docker-based development database, run the following command using PowerShell:

```powershell
Get-Content scripts/consolidate_migrations.sql -Raw | docker compose exec -T database psql -U app -d app -v ON_ERROR_STOP=1
```

Verify the migration status:

```bash
php bin/console doctrine:migrations:status
```

Validate the database schema:

```bash
php bin/console doctrine:schema:validate
```

### Local Test Database Consolidation

For an existing local test database containing the original migration history:

```powershell
Get-Content scripts/consolidate_migrations.sql -Raw | docker compose exec -T database psql -U app -d app_test -v ON_ERROR_STOP=1
```

Verify the migration status:

```bash
php bin/console doctrine:migrations:status --env=test
```

Validate the test database schema:

```bash
php bin/console doctrine:schema:validate --env=test
```

### Other PostgreSQL Environments

For other PostgreSQL environments, configure the database connection securely using the appropriate PostgreSQL connection parameters.

Verify the selected database before executing the script:

```bash
psql -c "SELECT current_database();"
```

Execute the consolidation script:

```bash
psql -v ON_ERROR_STOP=1 -f scripts/consolidate_migrations.sql
```

The PostgreSQL client must be configured to connect to the intended application database.

Do not include database passwords directly in version-controlled scripts or documentation.

### Expected Migration Status

Immediately after successful consolidation, the expected migration status is:

| Status | Count |
|---|---:|
| Executed | 5 |
| Executed Unavailable | 0 |
| Available | 5 |
| New | 0 |

Future migrations will increase these counts as the application evolves.

### Consolidation Safety

The consolidation script is a one-time maintenance operation.

It must not be executed during normal deployments or fresh database installations.

If an unexpected migration history is detected, the script aborts without committing changes.

The consolidated baseline migrations must not be rolled back on an existing application database because their down methods remove application tables.

If recovery is required after consolidation, restore the database backup together with the corresponding application version, or use a separately verified migration metadata recovery procedure.

### Consolidation Verification

The migration consolidation was verified locally using:

- PHP syntax validation of all five consolidated migrations.
- A fresh PostgreSQL database installation.
- Doctrine mapping and schema validation.
- Comparison of original and consolidated database schemas.
- Verification of required user roles.
- Verification of the initial D&D encounter state.
- Verification of custom database constraints.
- Migration history consolidation on a copy of the existing database.
- Comparison of application data before and after consolidation.
- Verification of preserved database sequence values.
- Protection against repeated script execution.
- Successful consolidation of development and test databases.
- The complete PHPUnit test suite.
- Symfony Service Container validation.

The original and consolidated database schemas are structurally equivalent, with differences limited to column ordering in several tables.

The migration count was reduced from 21 to 5, representing an approximately 76% reduction in migration files.

## Running the Application

Start the local Symfony development server:

```bash
symfony server:start
```

The application will normally be available at:

http://127.0.0.1:8000

The actual address is displayed in the terminal when the server starts.

For registration and email verification, ensure that the SMTP service configured in `MAILER_DSN` is running.

When using the provided Docker Compose configuration, Mailpit can be used to inspect locally delivered emails.

The Mailpit web interface is normally available at:

http://127.0.0.1:8025

## Automated Testing

The project includes automated tests covering controllers, entities, repositories, services, validation, authentication, authorization, and application functionality.

PHPUnit is used as the testing framework, together with Symfony's testing tools and DAMA Doctrine Test Bundle.

Profile picture tests cover image processing, file validation, secure file paths, image replacement and removal, access permissions, CSRF protection, user isolation, and automatic file cleanup when an account is deleted.

D&D functionality tests cover character ownership, character management, encounter permissions, initiative tracking, health point management, Armor Class, character integration, and combatant profile pictures.

Visitor tracking tests cover visitor identification, duplicate visit prevention, request filtering, daily statistics, expired visitor cleanup, and administration interface access.

The migration consolidation was additionally verified through fresh database installation, schema comparison, migration metadata conversion, and application data preservation.

At the time of migration consolidation, the complete automated test suite passed successfully:

| Metric | Result |
|---|---:|
| Tests | 354 |
| Assertions | 1900 |
| Successful tests | 100% |

### Prepare the test database

The test environment uses a separate database with the `_test` suffix, as configured in Doctrine.

Create the test database if it does not already exist:

```bash
php bin/console doctrine:database:create --env=test --if-not-exists
```

Execute migrations:

```bash
php bin/console doctrine:migrations:migrate --env=test --no-interaction
```

Existing test databases containing the original migration history must first complete the migration consolidation procedure described above.

Validate the test database schema:

```bash
php bin/console doctrine:schema:validate --env=test
```

### Run the complete test suite

```bash
php bin/phpunit
```

### Run a specific test class

```bash
php bin/phpunit tests/Controller/SecurityControllerTest.php
```

### Run controller tests

```bash
php bin/phpunit tests/Controller
```

### Run entity tests

```bash
php bin/phpunit tests/Entity
```

### Run repository tests

```bash
php bin/phpunit tests/Repository
```

### Run service tests

```bash
php bin/phpunit tests/Service
```

Database changes made during supported tests are isolated using DAMA Doctrine Test Bundle.

Profile picture tests use temporary image files and separate test storage to avoid modifying development or production images.

## Code Quality

The project uses PHPStan for static analysis and PHP CS Fixer for code style consistency.

Run static analysis:

```bash
vendor/bin/phpstan analyse
```

Check Twig template syntax:

```bash
php bin/console lint:twig templates
```

Check YAML configuration syntax:

```bash
php bin/console lint:yaml config
```

Validate the Symfony Service Container:

```bash
php bin/console lint:container
```

Validate Doctrine mappings and database schema:

```bash
php bin/console doctrine:schema:validate
```

Check the current migration status:

```bash
php bin/console doctrine:migrations:status
```

Check Git changes for whitespace errors:

```bash
git diff --check
```

## Visitor Data Retention

Visitor tracking uses daily pseudonymous identifiers generated using an HMAC-based mechanism.

Raw IP addresses and user-agent strings are not stored in the visitor tracking database records.

Visitor identifiers are retained for 30 days after their last recorded activity and removed through scheduled cleanup.

Aggregated daily visitor statistics are preserved independently of individual visitor identifiers.

The cleanup process does not remove aggregated historical visitor counts.

### Manual Visitor Cleanup

Expired visitor identifiers can be removed manually using the dedicated Symfony Console command:

```bash
php bin/console app:visitor:cleanup
```

For the production environment:

```bash
php bin/console app:visitor:cleanup --env=prod --no-interaction
```

The command reports the number of expired visitor records removed.

### Visitor Statistics

The administration interface provides the following statistics:

| Statistic | Description |
|---|---|
| Today | Recorded unique daily visitors for the current day |
| Last 7 Days | Sum of daily visitor counts over the last seven days |
| Last 30 Days | Sum of daily visitor counts over the last thirty days |
| All Time | Sum of all recorded daily visitor counts |

The administration interface also displays a visual overview of daily visitor activity.

Visitor statistics use the Europe/Prague timezone for daily aggregation.

The same visitor may be counted again on a different day. Therefore, aggregated statistics represent the sum of daily unique visitor counts rather than globally unique individuals.

## Production Deployment

The application is deployed with Symfony's production environment enabled.

Typical deployment steps include installing production dependencies, executing database migrations when required, building frontend assets, and refreshing the application cache.

### Migration Consolidation Notice

Existing production databases created before the migration consolidation require a one-time migration history conversion.

Before executing the standard Doctrine migration command, follow the procedure described in the Database Migration Management section.

A complete and restorable database backup is required before consolidation.

Do not execute the consolidated baseline migrations directly against an existing application database.

The production application should be placed into maintenance mode during the consolidation process to prevent concurrent application writes and migration execution.

After consolidation, verify the migration status:

```bash
php bin/console doctrine:migrations:status --env=prod
```

Validate the production database schema:

```bash
php bin/console doctrine:schema:validate --env=prod
```

Continue with standard deployment only after the migration history and database schema have been successfully verified.

### Standard Deployment

```bash
composer install --no-dev --optimize-autoloader
php bin/console doctrine:migrations:migrate --env=prod --no-interaction
php bin/console tailwind:build --minify --env=prod
php bin/console asset-map:compile --env=prod
php bin/console cache:clear --env=prod
```

Production credentials and environment variables must be configured separately and securely.

Production profile pictures should be stored in a persistent, writable directory outside the public web root. The storage directory should be preserved across deployments and included in regular backups.

The production storage directory can be configured using the `PROFILE_PICTURES_DIR` environment variable.

Ensure that the GD extension with JPEG, PNG, and WebP support is enabled in both the production PHP CLI and web server environments.

### Production Verification

After deployment, verify the Symfony Service Container:

```bash
php bin/console lint:container --env=prod
```

Validate Twig templates:

```bash
php bin/console lint:twig templates --env=prod
```

Validate the database schema:

```bash
php bin/console doctrine:schema:validate --env=prod
```

Check the migration status:

```bash
php bin/console doctrine:migrations:status --env=prod
```

Verify that the public website, authentication, administration interface, and relevant application features are functioning correctly.

### Scheduled Visitor Data Cleanup

Expired visitor identifiers are removed using the following Symfony Console command:

```bash
php bin/console app:visitor:cleanup --env=prod --no-interaction
```

The command should be executed automatically once per day using a scheduled task such as Cron.

Example Cron configuration:

```cron
0 3 * * * cd /path/to/application && /usr/bin/php bin/console app:visitor:cleanup --env=prod --no-interaction
```

The application path and PHP executable must be adjusted to match the production environment.

The cleanup process removes visitor identifiers older than 30 days while preserving aggregated daily visitor statistics.

Scheduled task execution should be monitored to ensure that expired visitor identifiers are removed regularly.

### Database Backups

Regular database backups are recommended to protect application data and support recovery.

A complete database backup should be created before:

- Significant database schema changes.
- Migration history consolidation.
- Destructive database operations.
- Major application upgrades.
- Production maintenance involving database modifications.

Database backups should be stored securely and separately from the public application directory.

The PostgreSQL backup client must be compatible with the database server version.

Database backups may contain sensitive application data and must not be committed to version control.

## Development Workflow

Development is organized using Git branches and GitHub pull requests.

New features, bug fixes, refactoring, and documentation updates are developed in separate branches before being merged into the main branch.

Automated tests and relevant application checks are used to verify changes before production deployment.

The standard development workflow includes:

1. Creating a dedicated Git branch.
2. Implementing the required application changes.
3. Creating database migrations when necessary.
4. Adding or updating automated tests.
5. Running the complete test suite.
6. Validating application configuration and database mappings.
7. Reviewing Git changes.
8. Creating a GitHub pull request.
9. Merging verified changes into the main branch.
10. Deploying the updated application to production.

New database schema changes should be introduced through additional Doctrine migrations.

Previously deployed migrations should normally remain unchanged.

Migration consolidation is an exceptional maintenance operation that requires explicit compatibility verification, database backups, and a controlled transition procedure.

## Project Status

**Active development**

The application is continuously maintained and expanded. Future improvements focus on new functionality, application security, code quality, automated testing, database maintainability, and user experience.

## Author

Developed and maintained by FireFennec.

- Website: https://foxfireworld.com
- Technical skills: https://foxfireworld.com/skills
- GitHub: https://github.com/FireFennec

## License

This project is proprietary. The source code is publicly available for portfolio and review purposes. No permission to redistribute or commercially use the project is granted unless explicitly authorized by the author.
