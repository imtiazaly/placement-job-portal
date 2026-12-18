# Placement Job Portal — Technical Design Document (TDD / RFC)

- **Task ID:** PK-FS-W1-02
- **Stack:** PHP 8.3+ (8.5.8), Laravel 13, Vue 3, Inertia.js, Tailwind CSS, MySQL 8.0 / SQLite (CI)
- **Status:** Draft for Review

---

## 1. Requirement Analysis (12 Core Modules)

### Priority Legend

- **Mandatory (MVP):** Core end-to-end hiring & application workflow required for Week 1–5 delivery.
- **Stretch:** Value-add enhancements scheduled for Week 6 or post-MVP if timeline permits.

| #   | Module                                    | Persona                      | User Story                                                                                                                                                                     | Priority                                                               |
| --- | ----------------------------------------- | ---------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ---------------------------------------------------------------------- |
| 1   | **Authentication & RBAC**                 | Candidate / Employer / Admin | As a user, I can register, log in, and access only routes/actions permitted for my role (`candidate`, `employer`, `admin`).                                                    | **Mandatory**                                                          |
| 2   | **Candidate Profile & Portfolio**         | Candidate                    | As a candidate, I can create and update my profile (headline, bio, experience, resume link/file, availability) so employers can evaluate me.                                   | **Mandatory**                                                          |
| 3   | **Company Profile Management**            | Employer                     | As an employer, I can create and manage my company profile (name, industry, website, verification status) before posting opportunities.                                        | **Mandatory**                                                          |
| 4   | **Skills Taxonomy**                       | Admin / Candidate / Employer | As an admin, I can manage a normalized `skills` catalog; candidates and employers can attach skills to profiles and opportunities.                                             | **Mandatory**                                                          |
| 5   | **Opportunity (Job) Management**          | Employer                     | As an employer, I can create, edit, publish, pause, and close job/internship opportunities with required skills and deadlines.                                                 | **Mandatory**                                                          |
| 6   | **Opportunity Search & Filtering**        | Candidate                    | As a candidate, I can search and filter active opportunities by keyword, location, job type, salary range, and required skills.                                                | **Mandatory**                                                          |
| 7   | **Candidate Talent Search**               | Employer                     | As an employer, I can search and filter discoverable candidates by skills, experience level, and availability.                                                                 | **Stretch**                                                            |
| 8   | **Application Submission**                | Candidate                    | As a candidate, I can apply to an open opportunity once (enforced at DB level) and view my submitted applications.                                                             | **Mandatory**                                                          |
| 9   | **Application Pipeline & History**        | Employer / Candidate         | As an employer, I can transition application statuses (`applied` → `shortlisted` → `interview` → `offered`/`rejected`) with an immutable audit trail visible to the candidate. | **Mandatory**                                                          |
| 10  | **Notifications (Async)**                 | Candidate / Employer         | As a user, I receive in-app (and queued email) notifications when my application status changes or a new application arrives.                                                  | **Mandatory**                                                          |
| 11  | **Activity & Audit Logs**                 | Admin                        | As an admin, I can inspect immutable `activity_logs` for critical actions (role changes, company verifications, opportunity moderation).                                       | **Stretch**                                                            |
| 12  | **Admin Moderation & Versioned REST API** | Admin / External Clients     | As an admin, I can verify companies, moderate flagged opportunities, and view portal metrics; external/SPA consumers can query `/api/v1` endpoints.                            | **Mandatory** (Moderation & API v1) / **Stretch** (Advanced Analytics) |

---

## 2. Database Design (3NF ERD & Indexing Strategy)

### 2.1 Entity-Relationship Diagram (Mermaid)

