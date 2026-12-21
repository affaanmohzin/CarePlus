# CarePlus — Doctor / Clinic Appointment Booking

PHP + MySQL (MySQLi prepared statements), HTML5/CSS3/Bootstrap 5. Fully responsive.

Features: doctor directory with specialty filter, doctor profiles with bookable time slots (a booked slot cannot be booked again), patient register/login, My Appointments with cancel, doctor dashboard, admin manage doctors/slots/appointments/contact messages, profile image upload, AI chatbot on every page (database/FAQ answers, optional Groq API key in `ai-config.php`), clean URLs (`.htaccess`), mobile responsive dashboards, professional micro-interactions.

## Setup
1. XAMPP: copy this folder to `htdocs`, start Apache + MySQL, open it in the browser. Database `project_db` and demo data are created automatically.
2. Online hosting: create a MySQL database, then edit the 4 `ONLINE_DB_*` lines at the top of `config.php` with your host/user/password/database.
3. Optional AI: paste your own Groq API key in `ai-config.php` (`'api_key' => 'gsk_...'`).

Demo logins: admin@careplus.local / admin123 · patient@careplus.local / patient123 · doctor@careplus.local / doctor123

Note: doctor photos (`assets/img/*.jpg`) are binary files and are not included in this GitHub snapshot push; initials avatars are used as fallback.


## 🎬 Guide Video

Watch the AI guide video explaining the aim of this website, its main features and how to use it: `CarePlus-guide.mp4` (attached in the repository Releases / guide video file).
