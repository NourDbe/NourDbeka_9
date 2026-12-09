Forsa Job Board API — System Analysis

1. Project Overview

Forsa is a RESTful job board API built with Laravel. It connects companies with job candidates and provides secure job publishing, job applications, candidate profiles, CV attachments, and application management.

The system uses role-based authorization, Laravel Sanctum authentication, policies, request validation, audit logging, queued notifications, and file-scanning services.

Main User Roles

- Admin: Manages administrative operations, including company verification.
- Company: Manages its company-related job postings and receives application notifications.
- Candidate: Maintains a professional profile, searches for jobs, and submits applications.

---

2. Security Analysis

2.1 Security Risks in a Basic or Legacy Job Board

A job board without sufficient security controls may be exposed to the following risks:

Security Risk| Potential Impact| Forsa Mitigation
Broken authentication| Unauthorized access to accounts and protected resources| Laravel Sanctum authentication
Broken access control / IDOR| Users accessing or modifying other users' resources| Role-based policies and authorization checks
Mass assignment| Attackers modifying protected fields such as roles or statuses| Controlled model fillable attributes and validated requests
Brute-force attacks| Repeated login attempts and account compromise| Login rate limiting
Automated registration abuse| Spam accounts and service abuse| Registration rate limiting
Malicious file uploads| Uploading executable or harmful files disguised as documents| PDF validation, file signature checks, and ClamAV integration
Public CV exposure| Unauthorized access to candidate personal information| Private file storage and controlled attachment access
Sensitive response data leakage| Exposure of passwords, tokens, or internal fields| API resources and controlled response data
Unauthorized company verification| Fraudulent verification status changes| Admin-only authorization and audit logging
Untracked administrative actions| Difficulty investigating suspicious changes| Audit logs
Duplicate job applications| Repeated applications for the same position| Unique database constraint
Excessive API requests| Resource exhaustion and abuse| Rate limiting

2.2 Implemented Security Controls

Authentication and Authorization

- Laravel Sanctum is used for API token authentication.
- Protected API endpoints require authentication.
- The system defines three user roles: "admin", "company", and "candidate".
- Policies control access to job postings, applications, attachments, and company verification.
- Users must be authorized before performing protected operations.

Rate Limiting

- Login: 5 requests per minute, keyed by normalized email and IP address.
- Registration: 3 requests per minute, keyed by IP address.

File Upload Security

- CV uploads are restricted to PDF documents.
- MIME type and PDF file signature are validated.
- Uploaded files are scanned through the configured file-scanning service.
- ClamAV integration uses the INSTREAM protocol.
- If scanning fails, the upload is rejected (fail-closed behavior).
- Files are stored on the private disk using generated UUID filenames.
- Original filenames are sanitized and length-limited.
- If database attachment creation fails, the stored file is deleted.

Deployment note: ClamAV integration is implemented, but a running ClamAV daemon must be configured and verified in the deployment environment. Basic file validation is not a replacement for antivirus scanning.

Security Headers

The API middleware adds:

- "X-Content-Type-Options: nosniff"
- "X-Frame-Options: DENY"
- "Referrer-Policy: strict-origin-when-cross-origin"
- "Permissions-Policy: camera=(), microphone=(), geolocation=()"
- "Cache-Control: no-store, private"

Audit Logging

The audit log records relevant actions with:

- User ID, when available.
- Auditable model reference.
- Action name.
- Old and new values.
- IP address.
- Timestamps.

Database Integrity

- Foreign keys enforce relationships.
- Unique constraints prevent duplicate applications and duplicate skill associations.
- Cascading deletes are configured for dependent records where appropriate.
- Company and candidate profile records support soft deletion.

---

3. Role-Based Access Control Matrix

The following matrix describes the intended access boundaries enforced by authentication, policies, and application authorization.

