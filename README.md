# Smart Class Attendance System with QR Code

A PHP 8 (PDO) + MySQL + Bootstrap 5 web application for university class attendance using rotating QR codes, anti-cheating checks, live teacher monitoring, and role-based dashboards.

## 1. Running on XAMPP (Localhost)
1. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
2. Open **phpMyAdmin** (`http://localhost/phpmyadmin`).
3. Click **Import** → choose `database/smart_attendance.sql` → click **Go** (this creates the `smart_attendance` database, tables, and sample data).
4. Open **`http://localhost/smart_attendance/`** in your browser.

## 2. Default Test Accounts
| Role | Email | Password |
|---|---|---|
| **Admin** | `admin@smartattendance.local` | `admin123` |
| **Teacher 1** | `abebe@smartattendance.local` | `teacher123` |
| **Teacher 2** | `sara@smartattendance.local` | `teacher123` |
| **Student 1..10** | `hana@student.local` (or `abel@student.local`, etc.) | `student123` |

## 3. Testing on a Phone Over Local Wi-Fi
1. Find your PC's local IP address by running `ipconfig` in Command Prompt (look for **IPv4 Address**, e.g. `192.168.1.10`).
2. Open `config/config.php` and update `BASE_URL`:
   ```php
   define('BASE_URL', 'http://192.168.1.10/smart_attendance');
   ```
3. Allow **Apache HTTP Server** through **Windows Defender Firewall** on Private networks.
4. **Camera / HTTPS Note:** Mobile browsers block camera access (`html5-qrcode`) on plain `http://192.168.x.x` (only `localhost` or `https://` is allowed).
   - If the camera is blocked on your phone, either use a free HTTPS tunnel like **ngrok**:
     ```powershell
     ngrok http 80
     ```
     and set `BASE_URL` to your `https://xxxx.ngrok-free.app/smart_attendance` URL, **or** use the manual token/URL input box on `student/scan.php`.

## 4. Testing Checklist
- [ ] **Admin Login:** Sign in as `admin@smartattendance.local`, view dashboard chart, and test CRUD on Departments, Teachers, Students, Courses, and Enrollments.
- [ ] **Teacher Login & QR Session:** Sign in as `abebe@smartattendance.local`, start a QR session for `CS401`, and verify the QR code rotates every 45 seconds and the live counter updates.
- [ ] **Student Scan:** Sign in as `hana@student.local` on `student/scan.php` (or open the QR URL `student/mark.php?token=...`), confirm attendance is marked `Present`.
- [ ] **Duplicate Scan Blocked:** Scan the same session again and verify `"Attendance already marked for this session."` is shown.
- [ ] **Expired Token Blocked:** Wait for the grace period or close the session, then scan an old token and verify `"Invalid or expired QR code."` is shown.
- [ ] **Auto-Absent:** Close the session early (`Close Session Early`) and verify non-scanning enrolled students are marked `Absent`.
- [ ] **Reports & Export:** Open `admin/reports.php` or `teacher/reports.php`, filter by course/date, export CSV, and test Print view.
