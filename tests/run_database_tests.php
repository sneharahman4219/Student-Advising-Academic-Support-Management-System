<?php
// Transaction-based smoke tests for the enhanced MySQL advising schema.
// Run only against the local academic test database after reviewing the command.
if (PHP_SAPI !== 'cli' || !in_array('--confirm', $argv, true)) {
    fwrite(STDERR, "Run from CLI with: php tests/run_database_tests.php --confirm\n");
    exit(2);
}

require_once __DIR__ . '/../includes/functions.php';

$dbName = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();
if ($dbName !== 'student_advising_db') {
    fwrite(STDERR, "Refusing to run: connected database is '{$dbName}', expected student_advising_db.\n");
    exit(2);
}

$passed = 0;
$failed = 0;
$results = [];
$suffix = strtoupper(bin2hex(random_bytes(4)));

function recordResult(string $name, bool $ok, string $detail = ''): void {
    global $passed, $failed, $results;
    if ($ok) $passed++; else $failed++;
    $results[] = ['name' => $name, 'ok' => $ok, 'detail' => $detail];
}

function expectDatabaseError(PDO $pdo, string $name, callable $operation): void {
    try {
        $operation();
        recordResult($name, false, 'Expected a database constraint error, but the operation succeeded.');
    } catch (PDOException $e) {
        recordResult($name, true, 'Database rejected the invalid operation.');
    }
}

