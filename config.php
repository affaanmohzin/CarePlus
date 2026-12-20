<?php
// ============================================================
// CarePlus database settings
// ON YOUR COMPUTER (XAMPP): nothing to edit. It auto-uses
//   localhost / root / no password and creates database project_db.
// ONLINE (InfinityFree): edit ONLY the 4 lines below with the values
//   from Client Area > MySQL Databases. Do not send your password to anyone.
// ============================================================
define('ONLINE_DB_HOST', 'YOUR_DB_HOST');        // example: sql301.infinityfree.com
define('ONLINE_DB_USER', 'YOUR_DB_USER');        // example: if0_12345678
define('ONLINE_DB_PASS', 'YOUR_DB_PASSWORD');    // your MySQL password
define('ONLINE_DB_NAME', 'YOUR_DB_NAME');        // example: if0_12345678_project_db
// ============================================================
if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set('Asia/Karachi');

$cpHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$cpIsLocal = (bool)preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $cpHost) || getenv('CAREPLUS_DB_HOST');
if ($cpIsLocal) {
    define('DB_HOST', getenv('CAREPLUS_DB_HOST') ?: 'localhost');
    define('DB_USER', getenv('CAREPLUS_DB_USER') ?: 'root');
    define('DB_PASS', getenv('CAREPLUS_DB_PASS') ?: '');
    define('DB_NAME', getenv('CAREPLUS_DB_NAME') ?: 'project_db');
} else {
    if (ONLINE_DB_HOST === 'YOUR_DB_HOST' || ONLINE_DB_NAME === 'YOUR_DB_NAME') {
        http_response_code(503);
        die('<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><title>CarePlus setup</title></head><body style="font-family:Arial,sans-serif;max-width:640px;margin:40px auto;padding:20px;color:#0b2a6f"><h1>CarePlus is almost ready</h1><p>One step left: connect the database.</p><ol><li>InfinityFree Client Area &rarr; <b>MySQL Databases</b> &rarr; create a database named <b>project_db</b>.</li><li>File Manager &rarr; <b>htdocs</b> &rarr; open <b>config.php</b> &rarr; Edit.</li><li>Replace YOUR_DB_HOST, YOUR_DB_USER, YOUR_DB_PASSWORD and YOUR_DB_NAME at the top with your MySQL values, then Save.</li><li>Refresh this page. Tables and demo doctors are created automatically &mdash; no SQL import needed.</li></ol></body></html>');
    }
    define('DB_HOST', ONLINE_DB_HOST); define('DB_USER', ONLINE_DB_USER);
    define('DB_PASS', ONLINE_DB_PASS); define('DB_NAME', ONLINE_DB_NAME);
}
define('DB_PORT', (int)(getenv('CAREPLUS_DB_PORT') ?: 3306));
mysqli_report(MYSQLI_REPORT_OFF);
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, null, DB_PORT);
if (!$conn) { die($cpIsLocal ? 'Database connection failed. Please start Apache and MySQL in XAMPP.' : 'Database connection failed. Please check the 4 ONLINE_DB lines at the top of config.php against Client Area > MySQL Databases.'); }
if ($cpIsLocal) { mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"); }
if (!mysqli_select_db($conn, DB_NAME)) { die('Database not found. Please create it first in Client Area > MySQL Databases, then check ONLINE_DB_NAME in config.php.'); }
mysqli_set_charset($conn, 'utf8mb4');

function cp_query($conn, $sql, $types = '', $params = []) {
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) { return false; }
    if ($types !== '') { mysqli_stmt_bind_param($stmt, $types, ...$params); }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return $result !== false ? $result : $stmt;
}
function cp_all($result) { $rows = []; if ($result instanceof mysqli_result) { while ($r = mysqli_fetch_assoc($result)) { $rows[] = $r; } } return $rows; }
function cp_one($result) { $rows = cp_all($result); return $rows[0] ?? null; }
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function csrf_token() { if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); } return $_SESSION['csrf']; }
function csrf_field() { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check() { return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']); }
function require_login($role = null) {
    if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
    if ($role !== null && ($_SESSION['role'] ?? '') !== $role) { header('Location: index.php'); exit; }
}
function initials($name) {
    $name = preg_replace('/^Dr\.?\s+/i', '', trim($name));
    $parts = preg_split('/\s+/', $name);
    return strtoupper(substr($parts[0] ?? 'D', 0, 1) . substr($parts[1] ?? '', 0, 1));
}
function avatar_html($name, $size = 72) {
    $colors = [['#0a2463','#3e92cc'],['#7b2d8b','#d66ba0'],['#0e7c66','#38b2a3'],['#b3541e','#e8a04c'],['#274690','#5b8def'],['#8a2be2','#b388ff']];
    $c = $colors[abs(crc32($name)) % count($colors)];
    return '<span class="doc-avatar" style="width:' . $size . 'px;height:' . $size . 'px;font-size:' . round($size*0.36) . 'px;background:linear-gradient(135deg,' . $c[0] . ',' . $c[1] . ')">' . e(initials($name)) . '</span>';
}
function status_badge($status) {
    $map = ['Confirmed'=>'bg-success-subtle text-success','Pending'=>'bg-warning-subtle text-warning-emphasis','Cancelled'=>'bg-secondary-subtle text-secondary','Rejected'=>'bg-danger-subtle text-danger','Completed'=>'bg-success-subtle text-success'];
    return '<span class="badge rounded-pill ' . ($map[$status] ?? 'bg-light text-dark') . '">' . e($status) . '</span>';
}

function specialty_label($s){$m=['Cardiology'=>'Cardiologist','Dermatology'=>'Dermatologist','Pediatrics'=>'Pediatrician','Orthopedics'=>'Orthopedist','Gynecology'=>'Gynecologist','General Medicine'=>'General Physician'];return $m[$s]??$s;}
function doctor_photo($row,$cls='doc-photo'){ $photo=is_array($row)?($row['photo']??''):''; $name=is_array($row)?($row['name']??'Doctor'):'Doctor';
 if($photo!==''&&file_exists(__DIR__.'/assets/img/'.$photo)) return '<img class="'.$cls.'" src="assets/img/'.e($photo).'" alt="'.e($name).'">';
 return avatar_html($name,84); }

// ---- Profile image upload (v16) ----
function cp_profile_dir(){ return __DIR__ . '/assets/uploads/profiles'; }
function cp_profile_url($file){ $file=basename((string)$file); return ($file!=='' && file_exists(cp_profile_dir().'/'.$file)) ? 'assets/uploads/profiles/'.$file : ''; }
function cp_user_avatar_html($name,$file='',$size=56){
  $url=cp_profile_url($file);
  if($url!=='') return '<img class="dash-avatar" style="width:'.$size.'px;height:'.$size.'px" src="'.e($url).'" alt="'.e($name).'">';
  return avatar_html($name,$size);
}
function cp_current_profile_image($conn){
  if(empty($_SESSION['user_id'])) return '';
  $u=cp_one(cp_query($conn,"SELECT profile_image FROM users WHERE id=?",'i',[(int)$_SESSION['user_id']]));
  return $u['profile_image'] ?? '';
}
function cp_handle_profile_photo($conn,&$message,&$error=null){
  if($_SERVER['REQUEST_METHOD']!=='POST' || !in_array($_POST['action']??'',['upload_photo','remove_photo'],true)) return false;
  if(!csrf_check()){ $error='Invalid form token. Please try again.'; return true; }
  $uid=(int)($_SESSION['user_id']??0); if($uid<=0){ $error='Please log in again.'; return true; }
  $old=cp_current_profile_image($conn);
  if(($_POST['action']??'')==='remove_photo'){
    cp_query($conn,"UPDATE users SET profile_image='' WHERE id=?",'i',[$uid]);
    if($old!=='' && file_exists(cp_profile_dir().'/'.basename($old))) @unlink(cp_profile_dir().'/'.basename($old));
    $_SESSION['profile_image']=''; $message='Profile photo removed.'; return true;
  }
  $f=$_FILES['profile_image']??null;
  if(!$f || ($f['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE){ $error='Please choose an image to upload.'; return true; }
  if(($f['error']??1)!==UPLOAD_ERR_OK){ $error='Upload failed. Please try a smaller image.'; return true; }
  if(($f['size']??0)<=0 || $f['size']>2*1024*1024){ $error='Image must be 2 MB or smaller.'; return true; }
  $info=@getimagesize($f['tmp_name']??'');
  $map=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'];
  if(!$info || !isset($map[$info[2]])){ $error='Only JPG, PNG or WebP images are allowed.'; return true; }
  $dir=cp_profile_dir(); if(!is_dir($dir)) @mkdir($dir,0775,true);
  if(!is_dir($dir) || !is_writable($dir)){ $error='Upload folder is not writable. Please check assets/uploads/profiles permissions.'; return true; }
  $name='user_'.$uid.'_'.bin2hex(random_bytes(8)).'.'.$map[$info[2]];
  if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$name)){ $error='Could not save the image. Please try again.'; return true; }
  cp_query($conn,"UPDATE users SET profile_image=? WHERE id=?",'si',[$name,$uid]);
  if($old!=='' && $old!==$name && file_exists($dir.'/'.basename($old))) @unlink($dir.'/'.basename($old));
  $_SESSION['profile_image']=$name; $message='Profile photo uploaded successfully.'; return true;
}
function cp_profile_upload_html($name,$file,$actionUrl){
  $url=cp_profile_url($file);
  $preview=$url!=='' ? '<img class="profile-photo-preview" src="'.e($url).'" alt="'.e($name).'">' : avatar_html($name,110);
  $remove=$url!=='' ? '<form method="post" action="'.e($actionUrl).'" onsubmit="return confirm(\'Remove your profile photo?\')">'.csrf_field().'<input type="hidden" name="action" value="remove_photo"><button class="btn btn-outline-danger" type="submit"><i class="bi bi-trash"></i> Remove Photo</button></form>' : '';
  return '<div class="profile-upload"><div class="profile-upload-preview">'.$preview.'</div><div class="flex-grow-1">'
    .'<h3 class="h5 fw-bold mb-1">Profile Image</h3><p class="text-secondary mb-3">Upload a JPG, PNG or WebP image (maximum 2 MB).</p>'
    .'<form method="post" enctype="multipart/form-data" action="'.e($actionUrl).'" class="d-flex flex-wrap gap-2 align-items-center">'.csrf_field()
    .'<input type="hidden" name="action" value="upload_photo">'
    .'<input class="form-control" style="max-width:340px" type="file" name="profile_image" accept="image/jpeg,image/png,image/webp" required>'
    .'<button class="btn btn-primary" type="submit"><i class="bi bi-cloud-arrow-up"></i> Upload Photo</button></form>'
    .($remove!=='' ? '<div class="mt-2">'.$remove.'</div>' : '')
    .'</div></div>';
}
// ---- Auto-create tables + seed demo data (idempotent) ----
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL, role ENUM('patient','doctor','admin') NOT NULL DEFAULT 'patient',
    doctor_id INT NULL, profile_image VARCHAR(150) NOT NULL DEFAULT '', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");
$cpUserCols=cp_all(cp_query($conn,"SHOW COLUMNS FROM users LIKE 'profile_image'"));
if(!$cpUserCols){mysqli_query($conn,"ALTER TABLE users ADD COLUMN profile_image VARCHAR(150) NOT NULL DEFAULT ''");}
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS doctors (
    id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, specialty VARCHAR(80) NOT NULL,
    qualification VARCHAR(200) NOT NULL DEFAULT '', experience VARCHAR(80) NOT NULL DEFAULT '',
    clinic VARCHAR(150) NOT NULL DEFAULT 'City General Hospital', city VARCHAR(80) NOT NULL DEFAULT 'Islamabad',
    hours VARCHAR(100) NOT NULL DEFAULT 'Mon - Sat, 9:00 AM - 5:00 PM',
    rating DECIMAL(2,1) NOT NULL DEFAULT 4.5, reviews INT NOT NULL DEFAULT 0,
    fee INT NOT NULL DEFAULT 2000, bio TEXT, photo VARCHAR(100) NOT NULL DEFAULT '', status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active') ENGINE=InnoDB");
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS slots (
    id INT AUTO_INCREMENT PRIMARY KEY, doctor_id INT NOT NULL, slot_date DATE NOT NULL, slot_time TIME NOT NULL,
    is_booked TINYINT(1) NOT NULL DEFAULT 0,
    UNIQUE KEY uniq_slot (doctor_id, slot_date, slot_time),
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE) ENGINE=InnoDB");
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY, patient_id INT NOT NULL, doctor_id INT NOT NULL, slot_id INT NOT NULL,
    status ENUM('Pending','Confirmed','Cancelled','Rejected','Completed') NOT NULL DEFAULT 'Pending',
    reason VARCHAR(255) NOT NULL DEFAULT '', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    FOREIGN KEY (slot_id) REFERENCES slots(id) ON DELETE CASCADE) ENGINE=InnoDB");
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS faq (
    id INT AUTO_INCREMENT PRIMARY KEY, keywords VARCHAR(255) NOT NULL, question VARCHAR(255) NOT NULL, answer TEXT NOT NULL) ENGINE=InnoDB");
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS chat_logs (
    id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, message TEXT NOT NULL, reply TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");

$count = cp_one(cp_query($conn, "SELECT COUNT(*) AS c FROM doctors"));
if ((int)($count['c'] ?? 0) === 0) {
    $doctors = [
        ['Dr. Ahmed Khan','Cardiology','MBBS, FCPS (Cardiology)','10+ Years Experience',4.8,520,3000,'Specialist in heart health with over 10 years of experience in diagnosis and treatment.','ahmed.jpg'],
        ['Dr. Sara Malik','Dermatology','MBBS, FCPS (Dermatology)','8+ Years Experience',4.7,410,2500,'Expert in skin, hair and cosmetic dermatology with a gentle, patient-first approach.','sara.jpg'],
        ['Dr. Usman Raza','Pediatrics','MBBS, FCPS (Pediatrics)','9+ Years Experience',4.8,390,2000,'Caring child specialist focused on healthy growth, vaccination and development.','usman.jpg'],
        ['Dr. Ayesha Siddiqui','Gynecology','MBBS, FCPS (Gynecology)','11+ Years Experience',4.7,375,2800,'Experienced gynecologist providing complete women health and maternity care.','ayesha.jpg'],
        ['Dr. Bilal Ahmed','Orthopedics','MBBS, MS (Orthopedics)','7+ Years Experience',4.6,320,2700,'Bone, joint and sports-injury specialist helping patients move without pain.','bilal.jpg'],
        ['Dr. Fatima Noor','General Medicine','MBBS, FCPS (Internal Medicine)','6+ Years Experience',4.7,290,1500,'Friendly general physician for everyday health concerns and preventive care.','fatima.jpg'],
    ];
    foreach ($doctors as $d) {
        cp_query($conn, "INSERT INTO doctors (name,specialty,qualification,experience,rating,reviews,fee,bio,photo) VALUES (?,?,?,?,?,?,?,?,?)",
            'ssssdisss', [$d[0],$d[1],$d[2],$d[3],$d[4],$d[5],$d[6],$d[7],$d[8]??'']);
    }
    $users = [
        ['Admin','admin@careplus.local','admin123','admin',null],
        ['Khadija Ahsan','patient@careplus.local','patient123','patient',null],
        ['Dr. Ahmed Khan','doctor@careplus.local','doctor123','doctor',1],
    ];
    foreach ($users as $u) {
        cp_query($conn, "INSERT IGNORE INTO users (name,email,password,role,doctor_id) VALUES (?,?,?,?,?)",
            'ssssi', [$u[0],$u[1],password_hash($u[2],PASSWORD_DEFAULT),$u[3],$u[4]]);
    }
    $faqs = [
        ['fee fees cost price charges','What are the consultation fees?','Consultation fees depend on the doctor: General Medicine Rs 1,500, Pediatrics Rs 2,000, Dermatology Rs 2,500, Orthopedics Rs 2,700, Gynecology Rs 2,800 and Cardiology Rs 3,000. The exact fee is shown on each doctor profile.'],
        ['timing timings hours open when','What are the clinic timings?','CarePlus clinic is open Monday to Saturday, 9:00 AM to 5:00 PM. Doctor appointment slots are available from 9:00 AM to 3:00 PM.'],
        ['book appointment booking how','How do I book an appointment?','Choose a doctor from the Doctors page, open the profile, pick an available date and time slot, then confirm. You need a free patient account to book.'],
        ['cancel cancellation reschedule','How do I cancel an appointment?','Log in, open My Appointments, and press Cancel next to the appointment. The slot becomes available for other patients again.'],
        ['location address where clinic','Where is the clinic located?','CarePlus is at City General Hospital, Islamabad.'],
        ['specialty specialties cardiology dermatology pediatrics orthopedics gynecology','Which specialties are available?','We have Cardiology, Dermatology, Pediatrics, Orthopedics, Gynecology and General Medicine doctors. Use the Doctors page filter to find yours.'],
        ['register account signup sign up','How do I create an account?','Press Register at the top, enter your name, email and password, and you will be logged in immediately.'],
        ['hello hi assalam','Hello','Hello! Welcome to CarePlus. Ask me about doctor fees, timings, booking or cancelling an appointment.'],
    ];
    foreach ($faqs as $f) { cp_query($conn, "INSERT INTO faq (keywords,question,answer) VALUES (?,?,?)", 'sss', $f); }
}
$cols=cp_all(cp_query($conn,"SHOW COLUMNS FROM doctors LIKE 'photo'"));
if(!$cols){mysqli_query($conn,"ALTER TABLE doctors ADD COLUMN photo VARCHAR(100) NOT NULL DEFAULT ''");}
foreach(['Dr. Ahmed Khan'=>'ahmed.jpg','Dr. Sara Malik'=>'sara.jpg','Dr. Usman Raza'=>'usman.jpg','Dr. Ayesha Siddiqui'=>'ayesha.jpg','Dr. Bilal Ahmed'=>'bilal.jpg','Dr. Fatima Noor'=>'fatima.jpg'] as $n=>$ph){
 cp_query($conn,"UPDATE doctors SET photo=? WHERE name=? AND (photo='' OR photo IS NULL)",'ss',[$ph,$n]);}
// Ensure slots exist for the next 14 days (safe to run on every request).
$times = ['09:00:00','09:30:00','10:00:00','10:30:00','11:00:00','11:30:00','14:00:00','14:30:00','15:00:00'];
$docIds = cp_all(cp_query($conn, "SELECT id FROM doctors WHERE status='Active'"));
foreach ($docIds as $doc) {
    for ($i = 0; $i < 14; $i++) {
        $date = date('Y-m-d', strtotime("+$i days"));
        if (date('N', strtotime($date)) === '7') { continue; } // closed Sunday
        foreach ($times as $t) {
            cp_query($conn, "INSERT IGNORE INTO slots (doctor_id,slot_date,slot_time) VALUES (?,?,?)", 'iss', [(int)$doc['id'],$date,$t]);
        }
    }
}
