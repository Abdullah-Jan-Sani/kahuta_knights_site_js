<?php
declare(strict_types=1);

const BASE_DIR = __DIR__ . '/..';
const STATIC_DIR = BASE_DIR . '/static';
const TEMPLATE_DIR = BASE_DIR . '/php/templates';
const UPLOAD_DIR = STATIC_DIR . '/uploads';
const EVENTS_FILE = BASE_DIR . '/events.json';
const RANKINGS_FILE = BASE_DIR . '/rankings.json';
const TEAM_MEMBERS_FILE = BASE_DIR . '/team_members.json';
const SETTINGS_FILE = BASE_DIR . '/settings.json';
const TEAM_REGISTRATIONS_FILE = BASE_DIR . '/team_registrations.csv';
const EVENT_REGISTRATIONS_FILE = BASE_DIR . '/event_registrations.csv';
const ONSPOT_ENTRY_FEE = 500;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('kahuta_knights');
    session_start();
}

if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0775, true);
}

foreach (glob(BASE_DIR . '/.env') ?: [] as $envFile) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(ltrim($line), '#') || !str_contains($line, '=')) continue;
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        if (!array_key_exists($key, $_ENV) && getenv($key) === false) {
            putenv($key . '=' . trim($value, "\"'"));
            $_ENV[$key] = trim($value, "\"'");
        }
    }
}

$adminPassword = getenv('ADMIN_PASSWORD') ?: '';

function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function flash(string $message, string $category = 'message'): void
{
    $_SESSION['flashes'][] = [$category, $message];
}

function flashes(bool $withCategories = true): array
{
    $messages = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return $withCategories ? $messages : array_column($messages, 1);
}

function requireLoginNotNeeded(): void {}

function isAdmin(): bool
{
    return !empty($_SESSION['admin_authenticated']);
}

function requireAdmin(): void
{
    if (!isAdmin()) {
        flash('Please log in as admin.', 'error');
        redirect('/admin/access?target=' . rawurlencode(basename(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))));
    }
}

function render(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    $active = $active ?? '';
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $site_url = $protocol . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $current_year = (int)date('Y');
    $is_admin = isAdmin();
    ob_start();
    require TEMPLATE_DIR . '/' . $view;
    $content = ob_get_clean();
    require TEMPLATE_DIR . '/base.php';
}

function readJsonFile(string $file): array
{
    if (!is_file($file)) return [];
    $decoded = json_decode((string)file_get_contents($file), true);
    return is_array($decoded) ? $decoded : [];
}

