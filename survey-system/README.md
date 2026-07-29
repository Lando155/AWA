# Web-Based Survey Management System for a Multipurpose Cooperative
IT 305 - Advance Web Development | Student Group Activity (Act 5 - Set B)

## 1. Tech Stack
HTML, CSS, JavaScript, PHP (PDO), MySQL, Chart.js (via CDN)

## 2. Folder Structure
```
survey-system/
├── index.php                  Landing page (choose member/staff login)
├── config/
│   ├── config.php              Session start, timezone, BASE_URL, includes db
│   └── db_connect.php          PDO database connection
├── includes/
│   ├── functions.php           Shared helpers (clean, redirect, flash, auth checks, results cache)
│   ├── header_member.php       Member nav bar
│   ├── header_staff.php        Staff nav bar
│   └── footer.php              Shared footer
├── assets/
│   ├── css/style.css           Single stylesheet (responsive + print styles)
│   └── js/validation.js        Client-side form validation
├── member/
│   ├── login.php
│   ├── change_password.php     Forced on first login
│   ├── dashboard.php
│   ├── surveys.php             Active surveys list
│   ├── survey_form.php         Answer a survey
│   ├── submit_survey.php       POST handler, prevents duplicates
│   ├── confirmation.php
│   ├── profile.php
│   └── logout.php
├── staff/
│   ├── login.php
│   ├── dashboard.php
│   ├── survey_list.php         Manage (edit/deactivate) surveys
│   ├── survey_create.php
│   ├── survey_edit.php
│   ├── question_manage.php     Add/delete questions & choices
│   ├── members.php             Member accounts management
│   ├── respondents.php         Who has answered a survey
│   ├── results.php             Auto-computed stats + Chart.js charts
│   ├── reports.php             Printable report (Print > Save as PDF)
│   ├── export_csv.php          Export respondents to Excel/CSV
│   └── logout.php
└── database/
    └── survey_system.sql       Full schema + sample data
```

## 3. Setup Instructions (XAMPP/WAMP)
1. Copy the whole `survey-system` folder into `htdocs` (XAMPP) or `www` (WAMP).
2. Start Apache and MySQL from your control panel.
3. Open phpMyAdmin (`http://localhost/phpmyadmin`) and import `database/survey_system.sql`. This creates the `survey_system` database with all 9 tables and sample data.
4. Check `config/db_connect.php` - the defaults (`root` / blank password) work for a fresh XAMPP/WAMP install. Change them if yours differ.
5. Visit `http://localhost/survey-system/` in your browser.

## 4. Test Accounts (from sample data)
| Role   | Username    | Password    |
|--------|-------------|-------------|
| Staff  | admin       | admin123    |
| Member | COOP-0001   | COOP-0001   |
| Member | COOP-0002   | COOP-0002   |
| Member | COOP-0003   | COOP-0003   |

Members are forced to change their password on first login (`is_first_login` flag).

## 5. Navigation Flow

**Member:** Login → (forced) Change Password → Dashboard → Available Surveys → Answer Survey → Confirmation. Profile and Change Password are reachable anytime from the nav bar.

**Staff:** Login → Dashboard → Survey Management (Create/Edit/Deactivate) → Manage Questions → Results (tables + charts) → Respondents / Printable Report / Export CSV. Member Management is a separate nav item for adding/deactivating member accounts.

## 6. Key Design Decisions
- **Duplicate prevention** is enforced at two levels: an application check before insert, and a `UNIQUE KEY (survey_id, member_id)` on the `responses` table as the real safety net against race conditions.
- **Passwords** are always stored with `password_hash()` / verified with `password_verify()` - never in plain text.
- **All SQL uses PDO prepared statements** - no raw string concatenation - to prevent SQL injection.
- **Survey results are cached** in the `survey_results` table and recomputed after every submission (`recompute_survey_results()` in `includes/functions.php`), so the staff dashboard stays fast even with many responses.
- **PDF export** is done via the browser's native Print > Save as PDF on `staff/reports.php` (the `@media print` rule in `style.css` automatically hides the navigation for a clean printout). **Excel export** is a CSV download (`staff/export_csv.php`), which opens natively in Excel.

## 7. Suggested Order to Build/Present for Your Video
1. Import database, show table structure in phpMyAdmin.
2. Staff login → create a survey → add questions (show all 4 question types).
3. Member login → change forced password → answer the survey → show confirmation.
4. Try answering the same survey again as the same member → show it's blocked.
5. Back in staff → Results page → show tables + Chart.js charts updating.
6. Show Respondents page, Printable Report (Print/PDF), and CSV export.
7. Show Member Management (add a new member) and Profile update on the member side.

## 8. Submission Checklist (from the activity sheet)
- [ ] Complete source code (this folder)
- [ ] Video presentation showing the flow above
- [ ] Member's participation notes (who built which module)
- [ ] `database/survey_system.sql`
- [ ] Screenshots: Login Page, Dashboard/Home Page, Update Personal Information Page, Successful Update Confirmation
