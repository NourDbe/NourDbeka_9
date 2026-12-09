Forsa — Job Board REST API

A secure RESTful Job Board API built with Laravel 13. Forsa connects companies with candidates and provides job publishing, job searching, candidate profiles, job applications, CV uploads, and application management.

Features

- Token-based authentication using Laravel Sanctum.
- Role-based access control: Admin, Company, Candidate.
- Company profiles and admin verification.
- Job posting management and job expiration.
- Candidate profiles and skills management.
- Job search and filtering.
- Job applications with controlled status transitions.
- Private CV uploads and file-scanning integration.
- Audit logging.
- Queued application notifications.
- Weekly company activity digests.
- Rate limiting and security headers.
- Automated feature and unit tests.

Technology Stack

Technology| Purpose
PHP 8.3+| Backend language
Laravel 13| Application framework
MySQL| Relational database
Laravel Sanctum| API authentication
Redis / Predis| Redis connectivity
Laravel Horizon| Redis queue monitoring
ClamAV| Antivirus integration
PHPUnit / Laravel Testing| Automated testing

Requirements

- PHP 8.3 or later.
- Composer.
- MySQL.
- Required PHP extensions for Laravel.
- Redis server for Redis-based queue processing and Horizon.
- ClamAV daemon for actual antivirus scanning.

Installation

1. Clone the repository

git clone https://github.com/NourDbe/NourDbeka_9.git
cd NourDbeka_9

2. Install dependencies

composer install

3. Configure environment

cp .env.example .env
php artisan key:generate

Update the ".env" file with your local database and service configuration.

Example:

APP_NAME=Forsa
APP_ENV=local
APP_DEBUG=true

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=forsa
DB_USERNAME=root
DB_PASSWORD=

QUEUE_CONNECTION=database
CACHE_STORE=database

REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379

CLAMAV_HOST=127.0.0.1
CLAMAV_PORT=3310
CLAMAV_TIMEOUT=10

Do not commit the real ".env" file or production credentials.

4. Create the database

Create a MySQL database named "forsa", or configure another database name in ".env".

Run migrations:

php artisan migrate

5. Start the application

php artisan serve

The API is available at:

http://127.0.0.1:8000

Queue, Redis, and Horizon

The project includes queued notification processing and Laravel Horizon integration.

Current default configuration

The default local configuration uses:

QUEUE_CONNECTION=database
CACHE_STORE=database

The database queue can be processed using:

php artisan queue:work database --queue=notifications

This worker processes queued notification jobs assigned to the "notifications" queue.

Redis configuration

Redis connectivity is configured through Predis:

REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379

Redis must be running before using Redis-backed queues or cache.

To use Redis for queues, configure:

QUEUE_CONNECTION=redis

Then clear cached configuration:

php artisan config:clear

Horizon

Laravel Horizon is installed and configured.

Install Horizon assets/configuration if setting up a fresh environment:

php artisan horizon:install

Check its status:

php artisan horizon:status

Start Horizon in a compatible Linux or Unix environment:

php artisan horizon

Platform note: Horizon requires PCNTL functionality. The development environment used for this project is Windows PHP without PCNTL, so Horizon runtime execution was not verified locally. Use a compatible Linux deployment environment to run Horizon.

Scheduled Commands

The application provides two scheduled commands:

Command| Purpose
"jobs:expire"| Expires published jobs whose application deadlines have passed.
"companies:weekly-digest"| Sends weekly activity summaries to companies.

Run commands manually:

php artisan jobs:expire
php artisan companies:weekly-digest

Run the Laravel scheduler locally:

php artisan schedule:work

For production, configure the system cron scheduler to execute Laravel's scheduler every minute:

* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1

Security Policies

Security Control| Implementation
Authentication| Laravel Sanctum
Authorization| Role-based policies
Login rate limit| 5 requests per minute, keyed by email and IP
Registration rate limit| 3 requests per minute, keyed by IP
CV upload validation| PDF MIME type and file signature validation
File scanning| ClamAV integration through INSTREAM protocol
Scan failure handling| Fail-closed: upload rejected if scanning fails
File storage| Private disk with generated UUID filenames
Mass assignment protection| Controlled model fillable attributes and validated requests
Audit logging| Records relevant actions and changes
Security headers| "nosniff", "DENY", strict referrer policy, permissions policy, private no-store
Application integrity| Foreign keys and unique database constraints

File Scanning Deployment Note

The application includes both basic PDF validation and a ClamAV scanner implementation.

The ClamAV daemon must be installed, configured, and running in the deployment environment. A configured host and port alone do not prove that antivirus scanning is operational.

API Authentication

Most protected endpoints require a Sanctum bearer token.

Example:

Authorization: Bearer YOUR_ACCESS_TOKEN
Accept: application/json

Testing

Run the complete test suite:

php artisan test

Run tests with coverage:

php artisan test --coverage

Run a specific test:

php artisan test --filter=HorizonAccessTest

Latest Verified Test Results

Metric| Result
Tests passed| 69
Assertions| 184
Overall line coverage| 71.7%

Selected Coverage

Component| Coverage
ApplicationStatusService| 92.5%
AttachmentService| 84.5%
BasicFileScanner| 80.0%
ClamAvFileScanner| 89.8%
JobSearchService| 100%
AttachmentPolicy| 81.3%
CompanyPolicy| 100%
JobApplicationPolicy| 94.4%
JobPostingPolicy| 100%
ExpireJobPostings| 100%
SendWeeklyCompanyDigest| 100%
HorizonServiceProvider| 100%

The specified Services, Operations, and Policies coverage target is at least 75%. Overall project coverage is reported separately.

Postman Collection

The "postman/" directory contains the API collection used to test core workflows and security scenarios.

The collection should include:

- Authentication and unauthorized access.
- Job posting and job searching.
- Candidate application submission.
- Application status management.
- Company verification authorization.
- Rate-limit exceeded scenarios.
- Rejected file upload scenarios.

Import the collection into Postman and configure the API base URL and authentication token as needed.

Project Structure

app/
  Contracts/
  Console/
  Enums/
  Events/
  Http/
    Controllers/
    Middleware/
    Requests/
    Resources/
  Listeners/
  Models/
  Notifications/
  Observers/
  Policies/
  Providers/
  Services/

bootstrap/
config/
database/
routes/
tests/
postman/
ANALYSIS.md
README.md

Documentation

See "ANALYSIS.md" (ANALYSIS.md) for:

- Security analysis.
- Role-based access control matrix.
- Entity Relationship Diagram.
- Business rules.
- Job posting lifecycle.
- Job application lifecycle.
- Architecture and design decisions.

Important Notes

- Never commit ".env", credentials, access tokens, or other secrets.
- The "vendor/" directory is installed through Composer and should not be committed.
- Redis connectivity, Horizon runtime, and ClamAV runtime are separate deployment concerns and must be verified independently.
- The project is an API backend; no frontend interface is included.


Repository: "NourDbeka_9" (https://github.com/NourDbe/NourDbeka_9)
