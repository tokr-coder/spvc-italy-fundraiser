<?php
declare(strict_types=1);

function config(?string $key = null, mixed $default = null): mixed
{
    $config = $GLOBALS['config'] ?? [];
    if ($key === null) {
        return $config;
    }
    $value = $config;
    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }
    return $value;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function request_path(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = parse_url($uri, PHP_URL_PATH) ?: '/';
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $scriptBase = basename($scriptName);
    $scriptDir = rtrim(dirname($scriptName), '/');
    // PHP's built-in server can set SCRIPT_NAME to the request path. Only strip a
    // real subdirectory when the front controller itself lives in that folder.
    if (in_array($scriptBase, ['index.php', 'router.php'], true) && $scriptDir !== '' && $scriptDir !== '/' && ($path === $scriptDir || str_starts_with($path, $scriptDir . '/'))) {
        $path = substr($path, strlen($scriptDir)) ?: '/';
    }
    $path = '/' . trim($path, '/');
    return $path === '/' ? '/' : rtrim($path, '/');
}

function url(string $path = '/'): string
{
    $base = rtrim((string) config('app.url', ''), '/');
    if ($path === '' || $path === '/') {
        return $base . '/';
    }
    return $base . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $relative = ltrim($path, '/');
    $file = PUBLIC_ROOT . '/assets/' . $relative;
    $version = is_file($file) ? (string) filemtime($file) : '1';
    return '/assets/' . $relative . '?v=' . rawurlencode($version);
}

function redirect(string $path, int $code = 302): never
{
    if (!str_starts_with($path, 'http')) {
        $path = $path === '/' ? '/' : '/' . ltrim($path, '/');
    }
    header('Location: ' . $path, true, $code);
    exit;
}

function money(int $cents, string $currency = 'CAD'): string
{
    return '$' . number_format($cents / 100, 2) . ' ' . strtoupper($currency);
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $value;
}

function setting(string $key, ?string $default = null): ?string
{
    try {
        $row = App\Database::one('SELECT setting_value FROM settings WHERE setting_key = ?', [$key]);
        return $row['setting_value'] ?? $default;
    } catch (Throwable) {
        return $default;
    }
}

function setting_set(string $key, string $value): void
{
    App\Database::exec(
        'INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW())
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()',
        [$key, $value]
    );
}

function page_content(string $slug): array
{
    $row = App\Database::one('SELECT * FROM pages WHERE slug = ?', [$slug]);
    return $row ?: ['slug' => $slug, 'title' => '', 'body' => ''];
}

function json_response(array $payload, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function random_token(int $bytes = 32): string
{
    return bin2hex(random_bytes($bytes));
}

function log_activity(string $action, ?string $details = null, string $actorType = 'system', ?int $actorId = null): void
{
    try {
        App\Database::exec(
            'INSERT INTO activity_log (actor_type, actor_id, action, details, created_at) VALUES (?, ?, ?, ?, NOW())',
            [$actorType, $actorId, $action, $details]
        );
    } catch (Throwable) {
        // Activity logging must never break a request.
    }
}

function require_post_csrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !App\Csrf::check($_POST['_csrf'] ?? '')) {
        http_response_code(400);
        echo 'The form expired. Please go back and try again.';
        exit;
    }
}

function installed(): bool
{
    return is_file(PUBLIC_ROOT . '/storage/installed.lock') && is_file(PUBLIC_ROOT . '/config.php');
}

function public_journey_text(string $text): string
{
    return match ($text) {
        'Placeholder segment. Update the route in administration when the travel plan is confirmed.' => 'Route details will be added when the travel plan is confirmed.',
        'Placeholder milestone. Add photos and stories from administration.' => 'Photos and stories will be added as the trip moves forward.',
        default => $text,
    };
}

function public_contact_email(): string
{
    $email = trim((string) setting('contact_email', (string) config('contact.email', '')));
    if ($email === '' || strcasecmp($email, 'fundraising@example.com') === 0) {
        return 'cam@IgniteMP.com';
    }
    return $email;
}

function is_placeholder_announcement(array $item): bool
{
    $title = trim((string) ($item['title'] ?? ''));
    $body = trim((string) ($item['body'] ?? ''));
    return $title === 'Campaign placeholder update'
        || str_contains($body, 'This announcement is placeholder content.');
}

