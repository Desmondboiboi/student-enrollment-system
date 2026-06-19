# MMU Student Enrollment System (SES)

**TSE6223 Software Engineering Fundamentals — Trimester March/April 2026**
**Faculty of Information Science & Technology, Multimedia University**

A web-based Student Enrollment System built with **PHP**, **MySQL**, **HTML**, **CSS**, and a touch of **JavaScript**. The system implements the functional and non-functional requirements specified in the project report (FR-01 to FR-04, NFR-01 to NFR-03), and matches the 5 UI screens described in Section 4.3.2.

---

## ✨ Features Implemented

### Student role
- ✅ **Login / Register** (FR-01) — secure auth using `password_hash()` (bcrypt, exceeds NFR-01)
- ✅ **Dashboard** — overview of credits, available courses, recent activity
- ✅ **Course Registration** (FR-02) — filter by programme/trimester, search, real-time quota
- ✅ **Add / Drop Subjects** (FR-03) — with confirmation dialogs
- ✅ **Live Quota Updates** (FR-04) — atomic transactions with row locking
- ✅ **Weekly Timetable** — auto-generated from enrolled courses
- ✅ **Profile & Password Change**

### Administrator role
- ✅ **Admin Dashboard** — system-wide statistics
- ✅ **Manage Students** — full CRUD + password reset
- ✅ **Manage Courses** — full CRUD + quota updates (with safety check against current enrollments)
- ✅ **View All Enrollments** — filter by status (enrolled / dropped)
- ✅ **Reports & CSV Export** — students, courses, enrollments

### Non-Functional Requirements Met
| ID     | Requirement                                            | Implementation                                                                |
|--------|--------------------------------------------------------|-------------------------------------------------------------------------------|
| NFR-01 | Password encryption                                    | Bcrypt via `password_hash()` (stronger than the SHA-256 baseline in the spec) |
| NFR-02 | Availability                                           | Stateless PHP — runs on standard LAMP/XAMPP                                   |
| NFR-03 | Process enrollment in < 2s                             | Indexed queries + single DB transaction per enrollment                        |

---

## 🛠 Setup Instructions (XAMPP — recommended)

### 1. Install XAMPP
Download from [https://www.apachefriends.org/](https://www.apachefriends.org/) and install it. Start **Apache** and **MySQL** from the XAMPP Control Panel.

### 2. Copy the project into htdocs
Place this folder so the path becomes:
```
C:\xampp\htdocs\mmu_ses\
```
(On macOS/Linux: `/Applications/XAMPP/htdocs/mmu_ses/` or `/opt/lampp/htdocs/mmu_ses/`)

### 3. Create the database
1. Open `http://localhost/phpmyadmin` in your browser.
2. Click the **Import** tab.
3. Choose the file `database/ses_setup.sql` from this project.
4. Click **Import**. You should see a green "Import has been successfully finished" message.

This creates the `mmu_ses` database with all 4 tables and sample data (2 admins, 4 students, 8 courses).

### 4. Open the site
Visit:
```
http://localhost/mmu_ses/
```
You will be redirected to the login page.

---

## 🔑 Demo Credentials

Password for **all** demo accounts: `password123`

### Students (login as: Student)
| Student ID    | Name                          | Programme | Trimester |
|---------------|-------------------------------|-----------|-----------|
| `253UT256KY`  | Andrew Lim Zi Fei             | AI        | 2         |
| `253UT256JW`  | Desmond Choi Lip Sheng        | AI        | 2         |
| `243UT245X0`  | Siti Saimah Binti Abd Hamid   | AI        | 2         |
| `261UT240PM`  | Lim Yee Chen                  | AI        | 2         |

### Administrators (login as: Administrator)
| Admin ID  | Name                |
|-----------|---------------------|
| `ADM001`  | Dr. Tan Wei Ming    |
| `ADM002`  | Ms. Lim Su Yin      |

---

## 📁 Project Structure

```
mmu_ses/
├── README.md                    ← this file
├── index.php                    ← root redirect
├── login.php                    ← Screen 1: Login
├── register.php                 ← Student self-registration
├── logout.php
│
├── database/
│   └── ses_setup.sql            ← Run this in phpMyAdmin to create everything
│
├── assets/
│   └── css/
│       └── style.css            ← All styles (no external frameworks)
│
├── includes/
│   ├── db.php                   ← PDO connection (edit credentials here if needed)
│   ├── auth.php                 ← session + role-guard helpers
│   ├── header.php               ← shared sidebar layout
│   └── footer.php
│
├── student/
│   ├── dashboard.php            ← Screen 2: Student Dashboard
│   ├── courses.php              ← Screen 3: Course Registration Page
│   ├── my_courses.php           ← Screen 4: Add / Drop Subject
│   ├── timetable.php            ← Weekly schedule view
│   └── profile.php
│
└── admin/
    ├── dashboard.php            ← Admin overview
    ├── students.php             ← Screen 5: Manage Students (CRUD)
    ├── courses.php              ← Manage Courses (CRUD)
    ├── enrollments.php          ← View all enrollments
    └── reports.php              ← Stats + CSV exports
```

---

## 🔒 Security Notes

- All SQL uses **prepared statements** (PDO) — protects against SQL injection.
- All user input is escaped with `htmlspecialchars()` on output — protects against XSS.
- Passwords are hashed with PHP's `password_hash()` using **bcrypt** (stronger than the SHA-256 specified in NFR-01).
- Sessions are **regenerated** on login to defend against session fixation.
- Role-based access control: students cannot reach admin pages, and vice versa.

---

## 🧪 Suggested Test Cases (matches Testing section of report)

| # | Test                                                    | Expected Result                                  |
|---|---------------------------------------------------------|--------------------------------------------------|
| 1 | Login with valid student credentials                    | Redirected to Student Dashboard                  |
| 2 | Login with wrong password                               | "Invalid credentials" error                      |
| 3 | Enroll in a course with seats available                 | Confirmation message + count increases by 1      |
| 4 | Try to enroll in a full course                          | "Course is full" error                           |
| 5 | Drop an enrolled course                                 | Warning + count decreases by 1                   |
| 6 | Try to access `admin/dashboard.php` as a student        | Redirected to login                              |
| 7 | Admin adds a duplicate course code                      | "Duplicate code" error                           |
| 8 | Admin tries to set quota lower than current enrollment  | Error preventing the change                      |
| 9 | Export enrollments to CSV                               | File downloads with all records                  |

---

## 🐛 Troubleshooting

**"Database connection failed"**
- Make sure MySQL is running in the XAMPP Control Panel.
- If your MySQL has a root password set, edit `includes/db.php` and put the password in `DB_PASS`.

**"404 Not Found" on every page**
- The folder must be inside `htdocs/`, and you must access it via `http://localhost/mmu_ses/` (not by double-clicking the `.php` files).

**Cannot log in with the demo accounts**
- Confirm the SQL import was successful — `mmu_ses` should appear in the phpMyAdmin sidebar with 4 tables: `students`, `administrators`, `courses`, `enrollments`.
- The seeded password for all demo accounts is exactly `password123` (lowercase).

---

## 👥 Team

**Team Name:** The Tech Titan

| Student ID    | Name                          | Programme |
|---------------|-------------------------------|-----------|
| 253UT256KY    | Andrew Lim Zi Fei             | AI        |
| 253UT256JW    | Desmond Choi Lip Sheng        | AI        |
| 243UT245X0    | Siti Saimah Binti Abd Hamid   | AI        |
| 261UT240PM    | Lim Yee Chen                  | AI        |
