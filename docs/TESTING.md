# OEMS Testing Documentation

Environment used for the recorded runs: PHP 8.3 built-in server + MariaDB 10.11 (same code path as XAMPP), freshly imported `online_exam_system.sql`, Africa/Kampala time zone. Run the same checks on your own XAMPP before the demo and update the **Actual result** column if anything differs.

**Summary of recorded runs: 45 of 45 automated test cases passed.**

## Testing strategy

* **Functional** - every module exercised end-to-end through HTTP requests (registration, login, questions, exams, scheduling, taking an exam, saving, submission, marking, results, reports, settings, password reset).
* **Security** - unauthenticated access, role isolation, SQL injection, XSS, CSRF, brute-force throttling, session handling and timeout, deadline enforcement, duplicate submission, CSV formula injection.
* **Performance** - page response times, parallel page loads, 15 candidates starting, saving and submitting at the same moment.
* **Usability** - manual checklist (needs a real browser).


## A. Functional testing

| Test ID | Description | Input | Expected result | Actual result | Status |
|---|---|---|---|---|---|
| F01 | Student registration | Valid details, unique reg no. and email | Account created, redirected to login | 302 http://127.0.0.1:8091/online-exam/auth/login.php | PASS |
| F02 | Duplicate registration number rejected | Reg no. BIT/2024/777 again | Error: already registered | already registered | PASS |
| F03 | Weak password rejected | Password 'abc' | Validation error | at least 8 characters | PASS |
| F04 | Student login | student@oems.local / Student@123 | Redirect to student dashboard | http://127.0.0.1:8091/online-exam/student/dashboard.php | PASS |
| F05 | Logout ends session | Open logout, then dashboard | Redirected to login both times | http://127.0.0.1:8091/online-exam/auth/login.php http://127.0.0.1:8091/online-exam/auth/login.php | PASS |
| F06 | Question creation (MCQ) | Subject 1, 3 options, A correct | 1 question, exactly 1 correct option | 1 1  | PASS |
| F07 | Examination creation & scheduling | 2 questions (2+2 marks), future window, published, semester and academic year | Exam saved with total marks 4, term metadata and published status | _to be recorded_ | Not run |
| F08 | Schedule validation | End time before start time | Error shown, exam not saved | end time must be after the start time | PASS |
| F09 | Unpublished exam not accessible | Student opens exam 3 (draft) | Redirected to available exams | http://127.0.0.1:8091/online-exam/student/available_exams.php | PASS |
| F10 | Start exam | Instructions page, press Start | Attempt created, redirect to exam page | http://127.0.0.1:8091/online-exam/student/take_exam.php?attempt=1 | PASS |
| F11 | Answers autosave and can be changed | 4 answers saved; Q2 changed B->A->B | 4 rows, Q2 holds final option | 4 1 | PASS |
| F12 | Correct answers hidden from candidate | View-source of exam page | 0 occurrences of answer keys | 0 occurrences | PASS |
| F13 | Submission and automatic marking | Q1 correct(2), Q2 correct(2), Q3 correct(1), short answer pending | 5 marks, status pending_marking | 5.00 pending_marking | PASS |
| F14 | Manual marking of short answer | Examiner awards 4/5 | 9 marks, 90%, grade A, pass | 9.00 90.00 A pass | PASS |
| F15 | Objective-only results are immediate | Student submits an exam containing only MCQ/true-false questions | Marks, percentage, grade and outcome appear immediately on My Results | _to be recorded_ | Not run |
| F15b | Written results remain controlled | Student submits an exam with written answers awaiting marking | Written result remains pending until marked and released | Result not released yet | PASS |
| F16 | Release results | Examiner releases exam 1 results | Student sees 9/10, 90%, A | 9 / 10, 90%, A shown | PASS |
| F17 | CSV export | Examiner exports results | CSV with header and 1 data row | 2 lines | PASS |
| F18-admin | Reports page with Chart.js (admin) | Open admin/reports.php | 200 with 4 charts | 200, canvases:4, chart.js loaded:1 | PASS |
| F18-examiner | Reports page with Chart.js (examiner) | Open examiner/reports.php | 200 with 4 charts | 200, canvases:4, chart.js loaded:1 | PASS |
| F19 | Exam summary CSV | Admin downloads summary | CSV header + rows | ﻿Examination,Subject,"Total Marks",Submissions,"Average %","Highest \|"Cybersecurity - Mid Semester Test",BIT3103,8,0,,,,\|"HTML Basics Test",BIT3101,4,0,,,,\| | PASS |
| F20 | Settings validation | Grade A boundary below B | Rejected | Grade boundaries must descend | PASS |
| F21 | Activity log page | Admin opens logs | 200 with log rows | 200 rows:18  | PASS |
| F22 | Password reset workflow | Forgot password -> link -> new password -> login | Login works with new password | http://127.0.0.1:8091/online-exam/student/dashboard.php | PASS |
| F23 | Student semester registration | Register a student with semester 3 | Student profile and admin list show semester 3 | _to be recorded_ | Not run |
| F24 | Subject term tracking and filters | Save a subject for Year 2, Semester 3, academic year 2026/2027; filter by those values | Subject saves and matching filters return it | _to be recorded_ | Not run |
| F25 | Exam term selection before publishing | Select semester 3 and an academic year from the dropdown, then publish | Exam shows the selected term; incomplete term data blocks publishing | _to be recorded_ | Not run |
| F26 | Exam cohort and individual targeting | Assign an exam to a course/year and term, then assign another directly to one student | Cohort exam is limited to matching registered year/semester/academic year; direct assignment reaches the selected student | _to be recorded_ | Not run |
| F27 | Student dashboard notifications | Give a student current/upcoming exams and released results, including records assigned to other students | Dashboard lists only the signed-in student's assigned exams and released results | _to be recorded_ | Not run |
| F28 | Passport photo approval | Upload a valid passport photo as a student, then approve and reject submissions as admin | Pending upload is not shown on the student profile; approval shows it and rejection removes it | _to be recorded_ | Not run |
| F29 | Subject-scoped questions | Create questions under two subjects, then choose each subject while creating an exam | Only matching-subject questions are shown/selectable; saving a mismatched question is rejected | _to be recorded_ | Not run |
| F30 | Student results download | Download results as a student with released and withheld attempts | CSV contains only that student's released, marked results | _to be recorded_ | Not run |
| F31 | Student result statement | Download a statement for a student with an approved photo and academic profile | Self-contained statement includes university logo, student/course/year details and released results; print-to-PDF works | _to be recorded_ | Not run |
| F32 | Formatted reports export | Export reports as admin and examiner | Branded report includes scoped KPIs, examination summary, subject performance, participation and top students; print-to-PDF works | _to be recorded_ | Not run |
| F33 | User role management | Create admin, examiner and student users; change roles for existing accounts | Correct role profile is created/reused, historical profiles remain intact, and new role access follows the account role | _to be recorded_ | Not run |