function is_placeholder_page_text(string $text): bool
{
    $needles = [
        'Replace this placeholder',
        'Photos here are placeholders',
        'Placeholder cards are shown',
        'Use this page for destination notes',
        'Social links can be added in settings',
    ];
    foreach ($needles as $needle) {
        if (str_contains($text, $needle)) {
            return true;
        }
    }
    return false;
}

function public_page_copy(string $slug, string $fallbackTitle, string $fallbackBody): array
{
    $page = page_content($slug);
    $title = trim((string) ($page['title'] ?? ''));
    $body = trim((string) ($page['body'] ?? ''));
    if ($title === '' || is_placeholder_page_text($title . ' ' . $body)) {
        return ['title' => $fallbackTitle, 'body' => $fallbackBody, 'from_database' => false];
    }
    return [
        'title' => $title,
        'body' => $body !== '' ? $body : $fallbackBody,
        'from_database' => true,
    ];
}

function journey_sponsorship_blurbs(): array
{
    return [
        [
            'id' => 'getting-there',
            'kicker' => '22 March 2027',
            'title' => 'Getting there',
            'image' => null,
            'body' => 'SPVC U17 Yellow is travelling from Grande Prairie to Italy for nine days, 22–30 March 2027. This part of the trip is the journey there.',
            'possible' => null,
            'aspects' => [
                'edmonton-toronto' => 'Sponsor Edmonton - Toronto',
                'toronto-zurich' => 'Sponsor Toronto - Zurich',
                'zurich-venice' => 'Sponsor Zurich - Venice',
            ],
        ],
        [
            'id' => 'venice',
            'kicker' => 'Arrival city',
            'title' => 'Venice',
            'image' => 'img/landmark-venice.jpg',
            'body' => 'The team arrives in Venice, spends an evening together in the historic centre, and later returns for a night near the airport before the flight home.',
            'possible' => 'Possible activities: a sunset gondola ride, a team picnic in St Mark’s Square, or a walk for gelato.',
            'aspects' => [
                'vehicles' => 'Sponsor Vehicles',
                'hotel' => 'Sponsor Hotel',
                'evening-activity' => 'Sponsor Evening Activity',
            ],
        ],
        [
            'id' => 'verona',
            'kicker' => 'Historic city',
            'title' => 'Verona',
            'image' => 'img/landmark-verona.jpg',
            'body' => 'After Venice, the team travels to Verona, checks in, and spends the next morning in the city, including Holy Thursday.',
            'possible' => 'Possible activity: a group pasta-making session.',
            'aspects' => [
                'lunch' => 'Sponsor Lunch',
                'hotel' => 'Sponsor Hotel',
                'group-activity' => 'Sponsor Group Activity',
                'supper' => 'Sponsor Supper',
            ],
        ],
        [
            'id' => 'pordenone',
            'kicker' => 'Tournament host',
            'title' => 'Pordenone',
            'image' => 'img/landmark-pordenone.jpg',
            'body' => 'Pordenone is the tournament city. The team stays in the area, walks the medieval streets, and plays in the Cornacchia World Cup from 26–29 March 2027. After awards, the team returns to Venice for the night.',
            'possible' => 'Possible activity after opening ceremonies: exploring and gelato.',
            'aspects' => [
                'meals' => 'Sponsor Meals',
                'accommodations' => 'Sponsor Accommodations',
                'sightseeing' => 'Sponsor Sightseeing',
                'tournament' => 'Sponsor Tournament',
            ],
        ],
    ];
}

function journey_split_cents(int $totalCents, int $parts): array
{
    $parts = max(1, $parts);
    $base = intdiv(max(0, $totalCents), $parts);
    $shares = array_fill(0, $parts, $base);
    $shares[$parts - 1] += max(0, $totalCents) - ($base * $parts);
    return $shares;
}

