CarePlus - Doctor / Clinic Appointment Booking (FINAL v23, online update)
=========================================================================

NEW IN v23 - CLEAN URLS (.php hidden in the address bar):
- admin.php          ->  /admin
- doctors.php        ->  /doctors
- doctor.php?id=1    ->  /doctor?id=1
- login / register / logout / about / contact
- my-appointments?view=...  and  doctor-dashboard?view=...
- Chatbot endpoint: /assistant
Old .php links still work: they redirect (301) to the clean address,
keeping ?view= and other query values. This is done by the included
.htaccess file plus updated links/forms/redirects inside the site.

This is ONE update file with all current changes:
- Clean URLs (above)
- Mobile responsive admin / patient / doctor sections
- Professional micro-interactions (toggle squash, hold to confirm,
  magnetic button, tab pill glide, skeleton handoff, origin-aware
  menu, search expand, velocity tilt, liquid heart)
- Working chatbot via /assistant
- Profile image upload, map, one-link-one-page navigation, navbar fix
- Premium mobile top section NOT included; "Please wait..." removed

INSTALL ON INFINITYFREE
1. File Manager -> htdocs
2. Upload CarePlus-FINAL-v23.zip into htdocs
3. Extract it there (leave the extract folder empty) -> Replace
   (this also places the .htaccess file in htdocs - it may be hidden
   in File Manager; do not delete it)
4. Delete the zip file
5. Open https://carehospital.infinityfreeapp.com/admin and Ctrl+F5

IMPORTANT - YOUR SETTINGS ARE SAFE
config.php and ai-config.php are NOT included in this zip, so your
database details and AI API key in htdocs will not be overwritten.
Do not delete those two files from htdocs.

DEMO LOGINS
Admin:   admin@careplus.local   / admin123
Patient: patient@careplus.local / patient123
Doctor:  doctor@careplus.local  / doctor123

DATABASE
Tables: users, doctors, slots, appointments, faq, chat_logs,
contact_messages