Operation| Admin| Company| Candidate| Guest
Register / Login| Yes| Yes| Yes| Yes
Search published jobs| Yes| Yes| Yes| Public endpoint, if enabled
Manage own company profile| Administrative access| Yes| No| No
Create job postings| Administrative access| Yes| No| No
Update own company job postings| Yes| Yes| No| No
Manage candidate profile| Administrative access| No| Own profile| No
Submit job application| No| No| Yes| No
View/manage own applications| Administrative access| No| Yes| No
Manage applications for own jobs| Yes| Yes| No| No
Upload candidate CV| Authorized access| No| Yes| No
Download protected attachments| Policy-controlled| Policy-controlled| Policy-controlled| No
Verify companies| Yes| No| No| No
Access Horizon dashboard| Allowlisted access only| No| No| No

Authorization note: The matrix describes intended business permissions. Actual endpoint availability and ownership checks are enforced by the corresponding route middleware, policies, and controller logic.

---

4. Entity Relationship Diagram

The following diagram represents the main application entities and their database relationships.

erDiagram
    USERS {
        bigint id PK
        string name
        string role
        string email UK
        string password
        bigint company_id FK
        timestamp created_at
    }

    COMPANIES {
        bigint id PK
        string name
        string slug UK
        string email
        boolean is_verified
        timestamp deleted_at
    }

    CANDIDATE_PROFILES {
        bigint id PK
        bigint user_id FK
        string headline
        text bio
        int years_of_experience
        timestamp deleted_at
    }

    SKILLS {
        bigint id PK
        string name UK
        string slug UK
        string category
    }

    CANDIDATE_PROFILE_SKILL {
        bigint id PK
        bigint candidate_profile_id FK
        bigint skill_id FK
    }

    JOB_POSTINGS {
        bigint id PK
        bigint company_id FK
        string title
        string slug UK
        string employment_type
        string status
        date application_deadline
        timestamp deleted_at
    }

    JOB_POSTING_SKILL {
        bigint id PK
        bigint job_posting_id FK
        bigint skill_id FK
    }

    JOB_APPLICATIONS {
        bigint id PK
        bigint job_posting_id FK
        bigint candidate_profile_id FK
        string status
        timestamp applied_at
    }

    ATTACHMENTS {
        bigint id PK
        string attachable_type
        bigint attachable_id
        bigint uploaded_by FK
        string path
        string mime_type
    }

    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        string auditable_type
        bigint auditable_id
        string action
        json old_values
        json new_values
    }

    USERS ||--o| CANDIDATE_PROFILES : owns
    COMPANIES ||--o{ USERS : employs
    COMPANIES ||--o{ JOB_POSTINGS : publishes
    CANDIDATE_PROFILES ||--o{ JOB_APPLICATIONS : submits
    JOB_POSTINGS ||--o{ JOB_APPLICATIONS : receives
    CANDIDATE_PROFILES ||--o{ CANDIDATE_PROFILE_SKILL : has
    SKILLS ||--o{ CANDIDATE_PROFILE_SKILL : assigned_to
    JOB_POSTINGS ||--o{ JOB_POSTING_SKILL : requires
    SKILLS ||--o{ JOB_POSTING_SKILL : associated_with
    USERS ||--o{ AUDIT_LOGS : performs
    USERS ||--o{ ATTACHMENTS : uploads

Relationship Notes

- A company can have multiple users.
- A company can publish multiple job postings.
- A user can own one candidate profile.
- Candidate profiles and skills have a many-to-many relationship.
- Job postings and skills have a many-to-many relationship.
- A candidate profile can submit multiple applications.
- A job posting can receive multiple applications.
- A candidate can apply only once to the same job posting, enforced by a unique constraint.
- Attachments use a polymorphic relationship through "attachable_type" and "attachable_id".
- Audit logs use a polymorphic relationship to support tracking different model types.

---

5. Business Rules

5.1 User Management

1. Every user has a role.
2. The default role is "candidate".
3. Email addresses must be unique.
4. Company users are associated with a company through "company_id".
5. Candidate profiles are linked to users through a unique "user_id".

5.2 Company Management

1. Companies have unique names in slug form.
2. Company verification is represented by "is_verified".
3. Only administrators may perform company verification.
4. Verification changes are recorded for auditing.
5. Company records support soft deletion.

5.3 Job Posting Management

1. Each job posting belongs to one company.
2. Each job posting has a unique slug.
3. New job postings default to "draft".
4. Only authorized company users may manage their company's postings.
5. Job postings can be associated with multiple skills.
6. Salary values and currency are stored separately.
7. Job postings support soft deletion.
8. Published postings with past application deadlines are eligible for expiration by the scheduled command.

5.4 Job Application Management

1. Only candidates can submit job applications.
2. An application belongs to one job posting and one candidate profile.
3. The default application status is "submitted".
4. A candidate cannot apply more than once to the same job posting.
5. Applications have an "applied_at" timestamp.
6. Application status changes must pass authorization and validation.
7. A successful application submission dispatches a notification event.
8. The notification listener is queued for asynchronous processing.

5.5 CV and Attachment Management

1. CV uploads must satisfy the PDF validation rules.
2. Files must pass the configured security scanner.
3. Files are stored on a private disk.
4. Generated filenames are used instead of trusting client-provided filenames.
5. Attachment metadata is stored in the database.
6. Access to attachments is controlled through authorization policies.

5.6 Notifications and Scheduled Operations

1. Companies receive notifications when candidates apply to their jobs.
2. Weekly company digests summarize published jobs and new applications.
3. Expired published jobs are updated by the "jobs:expire" command.
4. The weekly digest is processed by "companies:weekly-digest".
5. Queued notifications require an active queue worker.
6. Horizon is provided for monitoring Redis queues when deployed in a compatible runtime environment.

---

6. Job Posting Status Lifecycle

The job posting status is represented by the "JobStatus" enum.

Status| Description
"draft"| Job posting is being prepared and is not published.
"published"| Job posting is publicly available and can receive applications while eligible.
"closed"| Company has closed the job posting.
"expired"| Job posting has passed its application deadline.

Expiration Rule

The "jobs:expire" command:

- Selects published job postings.
- Requires a non-null application deadline.
- Selects deadlines earlier than the current date.
- Changes the status to "expired".
- Does not change draft or closed postings.

---

7. Job Application Status Lifecycle

Application status is represented by the "ApplicationStatus" enum.

Status| Description
"submitted"| Application has been successfully submitted.
"reviewing"| Application is being reviewed.
"shortlisted"| Candidate has been shortlisted.
"rejected"| Application has been rejected.
"accepted"| Application has been accepted.

Status changes are subject to authorization and validation rules.

---

8. Architecture and Design Decisions

The application follows a layered Laravel architecture:

- Controllers: Handle HTTP requests and API responses.
- Form Requests: Validate incoming request data.
- Policies: Enforce resource-level authorization.
- Services: Encapsulate business operations such as application status changes, file uploads, file scanning, and job searching.
- Events and Listeners: Decouple application submission from notification processing.
- Observers: Handle model lifecycle behavior.
- Notifications: Deliver application and weekly digest messages.
- Enums: Represent controlled role, employment, job, and application status values.
- API Resources: Control response serialization.
- Database constraints: Protect data integrity.
- Cache and queue infrastructure: Support scalable background processing.

---

9. Testing and Quality Assurance

The project includes automated tests for:

- Authentication and authorization.
- Company verification.
- Job posting and application workflows.
- Application notification dispatching.
- File validation and scanning.
- Rate limiting.
- Security headers.
- Scheduled commands.
- Horizon access authorization.
- Services and policies.

Latest verified test result:

- 69 tests passed
- 184 assertions
- Overall line coverage: 71.7%

The required 75% target for the specified Services, Operations, and Policies areas is met by the reported individual coverage values. Overall project coverage is reported separately.

Selected Coverage Results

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
