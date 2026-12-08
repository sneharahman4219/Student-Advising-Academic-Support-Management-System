# Validation Queries and Seed-Data Preview

Run `database/validation_queries.sql` after importing the fresh-install schema. The eight queries demonstrate the SQL topics required by the CSE302 report template: joins, aggregation, a subquery, CTEs, and a window function.

> The tables below are expected preview values derived from the fictional seed rows in `database/schema.sql`. They are not claimed as a live database execution result. After importing the schema, run each query in phpMyAdmin and capture the actual result for the final report.

## Query coverage

| Query | Domain question | SQL concepts |
|---|---|---|
| Q1 | Which students have appointments, and with which advisor? | Multiple joins |
| Q2 | How many appointments has each advisor handled? | LEFT JOIN, GROUP BY, COUNT, conditional SUM |
| Q3 | Which students do not have an advisor? | Correlated NOT EXISTS subquery |
| Q4 | What is each student's calculated CGPA and earned credits? | CTEs, joins, conditional aggregation |
| Q5 | What is each student's CGPA rank within the department? | DENSE_RANK window function |
| Q6 | What is each advisor's recommendation acceptance rate? | LEFT JOIN, aggregation, conditional SUM |
| Q7 | Which courses are included in each semester plan? | M:N associative relation |
| Q8 | Which courses have prerequisites? | Self-referencing relationship |

## Expected sample summaries

### Q1 — Appointment list

Expected: 10 rows. The first records include Demo Student 01 with Dr. Ayesha Karim on 2026-12-05 (Pending) and Demo Student 02 with Dr. Ayesha Karim on 2026-12-05 (Approved).

### Q2 — Appointment counts per advisor

| Advisor | Total | Pending | Approved | Completed | Rejected | Cancelled |
|---|---:|---:|---:|---:|---:|---:|
| Dr. Ayesha Karim | 2 | 1 | 1 | 0 | 0 | 0 |
| Dr. Rahman Ahmed | 2 | 1 | 0 | 1 | 0 | 0 |
| Dr. Farhana Islam | 2 | 1 | 0 | 0 | 1 | 0 |
| Dr. Imran Hossain | 2 | 0 | 1 | 1 | 0 | 0 |
| Dr. Nusrat Jahan | 2 | 1 | 1 | 0 | 0 | 0 |

### Q3 — Students without advisor assignments

Expected: 0 rows because all ten seeded demo students have an advisor assignment. To demonstrate a returned row, create a new fictional student account without assigning an advisor and run the query again.

### Q4 — CGPA and completed-credit summary

| Student ID | Expected CGPA | Expected completed credits |
|---|---:|---:|
| DEMO-CSE-001 | 4.00 | 4.5 |
| DEMO-CSE-002 | 3.75 | 4.5 |
| DEMO-CSE-003 | 3.50 | 4.5 |
| DEMO-CSE-004 | 3.25 | 4.5 |
| DEMO-CSE-005 | 3.00 | 4.5 |
| DEMO-CSE-006 | 2.75 | 4.5 |
| DEMO-CSE-007 | 2.50 | 4.5 |
| DEMO-CSE-008 | 2.25 | 4.5 |
| DEMO-CSE-009 | 2.00 | 4.5 |
| DEMO-CSE-010 | 0.00 | 0.0 |

### Q5 — CGPA rank

Expected: 10 rows in the CSE department. DEMO-CSE-001 is rank 1 (CGPA 4.00); DEMO-CSE-010 is rank 10 (CGPA 0.00).

### Q6 — Recommendation acceptance rate

| Advisor | Total recommendations | Accepted | Declined | Awaiting response | Acceptance % |
|---|---:|---:|---:|---:|---:|
| Dr. Ayesha Karim | 2 | 1 | 0 | 1 | 50.0 |
| Dr. Rahman Ahmed | 2 | 0 | 1 | 1 | 0.0 |
| Dr. Farhana Islam | 2 | 2 | 0 | 0 | 100.0 |
| Dr. Imran Hossain | 2 | 0 | 1 | 1 | 0.0 |
| Dr. Nusrat Jahan | 2 | 1 | 0 | 1 | 50.0 |

### Q7 and Q8 — Planning relationships

- Q7 returns 10 plan-course rows across five fictional Spring 2027 plans.
- Q8 returns five configured prerequisite relationships.

Capture the actual phpMyAdmin result tables after running these queries locally. Replace this expected preview with actual screenshots and any differences found.
