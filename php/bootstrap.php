<?php
declare(strict_types=1);

const BASE_DIR = __DIR__ . '/..';
const STATIC_DIR = BASE_DIR . '/static';
const TEMPLATE_DIR = BASE_DIR . '/php/templates';
const UPLOAD_DIR = STATIC_DIR . '/uploads';
const PRIVATE_UPLOAD_DIR = BASE_DIR . '/private_uploads';
const EVENTS_FILE = BASE_DIR . '/events.json';
const RANKINGS_FILE = BASE_DIR . '/rankings.json';
const TEAM_MEMBERS_FILE = BASE_DIR . '/team_members.json';
const ATHLETE_PROFILES_FILE = BASE_DIR . '/athlete_profiles.json';
const SETTINGS_FILE = BASE_DIR . '/settings.json';
const TEAM_REGISTRATIONS_FILE = BASE_DIR . '/team_registrations.csv';
const EVENT_REGISTRATIONS_FILE = BASE_DIR . '/event_registrations.csv';
const ATHLETE_LOGIN_TOKENS_FILE = BASE_DIR . '/athlete_login_tokens.json';
const ONSPOT_ENTRY_FEE = 500;

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Karachi');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('kahuta_knights');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

foreach ([UPLOAD_DIR, PRIVATE_UPLOAD_DIR] as $uploadDirectory) {
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0775, true) && !is_dir($uploadDirectory)) {
        throw new RuntimeException('Unable to create upload directory: ' . $uploadDirectory);
    }
}

$envFile = realpath(BASE_DIR . '/.env');
if ($envFile !== false && is_file($envFile) && is_readable($envFile)) {
    $envContents = file_get_contents($envFile);
    if ($envContents !== false) {
        $envContents = preg_replace('/^\xEF\xBB\xBF/', '', $envContents);
        foreach (preg_split('/\r\n|\r|\n/', $envContents) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) continue;
            if (str_starts_with($line, 'export ')) $line = substr($line, 7);
            if (!str_contains($line, '=')) continue;

            [$key, $value] = array_map('trim', explode('=', $line, 2));
            if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key)) continue;
            if (strlen($value) >= 2 && (($value[0] === '"' && str_ends_with($value, '"')) || ($value[0] === "'" && str_ends_with($value, "'")))) {
                $value = substr($value, 1, -1);
            } else {
                $value = preg_replace('/\s+#.*$/', '', $value);
            }

            $hostValue = getenv($key);
            if (($hostValue === false || $hostValue === '') && empty($_ENV[$key])) {
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
                if (function_exists('putenv')) putenv($key . '=' . $value);
            } elseif (!isset($_ENV[$key]) && $hostValue !== false) {
                $_ENV[$key] = $hostValue;
            }
        }
    }
}

function envValue(string $key, string $fallback = ''): string
{
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') return (string)$_ENV[$key];
    if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') return (string)$_SERVER[$key];
    $value = getenv($key);
    return $value === false || $value === '' ? $fallback : $value;
}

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

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="_csrf" value="' . h(csrfToken()) . '">';
}

function verifyCsrfToken(): void
{
    $provided = (string)($_POST['_csrf'] ?? '');
    $expected = (string)($_SESSION['csrf_token'] ?? '');
    if ($expected === '' || !hash_equals($expected, $provided)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Invalid or expired form token. Reload the page and try again.';
        exit;
    }
}

function isAdmin(): bool
{
    return !empty($_SESSION['admin_authenticated']);
}

function requireAdmin(string $target = 'events'): void
{
    if (!isAdmin()) {
        flash('Please log in as admin.', 'error');
        redirect('/admin/access?target=' . rawurlencode($target));
    }
}

function isAthleteAuthenticated(?string $slug = null): bool
{
    $authenticatedSlug = (string)($_SESSION['athlete_slug'] ?? '');
    return $authenticatedSlug !== '' && ($slug === null || hash_equals($authenticatedSlug, $slug));
}

function requireAthleteProfile(): string
{
    $slug = (string)($_SESSION['athlete_slug'] ?? '');
    if ($slug === '' || !athleteProfileData($slug)) {
        unset($_SESSION['athlete_slug'], $_SESSION['athlete_authenticated_at']);
        flash('Please sign in with your athlete username and password.', 'error');
        redirect('/team');
    }
    return $slug;
}

