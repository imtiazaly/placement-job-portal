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
