# Smart Hostel Management System

A production-style hostel management platform built with **PHP 8 (MVC-inspired structure), MySQL, Bootstrap 5, and Chart.js**, designed to run on XAMPP with no major configuration changes.

All modules from the original specification are implemented end-to-end: authentication, student management, hostel/room management, room allocation, visitor management + QR check-in, rent & payments, complaints, notice board, leave management, maintenance, reports, activity logs, and system settings — across all four roles (Super Admin, Hostel Manager, Security Guard, Student).

---

## ✅ What's included

- **Full normalized MySQL schema** (19 tables) covering every module in the spec: users/roles, students, hostels/rooms, allocations, waiting list, visitors, QR scan logs, invoices, payments, complaints (+ comments), notices, leave applications, maintenance requests, activity logs, system settings.
- **Complete authentication system**: registration, email OTP verification, login with account lockout after failed attempts, "Remember Me", forgot/reset password via emailed token, secure session handling, role-based access control, and idle auto-logout (client + server enforced).
- **Security hardening**: PDO prepared statements everywhere (SQL injection protection), CSRF tokens on every form, `password_hash()`/`password_verify()` (bcrypt), HttpOnly + SameSite session cookies, MIME-verified file upload validation helper, `.htaccess` deny rules on `/config`, `/includes`, and PHP execution inside `/uploads`.
- **Role-based dashboards** for Super Admin/Hostel Manager, Security Guard, and Student — each with live stats pulled from the database and (for admin) four Chart.js visualizations: Monthly Revenue, Room Occupancy, Complaint Statistics, Student Growth.
- **Student Management** (`admin/students.php`, `admin/student_edit.php`): search/filter/export, approve/reject/suspend/delete workflow, full profile editing, document uploads.
- **Hostel & Room Management** (`admin/rooms.php`): hostel CRUD, room CRUD with images, facilities, auto-recalculated vacancy status.
- **Room Allocation** (`admin/allocations.php`): allocate, transfer, waiting list, full allocation history.
- **Visitor Management + QR System**: guard-side check-in/out and blacklist (`security/visitors.php`), admin overview (`admin/visitors.php`), student QR ID card rendered client-side (`student/my_qr.php`), and a camera-based QR scanner with manual fallback (`security/scan_qr.php` + `security/verify_qr.php`).
- **Rent & Payments**: monthly invoice generation, overdue flagging, and payment verification for staff (`admin/payments.php`); invoice list + demo cash/bank payment submission for students (`student/payments.php`); printable receipt (`student/receipt.php`).
- **Complaints**: submission with photo + priority for students (`student/complaints.php`), assignment/status/comment-thread workflow for staff (`admin/complaints.php`).
- **Notice Board** (`admin/notices.php`, `student/notices.php`): pin, schedule, PDF attachment.
- **Leave Management** (`student/leave.php`, `admin/leave.php`): apply, approve/reject, history.
- **Room Change Requests** (`student/room_change.php`): feeds the same waiting list the manager reviews in Allocations.
- **Maintenance Module** (`admin/maintenance.php`): log by category, assign worker, track status to completion.
- **Reports** (`admin/reports.php`): Student, Room, Occupancy, Visitor, Rent Collection, Complaint, and Leave reports with date filtering and CSV (Excel-compatible) export.
- **Activity Logs / Audit Trail** (`admin/activity_logs.php`): every sensitive action across the app is logged with actor, module, IP, and timestamp.
- **System Settings** (`admin/settings.php`, Super Admin only): site name/theme, late fee %, SMTP reference values, backup guidance.
- **Reusable UI shell**: shared header/sidebar/topbar/footer partials, White/Dark-Blue/Emerald theme, responsive sidebar, dark mode toggle, toast notifications, confirmation dialogs.
- **Email system**: works out of the box in dev mode (writes to `/uploads/mail_log.txt`) and switches to real SMTP automatically once you install PHPMailer and set credentials in `config/config.php`. Includes a cron-ready payment reminder script (`helpers/send_payment_reminders.php`).

### Known simplifications (worth knowing before you demo this)

- **PDF generation**: True PDF file output (invoices, room agreements) isn't wired up because that needs a library like `dompdf`, which isn't installed by default. Receipts and reports instead use print-friendly HTML pages (`window.print()` → "Save as PDF" works in every browser) — genuinely functional, just not a server-generated `.pdf` file. Add `composer require dompdf/dompdf` if you want true server-side PDFs.
- **QR codes**: Generated and scanned as plain text codes via client-side JS libraries (`qrcodejs` for display, `html5-qrcode` for camera scanning) rather than a server-side PHP QR image library — no Composer dependency required, fully functional for check-in/verification.
- **This code has not been executed against a live PHP/MySQL server** (this build environment doesn't have one). Every file was checked for brace/paren balance and every `include`/`require`/nav link path was verified to resolve — but a real smoke test on your XAMPP setup is still worth doing, especially the full auth flow end to end.

---

## 📦 Installation (XAMPP)

1. Copy the `hostel-management` folder into `C:\xampp\htdocs\` (Windows) or `/Applications/XAMPP/xamppfiles/htdocs/` (Mac).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`), click **Import**, choose `database/schema.sql`, and run it. This creates the `hostel_management` database and all tables. No demo data is included — only the four fixed roles and default system settings the app needs to run.
4. If your MySQL root user has a password, set it in `config/database.php` (`DB_PASS`).
5. In your browser, visit:
   `http://localhost/hostel-management/database/create_admin.php`
   Fill in your name, email, and password to create your **first Super Admin account**. This script disables itself the moment any account exists, so it can only ever be used once — **delete the file afterward**.