try {
    $pdo->beginTransaction();

    $tables = $pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
    $expectedTables = ['users','departments','students','advisors','courses','semesters','advisor_assignments','appointments','course_recommendations','grade_scales','student_course_records','course_prerequisites','course_plans','course_plan_items','audit_logs'];
    $missing = array_values(array_diff($expectedTables, $tables));
    recordResult('Schema contains all fifteen expected tables', !$missing, $missing ? 'Missing: ' . implode(', ', $missing) : 'All expected tables exist.');

    $procedureCheck = $pdo->prepare("SELECT COUNT(*) FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE() AND ROUTINE_NAME = 'sp_refresh_student_academic_summary' AND ROUTINE_TYPE = 'PROCEDURE'");
    $procedureCheck->execute();
    recordResult('CGPA stored procedure exists', (int)$procedureCheck->fetchColumn() === 1);
    $triggerCheck = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME IN ('trg_appointments_no_overlap_bi','trg_appointments_no_overlap_bu')");
    $triggerCheck->execute();
    recordResult('Appointment overlap triggers exist', (int)$triggerCheck->fetchColumn() === 2);

    $deptCode = 'T' . substr($suffix, 0, 8);
    $deptName = 'Test Department ' . $suffix;
    $stmt = $pdo->prepare('INSERT INTO departments (department_name, department_code) VALUES (?, ?)');
    $stmt->execute([$deptName, $deptCode]);
    $departmentId = (int)$pdo->lastInsertId();
    $stmt = $pdo->prepare('SELECT department_name FROM departments WHERE id=?');
    $stmt->execute([$departmentId]);
    recordResult('Department CREATE and READ', $stmt->fetchColumn() === $deptName);
    $stmt = $pdo->prepare('UPDATE departments SET department_name=? WHERE id=?');
    $stmt->execute([$deptName . ' Updated', $departmentId]);
    $stmt = $pdo->prepare('SELECT department_name FROM departments WHERE id=?');
    $stmt->execute([$departmentId]);
    recordResult('Department UPDATE', $stmt->fetchColumn() === $deptName . ' Updated');

    $emailStudent = 'student.' . strtolower($suffix) . '@example.test';
    $emailAdvisor = 'advisor.' . strtolower($suffix) . '@example.test';
    $emailAdvisor2 = 'advisor2.' . strtolower($suffix) . '@example.test';
    $emailStudent2 = 'student2.' . strtolower($suffix) . '@example.test';
    $passwordHash = password_hash('TestOnly-Password-123!', PASSWORD_DEFAULT);

    $insertUser = $pdo->prepare("INSERT INTO users (full_name,email,password_hash,role,status) VALUES (?,?,?,'student','active')");
    $insertUser->execute(['Test Student ' . $suffix, $emailStudent, $passwordHash]);
    $studentUserId = (int)$pdo->lastInsertId();
    $insertUser->execute(['Test Student Two ' . $suffix, $emailStudent2, $passwordHash]);
    $studentUserId2 = (int)$pdo->lastInsertId();
    expectDatabaseError($pdo, 'Unique account email constraint', function() use ($pdo, $emailStudent, $passwordHash) {
        $stmt = $pdo->prepare("INSERT INTO users (full_name,email,password_hash,role,status) VALUES (?,?,?,'student','active')");
        $stmt->execute(['Duplicate Email Account', $emailStudent, $passwordHash]);
    });
    $insertAdvisor = $pdo->prepare("INSERT INTO users (full_name,email,password_hash,role,status) VALUES (?,?,?,'advisor','active')");
    $insertAdvisor->execute(['Test Advisor ' . $suffix, $emailAdvisor, $passwordHash]);
    $advisorUserId = (int)$pdo->lastInsertId();
    $insertAdvisor->execute(['Test Advisor Two ' . $suffix, $emailAdvisor2, $passwordHash]);
    $advisor2UserId = (int)$pdo->lastInsertId();

    $stmt = $pdo->prepare('INSERT INTO students (user_id,student_id,department_id,batch,cgpa,credits_completed) VALUES (?,?,?,?,?,?)');
    $stmt->execute([$studentUserId, 'TST-' . $suffix, $departmentId, 'Test Batch', 3.50, 30]);
    $stmt->execute([$studentUserId2, 'TST2-' . $suffix, $departmentId, 'Test Batch', 3.20, 24]);
    $stmt = $pdo->prepare('SELECT student_id, cgpa FROM students WHERE user_id=?');
    $stmt->execute([$studentUserId]);
    $studentRecord = $stmt->fetch();
    recordResult('Student profile CREATE and READ', $studentRecord && $studentRecord['student_id'] === 'TST-' . $suffix && (float)$studentRecord['cgpa'] === 3.5);
    $stmt = $pdo->prepare('UPDATE students SET credits_completed=? WHERE user_id=?');
    $stmt->execute([36, $studentUserId]);
    $stmt = $pdo->prepare('SELECT credits_completed FROM students WHERE user_id=?');
    $stmt->execute([$studentUserId]);
    recordResult('Student profile UPDATE', (int)$stmt->fetchColumn() === 36);
    $stmt = $pdo->prepare('INSERT INTO advisors (user_id,department_id,designation) VALUES (?,?,?)');
    $stmt->execute([$advisorUserId, $departmentId, 'Test Advisor']);
    $stmt->execute([$advisor2UserId, $departmentId, 'Test Advisor']);
    recordResult('Student and advisor profile creation', true);

    expectDatabaseError($pdo, 'Department RESTRICT while dependent profiles exist', function() use ($pdo, $departmentId) {
        $stmt = $pdo->prepare('DELETE FROM departments WHERE id=?');
        $stmt->execute([$departmentId]);
    });

    expectDatabaseError($pdo, 'Unique student ID constraint', function() use ($pdo, $studentUserId, $departmentId, $suffix) {
        $stmt = $pdo->prepare('INSERT INTO users (full_name,email,password_hash,role,status) VALUES (?,?,?,\'student\',\'active\')');
        $stmt->execute(['Duplicate Student', 'duplicate.' . strtolower($suffix) . '@example.test', password_hash('Another-Test-Password-123!', PASSWORD_DEFAULT)]);
        $newUser = (int)$pdo->lastInsertId();
        $stmt = $pdo->prepare('INSERT INTO students (user_id,student_id,department_id) VALUES (?,?,?)');
        $stmt->execute([$newUser, 'TST-' . $suffix, $departmentId]);
    });

    $stmt = $pdo->prepare('INSERT INTO advisor_assignments (student_user_id,advisor_user_id) VALUES (?,?)');
    $stmt->execute([$studentUserId, $advisorUserId]);
    expectDatabaseError($pdo, 'One current advisor assignment per student', function() use ($pdo, $studentUserId, $advisor2UserId) {
        $stmt = $pdo->prepare('INSERT INTO advisor_assignments (student_user_id,advisor_user_id) VALUES (?,?)');
        $stmt->execute([$studentUserId, $advisor2UserId]);
    });

    expectDatabaseError($pdo, 'Foreign key constraint for unknown department', function() use ($pdo, $suffix) {
        $stmt = $pdo->prepare("INSERT INTO users (full_name,email,password_hash,role,status) VALUES (?,?,?,'student','active')");
        $stmt->execute(['Invalid Department Student', 'badfk.' . strtolower($suffix) . '@example.test', password_hash('TestOnly-Password-123!', PASSWORD_DEFAULT)]);
        $newUser = (int)$pdo->lastInsertId();
        $stmt = $pdo->prepare('INSERT INTO students (user_id,student_id,department_id) VALUES (?,?,?)');
        $stmt->execute([$newUser, 'FK-' . $suffix, 4294967295]);
    });

    expectDatabaseError($pdo, 'CGPA CHECK constraint', function() use ($pdo, $studentUserId, $departmentId, $suffix) {
        $stmt = $pdo->prepare('INSERT INTO users (full_name,email,password_hash,role,status) VALUES (?,?,?,\'student\',\'active\')');
        $stmt->execute(['Invalid CGPA Student', 'badcgpa.' . strtolower($suffix) . '@example.test', password_hash('TestOnly-Password-123!', PASSWORD_DEFAULT)]);
        $newUser = (int)$pdo->lastInsertId();
        $stmt = $pdo->prepare('INSERT INTO students (user_id,student_id,department_id,cgpa) VALUES (?,?,?,?)');
        $stmt->execute([$newUser, 'BAD-' . $suffix, $departmentId, 4.50]);
    });

    $courseCode = 'T' . substr($suffix, 0, 8);
    $stmt = $pdo->prepare('INSERT INTO courses (course_code,course_title,credit_hours,department_id) VALUES (?,?,?,?)');
    $stmt->execute([$courseCode, 'Test Course ' . $suffix, 3.0, $departmentId]);
    $courseId = (int)$pdo->lastInsertId();
    $targetCourseCode = 'U' . substr($suffix, 0, 8);
    $stmt = $pdo->prepare('INSERT INTO courses (course_code,course_title,credit_hours,department_id) VALUES (?,?,?,?)');
    $stmt->execute([$targetCourseCode, 'Advanced Test Course ' . $suffix, 3.0, $departmentId]);
    $targetCourseId = (int)$pdo->lastInsertId();
    expectDatabaseError($pdo, 'Positive course credit CHECK constraint', function() use ($pdo, $departmentId, $suffix) {
        $stmt = $pdo->prepare('INSERT INTO courses (course_code,course_title,credit_hours,department_id) VALUES (?,?,?,?)');
        $stmt->execute(['Z' . substr($suffix,0,8), 'Invalid Course', 0, $departmentId]);
    });

    $stmt = $pdo->prepare('INSERT INTO semesters (semester_name,academic_year,start_date,end_date) VALUES (?,?,?,?)');
    $stmt->execute(['TestTerm' . substr($suffix,0,3), 2099, '2099-01-01', '2099-04-30']);
    $semesterId = (int)$pdo->lastInsertId();
    expectDatabaseError($pdo, 'Semester date CHECK constraint', function() use ($pdo, $suffix) {
        $stmt = $pdo->prepare('INSERT INTO semesters (semester_name,academic_year,start_date,end_date) VALUES (?,?,?,?)');
        $stmt->execute(['BadTerm' . substr($suffix,0,3), 2098, '2098-05-01', '2098-01-01']);
    });

    $stmt = $pdo->prepare("INSERT INTO appointments (student_user_id,advisor_user_id,appointment_date,start_time,end_time,purpose,status) VALUES (?,?,?,'10:00:00','10:30:00','Test appointment','pending')");
    $stmt->execute([$studentUserId, $advisorUserId, '2099-02-01']);
    $appointmentId = (int)$pdo->lastInsertId();
    $stmt = $pdo->prepare("UPDATE appointments SET status='approved', advisor_notes=? WHERE id=?");
    $stmt->execute(['Test advisor note', $appointmentId]);
    $stmt = $pdo->prepare('SELECT advisor_notes FROM appointments WHERE id=?');
    $stmt->execute([$appointmentId]);
    recordResult('Appointment CREATE, READ, and UPDATE', $stmt->fetchColumn() === 'Test advisor note');
    expectDatabaseError($pdo, 'Appointment time CHECK constraint', function() use ($pdo, $studentUserId, $advisorUserId) {
        $stmt = $pdo->prepare("INSERT INTO appointments (student_user_id,advisor_user_id,appointment_date,start_time,end_time,purpose,status) VALUES (?,?,?,'11:00:00','10:00:00','Invalid time','pending')");
        $stmt->execute([$studentUserId, $advisorUserId, '2099-02-02']);
    });
    $conflictCheck = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE appointment_date=? AND status IN ('pending','approved') AND (student_user_id=? OR advisor_user_id=?) AND start_time < ? AND end_time > ?");
    $conflictCheck->execute(['2099-02-01', $studentUserId, $advisorUserId, '10:45:00', '10:15:00']);
    recordResult('Appointment overlap query detects a conflict', (int)$conflictCheck->fetchColumn() === 1);
    expectDatabaseError($pdo, 'BEFORE INSERT trigger blocks overlapping active appointments', function() use ($pdo, $studentUserId, $advisorUserId) {
        $stmt = $pdo->prepare("INSERT INTO appointments (student_user_id,advisor_user_id,appointment_date,start_time,end_time,purpose,status) VALUES (?, ?, '2099-02-01', '10:15:00', '10:45:00', 'Overlapping trigger test', 'pending')");
        $stmt->execute([$studentUserId, $advisorUserId]);
    });
    $stmt = $pdo->prepare("INSERT INTO appointments (student_user_id,advisor_user_id,appointment_date,start_time,end_time,purpose,status) VALUES (?, ?, '2099-02-01', '10:00:00', '10:30:00', 'Update trigger test', 'pending')");
    $stmt->execute([$studentUserId2, $advisor2UserId]);
    $appointmentId2 = (int)$pdo->lastInsertId();
    expectDatabaseError($pdo, 'BEFORE UPDATE trigger blocks reassignment into an overlapping slot', function() use ($pdo, $appointmentId2, $advisorUserId) {
        $stmt = $pdo->prepare('UPDATE appointments SET advisor_user_id=? WHERE id=?');
        $stmt->execute([$advisorUserId, $appointmentId2]);
    });

    $stmt = $pdo->prepare("INSERT INTO course_recommendations (student_user_id,advisor_user_id,course_id,semester_id,recommendation_note,status) VALUES (?,?,?,?,?,'recommended')");
    $stmt->execute([$studentUserId, $advisorUserId, $courseId, $semesterId, 'Test recommendation']);
    $recommendationId = (int)$pdo->lastInsertId();
    expectDatabaseError($pdo, 'Unique student-course-semester recommendation', function() use ($pdo, $studentUserId, $advisorUserId, $courseId, $semesterId) {
        $stmt = $pdo->prepare("INSERT INTO course_recommendations (student_user_id,advisor_user_id,course_id,semester_id,recommendation_note,status) VALUES (?,?,?,?,?,'recommended')");
        $stmt->execute([$studentUserId, $advisorUserId, $courseId, $semesterId, 'Duplicate recommendation']);
    });
    $stmt = $pdo->prepare("UPDATE course_recommendations SET status='accepted' WHERE id=?");
    $stmt->execute([$recommendationId]);
    $stmt = $pdo->prepare('SELECT status FROM course_recommendations WHERE id=?');
    $stmt->execute([$recommendationId]);
    recordResult('Recommendation CREATE, READ, and UPDATE', $stmt->fetchColumn() === 'accepted');


    // Academic progress: marks are mapped through the administrator-configured grading scale.
    $gradeLookup = $pdo->query('SELECT id, grade_letter, min_marks, max_marks, grade_point, is_passing FROM grade_scales ORDER BY min_marks LIMIT 1');
    $grade = $gradeLookup->fetch();
    $sampleMarks = $grade ? round(((float)$grade['min_marks'] + (float)$grade['max_marks']) / 2, 2) : null;
    $testResultStatus = $grade && (int)$grade['is_passing'] === 1 ? 'passed' : 'failed';
    recordResult('Configured grading scale contains a usable mark range', $grade && $sampleMarks !== null && $grade['grade_letter'] !== '' && (float)$grade['grade_point'] >= 0 && (float)$grade['grade_point'] <= 4.0);
    $stmt = $pdo->prepare('INSERT INTO student_course_records (student_user_id,course_id,semester_id,marks,grade_letter,grade_point,grade_scale_id,result_status,recorded_by_user_id) VALUES (?,?,?,?,?,?,?,?,?)');
    $stmt->execute([$studentUserId, $courseId, $semesterId, $sampleMarks, $grade['grade_letter'], $grade['grade_point'], $grade['id'], $testResultStatus, $advisorUserId]);
    $recordId = (int)$pdo->lastInsertId();
    $stmt = $pdo->prepare('SELECT grade_letter, grade_point, grade_scale_id, result_status FROM student_course_records WHERE id=?');
    $stmt->execute([$recordId]);
    $academicRecord = $stmt->fetch();
    recordResult('Academic record CREATE and READ', $academicRecord && $academicRecord['grade_letter'] === $grade['grade_letter'] && (int)$academicRecord['grade_scale_id'] === (int)$grade['id'] && $academicRecord['result_status'] === $testResultStatus);
    expectDatabaseError($pdo, 'Unique student-course-semester academic record', function() use ($pdo, $studentUserId, $courseId, $semesterId, $advisorUserId, $grade, $sampleMarks, $testResultStatus) {
        $stmt = $pdo->prepare('INSERT INTO student_course_records (student_user_id,course_id,semester_id,marks,grade_letter,grade_point,grade_scale_id,result_status,recorded_by_user_id) VALUES (?,?,?,?,?,?,?,?,?)');
        $stmt->execute([$studentUserId, $courseId, $semesterId, $sampleMarks, $grade['grade_letter'], $grade['grade_point'], $grade['id'], $testResultStatus, $advisorUserId]);
    });
    refresh_student_academic_summary($studentUserId);
    $stmt = $pdo->prepare('SELECT cgpa, credits_completed FROM students WHERE user_id=?');
    $stmt->execute([$studentUserId]);
    $summary = $stmt->fetch();
    $expectedCredits = $testResultStatus === 'passed' ? 3 : 0;
    recordResult('Academic summary recalculates CGPA and passed credits', $summary && abs((float)$summary['cgpa'] - (float)$grade['grade_point']) < 0.01 && (int)$summary['credits_completed'] === $expectedCredits);

    $stmt = $pdo->prepare('INSERT INTO course_prerequisites (course_id,prerequisite_course_id) VALUES (?,?)');
    $stmt->execute([$targetCourseId, $courseId]);
    recordResult('Course prerequisite relationship CREATE', true);
    $missingPrerequisites = missing_course_prerequisites($studentUserId, $targetCourseId);
    recordResult('Prerequisite validation detects an unpassed required course', in_array($courseCode, $missingPrerequisites, true));
    expectDatabaseError($pdo, 'Course cannot be its own prerequisite', function() use ($pdo, $courseId) {
        $stmt = $pdo->prepare('INSERT INTO course_prerequisites (course_id,prerequisite_course_id) VALUES (?,?)');
        $stmt->execute([$courseId, $courseId]);
    });

    $stmt = $pdo->prepare("INSERT INTO course_plans (student_user_id,advisor_user_id,semester_id,plan_title,status) VALUES (?,?,?,'Test semester plan','published')");
    $stmt->execute([$studentUserId, $advisorUserId, $semesterId]);
    $planId = (int)$pdo->lastInsertId();
    $stmt = $pdo->prepare('INSERT INTO course_plan_items (plan_id,course_id,sequence_no) VALUES (?,?,?)');
    $stmt->execute([$planId, $targetCourseId, 1]);
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM course_plan_items WHERE plan_id=?');
    $stmt->execute([$planId]);
    recordResult('Semester plan and course item CREATE', (int)$stmt->fetchColumn() === 1);
    expectDatabaseError($pdo, 'One plan cannot contain the same course twice', function() use ($pdo, $planId, $targetCourseId) {
        $stmt = $pdo->prepare('INSERT INTO course_plan_items (plan_id,course_id,sequence_no) VALUES (?,?,?)');
        $stmt->execute([$planId, $targetCourseId, 2]);
    });
    expectDatabaseError($pdo, 'One student cannot have two plans for the same semester', function() use ($pdo, $studentUserId, $advisorUserId, $semesterId) {
        $stmt = $pdo->prepare("INSERT INTO course_plans (student_user_id,advisor_user_id,semester_id,plan_title,status) VALUES (?,?,?,'Duplicate plan','published')");
        $stmt->execute([$studentUserId, $advisorUserId, $semesterId]);
    });
    $stmt = $pdo->prepare("UPDATE course_plans SET status='accepted' WHERE id=?");
    $stmt->execute([$planId]);
    $stmt = $pdo->prepare('SELECT status FROM course_plans WHERE id=?');
    $stmt->execute([$planId]);
    recordResult('Student plan response UPDATE', $stmt->fetchColumn() === 'accepted');

    $stmt = $pdo->prepare('INSERT INTO audit_logs (actor_user_id,action_type,entity_type,entity_id,description) VALUES (?,?,?,?,?)');
    $stmt->execute([$advisorUserId, 'CREATE', 'test', $planId, 'Test audit event']);
    $auditId = (int)$pdo->lastInsertId();
    $stmt = $pdo->prepare('SELECT description FROM audit_logs WHERE id=?');
    $stmt->execute([$auditId]);
    recordResult('Audit log CREATE and READ', $stmt->fetchColumn() === 'Test audit event');

    $injection = "' OR '1'='1";
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email=?');
    $stmt->execute([$injection]);
    recordResult('Prepared-statement injection input remains a literal value', (int)$stmt->fetchColumn() === 0);

    $stmt = $pdo->prepare('DELETE FROM audit_logs WHERE id=?');
    $stmt->execute([$auditId]);
    $stmt = $pdo->prepare('DELETE FROM course_plans WHERE id=?');
    $stmt->execute([$planId]);
    $stmt = $pdo->prepare('DELETE FROM student_course_records WHERE id=?');
    $stmt->execute([$recordId]);
    $stmt = $pdo->prepare('DELETE FROM course_prerequisites WHERE course_id=? AND prerequisite_course_id=?');
    $stmt->execute([$targetCourseId, $courseId]);
    $stmt = $pdo->prepare('DELETE FROM course_recommendations WHERE id=?');
    $stmt->execute([$recommendationId]);
    $stmt = $pdo->prepare('DELETE FROM appointments WHERE id IN (?,?)');
    $stmt->execute([$appointmentId, $appointmentId2]);
    $stmt = $pdo->prepare('DELETE FROM advisor_assignments WHERE student_user_id=?');
    $stmt->execute([$studentUserId]);
    $stmt = $pdo->prepare('DELETE FROM courses WHERE id IN (?,?)');
    $stmt->execute([$courseId, $targetCourseId]);
    $stmt = $pdo->prepare('DELETE FROM semesters WHERE id=?');
    $stmt->execute([$semesterId]);
    $stmt = $pdo->prepare('DELETE FROM users WHERE id IN (?,?,?,?)');
    $stmt->execute([$studentUserId, $studentUserId2, $advisorUserId, $advisor2UserId]);
    $stmt = $pdo->prepare('DELETE FROM departments WHERE id=?');
    $stmt->execute([$departmentId]);
    recordResult('Test data cleanup statements', true, 'All test rows are also covered by the final transaction rollback.');

    $pdo->rollBack();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, "TEST RUN ABORTED: " . $e->getMessage() . "\n");
    exit(1);
}

foreach ($results as $result) {
    echo ($result['ok'] ? '[PASS] ' : '[FAIL] ') . $result['name'];
    if ($result['detail'] !== '') echo ' — ' . $result['detail'];
    echo PHP_EOL;
}
echo PHP_EOL . "Summary: {$passed} passed, {$failed} failed. Transaction rolled back.\n";
exit($failed === 0 ? 0 : 1);
