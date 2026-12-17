# Campus Connect — REST API-Based Campus Application

A PHP + MySQL campus web application based on the **REST API-Based Campus Application Design** assignment.

## Features
- Student and faculty sign-in with role-based access.
- Dashboard with student, course, attendance and notice summaries.
- Student registration, listing, viewing, updating and deletion.
- Course listing and management.
- Attendance records and student attendance view.
- Campus notices with faculty/admin publishing controls.
- JSON REST API using GET, POST, PUT and DELETE.
- Prepared SQL statements, password hashing, session authentication and input validation.
- Responsive interface; no framework required.

## Technology
- Frontend: HTML5, CSS3, JavaScript (Fetch API)
- Backend: PHP 8+ (PDO; JSON REST API)
- Database: MySQL 8+ / MariaDB
- Local environment: XAMPP, Apache, PHP and MySQL
- API testing: Postman

## Setup with XAMPP
1. Copy the `campus_connect` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** from XAMPP Control Panel.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. Import `database/schema.sql` (it creates the `campus_connect` database and tables).
5. Open `http://localhost/campus_connect/setup.php` once. It creates the initial administrator account.
6. Sign in at `http://localhost/campus_connect/`.

### Initial administrator
- Email: `admin@campusconnect.local`
- Password: `Admin@123`

**Immediately change the initial password** after signing in. For safety, delete `setup.php` after successful setup.

## Database configuration
Edit `config/database.php` if your local MySQL credentials differ. XAMPP defaults are usually:
- Host: `localhost`
- Database: `campus_connect`
- Username: `root`
- Password: empty

## Roles
- **Admin:** manage students, courses, attendance and notices.
- **Faculty:** view students/courses, mark attendance and publish notices.
- **Student:** view own profile, courses, attendance and notices.

## REST API
All API endpoints are under `/api`. Requests and responses use JSON. Authentication uses the PHP session cookie; sign in through the web interface first, or use `/api/auth/login`.

| Method | Endpoint | Purpose |
|---|---|---|
| POST | `/api/auth/login` | Sign in |
| POST | `/api/auth/logout` | Sign out |
| GET | `/api/auth/me` | Current user |
| GET | `/api/students` | List students (admin/faculty) |
| GET | `/api/students/{id}` | Get student (authorized user) |
| POST | `/api/students` | Register student (admin) |
| PUT | `/api/students/{id}` | Update student (admin) |
| DELETE | `/api/students/{id}` | Delete student (admin) |
| GET | `/api/courses` | List courses |
| POST | `/api/courses` | Create course (admin) |
| PUT | `/api/courses/{id}` | Update course (admin) |
| DELETE | `/api/courses/{id}` | Delete course (admin) |
| GET | `/api/attendance` | Attendance list (admin/faculty) or own records (student) |
| GET | `/api/attendance/{studentId}` | Attendance for a student |
| POST | `/api/attendance` | Mark attendance (admin/faculty) |
| PUT | `/api/attendance/{id}` | Update attendance (admin/faculty) |
| DELETE | `/api/attendance/{id}` | Delete attendance (admin/faculty) |
| GET | `/api/notices` | View notices |
| POST | `/api/notices` | Publish notice (admin/faculty) |
| PUT | `/api/notices/{id}` | Update notice (admin/faculty) |
| DELETE | `/api/notices/{id}` | Delete notice (admin/faculty) |
| GET | `/api/dashboard` | Dashboard summary |

### Example JSON
Student registration:
```json
{
  "name": "Priya Patil",
  "email": "priya@example.com",
  "password": "Student@123",
  "department": "MCA",
  "semester": 1,
  "roll_no": "MCA026"
}
```
Attendance:
```json
{
  "student_id": 1,
  "course_id": 1,
  "date": "2026-12-17",
  "status": "Present"
}
```

## Test with Postman
1. `POST http://localhost/campus_connect/api/auth/login`
2. Body → raw → JSON:
   `{"email":"admin@campusconnect.local","password":"Admin@123"}`
3. Keep cookies enabled in Postman.
4. Test `GET /api/students`, then `POST /api/students`, `PUT /api/students/1`, and `DELETE /api/students/1`.
5. Use `GET /api/courses`, `GET /api/attendance`, and `GET /api/notices`.

## Git workflow
```bash
git init
git add .
git commit -m "Initial Campus Connect application"
git branch feature-student
git push -u origin main
```

## Important deployment notes
This project is configured for local XAMPP development. Before public deployment:
- Use HTTPS and strong unique credentials.
- Set secure session-cookie options for HTTPS.
- Move database credentials to environment variables.
- Disable or remove `setup.php`.
- Configure production database backups and least-privilege database access.
- Review authorization rules and test the APIs in Postman.
