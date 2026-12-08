# Business Rules and Enforcement

| Rule ID | Business rule | Source | Enforcement mechanism |
|---|---|---|---|
| BR-01 | A student can have at most one current advisor assignment. | Stated in the system scenario | `UNIQUE(student_user_id)` in `advisor_assignments` |
| BR-02 | An appointment end time must be later than its start time. | Stated in the system scenario | `CHECK(end_time > start_time)` and PHP validation |
| BR-03 | A student or advisor cannot have overlapping pending/approved appointments on the same date. | Self-identified | BEFORE INSERT and BEFORE UPDATE triggers; PHP pre-check for a clear message |
| BR-04 | A student can receive only one recommendation for a given course and semester. | Self-identified | `UNIQUE(student_user_id, course_id, semester_id)` |
| BR-05 | A student can respond to a recommendation only while its status is `recommended`. | Self-identified | Conditional UPDATE in the Student PHP workflow |
| BR-06 | An advisor may create recommendations and semester plans only for students currently assigned to that advisor. | Self-identified | Advisor assignment checks in PHP before INSERT |
| BR-07 | Marks must be between 0 and 100; a configured grade range determines the grade snapshot and pass/fail status. | Stated / domain rule | CHECK constraint, grade-scale lookup, and PHP validation |
| BR-08 | A semester plan cannot include a course if the student has not passed its configured prerequisite course(s). | Self-identified | `missing_course_prerequisites()` application validation |
| BR-09 | A student may have only one plan for a given semester. | Self-identified | `UNIQUE(student_user_id, semester_id)` |
| BR-10 | A semester plan is advisory guidance and does not create official course registration. | Scope limitation | UI notice and project documentation |

## Trigger and procedure mapping

- `trg_appointments_no_overlap_bi`: enforces BR-03 on appointment INSERT.
- `trg_appointments_no_overlap_bu`: enforces BR-03 on appointment UPDATE.
- `sp_refresh_student_academic_summary`: recalculates CGPA and completed credits after academic records are created, edited, or deleted by the application.
