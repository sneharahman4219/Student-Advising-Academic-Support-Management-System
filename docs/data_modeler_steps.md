# Oracle SQL Developer Data Modeler — Evidence Steps

The project uses Oracle SQL Developer Data Modeler as the relational modelling/documentation tool. The SQL database itself runs on the MariaDB/MySQL service supplied by XAMPP.

## Create the relational model

1. Open **Oracle SQL Developer Data Modeler**.
2. Create a new design and save it inside the project `docs` folder (for example, `EWU_Student_Advising_Model.dmd`).
3. Use the Data Modeler import/reverse-engineering option if your installed version accepts the supplied MySQL/MariaDB DDL. Select `database/schema.sql` as the source.
4. If the importer does not accept MySQL-specific `ENUM`, `CHECK`, or trigger syntax, do not alter the running SQL schema. Create the relational model from `docs/relational_schema.md` and `docs/data_dictionary.md` and retain the original SQL file as the implementation source.
5. Confirm all 15 relations are present: `users`, `departments`, `students`, `advisors`, `courses`, `semesters`, `advisor_assignments`, `appointments`, `course_recommendations`, `grade_scales`, `student_course_records`, `course_prerequisites`, `course_plans`, `course_plan_items`, and `audit_logs`.
6. Verify every primary key, foreign key, unique key, and relationship. Compare the model with `database/schema.sql`.
7. Arrange master/reference tables separately from transaction and associative tables. Make relationship lines readable and avoid crossing them where possible.
8. Save the design and export a readable relational model image/PDF for the report.

## Conceptual Chen ERD

The supplied conceptual diagrams follow the Chen notation taught in the CSE302 ERD slides:

- Entity sets are rectangles.
- Attributes are ovals.
- Relationships are diamonds.
- Primary-key attributes are underlined.
- Cardinality labels show 1, N, or M.
- The CoursePlan–Course M:N relationship has `sequence_no` and `item_note` as relationship attributes.
- The Course prerequisite relationship is recursive.

Use the preview images `docs/erd_chen_core.png` and `docs/erd_chen_academic.png` as references when preparing the conceptual model in Data Modeler. The relational mapping of the M:N relationship is `course_plan_items`.

## Evidence to capture

- Full relational model showing all 15 relations.
- Close-up of Student, Advisor, User, and Department relationships.
- Close-up of CoursePlan, Course, and `course_plan_items` M:N mapping.
- Close-up of recursive Course prerequisite relationship.
- Constraint details for the unique student advisor assignment, recommendation/result uniqueness, and course-plan item keys.
- Exported conceptual ERD and relational schema images for insertion into the final report.