## B. Security testing

| Test ID | Description | Input | Expected result | Actual result | Status |
|---|---|---|---|---|---|
| S01 | Unauthenticated dashboard access | Open admin dashboard without login | Redirect to login | 302 http://127.0.0.1:8091/online-exam/auth/login.php | PASS |
| S02 | Role-based access control | Student->admin, examiner->admin, admin->student pages | 403 each | 403 403 403 | PASS |
| S03 | SQL injection - login email | admin@oems.local' OR '1'='1 | Rejected, no login | Enter a valid email | PASS |
| S04 | SQL injection - search field | q=' OR 1=1 -- | No SQL error, no extra rows, tables intact | 200 rows:0 , users table rows: 7 | PASS |
| S05 | Invalid login attempts throttled | 5 wrong passwords, then correct one | Temporarily locked | Too many failed attempts | PASS |
| S06 | Failed logins are logged | Count login_failed entries | >= 6 | 6 | PASS |
| S07 | CSRF protection | POST without token | 419 rejected | 419 | PASS |
| S08 | Passwords hashed | Inspect users.password_hash | All bcrypt ($2y$) | 0 plain/other hashes | PASS |
| S09 | Session ID regenerated at login | Compare session id before/after login | Different id | changed | PASS |
| S10 | XSS output escaping | Name <script>alert(1)</script> shown in admin list | Escaped, no raw script tag | raw:0 escaped:1 | PASS |
| S11 | Session idle timeout | Last activity set 30+ min in the past | Redirect to login | http://127.0.0.1:8091/online-exam/auth/login.php | PASS |
| S12 | CSV formula injection neutralised | Student name starting with '=' | Cell prefixed with apostrophe | 1 line(s) escaped | PASS |
| S13 | Examiner isolation (submissions) | Examiner 2 opens examiner 1's submission | 403 | 403 | PASS |
| S14 | Candidate isolation | Student 2 opens student 1's attempt | 403 | 403 | PASS |
| S15 | Reset link is single-use | Reuse the same link | Rejected, redirected to forgot password | http://127.0.0.1:8091/online-exam/auth/forgot_password.php | PASS |
| S16 | Server-side deadline enforcement | Save answer after deadline | Rejected (409) and attempt auto-submitted | {"ok":false,"error":"Time is up","expired":true} [409] / auto_submitted | PASS |
| S17 | Late answers not stored | Count answers after late save | 0 rows | 0 | PASS |
| S18 | Duplicate submission prevented | Submit an already submitted attempt | Message: already submitted, marks unchanged | already submitted; results rows: 1 | PASS |
| S19 | Attempt limit enforced | Start exam 1 a second time (max 1) | Blocked | used all your attempts | PASS |
| S20 | Student photo privacy | Student requests another student's photo or a pending photo | Request is denied/not found; only an approved own photo is served | _to be recorded_ | Not run |

## C. Performance testing

