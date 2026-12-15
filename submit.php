<?php
// submit.php: receives the fundi registration form, validates it again on the
// server (never trust the browser), then saves it with a prepared statement.

declare(strict_types=1);
require __DIR__ . '/config.php';

// Allowed trades and their skills. Keep in sync with script.js.
$SKILLS = [
    "Mason"         => ["Bricklaying", "Plastering", "Tiling", "Foundation work", "Paving"],
    "Plumber"       => ["Pipe fitting", "Leak repair", "Drainage", "Water tank installation", "Bathroom fittings"],
    "Electrician"   => ["House wiring", "Fault finding", "Solar installation", "Security lights", "Meter connection"],
    "Mechanic"      => ["Engine repair", "Brakes and suspension", "Car diagnostics", "Motorbike repair", "Servicing"],
    "Mama Fua"      => ["Hand washing", "Ironing", "House cleaning", "Carpet cleaning", "Cooking"],
    "Errand Runner" => ["Shopping", "Bill payments", "Parcel delivery", "Queueing for services", "Market runs"],
    "Boda Boda"     => ["Passenger rides", "Parcel delivery", "Night rides", "Airport and bus stage runs", "Own helmet provided"],
];
$AVAILABILITY = ["Weekdays", "Weekends", "Any day"];

// Short helper to escape text before printing it in HTML (prevents XSS)
function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

// Prints a result page in the site's style, then stops
function showResult(bool $success, string $heading, array $messages): void
{
    $class = $success ? 'result' : 'result fail';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kazi Mtaani | <?= e($heading) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,800&family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site-header">
    <a class="brand" href="index.html">Kazi Mtaani</a>
</header>
<main>
    <div class="<?= $class ?>">
        <h1><?= e($heading) ?></h1>
        <?php if ($success): ?>
            <?php foreach ($messages as $m): ?><p><?= e($m) ?></p><?php endforeach; ?>
        <?php else: ?>
            <ul><?php foreach ($messages as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
        <p><a class="btn<?= $success ? ' secondary' : '' ?>" href="index.html"><?= $success ? 'Register another fundi' : 'Go back to the form' ?></a></p>
    </div>
</main>
</body>
</html>
    <?php
    exit;
}

// Only accept form submissions (POST), not someone typing the URL
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html');
    exit;
}

// 1. Retrieve the submitted values
$fullName     = trim($_POST['full_name'] ?? '');
$phone        = trim($_POST['phone'] ?? '');
$location     = trim($_POST['location'] ?? '');
$serviceType  = trim($_POST['service_type'] ?? '');
$experience   = trim($_POST['experience_years'] ?? '');
$availability = trim($_POST['availability'] ?? '');
$rateInput    = trim($_POST['daily_rate'] ?? '');
$bio          = trim($_POST['bio'] ?? '');
$skillsInput  = $_POST['skills'] ?? [];
if (!is_array($skillsInput)) { $skillsInput = []; }

// 2. Validate on the server
$errors = [];

if (!preg_match("/^[A-Za-z' -]{2,}\s+[A-Za-z' -]{2,}$/", $fullName) || strlen($fullName) > 100) {
    $errors[] = "Enter your full name (at least two names, letters only).";
}
if (!preg_match('/^(07|01)\d{8}$/', $phone)) {
    $errors[] = "Enter a 10-digit phone number starting with 07 or 01.";
}
if (strlen($location) < 3 || strlen($location) > 80) {
    $errors[] = "Enter the estate or town where you work.";
}
if (!array_key_exists($serviceType, $SKILLS)) {
    $errors[] = "Choose a valid trade.";
}
if (!ctype_digit($experience) || (int)$experience > 60) {
    $errors[] = "Years of experience must be a whole number from 0 to 60.";
}
if (!in_array($availability, $AVAILABILITY, true)) {
    $errors[] = "Choose when you are available.";
}
if ($rateInput !== '' && (!ctype_digit($rateInput) || (int)$rateInput > 100000)) {
    $errors[] = "Daily rate must be a number between 0 and 100,000.";
}
if (strlen($bio) < 20 || strlen($bio) > 400) {
    $errors[] = "Your bio must be between 20 and 400 characters.";
}

// Only keep skills that really belong to the chosen trade
$skills = [];
if (array_key_exists($serviceType, $SKILLS)) {
    foreach ($skillsInput as $s) {
        if (is_string($s) && in_array($s, $SKILLS[$serviceType], true)) {
            $skills[] = $s;
        }
    }
    $skills = array_values(array_unique($skills));
}
if (count($skills) === 0) {
    $errors[] = "Choose at least one skill that matches your trade.";
}

if ($errors) {
    showResult(false, "Please fix these problems", $errors);
}

// 3. Connect to MySQL
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);   // throw exceptions on errors

try {
    $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $db->set_charset('utf8mb4');
} catch (mysqli_sql_exception $ex) {
    error_log('Kazi Mtaani DB connection failed: ' . $ex->getMessage());   // detail goes to the server log only
    showResult(false, "Registration failed", ["We could not reach the database. Please try again later."]);
}

// 4. Save with a prepared statement (the ? marks are filled safely, which blocks SQL injection)
$skillsText = implode(', ', $skills);
$expYears   = (int)$experience;
$rate       = ($rateInput === '') ? null : (int)$rateInput;

try {
    $stmt = $db->prepare(
        "INSERT INTO fundis
            (full_name, phone, service_type, location, experience_years, availability, skills, bio, daily_rate)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("ssssisssi", $fullName, $phone, $serviceType, $location,
                      $expYears, $availability, $skillsText, $bio, $rate);
    $stmt->execute();
    $stmt->close();
    $db->close();
} catch (mysqli_sql_exception $ex) {
    if ($ex->getCode() === 1062) {   // duplicate phone number (UNIQUE key)
        showResult(false, "Already registered", ["That phone number is already registered on Kazi Mtaani."]);
    }
    error_log('Kazi Mtaani insert failed: ' . $ex->getMessage());
    showResult(false, "Registration failed", ["Something went wrong while saving your details. Please try again."]);
}

// 5. Success message
showResult(true, "Karibu, " . explode(' ', $fullName)[0] . "!", [
    "You are now registered as a " . $serviceType . " in " . $location . ".",
    "Clients will be able to find you and book you soon.",
]);