```mermaid
erDiagram
    users ||--o| candidate_profiles : "has one (candidate)"
    users ||--o{ companies : "owns (employer)"
    users ||--o{ applications : "submits (candidate)"
    users ||--o{ application_status_histories : "changes (changed_by)"
    users ||--o{ notifications : "receives"
    users ||--o{ activity_logs : "performs (actor)"

    companies ||--o{ opportunities : "posts"
    opportunities ||--o{ applications : "receives"
    opportunities ||--o{ opportunity_skill : "requires"
    skills ||--o{ opportunity_skill : "tagged in"

    candidate_profiles ||--o{ candidate_skill : "has"
    skills ||--o{ candidate_skill : "possessed by"

    applications ||--o{ application_status_histories : "tracks"

    users {
        bigint id PK
        string name
        string email UK
        string password
        enum role "candidate|employer|admin"
        timestamp email_verified_at
        timestamps created_updated
    }

    candidate_profiles {
        bigint id PK
        bigint user_id FK, UK
        string headline
        text bio
        tinyint experience_years
        string location
        string resume_url
        boolean is_open_to_work
        timestamps created_updated
    }

    companies {
        bigint id PK
        bigint owner_id FK "users.id"
        string name
        string slug UK
        string industry
        string website
        string location
        boolean is_verified
        timestamps created_updated
    }

    opportunities {
        bigint id PK
        bigint company_id FK
        string title
        string slug UK
        text description
        enum type "full_time|part_time|internship|contract"
        enum work_mode "onsite|remote|hybrid"
        string location
        int salary_min
        int salary_max
        enum status "draft|published|paused|closed"
        date deadline_at
        timestamps created_updated
    }

    skills {
        bigint id PK
        string name UK
        string slug UK
        timestamps created_updated
    }

    opportunity_skill {
        bigint opportunity_id PK, FK
        bigint skill_id PK, FK
        boolean is_required
    }

    candidate_skill {
        bigint candidate_profile_id PK, FK
        bigint skill_id PK, FK
        enum proficiency "beginner|intermediate|advanced"
    }

    applications {
        bigint id PK
        bigint opportunity_id FK, UK "UK(opportunity_id, candidate_id)"
        bigint candidate_id FK, UK "users.id"
        enum status "applied|shortlisted|interview|offered|rejected|withdrawn"
        text cover_note
        string resume_snapshot_url
        timestamps created_updated
    }

    application_status_histories {
        bigint id PK
        bigint application_id FK
        string from_status "nullable on initial apply"
        string to_status
        bigint changed_by FK "users.id"
        text note
        timestamp created_at "immutable, no updated_at"
    }

    notifications {
        uuid id PK
        bigint user_id FK
        string type
        json data
        timestamp read_at
        timestamp created_at
    }

    activity_logs {
        bigint id PK
        bigint actor_id FK "users.id, nullable"
        string action
        string subject_type
        bigint subject_id
        json metadata
        string ip_address
        timestamp created_at "immutable"
    }
```

### 2.2 Normalization & Key Constraints (3NF)

1. **1NF / 2NF / 3NF Compliance:**
    - Every table has an atomic primary key (`id` or composite PK on pivot tables).
    - No repeating skill columns; skills are normalized via `skills`, `opportunity_skill`, and `candidate_skill`.
    - Company attributes live in `companies`, not duplicated on `opportunities`.
    - Candidate profile attributes live in `candidate_profiles` (1:1 with `users` via `UNIQUE(user_id)`), keeping `users` strictly for authentication and RBAC.
2. **Duplicate Application Prevention (DB-Level):**
    - `applications` enforces `UNIQUE KEY uq_applications_opp_candidate (opportunity_id, candidate_id)` to eliminate double-apply race conditions.
3. **Immutable Audit Tables:**
    - `application_status_histories` and `activity_logs` are append-only (`created_at` only; no `updated_at`), with `ON DELETE CASCADE` on `application_id` and `ON DELETE SET NULL` / `RESTRICT` on actor references as appropriate.

### 2.3 Composite Indexing Strategy

| Table                          | Index Name                      | Columns                                         | Query Pattern Optimized                                                                |
| ------------------------------ | ------------------------------- | ----------------------------------------------- | -------------------------------------------------------------------------------------- |
| `opportunities`                | `idx_opp_filter`                | `(status, type, work_mode, created_at)`         | Candidate opportunity search & filtering (`published` jobs by type/mode, newest first) |
| `opportunities`                | `idx_opp_company_status`        | `(company_id, status, deadline_at)`             | Employer dashboard listing company jobs by status                                      |
| `candidate_profiles`           | `idx_cand_search`               | `(is_open_to_work, experience_years, location)` | Employer talent search filtering available candidates                                  |
| `opportunity_skill`            | `idx_opp_skill_rev`             | `(skill_id, opportunity_id)`                    | Reverse lookup: find all opportunities requiring a specific skill                      |
| `candidate_skill`              | `idx_cand_skill_rev`            | `(skill_id, candidate_profile_id)`              | Reverse lookup: find all candidates possessing a specific skill                        |
| `applications`                 | `uq_applications_opp_candidate` | `(opportunity_id, candidate_id)`                | Enforces single application per candidate per job + fast existence check               |
| `applications`                 | `idx_app_opp_status`            | `(opportunity_id, status, created_at)`          | Employer Kanban/pipeline view per opportunity                                          |
| `applications`                 | `idx_app_cand_status`           | `(candidate_id, status, created_at)`            | Candidate "My Applications" list filtered by status                                    |
| `application_status_histories` | `idx_hist_app_time`             | `(application_id, created_at)`                  | Chronological status timeline for an application                                       |
| `notifications`                | `idx_notif_user_unread`         | `(user_id, read_at, created_at)`                | Unread notification badge count & inbox feed                                           |
| `activity_logs`                | `idx_act_subject`               | `(subject_type, subject_id, created_at)`        | Admin audit trail lookup for a specific entity                                         |