| Test ID | Description | Input | Expected result | Actual result | Status |
|---|---|---|---|---|---|
| P01 | Page load time (local test server) | Average of 20 requests per page | Under 500 ms | Averages over 20 requests (HTTP 200 each): admin/dashboard.php: 2.0 ms avg, 3.9 ms max, non-200: 0; admin/students.php: 0.9 ms avg, 1.9 ms max, non-200: 0; admin/results.php: 1.1 ms avg, 1.6 ms max, non-200: 0; admin/reports.php: 1.4 ms avg, 1.6 ms max, non-200: 0; student/available_exams.php: 1.1 ms avg, 2.1 ms max, non-200: 0; examiner/questions.php: 0.9 ms avg, 1.2 ms max, non-200: 0 | PASS |
| P03 | Simultaneous submissions | 15 candidates submit at once, each request sent 3x (45 requests) | 15 submitted, 15 results, 0 duplicates, correct marks | submitted=15, results=15, duplicates=0; 8 full-mark, 7 with one wrong | PASS |
| P04 | Simultaneous start and autosave | 15 candidates log in, start exam and save 3 answers each in parallel | 15 attempts, 45 saved answers | 15 attempts, 45 answers | PASS |

## D. Usability testing (manual - complete in a browser)

| Test ID | Description | Input | Expected result | Actual result | Status |
|---|---|---|---|---|---|
| U01 | Navigation | Click every sidebar link as admin, examiner and student | Every link opens its page, current page highlighted | _to be recorded_ | Not run |
| U02 | Form validation messages | Submit empty / invalid forms | Clear inline error messages, entered values kept | _to be recorded_ | Not run |
| U03 | Mobile responsiveness | Open dashboard and exam page at 360 px width (browser dev tools) | Sidebar collapses to a menu button, tables scroll, no horizontal page scroll | _to be recorded_ | Not run |
| U04 | Forward-only exam interface | Take an exam, answer an objective question, and continue; try previous navigation | No previous or question-jump controls; objective answer remains locked; timer turns red in last 5 minutes | _to be recorded_ | Not run |
| U05 | Result presentation | Submit an objective-only exam and open My Results | Immediate result summary and marks, percentage, grade and pass/fail clearly shown | _to be recorded_ | Not run |
| U06 | Print layout | Press Print on Results and Reports pages | Sidebar and buttons hidden in the printout | _to be recorded_ | Not run |
| U07 | Camera recording | Create an exam with camera recording, consent, allow camera, answer and submit | Camera video uploads in chunks and authorized examiner can play it from submission review | _to be recorded_ | Not run |
| U08 | Camera and screen recording | Create an exam requiring camera and screen; stop screen sharing during the attempt | Composite video has candidate watermark; interruption appears in staff event review | _to be recorded_ | Not run |
| U09 | University branding | Open each dashboard at desktop and mobile widths | Centered full-color university logo and MRU blue/brown theme render without clipping | _to be recorded_ | Not run |
| U10 | Approved photo in navigation | Approve a student's photo and open a protected page as that student | The approved passport photo appears beside the student's name in the top navigation | _to be recorded_ | Not run |

## Not covered by the automated run

* `.htaccess` rules (blocking `.sql`/`.md` downloads, security headers) - only apply on Apache/XAMPP, not on the PHP test server. Verify by opening `http://localhost/online-exam/database/online_exam_system.sql` (expect 403).
* Private photo storage access control should be verified on Apache/XAMPP; direct requests to `storage/student-photos` should be denied, and photos should be returned only by the authenticated photo endpoint.
* Real-browser behaviour of the exam timer, autosave indicator and mobile layout (see D).
* Camera/screen capture, MediaRecorder compatibility, chunk uploads and playback require a real browser on HTTPS or localhost (see U07-U08). Browser event logs are best-effort signals, not proof; a webpage cannot prevent operating-system screenshots.
* Load beyond 15 simultaneous candidates.

## E. Randomized versions and answer keys

| Test ID | Description | Input | Expected result | Actual result | Status |
|---|---|---|---|---|---|
| R01 | Generate five versions from the demo bank | `php tools/export_exam_documents.php --questions=1-10 --count=5` | Five papers, five keys and a PASS validation report | PASS: 5 versions, 10 questions and 23 marks each | PASS |
| R02 | Sequences are distinct | Compare the five version sequences | No repeated sequence when at least two questions exist | All five sequences unique | PASS |
| R03 | Content preserved | Compare question fingerprints across versions | Same wording, options, marks and total marks | Identical fingerprints in all versions | PASS |
| R04 | No answers in candidate papers | Scan generated student papers | No answer-key markers | No markers found | PASS |
| R05 | Answer-key mapping | Inspect key rows | New number, original number, correct answer, marks and flags present | Mappings present; no flagged answers in demo bank | PASS |
| R06 | Attempt follows assigned version | Start a test attempt and compare stored version order with saved-answer order | Both orders identical | Version D order `2-4-1-3` used by the attempt | PASS |
| R07 | Existing attempts unaffected | Open attempts created before randomization | Original order retained for those attempts | Attempts 3–5 kept their original question order | PASS |

Run `php tools/export_exam_documents.php --exam=ID` to repeat the checks for a real examination; the generated validation report is written beside the documents.