function updateAthleteLoginStore(callable $update): mixed
{
    $lock = fopen(ATHLETE_LOGIN_TOKENS_FILE . '.lock', 'c');
    if (!$lock) throw new RuntimeException('Unable to access athlete sign-in storage.');
    if (!flock($lock, LOCK_EX)) {
        fclose($lock);
        throw new RuntimeException('Unable to lock athlete sign-in storage.');
    }

    try {
        $store = readJsonFile(ATHLETE_LOGIN_TOKENS_FILE);
        if (!is_array($store['tokens'] ?? null)) $store['tokens'] = [];
        if (!is_array($store['requests'] ?? null)) $store['requests'] = [];
        if (!is_array($store['login_attempts'] ?? null)) $store['login_attempts'] = [];
        $updated = $update($store);
        if (!is_array($updated) || !isset($updated['store']) || !array_key_exists('result', $updated)) {
            throw new RuntimeException('Invalid athlete sign-in storage update.');
        }
        writeJsonFile(ATHLETE_LOGIN_TOKENS_FILE, $updated['store']);
        return $updated['result'];
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function render(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    $active = $active ?? '';
    $site_url = siteBaseUrl();
    $current_year = (int)date('Y');
    $is_admin = isAdmin();
    ob_start();
    require TEMPLATE_DIR . '/' . basename($view);
    $content = ob_get_clean();
    require TEMPLATE_DIR . '/base.php';
}

function siteBaseUrl(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $forwardedProto = strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    $protocol = $https || $forwardedProto === 'https' ? 'https' : 'http';
    $host = preg_replace('/[^A-Za-z0-9.:-]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    return $protocol . '://' . $host;
}

function readJsonFile(string $file): array
{
    if (!is_file($file)) return [];
    $contents = file_get_contents($file);
    if ($contents === false) throw new RuntimeException('Unable to read application data.');
    $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($decoded)) throw new RuntimeException('Application data must contain a JSON array or object.');
    return $decoded;
}

function writeJsonFile(string $file, array $data): void
{
    $temporary = $file . '.' . bin2hex(random_bytes(5)) . '.tmp';
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
    if (file_put_contents($temporary, $json, LOCK_EX) === false || !rename($temporary, $file)) {
        if (is_file($temporary)) unlink($temporary);
        throw new RuntimeException('Unable to save application data.');
    }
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
    $timezone = new DateTimeZone('Asia/Karachi');
    $today = new DateTimeImmutable('today', $timezone);
    foreach ($events as $event) {
        if (($event['status'] ?? '') !== 'Upcoming' || ($event['event_type'] ?? '') !== 'tournament') {
            continue;
        }
        $eventDate = parseEventDate(
            (string)($event['day'] ?? ''),
            (string)($event['month'] ?? ''),
            (string)($event['year'] ?? '')
        );
        if ($eventDate && $eventDate >= $today) {
            return $event;
        }
    }
    return null;
}

function parseEventDate(string $day, string $month, string $year): ?DateTimeImmutable
{
    $timezone = new DateTimeZone('Asia/Karachi');
    $value = trim($day) . ' ' . ucfirst(strtolower(trim($month))) . ' ' . trim($year);
    $date = DateTimeImmutable::createFromFormat('!j F Y', $value, $timezone);
    $errors = DateTimeImmutable::getLastErrors();
    if (!$date || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
        return null;
    }
    return $date;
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

function athleteSlug(string $name): string
{
    $slug = strtolower(trim($name));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    return trim((string)$slug, '-') ?: 'athlete';
}

function isTeamMemberName(string $name): bool
{
    $slug = athleteSlug($name);
    foreach (loadTeamMembers() as $member) {
        if (empty($member['name'])) continue;
        $memberSlug = athleteSlug((string)$member['name']);
        if (
            strcasecmp(trim($name), trim((string)$member['name'])) === 0
            || $memberSlug === $slug
            || str_starts_with($memberSlug, $slug . '-')
            || str_starts_with($slug, $memberSlug . '-')
            || str_contains($memberSlug, '-' . $slug)
            || str_contains($slug, '-' . $memberSlug)
        ) {
            return true;
        }
    }
    return false;
}

function teamMemberSlugForName(string $name): ?string
{
    foreach (loadTeamMembers() as $member) {
        if (empty($member['name'])) continue;
        $memberName = (string)$member['name'];
        $memberSlug = athleteSlug($memberName);
        $slug = athleteSlug($name);
        if (
            strcasecmp(trim($name), trim($memberName)) === 0
            || $memberSlug === $slug
            || str_starts_with($memberSlug, $slug . '-')
            || str_starts_with($slug, $memberSlug . '-')
            || str_contains($memberSlug, '-' . $slug)
            || str_contains($slug, '-' . $memberSlug)
        ) {
            return $memberSlug;
        }
    }
    return null;
}

function athleteProfileRecordForSlug(string $slug, array $profiles): array
{
    $saved = [];
    foreach ($profiles as $storedSlug => $profile) {
        if (
            (string)$storedSlug !== $slug
            && is_array($profile)
            && !empty($profile['name'])
            && teamMemberSlugForName((string)$profile['name']) === $slug
        ) {
            $saved = array_merge($saved, $profile);
        }
    }

    return array_merge(
        $saved,
        is_array($profiles[$slug] ?? null) ? $profiles[$slug] : []
    );
}

function athleteNames(): array
{
    $names = [];
    foreach (loadTeamMembers() as $member) {
        if (!empty($member['name'])) $names[athleteSlug((string)$member['name'])] = (string)$member['name'];
    }
    foreach (readJsonFile(ATHLETE_PROFILES_FILE) as $slug => $profile) {
        if (!empty($profile['name']) && isTeamMemberName((string)$profile['name'])) {
            $names[(string)$slug] = (string)$profile['name'];
        }
    }
    return $names;
}

function athleteProfileData(string $slug): ?array
{
    $names = athleteNames();
    if (!isset($names[$slug])) return null;
    $name = $names[$slug];
    $profiles = readJsonFile(ATHLETE_PROFILES_FILE);
    $saved = athleteProfileRecordForSlug($slug, $profiles);
    $member = null;
    foreach (loadTeamMembers() as $candidate) {
        if (strcasecmp((string)($candidate['name'] ?? ''), $name) === 0) {
            $member = $candidate;
            break;
        }
    }

    $currentRankings = [];
    foreach (loadRankings() as $category) {
        foreach (['rows' => 'Right', 'left_rows' => 'Left'] as $side => $hand) {
            foreach ($category[$side] ?? [] as $row) {
                if (strcasecmp((string)($row['name'] ?? ''), $name) === 0) {
                    $currentRankings[] = [
                        'weight_class' => (string)($category['name'] ?? 'Unspecified'),
                        'hand' => $hand,
                        'rank' => (int)($row['rank'] ?? 0),
                    ];
                }
            }
        }
    }

    $highlights = is_array($saved['highlights'] ?? null) ? $saved['highlights'] : [];
    foreach (loadEvents() as $event) {
        $summary = (string)($event['title'] ?? '') . ' ' . (string)($event['description'] ?? '');
        if (($event['event_type'] ?? '') !== 'super_fight' || stripos($summary, $name) === false) continue;
        foreach (($event['video_links'] ?? []) as $platform => $url) {
            if (is_string($url) && filter_var($url, FILTER_VALIDATE_URL)) {
                $highlights[] = ['label' => ucfirst((string)$platform) . ': ' . (string)($event['title'] ?? 'Match highlight'), 'url' => $url];
            }
        }
    }

    $history = is_array($saved['weight_class_history'] ?? null) ? $saved['weight_class_history'] : [];
    if (!$history && !empty($member['weight_class'])) $history[] = (string)$member['weight_class'];

    return [
        'name' => $name,
        'photo_filename' => (string)($member['photo_filename'] ?? ''),
        'current_weight_class' => (string)($member['weight_class'] ?? ''),
        'wins' => isset($saved['wins']) ? (int)$saved['wins'] : null,
        'losses' => isset($saved['losses']) ? (int)$saved['losses'] : null,
        'preferred_style' => (string)($saved['preferred_style'] ?? ''),
        'weight_class_history' => array_values(array_filter($history, 'is_string')),
        'placements' => is_array($saved['placements'] ?? null) ? $saved['placements'] : [],
        'rankings' => $currentRankings,
        'highlights' => $highlights,
        'slug' => $slug,
    ];
}

function saveAthleteProfile(string $slug, array $profile): void
{
    $profiles = readJsonFile(ATHLETE_PROFILES_FILE);
    foreach ($profiles as $storedSlug => $storedProfile) {
        if (
            (string)$storedSlug !== $slug
            && is_array($storedProfile)
            && !empty($storedProfile['name'])
            && teamMemberSlugForName((string)$storedProfile['name']) === $slug
        ) {
            unset($profiles[$storedSlug]);
        }
    }
    $profiles[$slug] = $profile;
    writeJsonFile(ATHLETE_PROFILES_FILE, $profiles);
}

function athleteProfileEditValues(string $slug): array
{
    $profiles = readJsonFile(ATHLETE_PROFILES_FILE);
    $saved = athleteProfileRecordForSlug($slug, $profiles);
    $profile = athleteProfileData($slug);
    if (!$profile) return [];
    return [
        'preferred_style' => (string)($saved['preferred_style'] ?? ''),
        'weight_class_history' => is_array($saved['weight_class_history'] ?? null)
            ? array_values(array_filter($saved['weight_class_history'], 'is_string'))
            : $profile['weight_class_history'],
        'highlights' => is_array($saved['highlights'] ?? null) ? $saved['highlights'] : [],
    ];
}

function athleteUsernameForSlug(string $slug): string
{
    $profile = athleteProfileRecordForSlug($slug, readJsonFile(ATHLETE_PROFILES_FILE));
    return strtolower(trim((string)($profile['username'] ?? '')));
}

function athleteCredentialsForUsername(string $username): ?array
{
    foreach (readJsonFile(ATHLETE_PROFILES_FILE) as $slug => $profile) {
        if (
            !is_array($profile)
            || strtolower(trim((string)($profile['username'] ?? ''))) !== $username
            || !is_string($profile['password_hash'] ?? null)
        ) continue;

        $profileSlug = !empty($profile['name'])
            ? (teamMemberSlugForName((string)$profile['name']) ?? (string)$slug)
            : (string)$slug;
        if (athleteProfileData($profileSlug)) {
            return ['slug' => $profileSlug, 'password_hash' => $profile['password_hash']];
        }
    }
    return null;
}

function authenticateAthleteCredentials(): void
{
    $expectedSlug = trim((string)($_POST['athlete_slug'] ?? ''));
    if ($expectedSlug === '' || !athleteProfileData($expectedSlug)) {
        flash('Choose an athlete profile before signing in.', 'error');
        redirect('/team');
    }

    $username = strtolower(trim((string)($_POST['username'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $validUsername = preg_match('/^[a-z0-9._-]{3,32}$/', $username) === 1;
    $validPasswordLength = strlen($password) >= 6 && strlen($password) <= 72;
    $account = $validUsername ? athleteCredentialsForUsername($username) : null;
    $remoteAddress = substr((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 64);
    $attemptKey = hash('sha256', substr($username, 0, 64) . '|' . $remoteAddress);
    $now = time();

    $slug = updateAthleteLoginStore(static function (array $store) use ($attemptKey, $account, $password, $validUsername, $validPasswordLength, $expectedSlug, $now): array {
        foreach ($store['login_attempts'] as $key => $timestamps) {
            if (!is_array($timestamps)) {
                unset($store['login_attempts'][$key]);
                continue;
            }
            $recentAttempts = array_values(array_filter(
                $timestamps,
                static fn($timestamp): bool => is_numeric($timestamp) && (int)$timestamp > $now - 900
            ));
            if ($recentAttempts) $store['login_attempts'][$key] = $recentAttempts;
            else unset($store['login_attempts'][$key]);
        }

        $attempts = $store['login_attempts'][$attemptKey] ?? [];
        if (count($attempts) >= 5) return ['store' => $store, 'result' => null];

        $passwordHash = is_array($account) ? $account['password_hash'] : '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $passwordMatches = password_verify(strlen($password) <= 72 ? $password : '', $passwordHash);
        if (
            $validUsername
            && $validPasswordLength
            && is_array($account)
            && hash_equals($expectedSlug, $account['slug'])
            && $passwordMatches
        ) {
            unset($store['login_attempts'][$attemptKey]);
            return ['store' => $store, 'result' => $account['slug']];
        }

        $attempts[] = $now;
        $store['login_attempts'][$attemptKey] = $attempts;
        return ['store' => $store, 'result' => null];
    });

    if (!is_string($slug)) {
        flash('Username or password is incorrect. Contact an admin if you need your account set up or reset.', 'error');
        redirect('/athlete/access?slug=' . rawurlencode($expectedSlug));
    }

    session_regenerate_id(true);
    $_SESSION['athlete_slug'] = $slug;
    $_SESSION['athlete_authenticated_at'] = time();
    flash('You are signed in to your athlete profile.', 'success');
    redirect('/athlete/edit');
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
    if (!$handle) throw new RuntimeException('Unable to read registration data.');
    $headers = fgetcsv($handle, null, ',', '"', '');
    if ($headers === false) {
        fclose($handle);
        return [];
    }
    if (isset($headers[0])) $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$headers[0]);
    $rows = [];
    while (($values = fgetcsv($handle, null, ',', '"', '')) !== false) {
        if (count($values) === 1 && $values[0] === '') continue;
        $rows[] = array_combine($headers, array_slice(array_pad($values, count($headers), ''), 0, count($headers)));
    }
    fclose($handle);
    return $rows;
}

function writeCsvFile(string $file, array $headers, array $rows): void
{
    $temporary = $file . '.' . bin2hex(random_bytes(5)) . '.csv.tmp';
    $handle = fopen($temporary, 'w');
    if (!$handle) throw new RuntimeException('Unable to write registration data.');
    if (fputcsv($handle, $headers, ',', '"', '') === false) {
        fclose($handle);
        unlink($temporary);
        throw new RuntimeException('Unable to write registration data.');
    }
    foreach ($rows as $row) {
        if (fputcsv($handle, array_map(static fn(string $header): mixed => $row[$header] ?? '', $headers), ',', '"', '') === false) {
            fclose($handle);
            unlink($temporary);
            throw new RuntimeException('Unable to write registration data.');
        }
    }
    fclose($handle);
    if (!rename($temporary, $file)) {
        unlink($temporary);
        throw new RuntimeException('Unable to save registration data.');
    }
}

function appendCsvRow(string $file, array $headers, array $row): void
{
    $exists = is_file($file);
    $handle = fopen($file, 'a');
    if (!$handle) throw new RuntimeException('Unable to save registration data.');
    if (!flock($handle, LOCK_EX)) {
        fclose($handle);
        throw new RuntimeException('Unable to lock registration data for writing.');
    }
    if (!$exists && fputcsv($handle, $headers, ',', '"', '') === false) {
        flock($handle, LOCK_UN);
        fclose($handle);
        throw new RuntimeException('Unable to save registration data.');
    }
    if (fputcsv($handle, $row, ',', '"', '') === false) {
        flock($handle, LOCK_UN);
        fclose($handle);
        throw new RuntimeException('Unable to save registration data.');
    }
    flock($handle, LOCK_UN);
    fclose($handle);
}

function eventRegistrationHeaders(): array
{
    return [
        'Timestamp', 'Full Name', 'Phone', 'Team Name', 'Email', 'Age', 'Weight',
        'Screenshot File', 'Event Title', 'Status', 'Pass ID', 'Checked In',
        'Weigh-in Weight', 'Weigh-in Notes',
    ];
}

function readCsvHeaders(string $file): array
{
    if (!is_file($file)) return [];
    $handle = fopen($file, 'r');
    if (!$handle) throw new RuntimeException('Unable to read registration data.');
    $headers = fgetcsv($handle, null, ',', '"', '');
    fclose($handle);
    if (!is_array($headers)) return [];
    if (isset($headers[0])) $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$headers[0]);
    return $headers;
}

function ensureCsvHeaders(string $file, array $requiredHeaders): array
{
    $existingHeaders = readCsvHeaders($file);
    if (!$existingHeaders) {
        writeCsvFile($file, $requiredHeaders, []);
        return $requiredHeaders;
    }
    $headers = array_values(array_unique(array_merge($existingHeaders, $requiredHeaders)));
    if ($headers !== $existingHeaders) writeCsvFile($file, $headers, readCsvFile($file));
    return $headers;
}

function appendCsvRecord(string $file, array $requiredHeaders, array $record): void
{
    $headers = ensureCsvHeaders($file, $requiredHeaders);
    $values = array_map(static fn(string $header): mixed => $record[$header] ?? '', $headers);
    appendCsvRow($file, $headers, $values);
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
    ' . csrfField() . '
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
    if ($target === false || $staticRoot === false || !str_starts_with($target, $staticRoot . DIRECTORY_SEPARATOR) || !is_file($target)) {
        http_response_code(404);
        header('Content-Type: text/plain');
        echo 'Not Found';
        exit;
    }
    if (str_starts_with($filename, 'uploads/')) {
        $basename = basename($filename);
        $isRegistrationFile = false;
        foreach (readCsvFile(EVENT_REGISTRATIONS_FILE) as $row) {
            if (($row['Screenshot File'] ?? '') === $basename) {
                $isRegistrationFile = true;
                break;
            }
        }
        if ($isRegistrationFile) {
            requireAdmin('event_registration');
        } else {
            $isPublicPoster = false;
            foreach (loadEvents() as $event) {
                if (($event['poster_filename'] ?? '') === $basename) {
                    $isPublicPoster = true;
                    break;
                }
            }
            if (!$isPublicPoster) {
                http_response_code(404);
                exit;
            }
        }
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
    if (str_starts_with($filename, 'uploads/')) header('Cache-Control: private, no-store');
    readfile($target);
    exit;
}

function serveAdminUpload(): never
{
    requireAdmin('event_registration');
    $filename = basename((string)($_GET['file'] ?? ''));
    $knownFile = false;
    foreach (readCsvFile(EVENT_REGISTRATIONS_FILE) as $row) {
        if (($row['Screenshot File'] ?? '') === $filename) {
            $knownFile = true;
            break;
        }
    }
    if (!$knownFile || $filename === '') {
        http_response_code(404);
        exit;
    }
    $privatePath = PRIVATE_UPLOAD_DIR . DIRECTORY_SEPARATOR . $filename;
    $legacyPath = UPLOAD_DIR . DIRECTORY_SEPARATOR . $filename;
    $target = is_file($privatePath) ? $privatePath : $legacyPath;
    if (!is_file($target)) {
        http_response_code(404);
        exit;
    }
    $types = [
        'pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
        'png' => 'image/png', 'gif' => 'image/gif', 'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel', 'csv' => 'text/csv',
    ];
    $extension = strtolower(pathinfo($target, PATHINFO_EXTENSION));
    header('Content-Type: ' . ($types[$extension] ?? 'application/octet-stream'));
    header('Content-Disposition: inline; filename="' . str_replace('"', '', $filename) . '"');
    header('Cache-Control: private, no-store');
    readfile($target);
    exit;
}

function handleAdminAccess(): void
{
    $target = trim((string)($_POST['target'] ?? $_GET['target'] ?? 'events'));
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $password = (string)($_POST['password'] ?? '');
        $configured = envValue('ADMIN_PASSWORD');
        if ($configured !== '' && hash_equals($configured, $password)) {
            session_regenerate_id(true);
            $_SESSION['admin_authenticated'] = true;
            redirect(match ($target) {
                'team', 'admin_team_registration' => '/admin/team_registration',
                'rankings', 'admin_rankings' => '/admin/rankings',
                'events', 'admin_events' => '/admin/events',
                default => '/admin/event_registration',
            });
        }
        flash(
            $configured === ''
                ? 'Admin password is not configured. Check that the exact file htdocs/.env contains ADMIN_PASSWORD=your_password.'
                : 'Incorrect password. Please try again.',
            'error'
        );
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

    if (!in_array($formType, ['team', 'event'], true)) {
        flash('Invalid registration type.', 'error');
        redirect('/register');
    }
    if ($formType === 'event' && registrationIsClosed()) {
        flash('Online registration has closed. On-spot entry is now available.', 'error');
        redirect($back);
    }
    if ($fullName === '') $errors[] = 'Full name is required.';
    if ($phone === '') $errors[] = 'Phone number is required.';
    if ($formType === 'team' && $email === '') $errors[] = 'Email is required for team registration.';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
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
        } elseif (($file['error'] ?? UPLOAD_ERR_OK) === UPLOAD_ERR_INI_SIZE || ($file['error'] ?? UPLOAD_ERR_OK) === UPLOAD_ERR_FORM_SIZE) {
            $errors[] = 'The hosting upload limit rejected this screenshot. Try a smaller file.';
        } elseif (($file['size'] ?? 0) > 15 * 1024 * 1024) {
            $errors[] = 'Screenshot exceeds the 15 MB limit.';
        } elseif (($file['error'] ?? UPLOAD_ERR_OK) === UPLOAD_ERR_OK) {
            $storedFilename = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '_' . secureFilename((string)$file['name']);
            if (!move_uploaded_file((string)$file['tmp_name'], PRIVATE_UPLOAD_DIR . '/' . $storedFilename)) {
                $errors[] = 'Could not save your payment screenshot. Please try again.';
            }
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
        if (!sendAdminRegistrationEmail($fullName, $email, $phone, $age, $weight)) {
            flash('Registration was saved, but the notification email could not be sent.', 'warning');
        }
    } else {
        $nearestTournament = findNearestTournament(loadEvents());
        appendCsvRecord(EVENT_REGISTRATIONS_FILE, eventRegistrationHeaders(), [
            'Timestamp' => $timestamp,
            'Full Name' => $fullName,
            'Phone' => $phone,
            'Team Name' => $teamName,
            'Email' => $email,
            'Age' => $age,
            'Weight' => $weight,
            'Screenshot File' => $storedFilename,
            'Event Title' => (string)($nearestTournament['title'] ?? 'Tournament registration'),
            'Status' => 'Pending',
        ]);
    }
    flash('Registration submitted successfully!', 'success');
    redirect($back);
}

function smtpWriteAll($socket, string $data): void
{
    $remaining = $data;
    while ($remaining !== '') {
        $written = fwrite($socket, $remaining);
        if ($written === false || $written === 0) {
            throw new RuntimeException('SMTP connection closed while sending data.');
        }
        $remaining = substr($remaining, $written);
    }
}

function smtpReadResponse($socket): array
{
    $response = '';
    do {
        $line = fgets($socket, 515);
        if ($line === false) throw new RuntimeException('SMTP server did not return a response.');
        $response .= $line;
    } while (strlen($line) >= 4 && $line[3] === '-');

    if (!preg_match('/^(\d{3})[ -]/', $response, $matches)) {
        throw new RuntimeException('SMTP server returned an invalid response.');
    }
    return [(int)$matches[1], $response];
}

function smtpCommand($socket, string $command, array $acceptedCodes): string
{
    smtpWriteAll($socket, $command . "\r\n");
    [$code, $response] = smtpReadResponse($socket);
    if (!in_array($code, $acceptedCodes, true)) {
        throw new RuntimeException('SMTP server rejected a command (response ' . $code . ').');
    }
    return $response;
}

function sendConfiguredEmail(string $recipient, string $subject, string $body): bool
{
    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $subject)) {
        error_log('Email recipient or subject is invalid.');
        return false;
    }

    $username = trim(envValue('GMAIL_USER'));
    $password = preg_replace('/\s+/', '', envValue('GMAIL_PASSWORD'));
    if ($username === '' && $password === '') {
        $headers = "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n";
        $sent = mail($recipient, $subject, $body, $headers);
        if (!$sent) {
            error_log('PHP mail() failed; Gmail SMTP settings are not configured.');
        }
        return $sent;
    }
    if (
        $username === ''
        || $password === ''
        || !filter_var($username, FILTER_VALIDATE_EMAIL)
    ) {
        error_log('Gmail SMTP email configuration or address is invalid.');
        return false;
    }

    $errorCode = 0;
    $errorMessage = '';
    $context = stream_context_create([
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'peer_name' => 'smtp.gmail.com',
        ],
    ]);
    $socket = stream_socket_client(
        'tcp://smtp.gmail.com:587',
        $errorCode,
        $errorMessage,
        15,
        STREAM_CLIENT_CONNECT,
        $context
    );
    if (!$socket) {
        $detail = preg_replace('/[\r\n]+/', ' ', $errorMessage);
        error_log('Gmail SMTP connection failed (code ' . $errorCode . ')' . ($detail !== '' ? ': ' . $detail : '') . '.');
        return false;
    }

    try {
        stream_set_timeout($socket, 15);
        [$greetingCode] = smtpReadResponse($socket);
        if ($greetingCode !== 220) throw new RuntimeException('SMTP greeting failed (response ' . $greetingCode . ').');
        smtpCommand($socket, 'EHLO kahutaknights.site.je', [250]);
        smtpCommand($socket, 'STARTTLS', [220]);
        if (stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
            throw new RuntimeException('Unable to establish encrypted SMTP connection.');
        }
        smtpCommand($socket, 'EHLO kahutaknights.site.je', [250]);
        smtpCommand($socket, 'AUTH LOGIN', [334]);
        smtpCommand($socket, base64_encode($username), [334]);
        smtpCommand($socket, base64_encode($password), [235]);
        smtpCommand($socket, 'MAIL FROM:<' . $username . '>', [250]);
        smtpCommand($socket, 'RCPT TO:<' . $recipient . '>', [250, 251]);
        smtpCommand($socket, 'DATA', [354]);

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $normalizedBody = str_replace(["\r\n", "\r"], "\n", $body);
        $encodedBody = chunk_split(base64_encode($normalizedBody), 76, "\r\n");
        $message = "From: Kahuta Knights <{$username}>\r\n"
            . "To: <{$recipient}>\r\n"
            . "Subject: {$encodedSubject}\r\n"
            . 'Date: ' . date(DATE_RFC2822) . "\r\n"
            . "MIME-Version: 1.0\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . $encodedBody;
        smtpWriteAll($socket, $message . "\r\n.\r\n");
        [$deliveryCode] = smtpReadResponse($socket);
        if ($deliveryCode !== 250) {
            throw new RuntimeException('SMTP server did not accept the email (response ' . $deliveryCode . ').');
        }
        fwrite($socket, "QUIT\r\n");
        return true;
    } catch (RuntimeException $exception) {
        error_log('Gmail SMTP delivery failed: ' . $exception->getMessage());
        return false;
    } finally {
        fclose($socket);
    }
}

function sendAdminRegistrationEmail(string $fullName, string $email, string $phone, string $age, string $weight): bool
{
    $recipient = envValue('ADMIN_EMAIL', 'abdullahjan.siraj@gmail.com');
    $subject = "New Team Join Request: {$fullName}";
    $body = "New Team Registration Request\n\n"
        . "Full Name: {$fullName}\nEmail: {$email}\nPhone: {$phone}\nAge: {$age}\nWeight: {$weight}\n";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $base = $protocol . '://' . $host;
    return sendConfiguredEmail($recipient, $subject, $body . "\nReview: {$base}/admin/team_registration");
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
    if (!validEventFromPost($event)) {
        flash('Day, month, year, and title are required.', 'error');
        redirect('/admin/events');
    }
    if (!posterUploadIsValid()) redirect('/admin/events');
    $poster = uploadedPoster();
    if ($poster) $event['poster_filename'] = $poster;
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

function posterUploadIsValid(): bool
{
    if (empty($_FILES['poster']['name'])) return true;
    $file = $_FILES['poster'];
    $extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
        flash('Poster must be an image file (jpg, png, gif, webp).', 'error');
        return false;
    }
    if (($file['size'] ?? 0) > 10 * 1024 * 1024) {
        flash('Poster exceeds the 10 MB limit.', 'error');
        return false;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        flash('Poster upload failed. Check the hosting upload limit and try again.', 'error');
        return false;
    }
    return true;
}

function uploadedPoster(): ?string
{
    if (empty($_FILES['poster']['name'])) return null;
    $file = $_FILES['poster'];
    $stored = 'poster_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '_' . secureFilename((string)$file['name']);
    if (!move_uploaded_file((string)$file['tmp_name'], UPLOAD_DIR . '/' . $stored)) {
        throw new RuntimeException('Unable to save the uploaded event poster.');
    }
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
    if (!validEventFromPost($event)) {
        flash('Day, month, year, and title are required.', 'error');
        redirect('/admin/events');
    }
    if (!posterUploadIsValid()) redirect('/admin/events');
    $poster = uploadedPoster();
    $event['poster_filename'] = $poster ?: ($events[$index]['poster_filename'] ?? '');
    $events[$index] = $event;
    saveEvents($events);
    flash('Event updated.', 'success');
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
        ensureCsvHeaders(EVENT_REGISTRATIONS_FILE, eventRegistrationHeaders());
        $columns = [
            'Timestamp', 'Full Name', 'Phone', 'Team Name', 'Email', 'Age', 'Weight',
            'Screenshot File', 'Event Title', 'Status', 'Checked In', 'Weigh-in Weight',
        ];
        $rows = readCsvFile(EVENT_REGISTRATIONS_FILE);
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

function findEventRegistrationByPass(string $token): ?array
{
    if ($token === '') return null;
    foreach (readCsvFile(EVENT_REGISTRATIONS_FILE) as $index => $row) {
        $storedToken = (string)($row['Pass ID'] ?? '');
        if ($storedToken !== '' && hash_equals($storedToken, $token)) {
            return ['index' => $index, 'row' => $row];
        }
    }
    return null;
}

function handleEventRegistrationAction(): void
{
    $index = (int)($_POST['row_index'] ?? -1);
    $action = (string)($_POST['action'] ?? '');
    $headers = ensureCsvHeaders(EVENT_REGISTRATIONS_FILE, eventRegistrationHeaders());
    $rows = readCsvFile(EVENT_REGISTRATIONS_FILE);
    if (!isset($rows[$index])) {
        flash('Event registration not found.', 'error');
        redirect('/admin/event_registration');
    }

    $row = &$rows[$index];
    $name = (string)($row['Full Name'] ?? 'Athlete');
    $email = trim((string)($row['Email'] ?? ''));
    $passUrl = '';
    if ($action === 'approve') {
        $row['Status'] = 'Approved';
        if (empty($row['Pass ID'])) {
            do {
                $token = bin2hex(random_bytes(24));
                $collision = false;
                foreach ($rows as $otherIndex => $otherRow) {
                    if ($otherIndex !== $index && ($otherRow['Pass ID'] ?? '') === $token) {
                        $collision = true;
                        break;
                    }
                }
            } while ($collision);
            $row['Pass ID'] = $token;
        }
        $passUrl = siteBaseUrl() . '/pass?token=' . rawurlencode((string)$row['Pass ID']);
    } elseif ($action === 'reject') {
        $row['Status'] = 'Rejected';
        $row['Pass ID'] = '';
        $row['Checked In'] = '';
        $row['Weigh-in Weight'] = '';
        $row['Weigh-in Notes'] = '';
    } else {
        flash('Invalid event registration action.', 'error');
        redirect('/admin/event_registration');
    }

    writeCsvFile(EVENT_REGISTRATIONS_FILE, $headers, $rows);
    if ($action === 'approve') {
        flash("{$name} approved. The unique entry pass is ready.", 'success');
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $subject = 'Your Kahuta Knights Tournament Entry Pass';
            $body = "Hello {$name},\n\nYour tournament registration is approved.\n"
                . "Show this digital pass at event check-in:\n{$passUrl}\n\n"
                . "Keep the link private; it is unique to your registration.";
            if (!sendConfiguredEmail($email, $subject, $body)) {
                flash('Approval was saved, but the entry-pass email could not be sent.', 'warning');
            }
        } else {
            flash('No valid email address is recorded; share the pass link from the admin list.', 'warning');
        }
    } else {
        flash("{$name}'s event registration was rejected.", 'success');
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $body = "Hello {$name},\n\nYour Kahuta Knights tournament registration was not approved. "
                . "Please contact the organizers if you need more information.";
            if (!sendConfiguredEmail($email, 'Update on your Kahuta Knights Tournament Registration', $body)) {
                flash('Rejection was saved, but the notification email could not be sent.', 'warning');
            }
        }
    }
    redirect('/admin/event_registration');
}

function handleEventCheckIn(): void
{
    $token = trim((string)($_POST['pass_id'] ?? $_GET['token'] ?? ''));
    $match = findEventRegistrationByPass($token);
    if (!$match || ($match['row']['Status'] ?? '') !== 'Approved') {
        flash('Approved entry pass not found.', 'error');
        redirect('/admin/event_registration');
    }

    $headers = ensureCsvHeaders(EVENT_REGISTRATIONS_FILE, eventRegistrationHeaders());
    $rows = readCsvFile(EVENT_REGISTRATIONS_FILE);
    $index = (int)$match['index'];
    if (!isset($rows[$index]) || !hash_equals((string)($rows[$index]['Pass ID'] ?? ''), $token)) {
        flash('Entry pass could not be verified. Reload the registration list.', 'error');
        redirect('/admin/event_registration');
    }
    $weighIn = trim((string)($_POST['weigh_in_weight'] ?? ''));
    if ($weighIn !== '' && (!is_numeric($weighIn) || (float)$weighIn <= 0 || (float)$weighIn > 500)) {
        flash('Enter a valid weigh-in weight in kilograms.', 'error');
        redirect('/admin/check-in?token=' . rawurlencode($token));
    }

    if (empty($rows[$index]['Checked In'])) $rows[$index]['Checked In'] = date('Y-m-d H:i:s');
    if ($weighIn !== '') $rows[$index]['Weigh-in Weight'] = $weighIn;
    $rows[$index]['Weigh-in Notes'] = trim((string)($_POST['weigh_in_notes'] ?? ''));
    writeCsvFile(EVENT_REGISTRATIONS_FILE, $headers, $rows);
    flash('Check-in and weigh-in details saved.', 'success');
    redirect('/admin/check-in?token=' . rawurlencode($token));
}

function saveAthleteSelfServiceProfile(string $slug): void
{
    $profilePage = athleteProfileData($slug);
    if (!$profilePage) {
        unset($_SESSION['athlete_slug'], $_SESSION['athlete_authenticated_at']);
        flash('Athlete profile not found. Please sign in again.', 'error');
        redirect('/team');
    }

    $winsInput = trim((string)($_POST['wins'] ?? ''));
    $lossesInput = trim((string)($_POST['losses'] ?? ''));
    foreach (['Wins' => $winsInput, 'Losses' => $lossesInput] as $label => $value) {
        if ($value !== '' && (!ctype_digit($value) || (int)$value > 10000)) {
            flash($label . ' must be a whole number or blank.', 'error');
            redirect('/athlete/edit');
        }
    }

    $style = trim((string)($_POST['preferred_style'] ?? ''));
    if (!in_array($style, ['', 'Hook', 'Top Roll', 'Press', 'Other'], true)) {
        flash('Choose a valid preferred style.', 'error');
        redirect('/athlete/edit');
    }

    $readLines = static function (string $input): array {
        return array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $input) ?: []),
            static fn(string $line): bool => $line !== ''
        ));
    };
    $history = $readLines((string)($_POST['weight_class_history'] ?? ''));
    if (count($history) > 20) {
        flash('Weight class history is limited to 20 lines.', 'error');
        redirect('/athlete/edit');
    }
    foreach ($history as $item) {
        if (strlen($item) > 80) {
            flash('Each weight class entry must be 80 characters or fewer.', 'error');
            redirect('/athlete/edit');
        }
    }

    $placements = $readLines((string)($_POST['placements'] ?? ''));
    $highlights = [];
    $highlightLines = $readLines((string)($_POST['highlights'] ?? ''));
    if (count($highlightLines) > 15) {
        flash('Highlights are limited to 15 links.', 'error');
        redirect('/athlete/edit');
    }
    foreach ($highlightLines as $line) {
        $parts = array_map('trim', explode('|', $line, 2));
        $scheme = count($parts) === 2 ? strtolower((string)parse_url($parts[1], PHP_URL_SCHEME)) : '';
        if (
            count($parts) !== 2
            || $parts[0] === ''
            || strlen($parts[0]) > 100
            || strlen($parts[1]) > 2048
            || !filter_var($parts[1], FILTER_VALIDATE_URL)
            || !in_array($scheme, ['http', 'https'], true)
        ) {
            flash('Enter each highlight as Label | https://video-link.', 'error');
            redirect('/athlete/edit');
        }
        $highlights[] = ['label' => $parts[0], 'url' => $parts[1]];
    }

    $profiles = readJsonFile(ATHLETE_PROFILES_FILE);
    $saved = athleteProfileRecordForSlug($slug, $profiles);
    $saved['name'] = $profilePage['name'];
    $saved['wins'] = $winsInput === '' ? null : (int)$winsInput;
    $saved['losses'] = $lossesInput === '' ? null : (int)$lossesInput;
    $saved['preferred_style'] = $style;
    $saved['weight_class_history'] = $history;
    $saved['placements'] = $placements;
    $saved['highlights'] = $highlights;
    saveAthleteProfile($slug, $saved);
    flash('Your profile updates have been saved.', 'success');
    redirect('/athlete/' . rawurlencode($slug));
}

