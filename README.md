# Student Advising & Academic Support Management System

A PHP + MySQL/MariaDB academic advising application prototype for the CSE302 Database Systems project at East West University. It provides separate Admin, Advisor, and Student workspaces and demonstrates relational design, normalization, SQL constraints, CRUD, a trigger, a stored procedure, validation queries, and role-based GUI workflows.

## Approved tool environment

The project is designed to run with the tools identified by the client:

- **XAMPP** — Apache, PHP, and MariaDB/MySQL.
- **Oracle SQL Developer Data Modeler** — review and document the relational model.
- **Visual Studio Code** — edit PHP, SQL, HTML, and CSS source files.
- **Microsoft Edge** — run and test the local application.

No Laravel, Node.js, Composer packages, external framework, or additional desktop application is required.

## Features by role

### Administrator

- Create, view, update, activate/deactivate, and delete user accounts.
- Maintain departments and configurable degree-credit targets.
- Manage the course catalog and semesters.
- Assign, reassign, and remove academic advisors.
- Configure mark ranges, letter grades, and grade points.
- Create, update, and delete fictional student course records.
- Define course prerequisite relationships.
- Review the audit log of important actions.

### Advisor

- Review assigned students' appointment requests.
- Approve or reject pending appointments and complete approved appointments after the scheduled end time.
- Save advising notes that are visible to the student.
- View academic progress and course history for assigned students only.
- Create and delete individual course recommendations.
- Publish multi-course semester study plans after prerequisite checks.

### Student

- View CGPA, completed credits, degree-credit progress, and transcript.
- Request appointments with the assigned advisor and cancel pending requests.
- View appointment status and advisor notes.
- Accept or decline individual course recommendations.
- Review and accept or decline semester study plans.

## Database design and academic requirements

The fresh-install database contains **15 relations**:

1. `users`
2. `departments`
3. `students`
4. `advisors`
5. `courses`
6. `semesters`
7. `advisor_assignments`
8. `appointments`
9. `course_recommendations`
10. `grade_scales`
11. `student_course_records`
12. `course_prerequisites`
13. `course_plans`
14. `course_plan_items`
15. `audit_logs`

The schema includes primary keys, foreign keys, unique constraints, NOT NULL rules, CHECK constraints, two appointment-overlap triggers, and the stored procedure `sp_refresh_student_academic_summary`. The `course_plan_items` relation resolves the CoursePlan–Course M:N relationship and stores relationship attributes `sequence_no` and `item_note`. The `course_prerequisites` relation represents a recursive Course–Course relationship.

See `START_HERE.txt` for a short Windows/XAMPP checklist.

## Fresh installation on XAMPP

> **Important:** `database/schema.sql` is a fresh-install script. It drops and recreates the project's tables and fictional demo data. Back up any existing `student_advising_db` before importing it.

1. Close any old project tab and make a backup in phpMyAdmin: select `student_advising_db` → **Export** → **Quick** → **SQL**.
2. Start **Apache** and **MySQL** in XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin/` in Microsoft Edge.
4. Select the `student_advising_db` database if it exists. If it does not exist, the SQL script creates it.
5. If the database does not exist, create `student_advising_db` in phpMyAdmin first. Click its name in the left sidebar so it is the selected database.
6. Open the **Import** tab and import `database/schema.sql` from this project. The script recreates the 15 tables, trigger/procedure objects, and fictional seed data.
7. Open `http://localhost/student_advising_system/login.php`.
8. Sign in using one of the demo accounts below.

### Fictional demo accounts

All demo accounts use the password **`DemoPass@123`**.

| Role | Email | Password |
|---|---|---|
| Admin | `admin@example.test` | `DemoPass@123` |
| Advisor | `advisor01@example.test` | `DemoPass@123` |
| Student | `student01@example.test` | `DemoPass@123` |

Additional advisor accounts are `advisor02@example.test` through `advisor05@example.test`; additional student accounts are `student02@example.test` through `student10@example.test`. All use the same demo password. These are fictional test accounts, not EWU institutional accounts. Change the passwords before sharing the project. Do not use real student marks or personal information in the demo database.

The `setup.php` page is retained as a one-time fallback for an empty database. It is disabled when the seeded user accounts already exist. It is not needed for the normal demo installation.

## Database validation and SQL features

- `database/schema.sql` — complete fresh-install SQL script, seed data, two triggers, and one stored procedure.
- `database/validation_queries.sql` — eight validation queries demonstrating joins, aggregation, a subquery, CTEs, window functions, M:N mapping, and recursive prerequisites.
- `tests/run_database_tests.php` — transaction-based database smoke tests. The script rolls back its generated test rows.

After importing the schema and confirming that MySQL is running, open a terminal in the project folder and run:

```bat
cd C:\xampp\htdocs\student_advising_system
C:\xampp\php\php.exe tests\run_database_tests.php --confirm
```

If the PHP executable is already on your PATH, `php tests/run_database_tests.php --confirm` also works.

The test runner refuses to run unless the connected database is named `student_advising_db`. It checks table/object existence, CRUD operations, constraints, appointment-overlap triggers, the CGPA stored procedure, prerequisite/plan relationships, audit logging, and prepared-statement handling. Record the actual output and a screenshot for the report.

## Oracle SQL Developer Data Modeler

See `docs/data_modeler_steps.md`. The two Chen-notation ERD source files and preview images are:

- `database/erd_chen_core.dot` / `docs/erd_chen_core.png`
- `database/erd_chen_academic.dot` / `docs/erd_chen_academic.png`

The relational schema and data dictionary are in `docs/relational_schema.md` and `docs/data_dictionary.md`. Use Oracle SQL Developer Data Modeler to create/save the relational model and capture its own model screenshot for the report. The `.dot` files are diagram source references; they do not require the team to install Graphviz.

## Testing and report evidence

Read `docs/test_plan.md` and `docs/report_evidence_checklist.md`. The package preparation includes static PHP syntax checks, but live MySQL, browser, and role-permission results must be recorded after running the application locally. Do not mark a test as passed until it has actually been executed. The report draft contains evidence placeholders; replace them with screenshots captured from the local XAMPP/Edge run.

## Important academic-data notes

- The initial grade scale is **demonstration data only**. It is not represented as the official EWU grading policy. Verify the approved programme grading policy before using real marks.
- Department credit targets and course prerequisites are configurable demo values. Confirm them against the approved curriculum before real use.
- A semester study plan is advising guidance only. Accepting it does **not** register a student in official courses.
- CGPA and completed credits are calculated from fictional course-result records. The stored procedure calculates a credit-weighted CGPA and credits for distinct passed courses.
- The application is an academic prototype. It is not connected to EWU's official student information system and does not verify institutional identities.

## GitHub publication checklist

The CSE302 project brief requires a public GitHub repository containing source code, SQL/database scripts, README, project description, and setup instructions. Create the repository using the team's approved GitHub account and add the actual public URL to the report cover page. Do not include real credentials, `config/local.php`, or a database export containing personal data.

## Final submission files

The latest final report is included in both formats:
- `docs/CSE302_Student_Advising_Final_Report_Final.pdf`
- `docs/CSE302_Student_Advising_Final_Report_Final.docx`

The project presentation is `docs/CSE302_Student_Advising_Project_Presentation.pptx`.
See `START_HERE.txt` for the concise setup instructions and `docs/FINAL_SUBMISSION_CONTENTS.txt`
for the package inventory and evidence notes.


## Team Members & Contributions

This project was developed collaboratively by a team of three members as part of the CSE302 Database Systems course at East West University. The project responsibilities were divided into three major areas to ensure systematic database design, implementation, application development, and testing.

### 1. Sneha Rahman — Database Implementation (34%)

Responsible for implementing the database structure and core database functionalities.

- MySQL Database Implementation
- Creation and implementation of 15 database tables
- SQL Queries using JOIN, GROUP BY, and Aggregate Functions
- Implementation of Database Constraints
- Development of Appointment Overlap Triggers
- Implementation of Stored Procedures
- CGPA and Grade Calculation

### 2. Sadia Akther — Application Development & Testing (33%)

Responsible for developing the web-based application, integrating its functionalities, and conducting system testing.

- HTML, CSS, and PHP Implementation
- Development of Admin, Faculty, and Student Dashboards
- Implementation of Role-Based Login System
- CRUD (Create, Read, Update, Delete) Operations
- Security and Access Control
- XAMPP Configuration and Environment Setup
- System Testing and Live Demonstration

### 3. Dipty Islam Dola — Database Design (33%)

Responsible for analyzing system requirements and designing the database structure and relationships.

- Requirement Analysis
- Entity Relationship Diagram (ERD) Development
- Relational Schema Design
- Database Normalization (1NF, 2NF, and 3NF)
- Identification of Primary Keys, Foreign Keys, and Relationships
- ERD Design using Draw.io
- Relational Data Modeling using Oracle SQL Developer Data Modeler

### GitHub Collaboration and Code Organization

GitHub serves as the centralized platform for hosting and organizing the project's source code, SQL scripts, and documentation.

The repository supports project organization and collaboration through:

- Centralized storage and accessibility of project resources.
- Organized directory structures for database scripts, application source code, documentation, and testing files.
- Version control through Git commits to maintain a history of project updates.
- Easier code review, maintenance, and sharing of project resources.
- Improved coordination and transparency throughout the development process.

The division of responsibilities helped the team maintain a structured workflow and integrate database design, implementation, and application development into a unified academic project.
