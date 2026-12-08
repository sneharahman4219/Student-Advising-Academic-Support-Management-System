# Verification Log

## Package preparation checks

The following checks were completed during package preparation; live integration checks remain pending:

| Check | Status | Evidence / limitation |
|---|---|---|
| PHP syntax validation | PASS — 28/28 files | `php -l` completed with no syntax errors for every PHP source file in the package. |
| SQL object review | Static review only | `schema.sql` contains 15 tables, 2 appointment-overlap triggers, 1 stored procedure, and fictional seed data. |
| ERD image generation | PASS — images generated | Chen-notation diagrams are in `docs/erd_chen_core.png` and `docs/erd_chen_academic.png`; relational diagram is `docs/relational_schema.png`. |
| Relational schema documentation | Prepared | `docs/relational_schema.md` and `docs/data_dictionary.md`. |
| Validation query coverage | Prepared | Eight queries in `database/validation_queries.sql`. |
| MySQL schema execution | NOT RUN in package environment | Must be imported on local XAMPP MariaDB/MySQL. |
| Stored procedure / trigger execution | NOT RUN in package environment | Verify with the included automated test runner on local XAMPP. |
| Browser / role-permission tests | NOT RUN | Requires local Apache/MySQL and separate demo accounts. |
| Oracle SQL Developer Data Modeler | NOT RUN | Team must create/save the model in the installed Data Modeler and capture screenshots. |

## Local results to complete

| Date | Tester | Test IDs | Actual result | Screenshot filename |
|---|---|---|---|---|
| [Insert date] | [Insert tester] | [IDs] | [Pass / Fail and notes] | [filename] |

**Important:** Do not report database, trigger, procedure, browser, role-permission, or security tests as passed until they have been executed on the local XAMPP environment. The automated test runner uses a transaction and rolls back its generated test rows.
