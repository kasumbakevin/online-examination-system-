# Muteesa I Royal University Examination Portal
**Online Examination Management System (OEMS)** - folder/URL name: `online-exam` - database: `online_exam_system`

## 1. Project description
A secure, database-driven web application for Muteesa I Royal University. Administrators manage users and the exam process, examiners build question banks and examinations and mark answers, and candidates register, take timed exams and see their results. Objective-only exam results are shown to students immediately after submission. Exams are identified by semester and academic year. It is a real working application (PHP + MySQL), not a prototype.

## 2. Problem statement
Paper-based examinations are slow to set, supervise, mark and report on. Marks are copied by hand (with errors), results take long to compile, and there is little data for lecturers to analyse performance. Existing online systems are often expensive or need paid hosting.

## 3. Objectives
* Provide role-based access (admin, examiner, student) with secure authentication.
* Let examiners create question banks (multiple choice, true/false, short answer) and schedule examinations.
* Let candidates sit timed exams online, with the **server** enforcing the time limit.
* Mark objective questions automatically and show objective-only exam results immediately; support manual marking of written answers.
* Produce results, grades, CSV exports and graphical performance reports.
* Run entirely on a local XAMPP stack with no paid services.

## 4. System features
* **Authentication:** bcrypt password hashing, sessions with regeneration at login, idle timeout, login throttling, password reset, CSRF tokens on every form.
* **Admin:** dashboard statistics and charts, create users and change account roles, manage students, review passport photos before publication, manage examiners, courses, subjects, questions and examinations, assign questions to subjects and select exam questions from the matching subject, track student semester and subject year/semester/academic year using selectors and filters, view submissions, results and reports, system settings, activity log.
* **Examiner:** own subjects and question bank, create/publish exams with semester and academic year, target course/year/term cohorts or specific students, review submissions, manually mark short answers, release or withhold results, reports.
* **Student:** register with year, semester and academic year; upload a passport photo for administrator approval, then see the approved photo in the profile and top navigation; see personalized exam and released-result updates on the dashboard; download a university-branded result statement with profile and course details or export released results as CSV; available exams, instructions, timed exam (forward-only questions, autosave, countdown, auto-submit), history, immediate objective-only results and released written-exam results.
* **Randomized versions:** every exam has five versions (A–E) built from the same question set with a Fisher–Yates shuffle; each new attempt is assigned the least-used version. Question wording, options, marks, total marks and instructions are unchanged. Staff-only pages export printable candidate papers and confidential answer keys with new-to-original question mapping, and run quality-control checks.
* **Exam controls:** suppress in-page selection, copy/cut/paste, context-menu and common print/copy/paste shortcuts; lock objective answers when selected and lock written answers when moving forward. The server enforces question order and answer locks, and records browser-reported security events.
* **Exam recording:** each exam can disable recording, require camera video, or require camera plus a student-selected screen/window. Candidates must consent; video is watermarked, uploaded in chunks to the database, and viewable by authorized exam staff from submission review. Video has no audio.
* **Marking:** automatic for multiple choice and true/false; manual for short answers; percentage, grade (A-F, configurable) and pass/fail per exam rules.
* **Reports:** pass/fail, subject performance, participation and top-student charts (Chart.js), exam summary table, university-branded downloadable report statement (print/save as PDF) and CSV export.

## 5. Technology stack
HTML5, CSS3, Bootstrap 5.3.3 and Bootstrap Icons (bundled locally), JavaScript, Chart.js 4.4.4 (bundled locally), PHP 8.1+ with PDO, MySQL/MariaDB, phpMyAdmin, XAMPP, Visual Studio Code. No frameworks such as React, Angular, Node.js or Laravel are used.

## 6. System requirements
XAMPP with PHP 8.1 or newer (extensions `pdo_mysql`, `mbstring` and `fileinfo`), Apache and MySQL/MariaDB running, and a modern browser. Camera/screen capture requires browser support and HTTPS or localhost. No internet connection is needed once the project is copied.

