-- ============================================================================
-- CSE302 VALIDATION QUERIES
-- Run after importing database/schema.sql and selecting student_advising_db.
-- These queries use the fictional seed records shipped with the project.
-- They demonstrate JOIN, aggregation, subquery, CTE, and window functions.
-- ============================================================================

-- Q1. Which students have appointments, with their assigned advisor and status?
-- Concepts: INNER JOIN across transaction and profile tables.
SELECT
    ap.id AS appointment_id,
    st.student_id,
    su.full_name AS student_name,
    au.full_name AS advisor_name,
    ap.appointment_date,
    ap.start_time,
    ap.end_time,
    ap.status
FROM appointments ap
JOIN students st ON st.user_id = ap.student_user_id
JOIN users su ON su.id = st.user_id
JOIN users au ON au.id = ap.advisor_user_id
ORDER BY ap.appointment_date, ap.start_time;

-- Q2. How many appointments has each advisor handled?
-- Concepts: JOIN, GROUP BY, aggregate COUNT.
SELECT
    au.full_name AS advisor_name,
    COUNT(ap.id) AS total_appointments,
    SUM(ap.status = 'pending') AS pending_count,
    SUM(ap.status = 'approved') AS approved_count,
    SUM(ap.status = 'completed') AS completed_count
FROM advisors a
JOIN users au ON au.id = a.user_id
LEFT JOIN appointments ap ON ap.advisor_user_id = a.user_id
GROUP BY a.user_id, au.full_name
ORDER BY total_appointments DESC, advisor_name;

-- Q3. Which students do not currently have an advisor assignment?
-- Concept: correlated NOT EXISTS subquery.
SELECT
    st.student_id,
    u.full_name AS student_name,
    d.department_name
FROM students st
JOIN users u ON u.id = st.user_id
JOIN departments d ON d.id = st.department_id
WHERE NOT EXISTS (
    SELECT 1
    FROM advisor_assignments aa
    WHERE aa.student_user_id = st.user_id
)
ORDER BY u.full_name;

-- Q4. What is each student's calculated CGPA and earned credits?
-- Concepts: Common Table Expressions (CTEs), joins, conditional aggregation.
WITH graded_progress AS (
    SELECT
        st.user_id,
        st.student_id,
        u.full_name AS student_name,
        d.department_name,
        ROUND(
            SUM(CASE WHEN r.result_status IN ('passed','failed') AND r.grade_point IS NOT NULL
                     THEN r.grade_point * c.credit_hours ELSE 0 END)
            / NULLIF(SUM(CASE WHEN r.result_status IN ('passed','failed') AND r.grade_point IS NOT NULL
                              THEN c.credit_hours ELSE 0 END), 0),
            2
        ) AS calculated_cgpa
    FROM students st
    JOIN users u ON u.id = st.user_id
    JOIN departments d ON d.id = st.department_id
    LEFT JOIN student_course_records r ON r.student_user_id = st.user_id
    LEFT JOIN courses c ON c.id = r.course_id
    GROUP BY st.user_id, st.student_id, u.full_name, d.department_name
), earned_progress AS (
    SELECT
        st.user_id,
        COALESCE(SUM(c.credit_hours), 0) AS earned_course_credits
    FROM students st
    LEFT JOIN courses c ON EXISTS (
        SELECT 1 FROM student_course_records r
        WHERE r.student_user_id = st.user_id
          AND r.course_id = c.id
          AND r.result_status = 'passed'
    )
    GROUP BY st.user_id
)
SELECT gp.student_id, gp.student_name, gp.department_name,
       gp.calculated_cgpa, ep.earned_course_credits
FROM graded_progress gp
JOIN earned_progress ep ON ep.user_id = gp.user_id
ORDER BY gp.calculated_cgpa DESC, gp.student_id;

-- Q5. What is each student's CGPA rank within their department?
-- Concept: window function DENSE_RANK().
SELECT
    d.department_name,
    st.student_id,
    u.full_name AS student_name,
    st.cgpa,
    DENSE_RANK() OVER (
        PARTITION BY st.department_id
        ORDER BY st.cgpa DESC
    ) AS department_cgpa_rank
FROM students st
JOIN users u ON u.id = st.user_id
JOIN departments d ON d.id = st.department_id
WHERE st.cgpa IS NOT NULL
ORDER BY d.department_name, department_cgpa_rank, st.student_id;

-- Q6. What percentage of course recommendations has each advisor's students accepted?
-- Concepts: LEFT JOIN, GROUP BY, aggregate functions, conditional SUM.
SELECT
    au.full_name AS advisor_name,
    COUNT(cr.id) AS total_recommendations,
    SUM(cr.status = 'accepted') AS accepted_count,
    SUM(cr.status = 'declined') AS declined_count,
    SUM(cr.status = 'recommended') AS awaiting_response,
    ROUND(100 * SUM(cr.status = 'accepted') / NULLIF(COUNT(cr.id), 0), 1) AS acceptance_percentage
FROM advisors a
JOIN users au ON au.id = a.user_id
LEFT JOIN course_recommendations cr ON cr.advisor_user_id = a.user_id
GROUP BY a.user_id, au.full_name
ORDER BY acceptance_percentage DESC, advisor_name;

-- Q7. Which courses are included in each published/accepted semester plan?
-- Concepts: M:N relationship through the associative relation course_plan_items.
SELECT
    p.id AS plan_id,
    st.student_id,
    su.full_name AS student_name,
    se.semester_name,
    se.academic_year,
    c.course_code,
    c.course_title,
    c.credit_hours,
    pi.sequence_no,
    pi.item_note,
    p.status AS plan_status
FROM course_plans p
JOIN students st ON st.user_id = p.student_user_id
JOIN users su ON su.id = st.user_id
JOIN semesters se ON se.id = p.semester_id
JOIN course_plan_items pi ON pi.plan_id = p.id
JOIN courses c ON c.id = pi.course_id
ORDER BY p.id, pi.sequence_no;

-- Q8. Which courses have prerequisite relationships?
-- Concept: recursive/self-referencing relationship on the Course entity.
SELECT
    target.course_code AS target_course,
    target.course_title AS target_title,
    required.course_code AS prerequisite_course,
    required.course_title AS prerequisite_title
FROM course_prerequisites cp
JOIN courses target ON target.id = cp.course_id
JOIN courses required ON required.id = cp.prerequisite_course_id
ORDER BY target.course_code, required.course_code;