function saveAthleteProfileFromPost(): void
{
    $slug = (string)($_POST['slug'] ?? '');
    $profilePage = athleteProfileData($slug);
    if (!$profilePage) {
        flash('Athlete profile not found.', 'error');
        redirect('/admin/rankings');
    }
    $winsInput = trim((string)($_POST['wins'] ?? ''));
    $lossesInput = trim((string)($_POST['losses'] ?? ''));
    foreach (['Wins' => $winsInput, 'Losses' => $lossesInput] as $label => $value) {
        if ($value !== '' && (!ctype_digit($value) || (int)$value > 10000)) {
            flash($label . ' must be a whole number or blank.', 'error');
            redirect('/admin/athlete?slug=' . rawurlencode($slug));
        }
    }

    $style = trim((string)($_POST['preferred_style'] ?? ''));
    if (!in_array($style, ['', 'Hook', 'Top Roll', 'Press', 'Other'], true)) {
        flash('Choose a valid preferred style.', 'error');
        redirect('/admin/athlete?slug=' . rawurlencode($slug));
    }

    $storedProfiles = readJsonFile(ATHLETE_PROFILES_FILE);
    $existingProfile = athleteProfileRecordForSlug($slug, $storedProfiles);
    $username = strtolower(trim((string)($_POST['username'] ?? '')));
    $accountPassword = (string)($_POST['account_password'] ?? '');
    $accountPasswordConfirmation = (string)($_POST['account_password_confirmation'] ?? '');
    if ($username !== '' && preg_match('/^[a-z0-9._-]{3,32}$/', $username) !== 1) {
        flash('Username must be 3-32 characters and use only letters, numbers, dots, underscores, or hyphens.', 'error');
        redirect('/admin/athlete?slug=' . rawurlencode($slug));
    }
    if ($username !== '') {
        foreach ($storedProfiles as $otherSlug => $otherProfile) {
            if (
                (string)$otherSlug !== $slug
                && is_array($otherProfile)
                && teamMemberSlugForName((string)($otherProfile['name'] ?? '')) !== $slug
                && strtolower(trim((string)($otherProfile['username'] ?? ''))) === $username
            ) {
                flash('That username is already assigned to another athlete.', 'error');
                redirect('/admin/athlete?slug=' . rawurlencode($slug));
            }
        }
    }
    if ($accountPassword !== '' && (strlen($accountPassword) < 6 || strlen($accountPassword) > 72)) {
        flash('Athlete passwords must be between 6 and 72 characters.', 'error');
        redirect('/admin/athlete?slug=' . rawurlencode($slug));
    }
    if (!hash_equals($accountPassword, $accountPasswordConfirmation)) {
        flash('The athlete passwords do not match.', 'error');
        redirect('/admin/athlete?slug=' . rawurlencode($slug));
    }
    if ($username !== '' && $accountPassword === '' && empty($existingProfile['password_hash'])) {
        flash('Set a password when creating an athlete login.', 'error');
        redirect('/admin/athlete?slug=' . rawurlencode($slug));
    }
    if ($username === '' && $accountPassword !== '') {
        flash('Enter a username before setting an athlete password.', 'error');
        redirect('/admin/athlete?slug=' . rawurlencode($slug));
    }

    $lines = static function (string $input): array {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $input) ?: []), static fn(string $line): bool => $line !== ''));
    };
    $highlights = [];
    foreach ($lines((string)($_POST['highlights'] ?? '')) as $line) {
        $parts = array_map('trim', explode('|', $line, 2));
        if (count($parts) !== 2 || !filter_var($parts[1], FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($parts[1], PHP_URL_SCHEME)), ['http', 'https'], true)) {
            flash('Each highlight must be entered as Label | https://link.', 'error');
            redirect('/admin/athlete?slug=' . rawurlencode($slug));
        }
        $highlights[] = ['label' => $parts[0], 'url' => $parts[1]];
    }
    $history = $lines((string)($_POST['weight_class_history'] ?? ''));
    $profile = array_merge($existingProfile, [
        'name' => $profilePage['name'],
        'wins' => $winsInput === '' ? null : (int)$winsInput,
        'losses' => $lossesInput === '' ? null : (int)$lossesInput,
        'preferred_style' => $style,
        'weight_class_history' => $history,
        'placements' => $lines((string)($_POST['placements'] ?? '')),
        'highlights' => $highlights,
    ]);
    if ($username === '') {
        unset($profile['username'], $profile['password_hash']);
    } else {
        $profile['username'] = $username;
        if ($accountPassword !== '') {
            $passwordHash = password_hash($accountPassword, PASSWORD_DEFAULT);
            if (!is_string($passwordHash)) {
                flash('Unable to secure the athlete password. Please try again.', 'error');
                redirect('/admin/athlete?slug=' . rawurlencode($slug));
            }
            $profile['password_hash'] = $passwordHash;
        }
    }
    saveAthleteProfile($slug, $profile);
    flash(
        $username !== '' && $accountPassword !== ''
            ? 'Profile and login saved. Give the athlete their username and new password privately.'
            : ($username !== '' ? 'Profile saved; the existing athlete password was unchanged.' : 'Profile saved; athlete sign-in is disabled.'),
        'success'
    );
    redirect('/admin/athlete?slug=' . rawurlencode($slug));
}

function handleTeamRegistrationAction(): void
{
    $index = (int)($_POST['row_index'] ?? -1);
    $action = (string)($_POST['action'] ?? '');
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
    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && in_array($action, ['approve', 'reject', 'waiting_list'], true)) {
        $subject = 'Update on your Kahuta Knights Application';
        $body = "Hello {$name},\n\nYour application status has been updated to: {$row['Status']}.\n";
        if (!sendConfiguredEmail($email, $subject, $body)) {
            flash('Status was saved, but the applicant email could not be sent.', 'warning');
        }
    }
    redirect('/admin/team_registration');
}
