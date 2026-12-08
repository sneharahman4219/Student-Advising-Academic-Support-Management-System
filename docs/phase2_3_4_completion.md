# Phase 2–4 Deliverables — Fresh Complete Build

This document separates prepared deliverables from local evidence that must still be captured.

## Phase 2 — Database Design

| Item | Deliverable | Status |
|---|---|---|
| Chen ER model | `docs/erd_chen_core.png`, `docs/erd_chen_academic.png` and editable `.dot` sources | Prepared |
| Entities, attributes, keys | `docs/relational_schema.md`, `docs/data_dictionary.md` | Prepared |
| Cardinalities and M:N mapping | Chen diagrams and relational schema | Prepared |
| Business rules | `docs/business_rules.md` | Prepared |
| 1NF, 2NF, 3NF | `docs/normalization.md` | Prepared |
| Fresh-install schema and sample data | `database/schema.sql` | Prepared; local import pending |
| Trigger and stored procedure | `schema.sql` | Prepared; local execution pending |
| Validation queries | `database/validation_queries.sql` | Prepared; actual query screenshots pending |
| Oracle SQL Developer Data Modeler | `docs/data_modeler_steps.md` | Team must create/save the local model and capture evidence |

## Phase 3 — Application, Security, and Testing

| Item | Deliverable | Status |
|---|---|---|
| Admin / Advisor / Student workspaces | `admin/`, `advisor/`, `student/` | Implemented in source; browser retest pending |
| User, department, course, semester CRUD | Admin modules | Implemented in source; browser retest pending |
| Appointment workflow and notes | Advisor and Student appointment pages | Implemented in source; verify note visibility locally |
| Recommendations | Advisor and Student recommendation pages | Implemented in source; browser retest pending |
| Academic records and grading | Admin records, Student transcript, Advisor progress | Implemented in source; local data test pending |
| Course prerequisites and semester plans | Admin/Advisor/Student planning pages | Implemented in source; browser retest pending |
| Audit log | `admin/audit_logs.php` | Implemented in source; browser retest pending |
| Prepared statements, hashing, CSRF, output escaping, role checks | Shared PHP functions and pages | Static review; manual security test pending |
| PHP syntax checks | `php -l` | Run after final package generation |
| MySQL integration / trigger / procedure tests | `tests/run_database_tests.php` | Pending local XAMPP run |
| Browser and role-permission tests | `docs/test_plan.md` | Pending local Edge run |

## Phase 4 — Documentation and Submission

| Item | Deliverable | Status |
|---|---|---|
| Setup guide | `README.md` | Prepared |
| Project description and feature scope | `docs/project_description.md`, `docs/feature_scope.md` | Prepared |
| Test plan and evidence checklist | `docs/test_plan.md`, `docs/report_evidence_checklist.md` | Prepared |
| Official report template draft | `docs/CSE302_Student_Advising_Project_Report.docx` and PDF | Draft; real screenshots and actual test outcomes pending |
| Presentation | `docs/CSE302_Student_Advising_Project_Presentation.pptx` | Prepared; update after actual test run if needed |
| Public GitHub repository | Add actual repository URL to report cover | Pending team publication |
| Final report evidence | Local screenshots | Pending user capture and upload |

## Local completion sequence

1. Back up the old database.
2. Import the new `database/schema.sql` fresh-install script.
3. Log in with the demo Admin, Advisor, and Student accounts.
4. Run the database smoke test and the eight validation queries.
5. Complete the browser test plan and capture screenshots.
6. Create and save the Oracle SQL Developer Data Modeler design and capture its model evidence.
7. Send the screenshots and test output so the report can be updated with actual results.