6. Log in as that Super Admin at `http://localhost/hostel-management/`.

### How to get other roles into the system

| Role | How the account is created |
|---|---|
| **Super Admin** | Only the very first one comes from `create_admin.php`. Additional Super Admins are created (or promoted from another role) by an existing Super Admin under **Admin → Staff Accounts**. |
| **Hostel Manager** | Self-registers from the login page's "Create an account" link (choose **Hostel Manager**), or is created directly by a Super Admin under **Admin → Staff Accounts**. Self-registered managers need Super Admin approval before they can log in. |
| **Security Guard** | Created directly by a Super Admin under **Admin → Staff Accounts** — there's no public registration for this role. |
| **Student** | Self-registers from the login page (choose **Student**), verifies their email via OTP, then needs approval from a Super Admin or Hostel Manager under **Admin → Students** before they can log in. |

A Super Admin can also **change anyone's role** later (e.g. promote a Hostel Manager to Super Admin) from **Admin → Staff Accounts** — no need to delete and recreate the account.

### Enabling real email (optional)

By default, OTPs and password-reset links are written to `uploads/mail_log.txt` instead of being emailed, so you can test the full auth flow without any mail server. To send real emails:

```bash
composer require phpmailer/phpmailer
```

Then fill in `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD` in `config/config.php`. `helpers/mailer.php` will automatically switch to SMTP once `vendor/autoload.php` exists and `MAIL_HOST` is set.

### Student payment methods

Students can pay via **Cash** (at the hostel office), **bKash**, **Nagad**, **Rocket**, or **Bank Transfer** — all four non-cash methods require a transaction/reference ID, which staff then verify under **Admin → Rent & Payments** before the invoice is marked paid.

---

## 🗂 Project structure

```
hostel-management/
├── assets/            css, js, images
├── uploads/            student photos, receipts, QR codes, mail_log.txt (dev)
├── config/             config.php, database.php  (web access denied)
├── includes/           auth_check, security, functions, header/sidebar/topbar/footer (web access denied)
├── helpers/            mailer.php
├── database/           schema.sql, create_admin.php
├── auth/               login, register, verify_otp, forgot/reset password, logout
├── account/             profile.php (public entry point for the protected profile page)
├── admin/               dashboard.php (Super Admin + Hostel Manager)
├── security/             dashboard.php (Security Guard)
├── student/              dashboard.php (Student)
├── index.php             role-based router
└── README.md
```

`/config` and `/includes` are protected by `.htaccess` (`Require all denied`) since they're only ever loaded server-side via PHP `include`/`require`, never requested directly over HTTP.

---

## 🔐 Security notes

- All SQL uses PDO prepared statements with `ATTR_EMULATE_PREPARES` disabled.
- All forms require a valid CSRF token (`require_csrf()`).
- All output is escaped via `clean()` (a `htmlspecialchars` wrapper) to prevent XSS.
- Sessions use HttpOnly + SameSite=Lax cookies, are regenerated periodically, and enforce a 30-minute idle timeout server-side (mirrored client-side in `assets/js/main.js`).
- File uploads (once wired into the Student/Complaint/Maintenance modules) should always go through `validate_uploaded_file()` in `includes/security.php`, which checks extension **and** real MIME type, and `safe_filename()` to prevent path traversal / overwrite attacks.

---

## 🧭 Where everything lives

| Module | Files |
|---|---|
| Auth | `auth/*.php`, `database/create_admin.php` |
| Dashboards | `admin/dashboard.php`, `security/dashboard.php`, `student/dashboard.php` |
| Staff Accounts (approve/create/change roles) | `admin/users.php` |
| Students | `admin/students.php`, `admin/student_edit.php` |
| Hostels/Rooms | `admin/rooms.php` |
| Allocation | `admin/allocations.php`, `student/room_change.php` |
| Visitors + QR | `admin/visitors.php`, `security/visitors.php`, `security/scan_qr.php`, `security/verify_qr.php`, `student/my_qr.php` |
| Rent & Payments | `admin/payments.php`, `student/payments.php`, `student/receipt.php`, `helpers/send_payment_reminders.php` |
| Complaints | `admin/complaints.php`, `student/complaints.php` |
| Notices | `admin/notices.php`, `student/notices.php` |
| Leave | `admin/leave.php`, `student/leave.php` |
| Maintenance | `admin/maintenance.php` |
| Reports | `admin/reports.php` |
| Logs & Settings | `admin/activity_logs.php`, `admin/settings.php` |
| Profile | `account/profile.php` (public entry) → `includes/profile_page.php` (protected logic) |

## 🚀 Possible next steps

The foundation supports extending further if you want: real PDF generation via `dompdf`, SMS notifications, a payment gateway integration (bKash/Stripe/etc. instead of the demo cash/bank flow), multi-language support, or a REST API layer for a future mobile app. Just ask.
