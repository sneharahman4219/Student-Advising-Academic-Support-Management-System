# Feature Scope — Core Requirements and Enhancements

| Feature | Role | Scope classification | Notes |
|---|---|---|---|
| Role-based login | All | Core | Admin, Advisor, Student |
| User CRUD | Admin | Core | Creates and maintains accounts and role-specific profiles |
| Department CRUD | Admin | Core | Includes configurable degree-credit target |
| Course CRUD | Admin | Core | Course code, title, credits, department |
| Semester CRUD | Admin | Core | Academic term and dates |
| Advisor assignment | Admin | Core | One current advisor per student |
| Appointment request/cancel | Student | Core | Requests are checked for overlapping active appointments |
| Appointment approve/reject/complete | Advisor | Core | Completion is allowed after scheduled end time |
| Advisor notes | Advisor/Student | Core | Notes are visible in student appointment history |
| Course recommendations | Advisor/Student | Core | Student accepts or declines |
| Academic marks and grading | Admin/Student | Enhancement | Demo grading scale; verify against approved policy |
| CGPA and completed-credit summary | Admin/Advisor/Student | Enhancement | Calculated by stored procedure |
| Course prerequisites | Admin | Enhancement | Configurable relationship; no curriculum is assumed official |
| Semester study plan | Advisor/Student | Enhancement | Includes M:N plan-course relationship and student response |
| Audit log | Admin | Enhancement | Records key administrative and advising actions |

The core system is the approved academic advising topic. The additional academic-progress and planning features extend the same advising domain; they do not claim to provide official registration, official marks, or integration with university systems.
