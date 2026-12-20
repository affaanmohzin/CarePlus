<?php
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');

// ---- auto-migration: remember where each answer came from ----
$srcCol = cp_all(cp_query($conn, "SHOW COLUMNS FROM chat_logs LIKE 'source'"));
if (!$srcCol) { mysqli_query($conn, "ALTER TABLE chat_logs ADD COLUMN source VARCHAR(20) NOT NULL DEFAULT 'faq'"); }

$data = json_decode(file_get_contents('php://input'), true);
$message = trim(is_array($data) ? ($data['message'] ?? '') : ($_POST['message'] ?? ''));
if (function_exists('mb_substr')) { $message = mb_substr($message, 0, 1000); } else { $message = substr($message, 0, 1000); }

function cp_chat_reply($conn, $message, $reply, $source) {
    cp_query($conn, "INSERT INTO chat_logs (user_id, message, reply, source) VALUES (?,?,?,?)",
        'isss', [isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null, $message, $reply, $source]);
    echo json_encode(['reply' => $reply, 'source' => $source]);
    exit;
}
if ($message === '') {
    cp_chat_reply($conn, $message, 'Please type a question, for example: What are the doctor fees?', 'default');
}
// ---- rate limit: 20 messages per minute per session ----
$now = time();
$_SESSION['chat_times'] = array_values(array_filter($_SESSION['chat_times'] ?? [], function ($t) use ($now) { return $t > $now - 60; }));
if (count($_SESSION['chat_times']) >= 20) {
    cp_chat_reply($conn, $message, 'You are sending messages very fast. Please wait a few seconds and try again, or call us at +92 51 111 222 333.', 'default');
}
$_SESSION['chat_times'][] = $now;

$lower = strtolower($message);
$doctors = cp_all(cp_query($conn, "SELECT * FROM doctors WHERE status='Active' ORDER BY id"));
$money = function ($n) { return 'Rs ' . number_format((int)$n); };
$has = function ($words) use ($lower) {
    foreach ((array)$words as $w) { if (strpos($lower, $w) !== false) { return true; } }
    return false;
};

// ---- 1) Instant answers from live database facts ----
$namedDoctor = null;
foreach ($doctors as $d) {
    $short = strtolower(preg_replace('/^Dr\.?\s+/i', '', $d['name']));
    $first = explode(' ', $short)[0];
    if (strpos($lower, $short) !== false || preg_match('/\bdr\.?\s+' . preg_quote($first, '/') . '\b/', $lower)) { $namedDoctor = $d; break; }
}
if ($namedDoctor && $has(['fee','fees','cost','charge','price'])) {
    cp_chat_reply($conn, $message, $namedDoctor['name'] . ' (' . specialty_label($namedDoctor['specialty']) . ') consultation fee is ' . $money($namedDoctor['fee']) . '. You can book from the Doctors page.', 'faq');
}
if ($namedDoctor && $has(['available','slot','appointment','timing','time','when'])) {
    $slot = cp_one(cp_query($conn,
        "SELECT slot_date, slot_time FROM slots WHERE doctor_id=? AND is_booked=0 AND slot_date>=CURDATE() ORDER BY slot_date, slot_time LIMIT 1",
        'i', [(int)$namedDoctor['id']]));
    $when = $slot ? ('Next available slot: ' . date('D, M j', strtotime($slot['slot_date'])) . ' at ' . date('g:i A', strtotime($slot['slot_time'])) . '.') : 'No free slots in the next 14 days.';
    cp_chat_reply($conn, $message, $namedDoctor['name'] . ' sees patients ' . $namedDoctor['hours'] . ' at ' . $namedDoctor['clinic'] . ', ' . $namedDoctor['city'] . '. ' . $when . ' Open the doctor profile to book.', 'faq');
}
if ($namedDoctor) {
    cp_chat_reply($conn, $message, $namedDoctor['name'] . ' is our ' . specialty_label($namedDoctor['specialty']) . ' (' . $namedDoctor['qualification'] . ', ' . $namedDoctor['experience'] . ', rated ' . $namedDoctor['rating'] . '/5). Fee: ' . $money($namedDoctor['fee']) . '. Clinic: ' . $namedDoctor['clinic'] . ', ' . $namedDoctor['city'] . ', ' . $namedDoctor['hours'] . '.', 'faq');
}
if ($has(['fee','fees','cost','charges','price'])) {
    $lines = [];
    foreach ($doctors as $d) { $lines[] = $d['specialty'] . ' (' . $d['name'] . '): ' . $money($d['fee']); }
    cp_chat_reply($conn, $message, "Consultation fees:\n• " . implode("\n• ", $lines) . "\nThe exact fee is also shown on each doctor profile.", 'faq');
}
if ($has(['specialt','specialist','department'])) {
    $specs = array_values(array_unique(array_column($doctors, 'specialty')));
    cp_chat_reply($conn, $message, 'We have these specialties: ' . implode(', ', $specs) . '. Use the filter on the Doctors page to find your doctor.', 'faq');
}
if ($has(['doctor','doctors']) && $has(['list','who','all','available','show','name'])) {
    $lines = [];
    foreach ($doctors as $d) { $lines[] = $d['name'] . ' — ' . specialty_label($d['specialty']) . ' (' . $money($d['fee']) . ')'; }
    cp_chat_reply($conn, $message, "Our doctors:\n• " . implode("\n• ", $lines) . "\nOpen the Doctors page to view profiles and book.", 'faq');
}
if ($has(['timing','timings','hours','open','close','when'])) {
    cp_chat_reply($conn, $message, 'CarePlus clinic is open Monday to Saturday, 9:00 AM to 5:00 PM (closed Sunday). Appointment slots run 9:00 AM to 3:00 PM. Each doctor profile shows live available slots.', 'faq');
}
if ($has(['book','booking','appointment']) && !$has(['cancel'])) {
    cp_chat_reply($conn, $message, "Booking is easy:\n1. Open the Doctors page and choose your doctor.\n2. Pick an available date and time slot on the profile.\n3. Log in (or Register free) and confirm.\nYour appointment appears in My Appointments as Pending until the clinic confirms it.", 'faq');
}
if ($has(['cancel','cancellation','reschedule'])) {
    cp_chat_reply($conn, $message, 'To cancel: log in, open My Appointments, and press Cancel next to the appointment. The slot becomes free for other patients. To reschedule, cancel first, then book a new slot.', 'faq');
}
if ($has(['location','address','where','located'])) {
    cp_chat_reply($conn, $message, 'CarePlus is at City General Hospital, Islamabad. Phone: +92 51 111 222 333.', 'faq');
}
if ($has(['register','sign up','signup','create account'])) {
    cp_chat_reply($conn, $message, 'Press Register at the top of the page, enter your name, email and password — you are logged in immediately and can book right away.', 'faq');
}
if (preg_match('/^(hello|hi|hey|assalam|salam)\b/', $lower) && strlen($message) < 30) {
    cp_chat_reply($conn, $message, 'Hello! Welcome to CarePlus. Ask me about doctor fees, timings, specialties, or how to book an appointment.', 'faq');
}