function journey_goal_model(?array $fund = null, ?array $mosaic = null): array
{
    $fund ??= (new App\Services\FundraisingService())->summary();
    $mosaic ??= (new App\Services\MosaicService())->config();
    $overall = (int) ($fund['goal_cents'] ?? 0);
    $tiles = max(0, (int) ($mosaic['rows_count'] ?? 0) * (int) ($mosaic['cols_count'] ?? 0));
    $mosaicGoal = $tiles * (int) ($mosaic['tile_price_cents'] ?? 0);
    $journeyGoal = max(0, $overall - $mosaicGoal);
    $blurbs = journey_sponsorship_blurbs();
    $stopShares = journey_split_cents($journeyGoal, count($blurbs));
    $stops = [];
    foreach ($blurbs as $index => $blurb) {
        $aspectKeys = array_keys($blurb['aspects']);
        $itemShares = journey_split_cents($stopShares[$index], count($aspectKeys));
        $items = [];
        foreach ($aspectKeys as $itemIndex => $aspect) {
            $items[$aspect] = [
                'key' => $aspect,
                'label' => $blurb['aspects'][$aspect],
                'goal_cents' => $itemShares[$itemIndex],
            ];
        }
        $stops[$blurb['id']] = [
            'id' => $blurb['id'],
            'goal_cents' => $stopShares[$index],
            'items' => $items,
        ];
    }
    return [
        'overall_goal_cents' => $overall,
        'mosaic_goal_cents' => $mosaicGoal,
        'journey_goal_cents' => $journeyGoal,
        'tile_count' => $tiles,
        'stops' => $stops,
    ];
}

function journey_paid_progress(): array
{
    $progress = [];
    foreach (journey_sponsorship_blurbs() as $blurb) {
        $progress[$blurb['id']] = [];
        foreach ($blurb['aspects'] as $aspect => $label) {
            $progress[$blurb['id']][$aspect] = 0;
        }
    }
    if (!App\Database::available()) {
        return $progress;
    }
    $rows = App\Database::all(
        'SELECT amount_cents, metadata_json FROM payments
         WHERE purpose = "journey_distance" AND status IN ("paid", "partially_refunded")'
    );
    foreach ($rows as $row) {
        $meta = json_decode((string) ($row['metadata_json'] ?? ''), true);
        if (!is_array($meta)) {
            continue;
        }
        $blurb = (string) ($meta['journey_blurb'] ?? '');
        $aspect = (string) ($meta['journey_aspect'] ?? '');
        if (isset($progress[$blurb][$aspect])) {
            $progress[$blurb][$aspect] += (int) $row['amount_cents'];
        }
    }
    return $progress;
}

function journey_sponsorship_board(): array
{
    $goals = journey_goal_model();
    $progress = journey_paid_progress();
    $stops = [];
    foreach (journey_sponsorship_blurbs() as $blurb) {
        $stopGoal = (int) $goals['stops'][$blurb['id']]['goal_cents'];
        $raised = 0;
        $items = [];
        foreach ($blurb['aspects'] as $aspect => $label) {
            $itemGoal = (int) $goals['stops'][$blurb['id']]['items'][$aspect]['goal_cents'];
            $itemRaised = (int) ($progress[$blurb['id']][$aspect] ?? 0);
            $raised += $itemRaised;
            $items[] = [
                'key' => $aspect,
                'label' => $label,
                'goal_cents' => $itemGoal,
                'raised_cents' => $itemRaised,
                'percent' => $itemGoal > 0 ? min(100, round($itemRaised / $itemGoal * 100, 1)) : 0,
                'complete' => $itemGoal > 0 && $itemRaised >= $itemGoal,
            ];
        }
        $stops[] = $blurb + [
            'goal_cents' => $stopGoal,
            'raised_cents' => $raised,
            'percent' => $stopGoal > 0 ? min(100, round($raised / $stopGoal * 100, 1)) : 0,
            'complete' => $stopGoal > 0 && $raised >= $stopGoal,
            'items' => $items,
        ];
    }
    $goals['stops'] = $stops;
    return $goals;
}

function journey_sponsorship_choice(string $blurbId, string $aspect): ?array
{
    foreach (journey_sponsorship_blurbs() as $blurb) {
        if ($blurb['id'] === $blurbId && isset($blurb['aspects'][$aspect])) {
            return [
                'blurb_id' => $blurb['id'],
                'blurb_title' => $blurb['title'],
                'aspect' => $aspect,
                'aspect_label' => $blurb['aspects'][$aspect],
            ];
        }
    }
    return null;
}

function is_placeholder_team_member(array $member): bool
{
    $name = trim((string) ($member['display_name'] ?? ''));
    $bio = trim((string) ($member['bio'] ?? ''));
    $message = trim((string) ($member['fundraising_message'] ?? ''));
    return str_starts_with($name, 'Player placeholder')
        || $name === 'Coach placeholder'
        || str_contains($bio, 'Biography placeholder')
        || str_contains($bio, 'Coach biography placeholder')
        || $message === 'Fundraising message placeholder.';
}
