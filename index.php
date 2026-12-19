<?php
declare(strict_types=1);

require_once __DIR__ . '/php/bootstrap.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rtrim($path, '/') ?: '/';
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    header('Strict-Transport-Security: max-age=31536000');
}

if ($method === 'POST') {
    verifyCsrfToken();
}

if ($method === 'GET' && preg_match('#^/static/(.+)$#', $path, $matches)) {
    serveStaticFile($matches[1]);
}

try {
    switch ($method . ' ' . $path) {
        case 'GET /':
            $events = loadEvents();
            $nearest = findNearestTournament($events);
            $countdownDate = $nearest ? parseEventDate((string)($nearest['day'] ?? ''), (string)($nearest['month'] ?? ''), (string)($nearest['year'] ?? '')) : null;
            render('home.php', [
                'active' => 'home',
                'core_members' => coreMembers(),
                'team_members' => loadTeamMembers(),
                'events' => $events,
                'nearest_tournament' => $nearest,
                'tournament_countdown_iso' => $countdownDate ? $countdownDate->format(DATE_ATOM) : '',
                'registration_deadline' => loadSettings()['registration_deadline'] ?? '',
                'onspot_fee' => ONSPOT_ENTRY_FEE,
                'og_title' => 'Kahuta Knights Armwrestling',
                'og_description' => 'Strength, honor, victory. Follow tournaments, rankings, and the Kahuta Knights arm wrestling community.',
            ]);
            break;

        case 'GET /events':
            $events = loadEvents();
            render('events.php', [
                'active' => 'events',
                'events' => $events,
                'nearest_tournament' => findNearestTournament($events),
            ]);
            break;

        case 'GET /rankings':
            render('rankings.php', ['active' => 'rankings', 'rankings' => loadRankings()]);
            break;

        case 'GET /team':
            render('team.php', [
                'active' => 'team',
                'core_members' => coreMembers(),
                'team_members' => loadTeamMembers(),
            ]);
            break;

        case 'GET /contact':
            render('contact.php', ['active' => 'contact']);
            break;

        case 'GET /register':
            render('register.php', [
                'active' => 'register',
                'form_type' => 'team',
                'page_title' => 'Join The Team',
                'page_description' => 'Fill in your details to join Kahuta Knights.',
                'submit_label' => 'Join Now',
            ]);
            break;

        case 'GET /register-event':
            $settings = loadSettings();
            render('register.php', [
                'active' => 'register',
                'form_type' => 'event',
                'page_title' => 'Event Registration',
                'page_description' => 'Sign up for the tournament and upload your registration fee proof.',
                'submit_label' => 'Register for Event',
                'registration_closed' => registrationIsClosed(),
                'registration_deadline' => $settings['registration_deadline'] ?? '',
                'onspot_fee' => ONSPOT_ENTRY_FEE,
            ]);
            break;

        case 'POST /submit':
            handleRegistrationSubmit();
            break;

        case 'GET /admin/access':
        case 'POST /admin/access':
            handleAdminAccess();
            break;

        case 'POST /admin/logout':
            $_SESSION = [];
            session_regenerate_id(true);
            session_destroy();
            redirect('/');
            break;

        case 'GET /admin/rankings':
            requireAdmin();
            render('admin_rankings.php', ['active' => 'admin', 'rankings' => loadRankings()]);
            break;

        case 'POST /admin/rankings/category/add':
            requireAdmin();
            handleRankingCategoryAdd();
            break;

        case 'POST /admin/rankings/category/delete':
            requireAdmin();
            handleRankingCategoryDelete();
            break;

        case 'POST /admin/rankings/row/add':
            requireAdmin();
            handleRankingRowAdd();
            break;

        case 'POST /admin/rankings/row/edit':
            requireAdmin();
            handleRankingRowEdit();
            break;

        case 'POST /admin/rankings/row/delete':
            requireAdmin();
            handleRankingRowDelete();
            break;

        case 'GET /admin/events':
            requireAdmin();
            $settings = loadSettings();
            render('admin_events.php', [
                'active' => 'admin',
                'events' => loadEvents(),
                'registration_deadline' => $settings['registration_deadline'] ?? '',
                'onspot_fee' => ONSPOT_ENTRY_FEE,
            ]);
            break;

        case 'POST /admin/events/add':
            requireAdmin();
            handleEventAdd();
            break;

        case 'POST /admin/events/edit':
            requireAdmin();
            handleEventEdit();
            break;

        case 'POST /admin/events/delete':
            requireAdmin();
            handleEventDelete();
            break;

        case 'POST /admin/events/registration_deadline':
            requireAdmin();
            $deadline = trim((string)($_POST['registration_deadline'] ?? ''));
            if ($deadline !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline)) {
                flash('Invalid date format.', 'error');
            } else {
                $settings = loadSettings();
                $settings['registration_deadline'] = $deadline;
                saveSettings($settings);
                flash($deadline ? "Registration deadline set to {$deadline}." : 'Registration deadline cleared.', 'success');
            }
            redirect('/admin/events');
            break;

        case 'GET /admin/team_registration':
            requireAdmin();
            renderAdminRegistrations('team');
            break;

        case 'POST /admin/team_registration/action':
            requireAdmin();
            handleTeamRegistrationAction();
            break;

        case 'GET /admin/event_registration':
            requireAdmin();
            renderAdminRegistrations('event');
            break;

        case 'GET /admin/upload':
            serveAdminUpload();
            break;

        case 'GET /manifest.json':
            header('Content-Type: application/manifest+json');
            readfile(STATIC_DIR . '/manifest.json');
            break;

        case 'GET /sw.js':
            header('Content-Type: application/javascript');
            header('Cache-Control: no-cache');
            header('Service-Worker-Allowed: /');
            readfile(STATIC_DIR . '/sw.js');
            break;

        default:
            http_response_code(404);
            header('Content-Type: text/plain');
            echo 'Not Found';
    }
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    header('Content-Type: text/plain');
    echo 'Internal Server Error';
}
