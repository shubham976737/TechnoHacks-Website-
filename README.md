# TechnoHacks Solutions Pvt. Ltd. — Complete Website & Management Platform

A complete, modular, database-driven corporate website and multi-portal management platform built with **Core PHP**, **MySQL (PDO)**, **HTML5**, **CSS3**, **JavaScript**, and **Bootstrap 5**.

## Included Portals & Modules

- **Public Corporate Website**: Home, About Us, Dynamic Courses Catalog & Details, Dynamic Internships & Details, Services + Client Project Enquiry Form, Contact Form, FAQ, Approved Testimonials, Public Certificate Verification.
- **Student Registration & LMS Portal (`student/`)**: Registration with unique email & avatar upload, Course Registration & History, Internship Applications with Resume Upload, Course Materials & Lessons, Daily MCQ Quizzes (timed, attempt-limited, auto-graded), Assignments (file upload & feedback), Read-Only Attendance, Progress & Certificate Eligibility Tracker, Print-Ready Certificates, Notifications, Support Tickets.
- **Employee Portal (`employee/`)**: Unified staff portal (instructors are company employees — no separate Teacher Portal). Permission-scoped dashboards for Student Directory, Registration Approvals, Internship Reviews & Mentor Assignment, Assigned Courses & Lessons, Materials Upload, MCQ Quiz Builder & Results Export, Attendance Marking with Audit Log, Assignment Grading, Certificate Issuance, Client Enquiry CRM (notes, status history, follow-ups, quotations), and CSV Reports.
- **Super Admin Portal (`admin/`)**: Executive Dashboard with live KPIs & Chart.js pipeline chart, Student & Employee CRUD, Roles & Dynamic Permission Matrix, Courses/Categories/Batches, Internships, Registrations/Enrollments, LMS Announcements, Quizzes/Assignments/Attendance Oversight, Certificate Revocation, Full Client CRM & Quotations, Contact Messages, Support Tickets, Website CMS (Homepage, About, Services, FAQs, Testimonials), System Settings, Maintenance Mode, and Security Audit Logs.

## Security Architecture

- PDO prepared statements across all database queries (`ATTR_EMULATE_PREPARES => false`).
- Password hashing via `password_hash()` and verification via `password_verify()` (with automatic rehash check).
- CSRF tokens on all sensitive `POST` forms (`includes/csrf.php`).
- Server-side input validation and output escaping via `e()` (`htmlspecialchars`).
- Session hardening (`HttpOnly`, `SameSite=Lax`, `session_regenerate_id(true)`, inactivity timeout, login attempt throttling & lockout).
- Server-side Role-Based Access Control (`includes/permissions.php`) — permissions are enforced in PHP, not just hidden in UI.
- Secure file uploads using `finfo` MIME validation, extension allowlist, size limit, and random filenames (`uploads/.htaccess` blocks script execution; private subfolders deny direct HTTP access).
- Authorized download handler (`download.php`) checking session + RBAC ownership before serving resumes, materials, submissions, and enquiry attachments.
- One-time Super Admin setup script (`setup/create-admin.php`) that permanently locks once a Super Admin exists — **no hardcoded default admin password**.

## XAMPP Installation Instructions

1. **Install XAMPP** (PHP 8.0+ recommended, Apache & MySQL).
2. Place this project folder inside your XAMPP `htdocs` directory:
   - Example: `C:\xampp1\htdocs\technohacks\` (or `C:\xampp\htdocs\technohacks\`)
3. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
4. Open **phpMyAdmin** at `http://localhost/phpmyadmin/`.
5. Create/import the database by importing:
   - `database/technohacks_db.sql`
   - This creates the `technohacks_db` database, all normalized tables, foreign keys, indexes, roles, permissions, default settings, sample courses, internships, services, FAQs, and approved testimonials.
6. Verify database credentials in `config/database.php`:
   ```php
   define('DB_HOST', '127.0.0.1');
   define('DB_PORT', '3306');
   define('DB_NAME', 'technohacks_db');
   define('DB_USER', 'root');
   define('DB_PASS', ''); // Change if your MySQL root user has a password
   ```
7. Open the platform in your browser:
   - `http://localhost/technohacks/`
8. **Create the First Super Admin Account** securely:
   - Visit `http://localhost/technohacks/setup/create-admin.php`
   - Enter your name, email, and a strong password (minimum 8 chars with letters & numbers).
   - Once created, the setup script automatically locks itself. **In production, delete or move `setup/create-admin.php`.**
9. Sign in via `http://localhost/technohacks/login.php`.
   - From **Admin → Employees**, create employee accounts, assign roles (e.g., `Course Instructor`, `Student Coordinator`, `Internship Coordinator`, `Client Enquiry Manager`), and assign courses.
   - From **Admin → Settings**, customize company details, contact info, certificate signatory, upload limits, and optional SMTP settings.

## Email / SMTP Notes

Internal in-app notifications work immediately with zero email setup. If you want outgoing emails in production, configure SMTP fields inside **Admin → Settings** and verify PHP `mail()` / local SMTP relay availability. The system never fakes email delivery success when SMTP is disabled.

## End-to-End Test Checklist

1. **Student Workflow**: Register → Update profile/avatar → Register for course → Employee/Admin approves → Access Materials → Attempt Quiz → View Attendance → Submit Assignment → Employee grades → Issue Certificate → Verify on `verify-certificate.php`.
2. **Internship Workflow**: Admin creates/edits internship → Student applies with resume → Employee reviews/shortlists/approves → Assigns mentor → Tracks completion.
3. **Client Enquiry CRM Workflow**: Submit enquiry on `services.php#enquiry-form` → Receive unique `TH-ENQ-YYYY-XXXXX` → Employee gets notification → Assigns staff → Adds private internal note → Schedules follow-up → Records quotation → Converts status.
4. **Security Checks**: Verify invalid login lockout, duplicate registration rejection, student blocked from `admin/` & `employee/`, unauthorized `download.php` rejected, CSRF rejection on tampered POST, and executable upload blocked.