function writeJsonFile(string $file, array $data): void
{
    $temporary = $file . '.tmp';
    file_put_contents($temporary, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n", LOCK_EX);
    rename($temporary, $file);
}

function loadEvents(): array
{
    $events = readJsonFile(EVENTS_FILE);
    usort($events, static function (array $a, array $b): int {
        $aCompleted = ($a['status'] ?? 'Upcoming') === 'Completed';
        $bCompleted = ($b['status'] ?? 'Upcoming') === 'Completed';
        if ($aCompleted !== $bCompleted) return $aCompleted ? 1 : -1;
        $aTime = parseEventDate((string)($a['day'] ?? '1'), (string)($a['month'] ?? 'January'), (string)($a['year'] ?? '1970'))?->getTimestamp() ?? 0;
        $bTime = parseEventDate((string)($b['day'] ?? '1'), (string)($b['month'] ?? 'January'), (string)($b['year'] ?? '1970'))?->getTimestamp() ?? 0;
        return $aCompleted ? $bTime <=> $aTime : $aTime <=> $bTime;
    });
    return $events;
}

function saveEvents(array $events): void
{
    writeJsonFile(EVENTS_FILE, $events);
}

function findNearestTournament(array $events): ?array
{
    foreach ($events as $event) {
        if (($event['status'] ?? 'Upcoming') === 'Upcoming' && ($event['event_type'] ?? 'tournament') === 'tournament') {
            return $event;
        }
    }
    return null;
}

function parseEventDate(string $day, string $month, string $year): ?DateTimeImmutable
{
    $timestamp = strtotime(trim("$day $month $year"));
    return $timestamp ? (new DateTimeImmutable('@' . $timestamp))->setTimezone(new DateTimeZone(date_default_timezone_get())) : null;
}

function loadRankings(): array
{
    $rankings = readJsonFile(RANKINGS_FILE);
    foreach ($rankings as &$category) {
        foreach (['rows', 'left_rows'] as $key) {
            foreach ($category[$key] ?? [] as &$row) {
                if (!array_key_exists('move', $row)) $row['move'] = 'none';
            }
            unset($row);
        }
    }
    unset($category);
    return $rankings;
}

function saveRankings(array $rankings): void
{
    writeJsonFile(RANKINGS_FILE, $rankings);
}

function loadTeamMembers(): array
{
    return readJsonFile(TEAM_MEMBERS_FILE);
}

function saveTeamMembers(array $members): void
{
    writeJsonFile(TEAM_MEMBERS_FILE, $members);
}

function coreMembers(): array
{
    return [
        [
            'name' => 'Abdullah Jan Sani',
            'role' => 'President',
            'initials' => 'AJ',
            'bio' => 'President of Kahuta Knights, leading the organization, athletes, and tournament vision with a commitment to strength, discipline, and sportsmanship.',
            'photo_filename' => 'abdullah.png',
        ],
        [
            'name' => 'M. Zain Ijaz',
            'role' => 'Vice President',
            'initials' => 'ZI',
            'bio' => 'Vice President of Kahuta Knights, supporting team leadership, events, athlete development, and the club’s competitive direction.',
            'photo_filename' => 'zain.png',
        ],
    ];
}

function loadSettings(): array
{
    $settings = readJsonFile(SETTINGS_FILE);
    return array_merge(['registration_deadline' => ''], $settings);
}

function saveSettings(array $settings): void
{
    writeJsonFile(SETTINGS_FILE, $settings);
}

function registrationIsClosed(): bool
{
    $deadline = trim((string)(loadSettings()['registration_deadline'] ?? ''));
    if ($deadline === '') return false;
    $end = strtotime($deadline . ' 23:59:59');
    return $end !== false && time() > $end;
}

function readCsvFile(string $file): array
{
    if (!is_file($file)) return [];
    $handle = fopen($file, 'r');
    if (!$handle) return [];
    $headers = fgetcsv($handle);
    if ($headers === false) {
        fclose($handle);
        return [];
    }
    $rows = [];
    while (($values = fgetcsv($handle)) !== false) {
        if (count($values) === 1 && $values[0] === '') continue;
        $rows[] = array_combine($headers, array_pad($values, count($headers), ''));
    }
    fclose($handle);
    return $rows;
}

function writeCsvFile(string $file, array $headers, array $rows): void
{
    $temporary = $file . '.tmp';
    $handle = fopen($temporary, 'w');
    fputcsv($handle, $headers);
    foreach ($rows as $row) {
        fputcsv($handle, array_map(static fn(string $header): mixed => $row[$header] ?? '', $headers));
    }
    fclose($handle);
    rename($temporary, $file);
}

function appendCsvRow(string $file, array $headers, array $row): void
{
    $exists = is_file($file);
    $handle = fopen($file, 'a');
    if (!$exists) fputcsv($handle, $headers);
    fputcsv($handle, $row);
    fclose($handle);
}

function secureFilename(string $name): string
{
    $name = preg_replace('/[^A-Za-z0-9_.-]+/', '_', basename($name));
    return trim((string)$name, '._') ?: 'upload';
}

function eventFormFields(?array $event = null): string
{
    $event = $event ?? [
        'event_type' => 'tournament',
        'status' => 'Upcoming',
        'day' => '',
        'month' => '',
        'year' => '',
        'title' => '',
        'location' => '',
        'description' => '',
        'video_links' => ['youtube' => '', 'tiktok' => '', 'instagram' => ''],
    ];
    $links = $event['video_links'] ?? ['youtube' => '', 'tiktok' => '', 'instagram' => ''];
    $selectedTournament = ($event['event_type'] ?? 'tournament') === 'tournament' ? 'selected' : '';
    $selectedSuperFight = ($event['event_type'] ?? '') === 'super_fight' ? 'selected' : '';
    $selectedUpcoming = ($event['status'] ?? 'Upcoming') === 'Upcoming' ? 'selected' : '';
    $selectedCompleted = ($event['status'] ?? '') === 'Completed' ? 'selected' : '';
    return '
    <div class="form-row">
      <div class="form-group"><label>Event Type</label><select name="event_type"><option value="tournament" ' . $selectedTournament . '>Tournament</option><option value="super_fight" ' . $selectedSuperFight . '>Super Fight</option></select></div>
      <div class="form-group"><label>Status</label><select name="status"><option value="Upcoming" ' . $selectedUpcoming . '>Upcoming</option><option value="Completed" ' . $selectedCompleted . '>Completed</option></select></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label>Day</label><input name="day" value="' . h($event['day'] ?? '') . '" required></div>
      <div class="form-group"><label>Month</label><input name="month" value="' . h($event['month'] ?? '') . '" required></div>
      <div class="form-group"><label>Year</label><input name="year" value="' . h($event['year'] ?? '') . '" required></div>
    </div>
    <div class="form-row"><div class="form-group"><label>Title</label><input name="title" value="' . h($event['title'] ?? '') . '" required></div></div>
    <div class="form-row"><div class="form-group"><label>Location</label><input name="location" value="' . h($event['location'] ?? '') . '"></div></div>
    <div class="form-row"><div class="form-group"><label>Description</label><textarea name="description" rows="3">' . h($event['description'] ?? '') . '</textarea></div></div>
    <div class="form-row"><div class="form-group"><label>Poster Image</label><input type="file" name="poster" accept="image/*"></div></div>
    <div class="form-row"><div class="form-group"><label>YouTube URL</label><input name="youtube_link" value="' . h($links['youtube'] ?? '') . '"></div></div>
    <div class="form-row"><div class="form-group"><label>TikTok URL</label><input name="tiktok_link" value="' . h($links['tiktok'] ?? '') . '"></div></div>
    <div class="form-row"><div class="form-group"><label>Instagram URL</label><input name="instagram_link" value="' . h($links['instagram'] ?? '') . '"></div></div>';
}

function serveStaticFile(string $filename): never
{
    $target = realpath(STATIC_DIR . '/' . str_replace('/', DIRECTORY_SEPARATOR, $filename));
    $staticRoot = realpath(STATIC_DIR);
    if ($target === false || $staticRoot === false || !str_starts_with($target, $staticRoot) || !is_file($target)) {
        http_response_code(404);
        header('Content-Type: text/plain');
        echo 'Not Found';
        exit;
    }
    $extension = strtolower(pathinfo($target, PATHINFO_EXTENSION));
    $types = [
        'css' => 'text/css', 'js' => 'application/javascript', 'json' => 'application/json',
        'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
        'gif' => 'image/gif', 'webp' => 'image/webp', 'svg' => 'image/svg+xml',
        'pdf' => 'application/pdf',
    ];
    header('Content-Type: ' . ($types[$extension] ?? 'application/octet-stream'));
    header('Cache-Control: public, max-age=3600');
    readfile($target);
    exit;
}

function handleAdminAccess(): void
{
    $target = trim((string)($_POST['target'] ?? $_GET['target'] ?? 'events'));
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $password = (string)($_POST['password'] ?? '');
        $configured = getenv('ADMIN_PASSWORD');
        if ($configured !== false && $configured !== '' && hash_equals($configured, $password)) {
            $_SESSION['admin_authenticated'] = true;
            redirect(match ($target) {
                'team', 'admin_team_registration' => '/admin/team_registration',
                'rankings', 'admin_rankings' => '/admin/rankings',
                'events', 'admin_events' => '/admin/events',
                default => '/admin/event_registration',
            });
        }
        flash('Incorrect password. Please try again.', 'error');
    }
    render('admin_access.php', ['active' => 'admin', 'target' => $target]);
}

