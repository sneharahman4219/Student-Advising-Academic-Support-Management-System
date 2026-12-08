# Relational Schema and Database Design

## Database overview

- Database: `student_advising_db`
- DBMS: MySQL / MariaDB
- Storage engine: InnoDB
- Character set: `utf8mb4`
- Relations: 15

## Notation

- `PK` = Primary Key
- `FK` = Foreign Key
- `UQ` = Unique constraint
- `NN` = NOT NULL
- `NULL` = Optional value

## Relational schema

```text
DEPARTMENTS(
  id PK, department_name UQ NN, department_code UQ NN,
  degree_credit_requirement NN, created_at
)

USERS(
  id PK, full_name NN, email UQ NN, password_hash NN,
  role NN, status NN, created_at
)

STUDENTS(
  user_id PK/FK -> USERS.id, student_id UQ NN,
  department_id FK -> DEPARTMENTS.id NN, batch NULL,
  cgpa NULL, credits_completed DECIMAL(6,1) NN
)

ADVISORS(
  user_id PK/FK -> USERS.id, department_id FK -> DEPARTMENTS.id NN,
  designation NN
)

COURSES(
  id PK, course_code UQ NN, course_title NN, credit_hours NN,
  department_id FK -> DEPARTMENTS.id NN, created_at
)

SEMESTERS(
  id PK, semester_name NN, academic_year NN,
  start_date NN, end_date NN, UQ(semester_name, academic_year)
)

ADVISOR_ASSIGNMENTS(
  id PK, student_user_id FK -> STUDENTS.user_id UQ NN,
  advisor_user_id FK -> ADVISORS.user_id NN, assigned_at
)

APPOINTMENTS(
  id PK, student_user_id FK -> STUDENTS.user_id NN,
  advisor_user_id FK -> ADVISORS.user_id NN,
  appointment_date NN, start_time NN, end_time NN,
  purpose NN, status NN, advisor_notes NULL, created_at
)

COURSE_RECOMMENDATIONS(
  id PK, student_user_id FK -> STUDENTS.user_id NN,
  advisor_user_id FK -> ADVISORS.user_id NN,
  course_id FK -> COURSES.id NN, semester_id FK -> SEMESTERS.id NN,
  recommendation_note NULL, status NN, created_at,
  UQ(student_user_id, course_id, semester_id)
)

GRADE_SCALES(
  id PK, grade_letter UQ NN, min_marks NN, max_marks NN,
  grade_point NN, is_passing NN, created_at
)

STUDENT_COURSE_RECORDS(
  id PK, student_user_id FK -> STUDENTS.user_id NN,
  course_id FK -> COURSES.id NN, semester_id FK -> SEMESTERS.id NN,
  marks NULL, grade_letter NULL, grade_point NULL,
  grade_scale_id FK -> GRADE_SCALES.id NULL,
  result_status NN, remarks NULL,
  recorded_by_user_id FK -> USERS.id NULL, created_at, updated_at,
  UQ(student_user_id, course_id, semester_id)
)

COURSE_PREREQUISITES(
  course_id PK/FK -> COURSES.id,
  prerequisite_course_id PK/FK -> COURSES.id,
  created_at
)

COURSE_PLANS(
  id PK, student_user_id FK -> STUDENTS.user_id NN,
  advisor_user_id FK -> ADVISORS.user_id NN,
  semester_id FK -> SEMESTERS.id NN, plan_title NN,
  advisor_note NULL, status NN, created_at, updated_at,
  UQ(student_user_id, semester_id)
)

COURSE_PLAN_ITEMS(
  id PK, plan_id FK -> COURSE_PLANS.id NN,
  course_id FK -> COURSES.id NN, sequence_no NN, item_note NULL,
  UQ(plan_id, course_id), UQ(plan_id, sequence_no)
)

AUDIT_LOGS(
  id PK, actor_user_id FK -> USERS.id NULL,
  action_type NN, entity_type NN, entity_id NULL,
  description NN, created_at
)
```

## Relationship and cardinality summary

| Relationship | Cardinality | Relational implementation |
|---|---|---|
| Department–Student | 1:N | `students.department_id` |
| Department–Advisor | 1:N | `advisors.department_id` |
| Department–Course | 1:N | `courses.department_id` |
| User–Student profile | 1:1 | `students.user_id` PK/FK |
| User–Advisor profile | 1:1 | `advisors.user_id` PK/FK |
| Student–Advisor assignment | N:1 from Student to Advisor | `advisor_assignments` with unique student FK and `assigned_at` |
| Student–Appointment | 1:N | `appointments.student_user_id` |
| Advisor–Appointment | 1:N | `appointments.advisor_user_id` |
| Student–CourseRecommendation | 1:N | `course_recommendations.student_user_id` |
| Advisor–CourseRecommendation | 1:N | `course_recommendations.advisor_user_id` |
| Course–CourseRecommendation | 1:N | `course_recommendations.course_id` |
| Semester–CourseRecommendation | 1:N | `course_recommendations.semester_id` |
| Student–CoursePlan | 1:N over time | `course_plans.student_user_id` |
| Advisor–CoursePlan | 1:N | `course_plans.advisor_user_id` |
| Semester–CoursePlan | 1:N | `course_plans.semester_id` |
| CoursePlan–Course | M:N | `course_plan_items`; relationship attributes `sequence_no`, `item_note` |
| Course–Course prerequisite | Recursive M:N | `course_prerequisites` |
| Student/Course/Semester–StudentCourseRecord | Each 1:N | `student_course_records` |
| GradeScale–StudentCourseRecord | 1:N | `student_course_records.grade_scale_id` |
| User–AuditLog | 1:N | `audit_logs.actor_user_id` |

## M:N mapping

A semester plan can include multiple courses, and a course can appear in multiple students' plans. The M:N relationship is resolved by `course_plan_items(plan_id, course_id, sequence_no, item_note)`. The `sequence_no` and `item_note` attributes describe the relationship instance, not the course or the plan independently.

## Referential integrity and workflow

Foreign keys prevent orphaned profile, advising, academic, and planning records. Application validation checks that an advisor acts only for assigned students and that prerequisites have been passed. Appointment-overlap triggers protect the database even when an INSERT or UPDATE is attempted outside the GUI.