## 7. Installation (XAMPP)
1. Install XAMPP and start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy the `online-exam` folder into `C:\xampp\htdocs\`.
3. Open http://localhost/phpmyadmin, choose **Import**, select `database/online_exam_system.sql` and click **Go** (this creates the database `online_exam_system`, tables and demo data). For an existing installation, back up the database, run `database/exam_security_migration.sql` only if it has not already been applied. Then apply `database/academic_calendar_migration.sql`, `database/academic_tracking_migration.sql`, `database/student_academic_year_migration.sql`, `database/student_photo_migration.sql`, and `database/exam_randomization_migration.sql` once each, skipping migrations already applied.
4. Check `config/database.php` (defaults: host `localhost`, user `root`, empty password, database `online_exam_system`).
5. Open **http://localhost/online-exam/** and log in with a demo account.

Ensure `storage/student-photos` is writable by Apache. Student photos are stored in a web-blocked folder and served through an authenticated endpoint; administrators must approve new uploads before they appear on student profiles.

### Database configuration
Edit `config/database.php`. If your MySQL root user has a password set `DB_PASS`, e.g. `define('DB_PASS', 'mypassword');`. If MySQL runs on a non-default port, add `;port=3307` to the DSN string inside `db()`. The web address is detected automatically, so the folder can be renamed. Times use Africa/Kampala (`DB_TZ = '+03:00'`); change both `date_default_timezone_set` and `DB_TZ` for another zone.

## 8. User roles and demonstration accounts
| Role | Email | Password |
|---|---|---|
| System Administrator | admin@oems.local | Admin@123 |
| Examiner | examiner@oems.local | Examiner@123 |
| Examiner (2nd) | examiner2@oems.local | Examiner@123 |
| Student | student@oems.local | Student@123 |
| Student (2nd, 3rd) | student2@oems.local, student3@oems.local | Student@123 |

Change these passwords before using the system for real. Demo data: 2 courses, 3 subjects, 10 questions, 3 examinations (two published and open, one draft).

## 9. Suggested demo walkthrough
1. Log in as **examiner** - add a question, create an exam, publish it.
2. Log in as **student** - Available Exams, read instructions, start, answer, submit.
3. As **examiner** - Submissions, mark the short answer, then Results, **Release results**.
4. As **student** - My Results shows the marks and grade.
5. As **admin** - Reports (charts), Results (CSV export), Settings, Activity Logs.

## 10. Database design and relationships
Database `online_exam_system` (InnoDB, utf8mb4) has 19 tables:

* `users` is the account table (role: admin/examiner/student). `students` and `examiners` hold role-specific profile data, each **1:1** with `users`.
* `courses` 1-to-many `students`, and 1-to-many `subjects`.
* `subjects` 1-to-many `questions`; `questions` 1-to-many `question_options` (multiple-choice choices, one flagged correct).
* `examinations` belongs to a subject. `examination_questions` links exams and questions (**many-to-many**, with order). `examination_assignments` links an exam to a course/year group or to individual students.
* `exam_attempts` records each student's attempt (server-calculated deadline, forward-only position, recording mode and consent; unique per exam + student + attempt number). `student_answers` holds answers and their irreversible lock state (unique per attempt + question).
* `exam_recordings` and `exam_recording_chunks` store consented camera/screen video in ordered database chunks. `exam_security_events` stores browser-reported copy/paste, visibility, print-shortcut and recording events.
* `results` has one row per attempt (marks, percentage, grade, status, released flag). `manual_marks` stores examiner marks and feedback for written answers.
* `activity_logs` records security-relevant actions; `system_settings` stores configurable values (timeout, pass mark, grade boundaries, recording retention).

Integrity: primary keys, foreign keys with `ON DELETE` rules, unique constraints (email, registration number, staff number, subject/course code, attempt per exam, recording session per attempt, chunk sequence), indexes on search/filter columns.

## 11. Major modules
1. **Authentication & authorization** - `auth/`, `includes/auth_check.php`, `includes/functions.php`.
2. **Candidate registration** - `auth/register.php`, `admin/students.php`.
3. **Question management** - `includes/modules/questions.php`, `question_form.php`.
4. **Examination management** - `includes/modules/exams.php`, `exam_form.php`.
5. **Online examination interface** - `student/take_exam.php`, `save_answer.php`, `submit_exam.php`.
6. **Automatic marking & exam engine** - `includes/exam_engine.php`.
7. **Results management** - `includes/modules/results.php`, `submission_view.php`, `student/results.php`.
8. **Reports & analytics** - `includes/modules/reports.php`, `includes/report_data.php`.
9. **Administration** - `admin/settings.php`, `admin/logs.php`.

Admin and examiner pages share the same modules (`includes/modules/`) through small wrapper files, so there is no duplicated code.

## 11b. Randomized papers and confidential answer keys

Administrators and examiners open **Exam Versions & Keys** from the sidebar, select an examination, and can view, print or download each version. A version stores only the ordered question IDs; answers are never included in candidate papers. Each new attempt records the version it was assigned, so the student page, answer autosave and staff review all use the same sequence. Existing attempts keep the original order. The answer key lists the new question number, original question number, type, marks, correct answer and any model answer from the bank; missing or uncertain answers are flagged rather than guessed. The source schema has no separate explanation column, so model answers are reused where present and other questions show that no explanation was supplied.

Standalone documents can also be generated from the command line (PHP CLI + MySQL):

```
php tools/export_exam_documents.php --questions=1-10 --count=5 --prefix=demo-bank
php tools/export_exam_documents.php --exam=1 --count=5
```

Files are written to `storage/exam-documents/`, which is web-blocked by `.htaccess`. Each run writes five candidate papers, five confidential answer keys and a validation report. The validation report checks identical question sets, no duplicates, unchanged wording/options/marks, unchanged total marks, distinct sequences (where mathematically possible), answer-key agreement and absence of answer markers in candidate papers.

## 12. Security measures
Password hashing (`password_hash`/`password_verify`), PDO prepared statements, output escaping (`htmlspecialchars`) against XSS, CSRF tokens, HttpOnly + SameSite session cookies, session ID regeneration, idle timeout, server-side role checks on every page, ownership checks (examiners see only their data, candidates only their attempts), server-side exam timing and answer-order/lock enforcement (database clock and row locks), duplicate-submission protection, correct answers never sent to the browser during an exam, CSV formula-injection protection, activity logging, `.htaccess` hardening.

## 13. Testing
See `docs/TESTING.md` for the strategy and the test-case table (ID, description, input, expected, actual, status). To repeat the tests, follow the demo walkthrough above and compare with the table; complete the usability checklist in a browser. Screenshot checklist: `docs/SCREENSHOTS.md`.

## 14. Known limitations
* Password-reset links are shown on screen (XAMPP has no mail server); in production they should be emailed.
* Browser controls are deterrents, not a lockdown: a web page cannot reliably prevent operating-system screenshots, external cameras, browser developer tools or other capture software. PrintScreen detection is best-effort. Security events are browser-reported and are not proof of misconduct.
* Camera and screen capture depend on browser support, HTTPS/localhost, device permission and sufficient database storage. The timer starts when the attempt starts, before the candidate completes camera/screen permission prompts. Closing the page interrupts capture; chunks already uploaded remain available and are marked interrupted when detected.
* Recordings are stored as database blobs and can grow quickly. The administrator can set retention days in Settings; cleanup runs when a new exam recording starts (0 disables cleanup). Back up and size the database accordingly.
* The question set is the same for every candidate; only the order is randomized, from five versions. Exams with fewer than two questions cannot produce distinct sequences, and the staff version page reports this.
* Question types are limited to multiple choice (single answer), true/false and short answer.
* Once a question has student answers it can no longer be edited, and an exam with attempts keeps its question set.
* Screenshots and the usability checklist must be completed in a real browser; tests so far were run against a PHP test server with MariaDB, not the XAMPP control panel itself.

## 15. Future improvements
Email notifications and reset links, random selection from larger question pools, multiple-answer and essay questions with rubrics, file uploads, bulk import of students/questions from CSV, proctoring integrations, per-question analytics, PDF result slips, multi-language support.
