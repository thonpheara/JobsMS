# 💼 JobMS — Job & Internship Management System

[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net)
[![REST API](https://img.shields.io/badge/REST_API-Laravel_Sanctum-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com/docs/sanctum)
[![Mobile](https://img.shields.io/badge/Mobile-Android_Retrofit_Ready-3DDC84?style=for-the-badge&logo=android&logoColor=white)](https://developer.android.com)
[![WebSockets](https://img.shields.io/badge/WebSockets-Laravel_Reverb-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com/docs/reverb)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4.3-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![Alpine.js](https://img.shields.io/badge/Alpine.js-3.x-8BC0D0?style=for-the-badge&logo=alpinedotjs&logoColor=white)](https://alpinejs.dev)
[![Vite](https://img.shields.io/badge/Vite-7.x-646CFF?style=for-the-badge&logo=vite&logoColor=white)](https://vitejs.dev)
[![MySQL](https://img.shields.io/badge/MySQL-8.x-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com)
[![Tests](https://img.shields.io/badge/Tests-170%20Passed%20(1088%20assertions)-success?style=for-the-badge&logo=checkmarx&logoColor=white)](https://github.com/thonpheara/InternshipMS)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg?style=for-the-badge)](https://opensource.org/licenses/MIT)

**JobMS (Job & Internship Management System)** is an enterprise-grade full-stack platform and REST API backend built with **Laravel 12**, **Laravel Sanctum**, **Laravel Reverb WebSockets**, **Tailwind CSS v4**, **Alpine.js**, **Chart.js**, and **Vite 7**. It provides a unified ecosystem bridging university students, employer companies, and university administrators to streamline job & internship discovery, candidate applications, corporate verification, job vacancy moderation, interview scheduling, real-time bidirectional messaging, instant in-app alerts, SMTP password recovery, hiring & placement reporting, and institutional analytics.

The platform serves **three distinct roles** across Web and Mobile:
1. **🎓 Student:** Full Web Portal + Android Mobile REST API (`Laravel Sanctum`).
2. **🏢 Host Company:** Full Web Portal + Android Mobile REST API (`Laravel Sanctum`).
3. **🛡️ University Administrator:** **Web Portal ONLY** (all Admin moderation, user CRUD, analytics, and audit reporting run exclusively on the Web Portal — there is **no Admin Android API**).

🔗 **GitHub Repository:** [https://github.com/thonpheara/InternshipMS.git](https://github.com/thonpheara/InternshipMS.git)

---

## 📋 Table of Contents
- [🧭 Platform Access Overview](#-platform-access-overview)
- [✨ Key Features & Role Portals](#-key-features--role-portals)
  - [🎓 Student Portal](#-student-portal)
  - [🏢 Host Company Portal](#-host-company-portal)
  - [🛡️ University Administrator Portal (Web Only)](#-university-administrator-portal-web-only)
  - [🔔 Universal Real-Time In-App Notification System](#-universal-real-time-in-app-notification-system)
- [📱 Android Mobile REST API Suite](#-android-mobile-rest-api-suite)
  - [Authentication & Token Lifecycle](#authentication--token-lifecycle)
  - [Standardized JSON Response Format](#standardized-json-response-format)
  - [API Endpoints Reference](#api-endpoints-reference)
  - [Sample cURL & Retrofit Requests](#sample-curl--retrofit-requests)
- [🏗️ System Architecture & Workflow](#-system-architecture--workflow)
  - [1. High-Level Architectural Diagram](#1-high-level-architectural-diagram)
  - [2. End-to-End Business Process Sequence](#2-end-to-end-business-process-sequence)
  - [3. Role-Based Access Control (RBAC) Matrix](#3-role-based-access-control-rbac-matrix)
  - [4. Layered Architectural Breakdown](#4-layered-architectural-breakdown)
- [💻 System Requirements](#-system-requirements)
- [🚀 Step-by-Step Installation & Setup](#-step-by-step-installation--setup)
- [🔐 Security & Environment Configuration](#-security--environment-configuration)
- [🏃 Running the Application Locally](#-running-the-application-locally)
- [📱 Android Emulator & Mobile Network Configuration](#-android-emulator--mobile-network-configuration)
- [🚢 Production Deployment Checklist](#-production-deployment-checklist)
- [🧪 Running Automated Tests](#-running-automated-tests)
- [🔑 Default Login Credentials & Access](#-default-login-credentials--access)
- [📂 Project Directory Structure](#-project-directory-structure)
- [🔄 Updating the Project After Changes](#-updating-the-project-after-changes)
- [🛠️ Useful Commands & Troubleshooting](#️-useful-commands--troubleshooting)
- [📄 License](#-license)

---

## 🧭 Platform Access Overview

| Role | Web Portal (`routes/web.php`) | Android Mobile API (`routes/api.php`) | Authentication Mechanism |
| :--- | :---: | :---: | :--- |
| **🎓 Student** | ✅ Full Access | ✅ Full Access (`/api/student/*`, `/api/conversations/*`, `/api/notifications/*`) | Session Cookie (Web) / Sanctum Bearer Token (Mobile) |
| **🏢 Host Company** | ✅ Full Access | ✅ Full Access (`/api/company/*`, `/api/conversations/*`, `/api/notifications/*`) | Session Cookie (Web) / Sanctum Bearer Token (Mobile) |
| **🛡️ University Admin** | ✅ Full Access | ❌ **No Mobile API** (Web Portal Only) | Session Cookie + `auth` & `role:admin` Middleware |

---

## ✨ Key Features & Role Portals

### 🎓 Student Portal
- **💼 Unified University Career & Internship Portal (Find Job + Internship):** Full support for discovering both 🎓 **Internships** (with defined duration in weeks) and 💼 **Full-Time, Part-Time, and Contract Jobs** with salary ranges and experience levels (*No Experience*, *Entry Level*, *Junior*, *Mid-Level*).
- **⚡ Advanced Multi-Filter & Search Engine:** Filter opportunities dynamically by:
  - **Opportunity Type Tabs:** *All Opportunities*, *Internships*, *All Jobs*, *Full-Time*, *Part-Time*, *Contract* with dynamic counts.
  - **Keywords & Location:** Full-text search across position title, role description, company name, requirements, and target location.
  - **Work Mode (Modality):** *On-Site*, *Remote*, *Hybrid*.
  - **Experience Level:** *No Experience*, *Entry Level*, *Junior*, *Mid Level*.
  - **Salary Range:** Minimum (`salary_min`) and maximum (`salary_max`) compensation brackets.
  - **Date Posted:** Posted within *24 Hours*, *Past 7 Days*, or *Past 30 Days*.
  - **Verified Employers Only:** Filter to display only opportunities from university-verified corporate partners.
  - **Sorting:** *Newest*, *Impending Deadline*, *Salary (High to Low)*, *Salary (Low to High)*.
- **❤️ Saved Jobs & Bookmarks System:** Bookmark vacancies with zero page reload using Alpine.js AJAX and manage saved opportunities in a dedicated `/student/bookmarks` interface with real-time sidebar count badges.
- **✨ Smart Recommendation Engine:** Dynamic matching algorithm (`InternshipPost::recommendedFor($student)`) matching student degree major and technical skills against job requirements with relevance scoring, **Deadline Countdown** badges (*Closes Today*, *X days left*), Opportunity Type & Work Mode chips, and visual **Smart Match** badges.
- **📊 Enhanced Student Dashboard (`/student/dashboard`):** Includes **Career Readiness** completeness bar, **Upcoming Interview Invitations** banner (automatically filtering out past, completed, cancelled, and terminal-application interviews, sorted soonest first and capped at the **2** nearest upcoming interviews with *Confirm Attendance*, *Reschedule*, and *Join Call* actions), clickable KPI summary cards, one-click AJAX bookmarking on recommended jobs, and mini 5-step application progress bars.
- **🎁 Job Offer Acceptance Workflow (`/student/applications`):** Students can inspect structured job offers (*salary*, *start date*, *expiry date*, *notes*) and directly **Accept** or **Decline** (with optional decline reason) on Web & Mobile API, automatically notifying the employer and closing full-slot listings upon acceptance.
- **📋 Filterable My Applications (`/student/applications`):** Status filter tabs (*All*, *In Review*, *Interviews*, *Action Needed*, *Accepted*, *Rejected / Withdrawn*) with live counts, search by role/company, application-level interview confirm/reschedule fallback, and conditional pagination.
- **Application Submission & Tailored Resumes:** Apply with statement of intent and choose between using default profile resume or attaching a **custom tailored CV** specific to that job vacancy.
- **👁️ Application Submission & Cover Letter Preview Modal:** In-app inspection modal to review submitted cover letters (with word counter and one-click copy), view embedded PDF resumes in an interactive reader, and read recruiter feedback without page redirects.
- **Application Progress Timeline:** Interactive 5-step visual progress bar component (`<x-application-timeline />`) tracking each application from *Applied* ➔ *Under Review* ➔ *Shortlisted* ➔ *Interviewed* ➔ *Accepted*, with dedicated banners for *Withdrawn* and *Rejected* states.
- **↺ Self-Service Application Withdrawal:** Students can withdraw active pending applications with an animated Alpine.js confirmation modal, automatically notifying host employers and preventing accidental duplicate entries while allowing future re-applications.
- **🏢 Company Public Profile Pages (`/student/companies/{id}`):** Dedicated public host organization profiles featuring company cover banner (`cover_url`), logo, sector, headquarters, accreditation badges, and an active vacancy catalog.
- **Dedicated Resume Management:** Upload and manage personal PDF resumes with direct browser-native previewing, downloading, and isolated file deletion (`storage/app/resumes/{student_id}/`).
- **⚡ Real-Time Direct Messaging (Laravel Reverb & Echo):** Instant peer-to-peer messaging with recruiters powered by WebSockets. Instant asynchronous sending (zero page reload), auto-scrolling, live message bubble streaming, and real-time conversation list updates.
- **Profile Picture, Completeness & Recruiter Preview (`/student/profile`):** Live avatar preview, **Profile Completeness %** progress bar with missing-field jump chips, interactive **Skill Tag Chips** with quick suggestions, **Preview as Recruiter** modal, bio character counter, and password strength meter.
- **Academic Profile Configuration:** Manage university student ID, major, department, cumulative GPA, key technical skills, and biographical details.
- **Account Security & Password Management:** Dedicated "Security & Password" tab to change password securely with current password verification, confirmation checks, and eye toggle visibility.
- **⚡ Instant In-App Alerts & Toasts:** Real-time bell notifications and floating interactive toast popups whenever an employer reviews an application, advances status, or sends a message.

### 🏢 Host Company Portal
- **Corporate Registration & Verification:** Self-service company onboarding with profile submission (industry, location, website, hiring contact person, logo) submitted for administrator verification.
- **💼 Multi-Opportunity Publishing (Internships & Jobs):** Flexible vacancy editor allowing employers to publish:
  - **🎓 Internships:** Requires duration in weeks and discloses optional monthly stipend.
  - **💼 Jobs (Full-Time, Part-Time, Contract):** Eliminates rigid duration requirements, specifies experience level (*No Experience / Fresh Graduate*, *Entry Level*, *Junior*, *Mid-Level*), and defines compensation ranges ($min - $max/month).
- **Enhanced Executive Dashboard:**
  - **4 Key KPI Metrics:** Active Approved Posts, Total Vacancies, Total Applicants, and Pending Action count.
  - **Interactive Recruitment Pipeline Board:** Proportional progress bars breakdown across *Pending Review*, *Shortlisted*, *Interviewing*, *Accepted / Placed*, and *Not Selected*.
  - **Quick Applicant Review Drawer:** Instant access to the latest 10 applicants with direct links to student resumes and status modification.
- **Internship Vacancy Publishing:** Create and edit job postings detailing descriptions, requirements, stipend disclosure, available positions, and application deadlines (held in a moderation queue for university approval).
- **Interactive Kanban Pipeline Board View (Feature 2.1):**
  - **Dynamic Stage Columns:** 6-column workflow (*Applied* ➔ *Under Review* ➔ *Shortlisted* ➔ *Interviewed* ➔ *Accepted* ➔ *Rejected*) with stage color badges, dynamic candidate counts, and empty drop-zone indicators.
  - **Native HTML5 Drag-and-Drop:** Intuitive card dragging across hiring columns triggering asynchronous `PATCH /company/applicants/{id}` status updates via Alpine.js and `fetch()`.
  - **Optimistic UI with Automatic Rollback:** Instant visual card migration on drop with automated error rollback and floating toast alerts upon server validation or network exceptions.
  - **Dual Mode Switcher:** Seamless one-click toggling between **Kanban Board** (`[ 📋 Kanban Board ]`) and the paginated **Table List** (`[ ☰ Table List ]`) with client-side preference persistence in `localStorage`.
  - **Rich Candidate Cards:** Shows candidate photo/initials, degree major, GPA badge, skills tags, cover letter preview, recruiter notes, quick-action resume preview/download buttons, live chat link, and modal editor.
  - **Withdrawn Application Protection:** Dedicated notification banner and non-draggable locked states for withdrawn candidates preventing improper status modification.
- **📑 Post Duplicate / Clone Feature (Feature 2.2):** One-click vacancy cloning directly from the listings table (`POST /company/posts/{id}/duplicate` & `POST /api/company/posts/{id}/duplicate`). Duplicates the full position schema (category, description, requirements, stipend, slots, duration) as a `draft` with automatic `(Copy)` title suffix and redirects immediately into the edit modal for quick adjustments.
- **📝 Post Status — Draft Mode & Review Workflow (Feature 2.3):**
  - **Dual Creation Actions:** Modal offers explicit **"Save as Draft"** (`action=draft`) and **"Submit for Review"** (`action=submit`) buttons.
  - **Isolated Draft State:** Draft listings remain completely private to the host company, bypassing the administrator moderation queue and student searches.
  - **One-Click Draft Submission:** Dedicated green **"Submit"** quick-action in the listings table (`POST /company/posts/{id}/submit` & `POST /api/company/posts/{id}/submit`) and edit modal allows instant transition from `draft` to `pending_approval` with automated administrator notifications.
- **Applicant Review Pipeline Board (Feature 2.1):** Multi-stage column-based Kanban tracking board with HTML5 drag-and-drop optimistic status updates, dual-view toggle (*Kanban Board* vs *Table List*), and state persistence.
- **🗓️ Candidate Interview Scheduling & Auto-Advance (Feature 2.4):**
  - **Company Scheduling Modal:** Recruiter selects meeting format (**Online Video** with Google Meet/Zoom link or **In-Person** office location), local date/time, and preparation instructions. Scheduling an interview automatically advances early stages (`pending`, `applied`, `under_review`, `reviewed`, `shortlisted`) to `interviewed`.
  - **Dual Notification Dispatch:** Triggers in-app notification, real-time WebSocket broadcast, and formatted notification emails (`MailMessage`).
  - **Student Response Workflow:** Student can **"Confirm Attendance"** or **"Request Reschedule"** with explanation.
  - **Multi-Channel Message Visibility:** Reschedule reasons are prominently displayed on Kanban cards, in Table rows, inside the Schedule modal, in notifications, and automatically injected into the direct Chat conversation thread.
- **📊 Recruitment Intelligence & Analytics Engine (Feature 2.5):**
  - **Applications per Job Listing (Bar Chart):** Interactive Chart.js bar chart comparing student application volume across the company's **Top 5 Vacancy Posts** with custom tooltips, integer Cartesian axes, and clean empty states.
  - **Candidacy Outcomes Breakdown (Donut Chart):** Interactive donut chart showing proportional distribution across hiring pipeline stages (*Applied*, *Shortlisted / Interview*, *Accepted*, *Rejected*) with center KPI metric (**Total Applicants** + **Placement Rate % Placed**) and 2x2 categorical breakdown legend.
  - **Android REST API Analytics Payload:** The `/api/company/dashboard` endpoint provides structured `analytics.top_posts` and `analytics.status_distribution` payloads for native mobile charting.
- **📅 Dedicated Interview Management Portal (`/company/interviews`):** Centralized interview hub with 4 KPI cards (*Total*, *Today*, *Upcoming*, *Reschedule Requests*), status tabs, custom Alpine.js filters (*Job Listing*, *Meeting Format*, *Search*), custom Calendar & Time Picker dropdowns, 1-click *Reschedule / Update*, and *Post-Interview Evaluation* (*Mark Completed* / *Cancel*).
- **📋 Enhanced Jobs & Internship Management (`/company/posts`):** Custom *Work Mode* and *Sort* dropdowns (*Newest*, *Most Applicants*, *Closing Soon*), **Filled Slots Progress Bar** (`Hired / Slots`), **Job Detail Preview Modal**, and **1-Click Close / Reopen** toggle (`POST /company/posts/{id}/toggle-close`).
- **💬 Upgraded Candidate Messaging (`/company/messages`):** Stage filter pills (*All*, *Unread*, *Interviewing*, *Hired*), **Quick Stage Changer** dropdown in chat header, **Pinned Interview Context Banner** with direct video call link, date dividers, auto-linked URLs, and one-click Quick Reply templates (*Send Interview Details*, *Send Offer*).
- **🏢 Upgraded Company Profile (`/company/profile`):** Dynamic verification status alerts (*Pending* / *Rejected* with admin feedback), **Profile Completeness Progress Bar** with missing-field jump chips, **Editable Account Login Email**, **Live Logo & Cover Banner Previews** (`cover_path`, `cover_url`), **Student Public View Preview Modal**, custom **Industry Sector Dropdown**, character counter, and password strength meter.
- **👤 Candidate Profile Inspection (`/company/students/{student}`):** Dedicated recruiter-facing candidate profile view accessible from *Applicants*, *Interviews*, *Messages*, and *Hiring Reports*, displaying academic credentials, GPA, skills, bio, resume link, and application history.
- **📊 Company Hiring Reports (`/company/reports`):** Unified Admin-style table card with auto-submit inline filters (*Job Listing*, *Status* including *Offer Sent* & *Offer Declined*, *From/To Date* calendar pickers, and *Search*), live filtered & clickable KPI cards, pagination (`15/page`), filter-aware **UTF-8 CSV Export** (with Offer Salary & Start Date), and **Print / Save PDF** view (including Interview & Offer columns).
- **🔔 Smart Role-Aware Sidebar Badges:** Real-time sidebar status pills and pending counters across all 3 portals — Admin (*Pending Companies*, *Pending Job Approvals*), Company (*Rejected/Pending Jobs*, *New Applicants*, *Reschedule Requests*, *Verification Badge*), and Student (*Unconfirmed Interview Invitations*).
- **⚡ Real-Time Candidate Chat (WebSockets):** Seamless live messaging channel with applicants featuring instant message dispatch, live incoming chat bubbles, and auto-updated unread counts.
- **Company Security & Password Management:** Dedicated "Security & Password" tab for recruiter password changes with authentication validation and visibility toggles.
- **⚡ Instant In-App Alerts:** Real-time WebSocket notifications when students submit applications or when administrators verify corporate accounts and approve job listings.

### 🛡️ University Administrator Portal (Web Only)
> [!NOTE]
> All University Administrator operations (company verification, job moderation, user CRUD, and institutional placement reports) are **Web Portal ONLY** (`routes/web.php` protected by `auth` and `role:admin`). There is **no Admin Android API**.

- **Executive KPI Dashboard (`/admin/dashboard`):**
  - **4 Clickable KPI Cards:** `Total Accounts` (with active count), `Students`, `Companies` (with pending review badge), and `Confirmed Placements` — each drilling directly into its filtered management view.
  - **Monthly Application & Placement Trends (Bar Chart):** Interactive monthly Chart.js bar chart grouping applications accurately by `applied_at` (with `created_at` fallback) vs. accepted placements, featuring a JobMS emerald segmented pill switcher (`This Year` | `Last Year`).
  - **Application Outcomes Breakdown (Donut Chart):** Interactive donut chart with center KPI (**Total Applications** + **% Placed**) and 4 clickable legend cards (`Accepted`, `In Review`, `Interviewed`, `Rejected / Withdrawn`) linking directly to filtered placement reports.
  - **Live Pending Moderation Queue:** Dedicated 2-column queue below the charts displaying the latest **Pending Companies** and **Pending Job Posts** directly from the database with one-click `Review` links (automatically hidden when all queues are clear).
- **Companies Verification Queue (`/admin/companies`):** Unified card with segmented status tabs, integrated search, pagination, Company Detail & Reject Reason modals, safe website URL validation, 3-state verification notifications, and automatic closing of active job posts when a company's verification is revoked.
- **Job Posts Moderation Queue (`/admin/approvals`):** Review, approve, reject, close, re-approve, or revert employer job postings with pagination, live counts, unverified-company guards, and Job Detail & Reject modals.
- **User Management (`/admin/users`):** Complete CRUD for Student and Company accounts with modal-based creation/editing/inspection, quick active/suspended status toggle (`PATCH /admin/users/{user}/toggle-status`), authenticated admin resume download (`GET /admin/users/{user}/resume`), password generator, unique `student_id_number` validation, Sanctum token revocation on deactivate/delete/password-reset, automatic closing of company posts on delete, and self-delete admin protection.
- **Placement & Outcome Reports (`/admin/reports`, `/admin/reports/print`):**
  - Dynamic filtered KPI summary cards reflecting the active filters (*Status* including *Offer Sent*, *Offer Declined*, & *Withdrawn*, *Company*, *Department/Major*, *Academic Year*, and *Student/Email Search*) with pagination.
  - One-click **UTF-8 CSV Spreadsheet Export** (`/admin/reports/export-csv`) with memory-safe `chunk(500)` streaming, **CSV formula injection protection**, leading-zero phone preservation for Excel, filter-aware `jobms_placement_report_*` filenames, full Job & Internship columns (*Location*, *Opportunity Type*, *Experience Level*, *Duration*, *Stipend / Salary Min & Max*), and live record count / empty-state button UX.
  - **Formal Academic Audit Print / PDF Report** (`/admin/reports/print`) featuring the **JobMS** brand letterhead & emerald double divider, `Official Job & Internship Placement Report` title, `JMS-REP-*` Document ID, **Portrait / Landscape** toggle, `Asia/Phnom_Penh` timezone formatting, A4 `@media print` page-break protection, summary `<tfoot>` with average stipend, and symmetrical signature blocks pre-filled with the logged-in administrator's name.
- **💾 System Backups & Recovery Console (`/admin/backups`):**
  - Powered by **`spatie/laravel-backup`** + `BackupService` for Windows (WAMP/XAMPP) and Linux environments (`mysqldump` + pure-PHP fallback).
  - Supports **Full Backup** (MySQL Database + Uploaded Resumes/Logos/Files) and **Database Only** backups, with daily scheduled backups (`01:00` AM `Asia/Phnom_Penh`) & 30-day retention cleanup (`01:30` AM) via `routes/console.php`.
  - Secure private archive listing (`storage/app/private/backups/`), download, cleanup, deletion, and password-confirmed scoped **Restore** (*Full*, *Database Only*, *Files Only*) with **Zip-Slip path traversal protection**.
- **Admin Profile & Security (`/admin/profile`):** Sticky profile summary card, live avatar preview, database-driven account status & timestamps, full-width password update form with live strength meter (shown while typing), and automatic Sanctum token revocation + session regeneration on password change.
- **Unified Topbar & Sidebar Navigation:** Clean calendar date display, synchronized role labels (`Student`, `Company`, `Administrator`), real-time sidebar pending counters, and topbar quick-navigation menu.

### 🔔 Universal Real-Time In-App Notification System
- **WebSocket Push Engine (Laravel Reverb):** Instant notifications broadcasted via private user channels (`App.Models.User.{id}`) using `ShouldBroadcastNow`.
- **Dynamic Bell Counter & Ping Animation:** Live badge counter increments (+1) with glowing ping animation without requiring page reloads.
- **Interactive Floating Toast Alerts:** Sleek floating toast popups on the bottom-right corner of the screen containing title, message snippet, and direct action link.
- **Deep-Linked Redirection:** Clicking any notification marks it as read and automatically navigates the user directly to the relevant resource (e.g. specific application, applicant pipeline, company verification page, or job post).
- **Quick Notification Actions:** Single-click "Mark All as Read", individual notification deletion, and "Clear All Notifications".
- **Cross-Workflow Event Triggers:**
  - *Company Registration* ➔ Admin receives pending verification alert.
  - *Admin Verifies/Rejects Company* ➔ Company receives status outcome alert.
  - *New Job Post Submitted* ➔ Admin receives moderation alert.
  - *Admin Approves/Rejects Job Post* ➔ Company receives posting decision alert.
  - *Student Applies to Internship* ➔ Host Company receives application alert.
  - *Company Updates Candidate Status* ➔ Student receives application status alert.
  - *Direct Message Sent* ➔ Recipient receives instant message notification alert.

---

## 📱 Android Mobile REST API Suite

The system includes a dedicated, production-ready REST API built with **Laravel Sanctum** specifically engineered for mobile client consumption (Android Native with Kotlin / Java, Retrofit 2, OkHttp, or Jetpack Compose).

> [!IMPORTANT]
> **API Scope:** The Android REST API (`routes/api.php`) supports **🎓 Student** and **🏢 Host Company** roles only. **University Administrator** accounts authenticate and operate exclusively through the **Web Portal** — no Admin mobile authentication or Admin API endpoints exist.

### Authentication & Token Lifecycle
- Uses **Personal Access Tokens** (`Bearer <token>`).
- Client passes `device_name` upon authentication (e.g. `Android Samsung A54`).
- Secure token revocation upon logout (`$user->tokens()->delete()`).
- Protected by `auth:sanctum` and role-based middleware (`role:student`, `role:company`).

### Standardized JSON Response Format
All API endpoints return a predictable, strongly-typed JSON envelope:

#### Success Response (`200 OK` / `201 Created`):
```json
{
  "success": true,
  "message": "Operation completed successfully.",
  "data": { ... }
}
```

#### Error Response (`400 Bad Request` / `401 Unauthorized` / `422 Unprocessable`):
```json
{
  "success": false,
  "message": "Validation failed.",
  "errors": {
    "email": ["The email has already been taken."]
  }
}
```

### API Endpoints Reference

| HTTP Method | Route Endpoint | Middleware / Auth | Description |
| :--- | :--- | :--- | :--- |
| **`POST`** | `/api/auth/login` | Public | Authenticate student or company & issue Sanctum Bearer token |
| **`POST`** | `/api/auth/google` | Public | Authenticate or register student/company via Google ID token (Credential Manager) |
| **`POST`** | `/api/auth/register` | Public | Self-service registration for students or companies |
| **`POST`** | `/api/auth/forgot-password` | Public | Send password reset email link via configured SMTP mailer |
| **`POST`** | `/api/auth/reset-password` | Public | Reset password with token and revoke existing access tokens |
| **`GET`** | `/api/auth/me` | `auth:sanctum` | Retrieve authenticated user profile, role, avatar, and metadata |
| **`POST`** | `/api/auth/logout` | `auth:sanctum` | Invalidate and revoke current access token |
| **`PUT`** | `/api/auth/password` | `auth:sanctum` | Set initial password (for Google-only accounts) or change password |
| **`POST`** | `/api/auth/avatar` | `auth:sanctum` | Upload and set profile avatar image |
| **`DELETE`**| `/api/auth/avatar` | `auth:sanctum` | Remove user profile avatar image |
| **`GET`** | `/api/student/dashboard` | `role:student` | Student KPI stats, recent applications, & smart recommendations |
| **`GET`** | `/api/student/profile` | `role:student` | Get student academic details (major, GPA, skills, resume) |
| **`POST`** | `/api/student/profile` | `role:student` | Update student profile information |
| **`POST`** | `/api/student/resume` | `role:student` | Upload student PDF resume file |
| **`DELETE`**| `/api/student/resume` | `role:student` | Delete current student PDF resume |
| **`GET`** | `/api/student/posts` | `role:student` | Search & filter opportunities (`opportunity_type`: `internship`\|`job`\|`full_time`\|`part_time`\|`contract`, `experience_level`, `type`, `location`, `salary_min`, `salary_max`, `date_posted`, `verified_only`, `sort`) |
| **`GET`** | `/api/student/posts/{id}`| `role:student` | Inspect individual opportunity details, company profile & bookmark flag |
| **`POST`** | `/api/student/posts/{id}/apply` | `role:student` | Apply to vacancy with cover letter & tailored resume (supports re-applying) |
| **`POST`** | `/api/student/posts/{id}/bookmark` | `role:student` | Toggle saved job bookmark on an opportunity (returns boolean) |
| **`GET`** | `/api/student/bookmarks` | `role:student` | List all bookmarked/saved opportunities for the authenticated student |
| **`GET`** | `/api/student/applications` | `role:student` | List all submitted student applications and review stages |
| **`GET`** | `/api/student/applications/{id}` | `role:student` | Detailed application status tracker (review feedback, timeline) |
| **`POST`** | `/api/student/applications/{id}/withdraw` | `role:student` | Self-service application withdrawal (pending review only) |
| **`POST`** | `/api/student/applications/{id}/offer/accept` | `role:student` | Student accepts a pending job offer (auto-closes full-slot posts) |
| **`POST`** | `/api/student/applications/{id}/offer/decline` | `role:student` | Student declines a pending job offer with optional reason |
| **`POST`** | `/api/student/applications/{id}/interview/confirm` | `role:student` | Fallback interview confirmation by application ID |
| **`POST`** | `/api/student/applications/{id}/interview/reschedule` | `role:student` | Fallback interview reschedule request by application ID |
| **`GET`** | `/api/student/companies/{id}` | `role:student` | View host company public profile (`cover_url`, `logo_url`, verification badge) & active vacancies |
| **`GET`** | `/api/company/dashboard` | `role:company` | Employer dashboard stats, vacancy counts, and pipeline summary |
| **`GET`** | `/api/company/profile` | `role:company` | Get host employer corporate profile details (`active_posts_count`, `completeness_percent`, `cover_url`) |
| **`POST`** | `/api/company/profile` | `role:company` | Update company description, website, contact, logo (`logo`), and cover banner (`cover`) |
| **`GET`** | `/api/company/posts` | `role:company` | List company vacancies with `work_mode`, `sort`, and `accepted_count` |
| **`POST`** | `/api/company/posts` | `role:company` | Create vacancy (`opportunity_type`, `experience_level`, `salary_max`, `duration_weeks`) |
| **`GET`** | `/api/company/posts/{id}` | `role:company` | Inspect vacancy details |
| **`PUT`** | `/api/company/posts/{id}` | `role:company` | Update vacancy (`opportunity_type`, `experience_level`, `salary_max`, `duration_weeks`) |
| **`DELETE`**| `/api/company/posts/{id}` | `role:company` | Delete internship listing |
| **`POST`** | `/api/company/posts/{id}/duplicate` | `role:company` | Duplicate/clone existing vacancy as a new draft listing |
| **`POST`** | `/api/company/posts/{id}/submit` | `role:company` | Submit a private draft listing for university admin review |
| **`POST`** | `/api/company/posts/{id}/toggle-close` | `role:company` | Toggle an approved vacancy between `approved` and `closed` |
| **`GET`** | `/api/company/applicants` | `role:company` | List candidates applying to company vacancies |
| **`PATCH`** | `/api/company/applicants/bulk-status` | `role:company` | Bulk update statuses for multiple selected applicants |
| **`GET`** | `/api/company/applicants/{id}` | `role:company` | Detailed candidate review (cover letter, academic profile) |
| **`PUT`** | `/api/company/applicants/{id}/status` | `role:company` | Advance candidate status (*under_review*, *shortlisted*, *accepted*, etc.) |
| **`POST`** | `/api/company/applicants/{id}/interview` | `role:company` | Schedule online video or in-person interview session for candidate |
| **`GET`** | `/api/company/interviews` | `role:company` | List company interviews with KPI `stats`, `tab`, `meeting_type`, `post_id`, `search` |
| **`POST`** | `/api/company/interviews` | `role:company` | Schedule a new interview session (`application_id`, `scheduled_at`, `meeting_type`) |
| **`PUT`** | `/api/company/interviews/{id}` | `role:company` | Reschedule or update interview details and notify candidate |
| **`PATCH`** | `/api/company/interviews/{id}/status` | `role:company` | Mark interview as `completed` or `cancelled` with optional evaluation notes |
| **`GET`** | `/api/company/students/{studentId}` | `role:company` | View full recruiter-facing student profile and application history |
| **`GET`** | `/api/company/reports` | `role:company` | Get company hiring report `stats` and filtered applications (`post_id`, `status`, `date_from`, `date_to`, `search`) |
| **`POST`** | `/api/student/interviews/{id}/confirm` | `role:student` | Student confirms interview attendance |
| **`POST`** | `/api/student/interviews/{id}/reschedule` | `role:student` | Student requests interview reschedule with conflict explanation |
| **`GET`** | `/api/conversations` | `auth:sanctum` | List all active direct messaging conversations |
| **`GET`** | `/api/conversations/{id}` | `auth:sanctum` | Fetch message history within a conversation |
| **`POST`** | `/api/conversations/{id}/messages` | `auth:sanctum` | Send an instant message within a conversation |
| **`POST`** | `/api/conversations/start/{applicationId}` | `auth:sanctum` | Initiate direct chat linked to an active job application |
| **`GET`** | `/api/notifications` | `auth:sanctum` | Paginated in-app notification list |
| **`GET`** | `/api/notifications/unread-count` | `auth:sanctum` | Get raw unread notification count badge integer |
| **`POST`** | `/api/notifications/{id}/read` | `auth:sanctum` | Mark individual notification as read |
| **`POST`** | `/api/notifications/read-all` | `auth:sanctum` | Mark all user notifications as read |
| **`DELETE`**| `/api/notifications/{id}` | `auth:sanctum` | Delete a single notification record |
| **`DELETE`**| `/api/notifications` | `auth:sanctum` | Clear all user notification records |
| **`GET`** | `/api/files/applications/{id}/resume` | `auth:sanctum` | Secure stream / download candidate application resume |
| **`GET`** | `/api/files/students/{id?}/resume` | `auth:sanctum` | Secure stream / download student profile resume |

### Sample cURL & Retrofit Requests

#### 1. Mobile Authentication (Login)
```bash
curl -X POST http://127.0.0.1:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "email": "student@usea.edu.kh",
    "password": "password123",
    "device_name": "Pixel 8 Pro Android"
  }'
```

#### 2. Authenticated Request (Fetching Student Dashboard & Smart Recommendations)
```bash
curl -X GET http://127.0.0.1:8000/api/student/dashboard \
  -H "Accept: application/json" \
  -H "Authorization: Bearer 1|AbCdEf123456..."
```

#### 3. Advanced Job & Internship Search (Find Job, Experience Level, Salary)
```bash
# Search for full-time & part-time jobs only with entry level experience and min salary $300
curl -X GET "http://127.0.0.1:8000/api/student/posts?opportunity_type=job&experience_level=entry_level&salary_min=300&type=hybrid&sort=salary_high" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer 1|AbCdEf123456..."

# Search for internships only closing soon
curl -X GET "http://127.0.0.1:8000/api/student/posts?opportunity_type=internship&deadline=soon&sort=newest" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer 1|AbCdEf123456..."
```

#### 4. Toggle Saved Job Bookmark
```bash
curl -X POST http://127.0.0.1:8000/api/student/posts/5/bookmark \
  -H "Accept: application/json" \
  -H "Authorization: Bearer 1|AbCdEf123456..."
```

#### 5. Withdraw Active Pending Application
```bash
curl -X POST http://127.0.0.1:8000/api/student/applications/12/withdraw \
  -H "Accept: application/json" \
  -H "Authorization: Bearer 1|AbCdEf123456..."
```

#### 6. Inspect Company Public Profile & Openings
```bash
curl -X GET http://127.0.0.1:8000/api/student/companies/3 \
  -H "Accept: application/json" \
  -H "Authorization: Bearer 1|AbCdEf123456..."
```

---

## 🏗️ System Architecture & Workflow

Job Management System implements a multi-tier **Model-View-Controller (MVC)** architectural pattern built on the Laravel 12 framework. The architecture enforces strict separation of concerns across presentation (Web Blade + Android Mobile), routing & middleware, application controllers, domain models, notifications, and relational persistence.

For detailed technical specifications, refer to [docs/SYSTEM_ARCHITECTURE.md](docs/SYSTEM_ARCHITECTURE.md).

### 1. High-Level Architectural Diagram

```mermaid
flowchart TD
    subgraph ClientLayer ["Client Presentation Layer"]
        A1["🎓 Web Student Portal<br/>(Blade + Tailwind + Alpine.js)"]
        A2["🏢 Web Company Portal<br/>(Blade + Tailwind + Alpine.js)"]
        A3["🛡️ Web Admin Portal<br/>(Blade + Tailwind + Chart.js)"]
        A4["📱 Android Mobile App<br/>(Java / Kotlin + Retrofit + OkHttp)"]
    end

    subgraph SecurityLayer ["Security, Routing & Authentication Layer"]
        B1["HTTP / HTTPS Request"]
        B2["CSRF Protection (Web Sessions)"]
        B3["Sanctum Bearer Token Guard (Mobile API)"]
        B4["Role-Based Middleware<br/>(auth, role:student/company/admin)"]
    end

    subgraph ControllerLayer ["Application / Controller Layer (Laravel 12)"]
        C1["Web Controllers<br/>(Student, Company, Admin, Reports)"]
        C2["Mobile API Controllers<br/>(AuthApi, StudentApi, CompanyApi, ConversationApi, FileApi)"]
        C3["In-App Notifications<br/>(Database + WebSocket Push)"]
    end

    subgraph DomainLayer ["Domain Logic & Eloquent ORM"]
        D1["User & Profiles<br/>(User, StudentProfile, CompanyProfile)"]
        D2["Internships & Applications<br/>(InternshipPost, Application)"]
        D3["In-App Messaging<br/>(Conversation, Message)"]
        D4["AppNotification<br/>(Database Notifications)"]
    end

    subgraph DataLayer ["Data & Storage Layer"]
        E1[("MySQL / MariaDB<br/>Relational Database")]
        E2["Filesystem Storage Disk<br/>(Resumes, PDF, Avatars, Logos)"]
        E3["Streaming Storage Fallback<br/>(routes/web.php /storage/{path})"]
        E4["Laravel Reverb<br/>(WebSockets Server :8080)"]
    end

    A1 --> B1
    A2 --> B1
    A3 --> B1
    A4 --> B1

    B1 --> B2
    B1 --> B3
    B2 --> B4
    B3 --> B4

    B4 -->|web routes| C1
    B4 -->|api routes| C2
    B4 --> C3

    C1 --> DomainLayer
    C2 --> DomainLayer
    C3 --> DomainLayer

    DomainLayer --> E1
    C1 -->|Upload / View Resumes| E2
    C2 -->|Mobile File Streaming| E2
    E2 -.->|Zero-Symlink Fallback| E3
    C1 -.->|Broadcast ShouldBroadcastNow| E4
    C2 -.->|Broadcast Chat Events| E4
```

### 2. End-to-End Business Process Sequence

```mermaid
sequenceDiagram
    autonumber
    actor Admin as 🛡️ University Admin
    actor Company as 🏢 Host Company
    actor Student as 🎓 Student / Android App

    Company->>Admin: 1. Self-register Company Account (Status: Pending Verification)
    Admin->>Company: 2. Verify Company Profile & Website (Notification Sent)
    Company->>Admin: 3. Create Internship Vacancy (Status: Pending Approval)
    Admin->>Company: 4. Review & Approve Post (Notification Sent)
    Student->>Student: 5. Browse Approved Posts & Upload PDF Resume (Web / Android)
    Student->>Company: 6. Submit Application (Cover Letter + Resume)
    Note over Company: Company receives instant bell notification
    Company->>Student: 7. Review Candidate Pipeline & Preview Resume
    Company->>Student: 8. Update Status (Interviewing / Accepted / Rejected)
    Note over Student: Student receives instant status notification
    opt Direct Communication
        Student<<-->>Company: 9. Live chat regarding interviews & hiring details
    end
    Admin->>Admin: 10. Monitor Real-Time Charts & Export CSV / Printable Placement Reports
```

### 3. Role-Based Access Control (RBAC) Matrix

| Feature / Resource | Platform | Guest | 🎓 Student | 🏢 Company | 🛡️ Admin |
| :--- | :--- | :---: | :---: | :---: | :---: |
| **Browse Landing Page & Web Login** | Web Portal | ✅ | ✅ | ✅ | ✅ |
| **Self-Service Registration (Student / Company)** | Web + Mobile API | ✅ | ✅ | ✅ | ❌ |
| **Android Mobile REST API (`auth:sanctum`)** | Mobile API | ✅ *(auth)* | ✅ | ✅ | ❌ *(Web Only)* |
| **In-App Notification Bell & Drawer** | Web + Mobile API | ❌ | ✅ | ✅ | ✅ *(Web)* |
| **Student Profile, Skills & PDF Resume** | Web + Mobile API | ❌ | ✅ | ❌ | ❌ |
| **Profile Password & Avatar Management** | Web + Mobile API | ❌ | ✅ | ✅ | ✅ *(Web)* |
| **Browse Approved Jobs & Submit Applications** | Web + Mobile API | ❌ | ✅ | ❌ | ❌ |
| **Saved Jobs / Bookmarks & Withdrawals** | Web + Mobile API | ❌ | ✅ | ❌ | ❌ |
| **Interview Confirm / Request Reschedule** | Web + Mobile API | ❌ | ✅ | ❌ | ❌ |
| **Direct Messaging (Active Applications)** | Web + Mobile API | ❌ | ✅ | ✅ | ❌ |
| **Company Profile, Logo & Cover Banner** | Web + Mobile API | ❌ | ❌ | ✅ | ❌ |
| **Post, Edit, Duplicate, Close/Reopen Jobs** | Web + Mobile API | ❌ | ❌ | ✅ | ❌ |
| **Applicant Pipeline, Bulk Update & Candidate Profile** | Web + Mobile API | ❌ | ❌ | ✅ | ❌ |
| **Interview Management (Schedule / Reschedule / Complete / Cancel)** | Web + Mobile API | ❌ | ❌ | ✅ | ❌ |
| **Company Hiring Reports (Filter, CSV & Print)** | Web + Mobile API *(JSON)* | ❌ | ❌ | ✅ | ❌ |
| **Company Verification Queue (Approve/Reject)** | Web Portal Only | ❌ | ❌ | ❌ | ✅ |
| **Job Post Moderation Queue (Approve/Reject)** | Web Portal Only | ❌ | ❌ | ❌ | ✅ |
| **User Management (CRUD Students & Employers)** | Web Portal Only | ❌ | ❌ | ❌ | ✅ |
| **University Analytics (Trends + Outcomes Donut)** | Web Portal Only | ❌ | ❌ | ❌ | ✅ |
| **Institutional Placement Reports (CSV & Print)** | Web Portal Only | ❌ | ❌ | ❌ | ✅ |
| **System Backups & Recovery Console** | Web Portal Only | ❌ | ❌ | ❌ | ✅ |

### 4. Layered Architectural Breakdown

| Layer | Technologies & Components | Primary Responsibility |
| :--- | :--- | :--- |
| **Presentation Tier** | Blade, Tailwind CSS, Alpine.js, Chart.js, FontAwesome 6, Vite | Responsive UI, interactive modal dialogs, PDF preview drawer, dynamic charts, and notification badge. |
| **Mobile API Tier** | Laravel Sanctum, JsonResponse, BaseApiController | Mobile authentication, token issuing, standardized JSON envelope, and error validation formatting. |
| **Real-Time WebSockets** | Laravel Reverb, Laravel Echo, Pusher-js, Private Channels | Instant peer-to-peer messaging, live chat bubbles, real-time unread badges, and instant notification toasts. |
| **Routing & Middleware** | Laravel Web Router (`routes/web.php`), API Router (`routes/api.php`), Channels (`routes/channels.php`) | Request routing, channel authentication, session state validation, CSRF verification, and strict role guards (`role:student`, `role:company`, `role:admin`). |
| **Application Tier** | PHP 8.2+, Laravel 12 Controllers & Broadcast Events | Request validation, business logic, notification dispatching, WebSocket event broadcasting (`MessageSent`), file uploads, CSV generation, and view rendering. |
| **Domain & Data Tier** | Eloquent ORM Models (`User`, `StudentProfile`, `CompanyProfile`, `InternshipPost`, `Application`, `Conversation`, `Message`) | Relationships, cascading constraints, soft deletes, timestamps, and database notifications. |
| **Storage & Persistence** | MySQL 8.x / MariaDB, Filesystem (`storage/app/public`) | Relational transaction integrity, isolated student resume storage, and public streaming fallback route. |

---

## 💻 System Requirements

Before running the application locally, ensure your environment meets the following specifications:

- **PHP:** `>= 8.2` (Extensions required: `pdo_mysql`, `fileinfo`, `mbstring`, `openssl`, `curl`)
- **Composer:** PHP Dependency Manager (v2.x)
- **Node.js:** `>= 18.x` & **npm**
- **Database:** MySQL `>= 8.0` or MariaDB `>= 10.4` (via XAMPP, Laragon, WampServer, or native service)
- **Git:** Version Control System
- **Android Studio (Optional for Mobile Development):** Ladybug / Koala / Hedgehog with Android SDK `>= 26` (Android 8.0 Oreo+)

---

## 🚀 Step-by-Step Installation & Setup

### Step 1: Clone the Repository
```bash
git clone https://github.com/thonpheara/InternshipMS.git
cd InternshipMS
```

---

### Step 2: Install PHP & Node.js Dependencies

1. **Install PHP Dependencies (Composer):**
   ```bash
   composer install
   ```

2. **Install Node.js Dependencies (npm):**
   ```bash
   npm install
   ```

---

### Step 3: Configure Environment (`.env`)

1. **Copy the example environment file:**
   - **Windows (PowerShell):**
     ```powershell
     Copy-Item .env.example .env
     ```
   - **Windows (Command Prompt):**
     ```cmd
     copy .env.example .env
     ```
   - **Linux / macOS:**
     ```bash
     cp .env.example .env
     ```

2. **Generate the Laravel Application Key:**
   ```bash
   php artisan key:generate
   ```

3. **Generate Real-Time WebSockets (Reverb) Keys:**
   ```bash
   php artisan reverb:install
   ```
   *This automatically creates unique `REVERB_APP_ID`, `REVERB_APP_KEY`, and `REVERB_APP_SECRET` and writes them into your `.env` file.*

---

### Step 4: Configure the Database

1. **Start your MySQL server** (e.g., via XAMPP or Laragon control panel).
2. **Create the Database:** Create a database named `intern_db` in phpMyAdmin (`http://localhost/phpmyadmin`) or via the MySQL CLI:
   ```sql
   CREATE DATABASE intern_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. **Verify Database & WebSockets parameters in `.env`:**
   ```env
   APP_NAME="Job Management System"
   APP_ENV=local
   APP_KEY=base64:...
   APP_DEBUG=true
   APP_URL=http://127.0.0.1:8000
   APP_TIMEZONE=Asia/Phnom_Penh

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=intern_db
   DB_USERNAME=root
   DB_PASSWORD=

   # Mail Configuration (SMTP for Password Reset & Interview Notifications)
   MAIL_MAILER=smtp
   MAIL_SCHEME=smtps
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=465
   MAIL_USERNAME=your-email@gmail.com
   MAIL_PASSWORD=your-app-password
   MAIL_FROM_ADDRESS="your-email@gmail.com"
   MAIL_FROM_NAME="${APP_NAME}"

   # Real-Time WebSockets (Laravel Reverb)
   BROADCAST_CONNECTION=reverb
   REVERB_APP_ID=your-reverb-app-id
   REVERB_APP_KEY=your-reverb-app-key
   REVERB_APP_SECRET=your-reverb-app-secret
   REVERB_HOST="localhost"
   REVERB_PORT=8080
   REVERB_SCHEME=http

   VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
   VITE_REVERB_HOST="${REVERB_HOST}"
   VITE_REVERB_PORT="${REVERB_PORT}"
   VITE_REVERB_SCHEME="${REVERB_SCHEME}"

   # System Backup & Restore (Spatie Laravel Backup + WAMP/XAMPP)
   BACKUP_NAME=JobMS
   BACKUP_DISKS=backups
   # Windows WAMP/XAMPP/Laragon path to mysqldump.exe & mysql.exe (optional, pure-PHP fallback built in)
   DB_DUMP_BINARY_PATH=
   DB_DUMP_SKIP_SSL=true
   BACKUP_ARCHIVE_PASSWORD=
   BACKUP_NOTIFICATION_EMAIL=

   # Google OAuth 2.0 (Web Socialite + Android Credential Manager ID Token Verification)
   GOOGLE_CLIENT_ID=your-google-web-client-id.apps.googleusercontent.com
   GOOGLE_CLIENT_SECRET=your-google-web-client-secret
   GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
   ```

---

### Step 4b: Google OAuth 2.0 Setup (Web + Android)

JobMS supports **Continue with Google** for **`student`** and **`company`** accounts (`admin` accounts are blocked from Google Sign-In for security):

1. Open [Google Cloud Console](https://console.cloud.google.com/) and select or create your project (e.g., `JobMS`).
2. Configure **Google Auth Platform -> Branding & Audience**:
   - Choose **External** user type.
   - If your app remains in **Testing** publishing status, add test Gmail accounts under **Audience -> Test users**.
3. Create a **Web application** OAuth 2.0 Client (`Clients -> Create client -> Web application`):
   - Add Authorized JavaScript origins: `http://127.0.0.1:8000` and `http://localhost:8000`
   - Add Authorized redirect URIs:
     - `http://127.0.0.1:8000/auth/google/callback`
     - `http://localhost:8000/auth/google/callback`
   - Copy the **Client ID** and **Client Secret** into `.env` (`GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`).
4. For the **Android App (`JobsMS`)**, create an **Android** OAuth 2.0 Client in the **same** Google Cloud project:
   - **Package name:** `com.example.internshipms`
   - **SHA-1 certificate fingerprint:** Get your debug SHA-1 via:
     ```bash
     keytool -list -v -keystore "%USERPROFILE%\.android\debug.keystore" -alias androiddebugkey -storepass android -keypass android
     ```
   - Android uses **Jetpack Credential Manager** with your **Web Client ID** as `serverClientId`, and Laravel verifies the resulting Google ID token via `GoogleIdTokenVerifier` (`POST /api/auth/google`).
5. **Windows WAMP/XAMPP SSL Note:** Laravel Socialite and `GoogleIdTokenVerifier` automatically resolve Mozilla's `cacert.pem` via `composer/ca-bundle`, preventing `cURL error 60` even when `curl.cainfo` is unset in `php.ini`.

---

### Step 5: Run Database Migrations & Seeders

Execute schema migrations (including users, profiles, posts, applications, messaging, personal access tokens, and database notifications) and seed the initial administrator account:
```bash
php artisan migrate --seed
```

> [!TIP]
> **Need a clean slate?** To completely reset your database and reseed at any time:
> ```bash
> php artisan migrate:fresh --seed
> ```

---

### Step 6: Create Storage Symbolic Link

To ensure uploaded resumes, company logos, and student avatars are publicly accessible:
```bash
php artisan storage:link
```

> [!NOTE]
> Even if OS-level symbolic links are restricted (e.g. Windows non-admin terminals), the built-in streaming fallback route (`/storage/{path}`) in `routes/web.php` automatically handles file serving and PDF downloads seamlessly!

---

## 🔐 Security & Environment Configuration

- **Authentication & Role Isolation:**
  - **Web Portal:** Protected by Laravel session cookies, CSRF tokens (`@csrf`), and `RoleMiddleware` (`role:student`, `role:company`, `role:admin`). Inactive or suspended accounts are blocked during login.
  - **Mobile REST API:** Protected by **Laravel Sanctum** (`auth:sanctum`) and role guards (`role:student`, `role:company`). **Administrator** accounts have no mobile API surface.
- **Cross-Tenant Data Isolation:** Controllers verify ownership before returning or mutating resources (e.g., companies can only inspect resumes/profiles of students who applied to their own listings, and cannot modify another company's posts or interviews).
- **Private Resume Storage:** Student CVs are stored on the private `local` disk (`storage/app/resumes/`) and streamed only after authorization checks—never exposed as raw public directory listings.
- **Upload Limits & Large Payload Handling:** Logos (`max:2048` KB), company cover banners (`max:4096` KB), and resumes (`max:5120` KB) are validated both client-side and server-side. `bootstrap/app.php` catches `PostTooLargeException` cleanly (returning JSON `413` for API or a friendly flash error on Web). For larger uploads, adjust `upload_max_filesize` and `post_max_size` in `php.ini`.
- **Sensitive Files:** Never commit `.env`, `storage/`, or `vendor/` to version control. Rotate `APP_KEY` and `REVERB_APP_SECRET` in production.

---

## 🏃 Running the Application Locally

### Option A: Single Command Launch (Recommended)
You can start all required development services simultaneously with a single command:

```bash
composer run dev
```

*This automatically launches all 4 processes concurrently (customized for Windows without `pcntl` issues):*
- 🌐 **`server`**: Laravel Backend Server (`http://127.0.0.1:8000`)
- ⚡ **`queue`**: Background Job Listener (`queue:listen`)
- 🎨 **`vite`**: Vite Frontend Hot-Module Replacement
- 📡 **`reverb`**: Real-Time WebSocket Server (`ws://localhost:8080`)

---

### Option B: Running in Separate Terminals

If you prefer managing processes in separate terminal windows:

1. **Terminal 1 — Laravel Web & API Server:**
   ```bash
   php artisan serve
   ```
   *Application & API will be available at:* `http://127.0.0.1:8000`

2. **Terminal 2 — Vite Hot-Reload:**
   ```bash
   npm run dev
   ```

3. **Terminal 3 — Reverb WebSocket Server:**
   ```bash
   php artisan reverb:start --debug
   ```

4. **Terminal 4 — Queue Worker (Optional):**
   ```bash
   php artisan queue:listen
   ```

---

## 📱 Android Emulator & Mobile Network Configuration

When connecting an Android application to the local Laravel backend:

### 1. Android Virtual Device (AVD / Emulator)
Android emulators run on a separate internal virtual network. To access your host machine's `localhost`:
- **Base URL:** `http://10.0.2.2:8000/api/`
- Ensure `android:usesCleartextTraffic="true"` is enabled in your Android app's `AndroidManifest.xml` (for non-HTTPS local development).

### 2. Physical Android Device (Over Wi-Fi)
To test on a physical Android smartphone connected to the same Wi-Fi network:
1. Start Laravel binding to all network interfaces:
   ```bash
   php artisan serve --host=0.0.0.0 --port=8000
   ```
2. Find your PC's local IP address (`ipconfig` on Windows or `ifconfig` on macOS/Linux, e.g. `192.168.1.150`).
3. Set your Android Retrofit base URL: `http://192.168.1.150:8000/api/`

---

## 🚢 Production Deployment Checklist

Before deploying **Job Management System (JMS)** to a live production server:

- [ ] Set `APP_ENV=production`, `APP_DEBUG=false`, and a valid `HTTPS` `APP_URL` in `.env`.
- [ ] Configure production MySQL credentials, mail driver (SMTP), and SSL/TLS certificates (enforce `HTTPS` for both Web and Android API).
- [ ] Disable `android:usesCleartextTraffic` in the Android app when targeting production `HTTPS` endpoints.
- [ ] Install optimized dependencies and build frontend assets:
  ```bash
  composer install --no-dev --optimize-autoloader
  npm ci && npm run build
  ```
- [ ] Run migrations and create the public storage symlink:
  ```bash
  php artisan migrate --force
  php artisan storage:link
  ```
- [ ] Cache framework configuration, routes, and Blade views:
  ```bash
  php artisan config:cache
  php artisan route:cache
  php artisan view:cache
  ```
- [ ] Run `php artisan queue:work` and `php artisan reverb:start` under a process manager (e.g., **Supervisor** or **systemd**) so notifications and real-time chat stay online continuously.

---

## 🧪 Running Automated Tests

The application includes a comprehensive automated test suite built on **PHPUnit** covering Authentication, In-App Notifications, Resume Upload/Preview, Administrator Features, Company Verification, Placement Reports, User Management CRUD, Profile Avatars, and the Android Mobile REST API:

```bash
php artisan test
```

### Test Suite Summary:
- **`AuthFlowTest` (7 tests):** Web login, registration, inactive account blocking, forgot-password link dispatch, password reset token flow, and logout.
- **`AuthApiFlowTest` (3 tests):** Mobile API forgot-password, reset-password with token revocation, and validation error handling.
- **`GoogleAuthWebTest` (13 tests):** Web Google OAuth redirect, CA bundle SSL configuration, Student/Company sign-in, admin & suspended account guards, Google ID mismatch rejection, instant Student sign-up, role/company completion flow (`auth.google.complete`), passwordless profile password setup, and unlinking `google_id` on company email change.
- **`GoogleAuthApiTest` (7 tests):** Mobile API `POST /api/auth/google` ID token verification (`aud`, `iss`, `email_verified`, `exp`), existing Student/Company sign-in, `needs_registration` prompt flow, Student & Company registration with admin notification, role/status blocks, and setting an initial password for Google-only accounts via `PUT /api/auth/password`.
- **`AdminBackupTest` (5 tests):** Admin-only RBAC guards, backup console & archive listing, download & safe delete, password-confirmed scoped restore, and Zip-Slip path traversal protection.
- **`OfferAcceptanceWorkflowTest` (3 tests):** Sending job offers with salary/start/expiry details, student accept/decline on Web & API, automatic vacancy closing when slots fill, and offer workflow authorization guards.
- **`StudentDashboardUpdatesTest` (2 tests):** Filtering past/terminal interviews, 2-card upcoming interview cap, dashboard Reschedule modal, application-level reschedule fallback without an existing interview row, KPI counts, and student dashboard data accuracy.
- **`StudentPhase1FeaturesTest` (7 tests):** Post bookmarking toggle and listing, advanced filter (stipend has/none/min, deadline soon) and sorting, self-service application withdrawal, rejection of withdrawal on reviewed/accepted applications, re-applying after withdrawal, company public profile with active vacancies, and skills/major smart recommendation ranking.
- **`AndroidApiTest` (12 tests):** Sanctum token authentication, invalid credential rejection, student registration via API, Bearer token authorization guards, student dashboard (including 2-card upcoming interview cap) & posts browsing, job application submission, scheduled & fallback interview confirm/reschedule, company login email update via API/Web, role authorization enforcement (`role:company` vs `role:student`), conversation chat dispatch, and in-app notifications.
- **`UserProfileAvatarTest` (6 tests):** User model avatar and initials accessors, company profile logo accessors, admin profile view & avatar upload, password changes with token revocation, route security guards, and topbar user info rendering.
- **`RealtimeBroadcastingTest` (4 tests):** Real-time WebSockets event broadcasting (`MessageSent`), instant AJAX transmission for Student & Company messaging, `AppNotification` broadcast verification (`ShouldBroadcastNow`), and channel participant authorization security.
- **`AdminDashboardUpdatesTest` (2 tests):** Monthly chart grouping by `applied_at`, Donut `Rejected / Withdrawn` breakdown, and live Pending Moderation Queue visibility/empty-state hiding.
- **`AdminFeaturesTest` (7 tests):** Company verification queue, verification approvals, rejection with notes, placement report filters, CSV export, and print preview.
- **`AdminReportUpdatesTest` (2 tests):** Dynamic filtered KPIs, Company & Withdrawn filters, email search, filter-aware `jobms_placement_report_*` CSV export, formula injection sanitization, leading-zero phone preservation, and extended Job & Internship columns.
- **`CompanyVerificationUpdatesTest` (4 tests):** Company verification pagination, 3-state notifications, closing active posts on verification revocation, and safe website URL handling.
- **`PostApprovalUpdatesTest` (3 tests):** Job post moderation search/counts, Close/Re-approve/Pending transitions, and unverified-company approval guard.
- **`NotificationTest` (7 tests):** Notification delivery, unread counter badges, mark as read with redirect, mark all as read, delete single notification, clear all, and peer message notification triggers.
- **`PostStatusSecurityTest` (4 tests):** Strict job post status authorization (companies cannot self-approve pending posts or manipulate post states).
- **`ResumeManagementTest` (4 tests):** Student profile PDF resume upload, browser preview, file deletion, and employer applicant resume preview.
- **`UserManagementTest` (8 tests):** Admin user index, Chart.js analytics dashboard metrics, student creation, company creation, user updates, soft-deletes, and RBAC guard tests.
- **`UserManagementUpdatesTest` (6 tests):** Quick status toggle with Sanctum token revocation, authenticated admin resume download, closing company posts on delete, admin self-protection, and unique `student_id_number` validation.
- **`CompanyKanbanTest` (8 tests):** Company applicant review board with Kanban data preload, drag-and-drop AJAX PATCH stage transition, standard form PUT updates, cross-company applicant authorization guards, student access restrictions (302 web redirect / 403 JSON), immutability of withdrawn candidate applications, bulk applicant status updates, and reschedule request filtering.
- **`CompanyPostDuplicateTest` (5 tests):** Web post duplication with title copy and draft status, auto-redirect to edit modal, cross-company authorization rejection (403), student access rejection, mobile REST API duplicate endpoint, and unauthorized API clone rejection (404).
- **`CompanyPostDraftModeTest` (6 tests):** Saving posts as private draft without admin notification, submitting directly for review with admin notification dispatch, one-click draft submission from listings table, isolation of drafts from admin moderation queues, invisibility of drafts to student candidate browsing, and mobile REST API draft management.
- **`CompanyInterviewSchedulingTest` (9 tests):** Company scheduling online video / in-person interviews via web modal, auto-advancing early stages (`under_review`, `shortlisted`) to `interviewed` on Web & API, student notification dispatch (mail + DB + broadcast), student attendance confirmation via web, student reschedule request with conflict reason, cross-company scheduling authorization security (403), isolation of withdrawn candidate applications, and full end-to-end scheduling/confirm/reschedule workflow via Android REST API.
- **`CompanyDashboardAnalyticsTest` (7 tests):** Company dashboard chart rendering (Bar chart of top 5 posts & Donut chart of applicant status breakdown), empty state handling when no candidacies exist, strict isolation from other companies' post analytics, active job vs listing breakdown, upcoming interviews & reschedule alerts, unauthorized access restrictions, and mobile Android REST API analytics payload verification.
- **`JobAndInternshipOpportunityTest` (7 tests):** Unified Job (*Full-Time*, *Part-Time*, *Contract*) and Internship posting validation, experience levels, salary min/max range filtering, opportunity type tabs, and student API multi-filter queries.
- **`CompanyPortalUpdatesTest` (11 tests):** Dedicated Interview Management (`/company/interviews`) filtering & lifecycle (schedule, reschedule, complete/cancel, 403 cross-company guard), 1-click job close/reopen (`toggle-close`), real company verification status & active listing counts, candidate profile view (`/company/students/{student}` & `/api/company/students/{id}`), live-filtered company hiring reports with `Offer Sent`/`Declined` statuses (Web, CSV, Print & API), and company cover banner upload (Web & API).
- **`ExampleTest` (1 test):** Application baseline and unit integrity.

**Result:** `170 passed (1088 assertions)` (100% green suite across all 29 Feature test classes)

---

## 🔑 Default Login Credentials & Access

> [!WARNING]
> **Development & Local Testing Only:** The seeded credentials below are intended strictly for local development and evaluation. Immediately change the default administrator email and password in `/admin/profile` before deploying to any staging or production server.

### 1. System Administrator (Pre-Seeded, Web Portal Only)
- **Login URL:** `http://127.0.0.1:8000/login`
- **Email:** `admin@gmail.com`
- **Password:** `1234567890`
- **Role:** Full University Administrator Privileges

### 2. Student & Host Company Self-Registration
- **Registration URL:** `http://127.0.0.1:8000/register` (or via API: `POST /api/auth/register`)
- Students and Host Companies can self-register directly through the portal:
  - **Students:** Register and immediately access the student dashboard, browse internships, customize profiles, and upload resumes.
  - **Companies:** Register corporate accounts. The profile enters the **Admin Company Verification Queue** where administrators can verify their business details.

---

## 📂 Project Directory Structure

```plaintext
InternshipMS/
├── app/
│   ├── Events/
│   │   └── MessageSent.php                            # Real-time WebSocket broadcast event (ShouldBroadcastNow)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   │   ├── AdminDashboardController.php       # Dashboard metrics & Chart.js data
│   │   │   │   ├── AdminProfileController.php         # Admin avatar & password management
│   │   │   │   ├── BackupController.php               # System backup & restore console controller
│   │   │   │   ├── CompanyVerificationController.php  # Company approval/rejection queue
│   │   │   │   ├── PostApprovalController.php         # Job post moderation queue
│   │   │   │   ├── ReportController.php               # Placement reports, CSV export, Print view
│   │   │   │   └── UserManagementController.php       # Full student & company CRUD
│   │   │   ├── Api/
│   │   │   │   ├── AuthApiController.php              # Sanctum login, register, me, password, avatar
│   │   │   │   ├── BaseApiController.php              # Standardized JSON response envelope
│   │   │   │   ├── CompanyApiController.php           # Mobile company dashboard, vacancies, applicants
│   │   │   │   ├── ConversationApiController.php      # Mobile direct messaging & chat
│   │   │   │   ├── FileApiController.php              # Secure mobile resume streaming & download
│   │   │   │   ├── NotificationApiController.php      # Mobile notification list, count, mark-read
│   │   │   │   └── StudentApiController.php           # Mobile student dashboard, resume, jobs, apply
│   │   │   ├── Company/
│   │   │   │   ├── ApplicantReviewController.php      # Pipeline board, bulk status, candidate profile & resume
│   │   │   │   ├── CompanyDashboardController.php     # Company KPI stats & pipeline breakdown
│   │   │   │   ├── CompanyProfileController.php       # Corporate profile, logo & cover banner
│   │   │   │   ├── InternshipPostController.php       # Job posting CRUD, duplicate, submit & toggle-close
│   │   │   │   ├── InterviewManagementController.php  # Dedicated interview scheduling, reschedule & outcomes
│   │   │   │   ├── MessageController.php              # Real-time direct candidate messaging
│   │   │   │   └── ReportController.php               # Company hiring reports, CSV export & Print view
│   │   │   ├── Student/
│   │   │   │   ├── BookmarkController.php             # Saved jobs / bookmarks toggle & list
│   │   │   │   ├── CompanyPublicController.php        # Public host company profile view
│   │   │   │   ├── InternshipBrowseController.php     # Job search, multi-filters, apply, withdraw & tracker
│   │   │   │   ├── InterviewResponseController.php    # Student interview confirm & reschedule requests
│   │   │   │   ├── MessageController.php              # Real-time direct company messaging
│   │   │   │   └── StudentDashboardController.php     # Profile, readiness, recommendations & resume
│   │   │   ├── AuthController.php                     # Authentication & registration (Web)
│   │   │   └── NotificationController.php             # In-app notifications handler (Web)
│   │   └── Middleware/
│   │       └── RoleMiddleware.php                     # Role-based route guard
│   ├── Models/
│   │   ├── Application.php                            # Student job applications
│   │   ├── Bookmark.php                               # Student saved job bookmarks
│   │   ├── CompanyProfile.php                         # Company details, logo, cover & verification
│   │   ├── Conversation.php                           # Direct messaging threads & participant guards
│   │   ├── InternshipPost.php                         # Job & internship vacancies (table: job_posts)
│   │   ├── Interview.php                              # Scheduled interviews & student responses
│   │   ├── Message.php                                # Chat messages
│   │   ├── StudentProfile.php                         # Student details & resume paths
│   │   └── User.php                                   # Base user accounts, avatars, initials & roles
│   ├── Notifications/
│   │   └── AppNotification.php                        # Real-time broadcastable database notification class
│   └── Services/
│       └── BackupService.php                          # Full/DB backup, retention cleanup & Zip-Slip safe restore
├── config/
│   ├── backup.php                                     # Spatie laravel-backup configuration
│   ├── broadcasting.php                               # Broadcast connections (Reverb, Pusher, etc.)
│   ├── reverb.php                                     # Laravel Reverb server configuration
│   └── sanctum.php                                    # Laravel Sanctum token configuration
├── database/
│   ├── migrations/                                    # Database schema migrations (users, tokens, etc.)
│   └── seeders/
│       ├── DatabaseSeeder.php                         # Primary seeder runner
│       └── UserSeeder.php                             # Admin account seeder
├── docs/
│   └── SYSTEM_ARCHITECTURE.md                         # Detailed technical architecture spec
├── resources/
│   ├── css/
│   │   └── app.css                                    # Tailwind CSS setup
│   ├── js/
│   │   ├── app.js                                     # Core scripts bundle
│   │   ├── bootstrap.js                               # Axios & Echo bootstrapper
│   │   └── echo.js                                    # Laravel Echo & Pusher-js client configuration
│   └── views/
│       ├── Admin/                                     # Admin views (dashboard, profile, backups, reports, verification, users)
│       ├── company/                                   # Company views (pipeline, dashboard, posts, interviews, reports, profile, chat)
│       ├── student/                                   # Student views (browse, apply, profile, partials, resumes, chat)
│       ├── components/                                # Shared Blade components (topbar, sidebar, layout, filter-select, timeline)
│       └── auth/                                      # Login, Registration, Forgot & Reset Password views
├── routes/
│   ├── api.php                                        # Mobile Android REST API routes (Sanctum, 63 routes)
│   ├── channels.php                                   # WebSocket private channel authorization rules
│   ├── console.php                                    # Scheduled daily 01:00 AM backup & 01:30 AM cleanup
│   └── web.php                                        # Web routes & storage streaming fallback
└── tests/
    └── Feature/                                       # 27 Feature test classes (150 total tests, 951 assertions)
```

---

## 🔄 Updating the Project After Changes

Whenever pulling updates or switching branches:

```bash
# 1. Pull latest commits from GitHub
git pull origin main

# 2. Run new migrations
php artisan migrate

# 3. Clear application caches
php artisan optimize:clear

# 4. Compile frontend assets
npm run build      # (or 'npm run dev' for development)
```

---

## 🛠️ Useful Commands & Troubleshooting

| Task / Problem | Command / Solution |
| :--- | :--- |
| **Run Automated Tests** | `php artisan test` *(150 tests, 951 assertions)* |
| **Clear All Application Caches** | `php artisan optimize:clear` |
| **Recompile Assets for Production** | `npm run build` |
| **Fix Broken Resumes or Logos** | `php artisan storage:link` *(Also supported via `/storage/{path}` route)* |
| **Reset Database with Fresh Seed** | `php artisan migrate:fresh --seed` |
| **List All Registered Routes (Web & API)** | `php artisan route:list` |
| **Inspect API Routes Exclusively** | `php artisan route:list --path=api` |
| **Database Connection Refused** | Ensure MySQL service is running in XAMPP/Laragon and credentials match `.env`. |
| **Vite Manifest Not Found** | Run `npm install && npm run build` (or start `npm run dev`). |
| **Android Network Security Config Error** | Set `android:usesCleartextTraffic="true"` in Android Manifest for HTTP endpoints. |

---

## 📄 License

This project is open-source software licensed under the [MIT License](https://opensource.org/licenses/MIT).