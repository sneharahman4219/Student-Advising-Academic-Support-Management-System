# Data Dictionary — 15 Relations

| Relation | Key fields | Purpose |
|---|---|---|
| `departments` | `id` PK; `department_code` UQ | Department name, code, and configurable degree-credit target. |
| `users` | `id` PK; `email` UQ | Login identity, password hash, role, and account status. |
| `students` | `user_id` PK/FK; `student_id` UQ | Student profile, department, batch, CGPA, and completed credits. |
| `advisors` | `user_id` PK/FK | Advisor profile, department, and designation. |
| `courses` | `id` PK; `course_code` UQ | Course title, credits, and department. |
| `semesters` | `id` PK; `(semester_name, academic_year)` UQ | Academic term and date range. |
| `advisor_assignments` | `id` PK; `student_user_id` UQ | Current student-to-advisor assignment and assigned date. |
| `appointments` | `id` PK | Appointment date/time, purpose, status, and advisor notes. |
| `course_recommendations` | `id` PK; `(student_user_id, course_id, semester_id)` UQ | Course advice and the student's response. |
| `grade_scales` | `id` PK; `grade_letter` UQ | Demonstration mark ranges, grade points, and pass/fail flag. |
| `student_course_records` | `id` PK; `(student_user_id, course_id, semester_id)` UQ | Student marks, grade snapshot, result status, and recorder. |
| `course_prerequisites` | `(course_id, prerequisite_course_id)` PK | Recursive course prerequisite relationship. |
| `course_plans` | `id` PK; `(student_user_id, semester_id)` UQ | Advisor's semester plan header and student response. |
| `course_plan_items` | `id` PK; `(plan_id, course_id)` UQ; `(plan_id, sequence_no)` UQ | Courses included in each plan and relationship attributes. |
| `audit_logs` | `id` PK | Key actions, actor, entity, description, and timestamp. |

## Important data types and constraints

- User IDs, course IDs, and semester IDs use unsigned integer keys.
- Emails, student IDs, department codes, and course codes are unique.
- Student CGPA is nullable until graded records exist and is constrained to 0.00–4.00.
- Student completed credits use `DECIMAL(6,1)` to preserve half-credit courses.
- Course credit hours must be positive.
- Appointment end time must be later than start time.
- Marks must be between 0 and 100; grade points must be between 0 and 4.
- Course plan items have unique course and sequence numbers within a plan.
- Foreign keys protect references between profiles, advising transactions, academic records, and plans.

## Demonstration data note

The fresh-install SQL includes fictional data: five departments, five advisors, ten students, ten courses, six semesters, ten grade-scale rows, ten appointments, ten recommendations, ten academic-result rows, five plans, and related child/audit rows. The grading scale and degree-credit targets are illustrative only.