function handleRegistrationSubmit(): void
{
    $formType = trim((string)($_POST['form_type'] ?? 'team'));
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $teamName = trim((string)($_POST['team_name'] ?? ''));
    $age = trim((string)($_POST['age'] ?? ''));
    $weight = trim((string)($_POST['weight'] ?? ''));
    $back = $formType === 'event' ? '/register-event' : '/register';
    $errors = [];

    if ($formType === 'event' && registrationIsClosed()) {
        flash('Online registration has closed. On-spot entry is now available.', 'error');
        redirect($back);
    }
    if ($fullName === '') $errors[] = 'Full name is required.';
    if ($phone === '') $errors[] = 'Phone number is required.';
    if ($formType === 'team' && $email === '') $errors[] = 'Email is required for team registration.';
    if ($formType === 'event') {
        if ($teamName === '') $errors[] = 'Team name is required for event registration.';
        if ($email === '') $errors[] = 'Email is required for event registration.';
        if (empty($_FILES['screenshot']['name'])) $errors[] = 'Registration fee screenshot is required.';
    }

    $storedFilename = '';
    if (!$errors && $formType === 'event') {
        $file = $_FILES['screenshot'];
        $extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['pdf', 'doc', 'docx', 'xls', 'csv', 'jpg', 'jpeg', 'png', 'gif'], true)) {
            $errors[] = 'Screenshot file type not allowed.';
        } elseif (($file['size'] ?? 0) > 15 * 1024 * 1024) {
            $errors[] = 'Screenshot exceeds the 15 MB limit.';
        } elseif (($file['error'] ?? UPLOAD_ERR_OK) === UPLOAD_ERR_OK) {
            $storedFilename = date('Ymd_His') . '_' . secureFilename((string)$file['name']);
            move_uploaded_file((string)$file['tmp_name'], UPLOAD_DIR . '/' . $storedFilename);
        } else {
            $errors[] = 'Screenshot upload failed.';
        }
    }

    if ($errors) {
        foreach ($errors as $error) flash($error, 'error');
        redirect($back);
    }

    $timestamp = date('Y-m-d\TH:i:s');
    if ($formType === 'team') {
        $headers = ['Timestamp', 'Full Name', 'Phone', 'Email', 'Age', 'Weight', 'Status'];
        appendCsvRow(TEAM_REGISTRATIONS_FILE, $headers, [$timestamp, $fullName, $phone, $email, $age, $weight, 'Pending']);
        sendAdminRegistrationEmail($fullName, $email, $phone, $age, $weight);
    } else {
        $headers = ['Timestamp', 'Full Name', 'Phone', 'Team Name', 'Email', 'Age', 'Weight', 'Screenshot File'];
        appendCsvRow(EVENT_REGISTRATIONS_FILE, $headers, [$timestamp, $fullName, $phone, $teamName, $email, $age, $weight, $storedFilename]);
    }
    flash('Registration submitted successfully!', 'success');
    redirect($back);
}

