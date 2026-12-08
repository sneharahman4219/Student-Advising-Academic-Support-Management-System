# Project Description — EWU Student Advising Management System

## 1. Project overview

The EWU Student Advising Management System is a local, database-backed academic advising prototype for the CSE302 Database Systems project. It models how students, advisors, and administrators can coordinate advising appointments, course recommendations, academic records, and semester study plans.

## 2. Problem analysis

Academic advising information is connected across student profiles, advisor assignments, appointment requests, academic results, course prerequisites, and course recommendations. If these records are kept separately, it becomes difficult to confirm which advisor is responsible for a student, track appointment decisions, review course history, and retain a record of advising guidance. A relational database can store these connected records consistently and apply integrity rules.

## 3. Objectives

- Analyze an EWU-related academic advising workflow.
- Identify entities, attributes, relationships, business rules, and user roles.
- Prepare a Chen-notation ER model and convert it to a relational schema.
- Apply 1NF, 2NF, and 3NF principles.
- Implement MySQL/MariaDB tables, keys, constraints, a trigger, and a stored procedure.
- Develop a functional PHP GUI with CRUD and three role-specific workspaces.
- Demonstrate basic security through prepared statements, password hashing, CSRF protection, output escaping, and role authorization.
- Test the database and GUI and document actual outcomes.

## 4. Scope

### Core advising functions

- Admin manages users, departments, courses, semesters, and advisor assignments.
- Advisor reviews appointment requests, saves notes, and recommends courses.
- Student requests/cancels appointments, views advisor notes, and responds to recommendations.

### Academic-progress and planning enhancements

- Admin maintains a configurable demonstration grading scale and records marks.
- Student views transcript, CGPA, completed credits, and degree progress.
- Advisor views progress for assigned students.
- Admin defines prerequisite relationships.
- Advisor publishes a multi-course semester study plan; the system checks prerequisites.
- Student accepts or declines the plan.
- Important actions are recorded in an audit log.

## 5. Out of scope

- Integration with EWU's official student information system.
- University single sign-on or institutional identity verification.
- Official course registration or automated registration transactions.
- Automated email/SMS notifications or a mobile application.
- Production hosting and use of real student records.

## 6. Assumptions

- The project is demonstrated with fictional data on a local XAMPP environment.
- An administrator maintains academic reference records and creates accounts.
- Each student has at most one current advisor assignment.
- One student can have only one course plan per semester at a time.
- A course recommendation and academic result are unique for a student, course, and semester.
- The demo grade scale, department credit target, and prerequisite list are examples that must be checked against approved programme information before real use.
