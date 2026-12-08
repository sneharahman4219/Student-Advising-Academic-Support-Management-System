# Build Information

- Project: EWU Student Advising Management System
- Course: CSE302 — Database Systems
- Application: PHP 8+ / PDO / HTML / CSS
- Database: MySQL / MariaDB (XAMPP)
- Database relations: 15
- Trigger objects: 2 (appointment overlap prevention on INSERT and UPDATE)
- Stored procedures: 1 (`sp_refresh_student_academic_summary`)
- Validation SQL queries: 8
- Roles: Admin, Advisor, Student
- Academic enhancements: marks/grading, CGPA/credit progress, prerequisites, semester plans, audit log
- Demo password: `DemoPass@123` for fictional seed accounts; change before sharing.

## Verification status

The PHP source is statically checked with `php -l` during package preparation. Live database import, trigger/procedure execution, browser tests, role-permission tests, and Data Modeler screenshots must be completed on the local XAMPP environment. See `docs/verification_log.md`.