function sendAdminRegistrationEmail(string $fullName, string $email, string $phone, string $age, string $weight): void
{
    $recipient = getenv('ADMIN_EMAIL') ?: 'abdullahjan.siraj@gmail.com';
    $subject = "New Team Join Request: {$fullName}";
    $body = "New Team Registration Request\n\n"
        . "Full Name: {$fullName}\nEmail: {$email}\nPhone: {$phone}\nAge: {$age}\nWeight: {$weight}\n";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $base = $protocol . '://' . $host;
    $headers = "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n";
    @mail($recipient, $subject, $body . "\nReview: {$base}/admin/team_registration", $headers);
}

function handleRankingCategoryAdd(): void
{
    $name = trim((string)($_POST['category_name'] ?? ''));
    if ($name === '') {
        flash('Category name is required.', 'error');
    } else {
        $rankings = loadRankings();
        $rankings[] = ['name' => $name, 'rows' => [], 'left_rows' => []];
        saveRankings($rankings);
        flash("Added category \"{$name}\".", 'success');
    }
    redirect('/admin/rankings');
}

function handleRankingCategoryDelete(): void
{
    $index = (int)($_POST['cat_index'] ?? -1);
    $rankings = loadRankings();
    if (isset($rankings[$index])) {
        $name = $rankings[$index]['name'];
        array_splice($rankings, $index, 1);
        saveRankings($rankings);
        flash("Deleted category \"{$name}\".", 'success');
    } else {
        flash('Category not found.', 'error');
    }
    redirect('/admin/rankings');
}

function handleRankingRowAdd(): void
{
    $catIndex = (int)($_POST['cat_index'] ?? -1);
    $side = ($_POST['side'] ?? 'right') === 'left' ? 'left_rows' : 'rows';
    $rankings = loadRankings();
    $rank = filter_var($_POST['rank'] ?? null, FILTER_VALIDATE_INT);
    $name = trim((string)($_POST['name'] ?? ''));
    $move = trim((string)($_POST['move'] ?? 'none'));
    if (!isset($rankings[$catIndex]) || $rank === false || $name === '') {
        flash('Rank and name are required.', 'error');
    } else {
        $rankings[$catIndex][$side][] = ['rank' => (int)$rank, 'name' => $name, 'move' => $move];
        usort($rankings[$catIndex][$side], static fn(array $a, array $b): int => $a['rank'] <=> $b['rank']);
        saveRankings($rankings);
        flash('Wrestler added.', 'success');
    }
    redirect('/admin/rankings');
}

