# System Test Plan

This plan is designed for local XAMPP (Apache + MariaDB/MySQL) and Microsoft Edge. Use fictional demo accounts only. Record actual outcomes and attach screenshots before marking any test as passed.

## Automated database smoke tests

Run from the project folder after importing `database/schema.sql`:

```bash
php tests/run_database_tests.php --confirm
```

The runner uses a database transaction and rolls back its temporary test data. It checks the 15-table schema, trigger/procedure existence, CRUD, key constraints, appointment overlap, academic calculation, prerequisite and semester-plan relations, audit logging, and prepared-statement handling.

## Manual browser test cases

| Test ID | Category | Action | Expected result | Actual result |
|---|---|---|---|---|
| GUI-01 | Login | Sign in as Admin using the demo account | Admin dashboard and Admin navigation appear | Pending local test |
| GUI-02 | Role access | While signed in as Student, open an Admin URL directly | HTTP 403 / access denied | Pending local test |
| CRUD-01 | Create | Admin creates a fictional department | Department appears in the list | Pending local test |
| CRUD-02 | Read | Admin opens the course catalog | Course rows and department names display | Pending local test |
| CRUD-03 | Update | Admin edits a course title or credit value | Updated value appears in the catalog | Pending local test |
| CRUD-04 | Delete | Admin deletes an unused test course | Course is removed; referenced courses are protected by FK rules | Pending local test |
| ADV-01 | Assignment | Admin assigns a student to an advisor | Assignment appears in current assignments | Pending local test |
| ADV-02 | Appointment | Student submits a valid appointment request | Request appears in Student history and Advisor requests | Pending local test |
| ADV-03 | Advisor note | Advisor approves a request and saves a note | Student sees both the new status and advisor note in My Appointments | Pending local test |
| ADV-04 | Overlap | Student submits a time overlapping an active appointment | Application or trigger rejects the request with a clear message | Pending local test |
| ADV-05 | Status workflow | Advisor tries to complete an appointment before end time | Completion is blocked until the scheduled end time | Pending local test |
| REC-01 | Recommendation | Advisor recommends a course to an assigned student | Student sees the recommendation | Pending local test |
| REC-02 | Student response | Student accepts or declines a recommendation | Status updates and Advisor sees the response | Pending local test |
| ACAD-01 | Marks / grading | Admin records a valid mark | Grade letter, grade point, pass/fail, CGPA, and completed credits update | Pending local test |
| ACAD-02 | Invalid marks | Admin enters marks below 0 or above 100 | Application rejects the input | Pending local test |
| PLAN-01 | Prerequisite | Advisor selects a course whose prerequisite is not passed | Plan publication is blocked with the missing prerequisite code | Pending local test |
| PLAN-02 | Plan response | Advisor publishes a valid plan; Student accepts it | Plan status changes to Accepted | Pending local test |
| SEC-01 | SQL injection | Enter `' OR '1'='1` as an email/login test value | Input is treated as data; unauthorized login does not occur | Pending local test |
| SEC-02 | CSRF | Submit a protected form without a valid CSRF token | Request is rejected | Pending local test |

## Evidence capture

For each test, record:

- Test ID and date/time.
- Role and demo account used.
- Exact input/action.
- Expected result.
- Actual result and pass/fail decision.
- Screenshot filename.

Do not include passwords in screenshots. Do not use real student personal data or marks.
