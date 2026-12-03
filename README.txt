A STUDENT ATTENDANCE RISK MONITORING AND EARLY ALERT SYSTEM
PHP + MySQL on XAMPP
===========================================================
SETUP (about 5 minutes)
1. Start Apache and MySQL in the XAMPP Control Panel.
2. Extract this ZIP so the folder is:  C:\xampp\htdocs\attendance_risk\
3. Open http://localhost/phpmyadmin -> Import tab -> choose database.sql from THIS folder -> Go.
   (It creates its own database named attendance_risk, so it will not clash with your other projects.)
4. Open http://localhost/attendance_risk/  (sample students and attendance are created on first visit).

LOGINS
  Administrator : admin     / admin123
  Teacher       : teacher   / teacher123   (sections BSIT 4-A and BSIT 3-B)
  Teacher       : teacher2  / teacher123   (section BSCS 2-A)

INTERNET: the Bricolage Grotesque, Hanken Grotesk and JetBrains Mono fonts load from Google Fonts.
Without internet the system still works and uses clean fallback fonts.
If MySQL root has a password, edit DB_PASS at the top of includes/core.php.

HOW THE RISK SCORE WORKS (explain this in your defense)
  score = (absences x 8) + (late arrivals x 3) + (15 bonus if 3 or more absences in a row), capped at 100
  Counted over the last 30 days. Cut-offs: Low under 20, Moderate 20+, High 40+, Critical 60+.
  Every number above can be changed by the admin under "Rules and accounts".
  EARLY ALERT: when a student reaches High or Critical, an alert is raised automatically (once per student
  until it is resolved). The teacher acknowledges it and must record the action taken before resolving.

FILES
  database.sql          tables and default rules
  includes/core.php     connection, security helpers, risk engine, alert logic, layout
  includes/seed.php     demo accounts and sample attendance (first run only)
  login/logout.php      authentication
  dashboard.php         risk summary, students to follow up, attendance trend
  attendance.php        one-tap marking per section and date
  students.php          list with instant search and filters
  student_form.php      add or edit a student
  student.php           risk profile: gauge, score breakdown, 30-day history, alerts
  alerts.php            early alerts with action log
  settings.php          risk rules, sections and advisers, accounts (admin only)
  assets/css, assets/js design system (CSS variables) and interactions

SECURITY (for your defense)
  PDO prepared statements, escaped output, CSRF tokens on every form, bcrypt password hashing,
  session regeneration at login, lockout after 5 failed logins, role-based access, and data scoping
  (a teacher can only see and change students in their own sections).