function handleRankingRowEdit(): void
{
    $catIndex = (int)($_POST['cat_index'] ?? -1);
    $rowIndex = (int)($_POST['row_index'] ?? -1);
    $side = ($_POST['side'] ?? 'right') === 'left' ? 'left_rows' : 'rows';
    $rankings = loadRankings();
    $rank = filter_var($_POST['rank'] ?? null, FILTER_VALIDATE_INT);
    $name = trim((string)($_POST['name'] ?? ''));
    $move = trim((string)($_POST['move'] ?? 'none'));
    if (!isset($rankings[$catIndex][$side][$rowIndex]) || $rank === false || $name === '') {
        flash('Entry not found or invalid.', 'error');
    } else {
        $rankings[$catIndex][$side][$rowIndex] = ['rank' => (int)$rank, 'name' => $name, 'move' => $move];
        usort($rankings[$catIndex][$side], static fn(array $a, array $b): int => $a['rank'] <=> $b['rank']);
        saveRankings($rankings);
        flash('Ranking updated.', 'success');
    }
    redirect('/admin/rankings');
}

function handleRankingRowDelete(): void
{
    $catIndex = (int)($_POST['cat_index'] ?? -1);
    $rowIndex = (int)($_POST['row_index'] ?? -1);
    $side = ($_POST['side'] ?? 'right') === 'left' ? 'left_rows' : 'rows';
    $rankings = loadRankings();
    if (isset($rankings[$catIndex][$side][$rowIndex])) {
        $removed = $rankings[$catIndex][$side][$rowIndex];
        array_splice($rankings[$catIndex][$side], $rowIndex, 1);
        saveRankings($rankings);
        flash("Removed \"{$removed['name']}\".", 'success');
    } else {
        flash('Entry not found.', 'error');
    }
    redirect('/admin/rankings');
}

function handleEventAdd(): void
{
    $event = eventFromPost();
    $poster = uploadedPoster();
    if ($poster) $event['poster_filename'] = $poster;
    if (!validEventFromPost($event)) {
        flash('Day, month, year, and title are required.', 'error');
        redirect('/admin/events');
    }
    $events = loadEvents();
    array_unshift($events, $event);
    saveEvents($events);
    flash('Event added.', 'success');
    redirect('/admin/events');
}

function eventFromPost(): array
{
    $type = ($_POST['event_type'] ?? 'tournament') === 'super_fight' ? 'super_fight' : 'tournament';
    $event = [
        'day' => trim((string)($_POST['day'] ?? '')),
        'month' => trim((string)($_POST['month'] ?? '')),
        'year' => trim((string)($_POST['year'] ?? '')),
        'title' => trim((string)($_POST['title'] ?? '')),
        'location' => trim((string)($_POST['location'] ?? '')),
        'description' => trim((string)($_POST['description'] ?? '')),
        'status' => ($_POST['status'] ?? 'Upcoming') === 'Completed' ? 'Completed' : 'Upcoming',
        'event_type' => $type,
        'poster_filename' => '',
        'video_links' => ['youtube' => '', 'tiktok' => '', 'instagram' => ''],
    ];
    if ($type === 'super_fight') {
        $event['video_links'] = [
            'youtube' => trim((string)($_POST['youtube_link'] ?? '')),
            'tiktok' => trim((string)($_POST['tiktok_link'] ?? '')),
            'instagram' => trim((string)($_POST['instagram_link'] ?? '')),
        ];
    }
    return $event;
}

function validEventFromPost(array $event): bool
{
    return $event['day'] !== '' && $event['month'] !== '' && $event['year'] !== '' && $event['title'] !== '';
}

function uploadedPoster(): ?string
{
    if (empty($_FILES['poster']['name'])) return null;
    $file = $_FILES['poster'];
    $extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) || ($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return null;
    }
    $stored = 'poster_' . date('Ymd_His') . '_' . secureFilename((string)$file['name']);
    move_uploaded_file((string)$file['tmp_name'], UPLOAD_DIR . '/' . $stored);
    return $stored;
}

function handleEventEdit(): void
{
    $index = (int)($_POST['event_index'] ?? -1);
    $events = loadEvents();
    if (!isset($events[$index])) {
        flash('Event not found.', 'error');
        redirect('/admin/events');
    }
    $event = eventFromPost();
    $poster = uploadedPoster();
    $event['poster_filename'] = $poster ?: ($events[$index]['poster_filename'] ?? '');
    if (!validEventFromPost($event)) {
        flash('Day, month, year, and title are required.', 'error');
    } else {
        $events[$index] = $event;
        saveEvents($events);
        flash('Event updated.', 'success');
    }
    redirect('/admin/events');
}

