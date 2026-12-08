# Changelog

## Fresh Complete Academic Advising Build — 1 December 2026

### Added / completed
- Fresh-install 15-relation MySQL/MariaDB schema with fictional sample data.
- Two database triggers that prevent overlapping pending/approved appointments on INSERT and UPDATE.
- Stored procedure `sp_refresh_student_academic_summary` for CGPA and completed-credit calculation.
- Eight validation queries demonstrating joins, aggregation, subquery, CTE, window function, M:N mapping, and recursive prerequisites.
- Chen-notation core and academic-planning ERD diagrams plus relational schema diagram.
- Expanded business-rule, data dictionary, relational schema, normalization, test, and evidence documentation.
- Updated appointment status transitions and explicit student-visible advisor notes.
- Updated team information using the contribution percentages supplied by the client.

### Preserved / extended
- PHP 8+ / PDO / MySQL-MariaDB / XAMPP stack.
- Admin, Advisor, and Student roles.
- User, department, course, semester, advisor assignment, appointment, and course recommendation workflows.
- Academic records, grading, prerequisites, semester plans, and audit log.

### Verification
- 28/28 PHP files pass `php -l` syntax validation.
- Chen ERD and relational-schema preview images generated.
- Live MySQL import, trigger/procedure execution, database smoke tests, browser/role tests, and Oracle Data Modeler evidence remain pending local XAMPP execution.
