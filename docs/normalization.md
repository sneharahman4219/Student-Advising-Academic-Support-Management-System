# Database Normalization Analysis

## 1. Purpose

Normalization organizes data to reduce duplication and prevent insertion, update, and deletion anomalies. The Student Advising Management System uses 15 relations. The analysis follows the relational schema created in `database/schema.sql`.

## 2. First Normal Form (1NF)

A relation is in 1NF when each field contains one atomic value and there are no repeating groups or multi-valued columns.

The design follows 1NF:

- Each user, student, advisor, department, course, and semester is stored as one row.
- An appointment stores one date/time interval, one purpose, one status, and one optional advisor note.
- A recommendation stores one student, advisor, course, and semester per row.
- Academic results are stored as separate student-course-semester rows.
- Course prerequisites are represented by one course pair per row in `course_prerequisites`.
- A semester plan stores its header in `course_plans`; each selected course is stored in `course_plan_items`.
- Audit events are stored one event per row.

No repeating columns such as `course_1`, `course_2`, or comma-separated course lists are stored in the database.

## 3. Second Normal Form (2NF)

A relation is in 2NF when it is in 1NF and every non-key attribute depends on the whole candidate key, not merely part of a composite candidate key.

Important candidate keys include:

- `semesters`: `(semester_name, academic_year)`.
- `course_recommendations`: `(student_user_id, course_id, semester_id)`.
- `student_course_records`: `(student_user_id, course_id, semester_id)`.
- `course_prerequisites`: `(course_id, prerequisite_course_id)`.
- `course_plans`: `(student_user_id, semester_id)`.
- `course_plan_items`: `(plan_id, course_id)`.

The non-key attributes in these relations describe the complete candidate key. For example, `sequence_no` and `item_note` depend on the complete plan/course pair, not only on `plan_id` or only on `course_id`.

## 4. Third Normal Form (3NF)

A relation is in 3NF when it is in 2NF and non-key attributes do not depend transitively on another non-key attribute.

The schema separates reusable reference data from transactional data:

- Department names, codes, and credit targets are stored in `departments`; related records store `department_id`.
- Common account data is stored once in `users`; `students` and `advisors` store role-specific profile attributes.
- Course descriptions are stored in `courses`; recommendations, results, prerequisites, and plan items reference `course_id`.
- Semester names and dates are stored in `semesters`; advising and result records reference `semester_id`.
- Grade mark ranges and grade points are stored in `grade_scales`.
- Plan headers are separated from repeated course items.
- Audit events reference actor and entity identifiers instead of duplicating complete account or course descriptions.

## 5. Functional dependency examples

```text
users:
  id -> full_name, email, password_hash, role, status, created_at
  email -> id, full_name, password_hash, role, status, created_at

departments:
  id -> department_name, department_code, degree_credit_requirement
  department_code -> id, department_name, degree_credit_requirement

students:
  user_id -> student_id, department_id, batch, cgpa, credits_completed
  student_id -> user_id, department_id, batch, cgpa, credits_completed

courses:
  id -> course_code, course_title, credit_hours, department_id
  course_code -> id, course_title, credit_hours, department_id

semesters:
  (semester_name, academic_year) -> id, start_date, end_date

course_recommendations:
  (student_user_id, course_id, semester_id) -> advisor_user_id, recommendation_note, status

student_course_records:
  (student_user_id, course_id, semester_id) -> marks, grade_letter, grade_point, grade_scale_id, result_status

course_prerequisites:
  (course_id, prerequisite_course_id) -> created_at

course_plans:
  (student_user_id, semester_id) -> advisor_user_id, plan_title, advisor_note, status

course_plan_items:
  (plan_id, course_id) -> sequence_no, item_note
```

## 6. Controlled summary caching and grade snapshots

`students.cgpa` and `students.credits_completed` are cached summary values used by dashboards. Their source of truth is the detailed `student_course_records` data joined to `courses`. The stored procedure `sp_refresh_student_academic_summary` recalculates the summary after an academic record is created, updated, or deleted through the application.

`student_course_records.grade_letter` and `grade_point` are snapshots of the grade awarded when the result was recorded. They are retained so a later edit to a demonstration grade-scale range does not silently rewrite an already recorded result. This is a deliberate historical snapshot, not a replacement for the grade-scale reference table.

Credits are stored as `DECIMAL(6,1)` because course credit hours may include half-credit values such as 4.5.

## 7. Conclusion

The design uses atomic attributes, candidate keys, junction tables, and separation of reusable reference data from transactions to support 1NF, 2NF, and 3NF. The CGPA/credit summary is a controlled cached value, and grade values are retained as historical snapshots. The final physical model should be reviewed in Oracle SQL Developer Data Modeler against the supplied SQL DDL.