// ---- 2) AI answer when an API key is set ----
$ai = file_exists(__DIR__ . '/ai-config.php') ? include __DIR__ . '/ai-config.php' : [];
if (is_array($ai) && trim((string)($ai['api_key'] ?? '')) !== '') {
    $context = [];
    foreach ($doctors as $d) {
        $context[] = $d['name'] . ' | ' . $d['specialty'] . ' (' . specialty_label($d['specialty']) . ') | fee ' . $money($d['fee']) . ' | ' . $d['qualification'] . ' | ' . $d['experience'] . ' | rating ' . $d['rating'] . '/5 (' . $d['reviews'] . ' reviews) | ' . $d['clinic'] . ', ' . $d['city'] . ' | ' . $d['hours'];
    }
    $system = "You are the CarePlus Assistant for CarePlus, a doctor/clinic appointment booking website at City General Hospital, Islamabad (phone +92 51 111 222 333). "
        . "Clinic hours: Monday-Saturday 9:00 AM-5:00 PM, closed Sunday; appointment slots 9:00 AM-3:00 PM. "
        . "Booking: Doctors page -> doctor profile -> pick available date/time slot -> log in or register free -> confirm; appointment shows as Pending in My Appointments until clinic confirms. "
        . "Cancel: log in -> My Appointments -> Cancel; slot becomes free. Reschedule = cancel then book again. "
        . "Doctors (use ONLY these facts, never invent doctors, fees or timings):\n" . implode("\n", $context) . "\n"
        . "Rules: be polite and short (2-4 sentences unless listing). Reply in the user's language (English or Urdu/Roman Urdu). "
        . "Guide users to book via the Doctors page. Never give medical diagnosis or treatment advice; for health problems, kindly advise booking a doctor. "
        . "If you do not know, say so and give the phone number.";
    $messages = [['role' => 'system', 'content' => $system]];
    $history = is_array($data['history'] ?? null) ? array_slice($data['history'], -6) : [];
    foreach ($history as $h) {
        if (isset($h['role'], $h['content']) && in_array($h['role'], ['user','assistant'], true)) {
            $messages[] = ['role' => $h['role'], 'content' => substr((string)$h['content'], 0, 500)];
        }
    }
    $messages[] = ['role' => 'user', 'content' => $message];
    $payload = json_encode([
        'model' => $ai['model'] ?? 'openai/gpt-oss-120b',
        'messages' => $messages,
        'temperature' => 0.4,
        'max_tokens' => 400,
    ]);
    $url = $ai['api_url'] ?? 'https://api.groq.com/openai/v1/chat/completions';
    $response = null;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 25, CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . trim($ai['api_key'])],
        ]);
        $response = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code < 200 || $code >= 300) { $response = null; }
    } else {
        $ctx = stream_context_create(['http' => [
            'method' => 'POST', 'timeout' => 25, 'ignore_errors' => true,
            'header' => "Content-Type: application/json\r\nAuthorization: Bearer " . trim($ai['api_key']) . "\r\n",
            'content' => $payload,
        ]]);
        $response = @file_get_contents($url, false, $ctx);
    }
    $decoded = $response ? json_decode($response, true) : null;
    $aiReply = trim((string)($decoded['choices'][0]['message']['content'] ?? ''));
    if ($aiReply !== '') { cp_chat_reply($conn, $message, $aiReply, 'ai'); }
    // API failed -> fall through to faq/default below.
}

// ---- 3) FAQ table, then polite default ----
$reply = null; $bestScore = 0;
foreach (cp_all(cp_query($conn, "SELECT * FROM faq")) as $faq) {
    $score = 0;
    foreach (preg_split('/\s+/', strtolower($faq['keywords'])) as $kw) {
        if ($kw !== '' && preg_match('/\b' . preg_quote($kw, '/') . '\b/', $lower)) { $score++; }
    }
    if ($score > $bestScore) { $bestScore = $score; $reply = $faq['answer']; }
}
if ($reply !== null) { cp_chat_reply($conn, $message, $reply, 'faq'); }
cp_chat_reply($conn, $message, 'Sorry, I do not have an answer for that yet. You can ask me about doctor fees, clinic timings, specialties, how to book an appointment, or how to cancel one. For anything else, please call us at +92 51 111 222 333.', 'default');