function handleEventDelete(): void
{
    $index = (int)($_POST['event_index'] ?? -1);
    $events = loadEvents();
    if (!isset($events[$index])) {
        flash('Event not found.', 'error');
        redirect('/admin/events');
    }
    $removed = $events[$index];
    array_splice($events, $index, 1);
    saveEvents($events);
    if (!empty($removed['poster_filename'])) {
        $poster = UPLOAD_DIR . '/' . basename((string)$removed['poster_filename']);
        if (is_file($poster)) unlink($poster);
    }
    flash("Deleted \"{$removed['title']}\".", 'success');
    redirect('/admin/events');
}

function renderAdminRegistrations(string $type): void
{
    if ($type === 'team') {
        $rows = readCsvFile(TEAM_REGISTRATIONS_FILE);
        $columns = ['Timestamp', 'Full Name', 'Phone', 'Email', 'Age', 'Weight', 'Status'];
        render('admin_registration.php', [
            'active' => 'admin',
            'admin_tab' => 'team_registration',
            'page_title' => 'Team Registration Requests',
            'page_heading' => 'Team Registration Review',
            'note' => 'Review and manage applications from individuals applying to join Kahuta Knights.',
            'rows' => $rows,
            'columns' => $columns,
        ]);
    } else {
        $rows = readCsvFile(EVENT_REGISTRATIONS_FILE);
        $columns = ['Timestamp', 'Full Name', 'Phone', 'Team Name', 'Email', 'Age', 'Weight', 'Screenshot File'];
        render('admin_registration.php', [
            'active' => 'admin',
            'admin_tab' => 'event_registration',
            'page_title' => 'Event Payment Verification',
            'page_heading' => 'Event Registration Verification',
            'note' => 'Review submitted tournament payments and participant details.',
            'rows' => $rows,
            'columns' => $columns,
        ]);
    }
}

function handleTeamRegistrationAction(): void
{
    $index = (int)($_POST['row_index'] ?? $_GET['row_index'] ?? -1);
    $action = (string)($_POST['action'] ?? $_GET['action'] ?? '');
    $rows = readCsvFile(TEAM_REGISTRATIONS_FILE);
    if (!isset($rows[$index])) {
        flash('Team registration not found.', 'error');
        redirect('/admin/team_registration');
    }
    $row = &$rows[$index];
    $name = (string)($row['Full Name'] ?? 'Applicant');
    $email = trim((string)($row['Email'] ?? ''));
    $weight = trim((string)($row['Weight'] ?? ''));

    if ($action === 'approve') {
        $row['Status'] = 'Approved';
        $members = loadTeamMembers();
        $exists = false;
        foreach ($members as $member) {
            if (strcasecmp((string)$member['name'], $name) === 0) $exists = true;
        }
        if (!$exists) {
            $formattedWeight = $weight !== '' ? (str_contains(strtolower($weight), 'class') ? $weight : $weight . 'kg Class') : 'Member';
            $initials = strtoupper(substr($name, 0, 1));
            $members[] = ['name' => $name, 'weight_class' => $formattedWeight, 'initials' => $initials, 'note' => 'Official Team Member', 'photo_filename' => ''];
            saveTeamMembers($members);
        }
        flash("{$name} approved and added to the roster.", 'success');
    } elseif ($action === 'reject') {
        $row['Status'] = 'Rejected';
        flash("{$name}'s registration rejected.", 'error');
    } elseif ($action === 'waiting_list') {
        $row['Status'] = 'Waiting List';
        flash("{$name} added to waiting list.", 'success');
    } else {
        flash('Invalid action.', 'error');
    }
    writeCsvFile(TEAM_REGISTRATIONS_FILE, ['Timestamp', 'Full Name', 'Phone', 'Email', 'Age', 'Weight', 'Status'], $rows);
    if ($email !== '' && in_array($action, ['approve', 'reject', 'waiting_list'], true)) {
        $subject = 'Update on your Kahuta Knights Application';
        $body = "Hello {$name},\n\nYour application status has been updated to: {$row['Status']}.\n";
        $headers = "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n";
        @mail($email, $subject, $body, $headers);
    }
    redirect('/admin/team_registration');
}
