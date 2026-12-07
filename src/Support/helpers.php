<?php
declare(strict_types=1);

/** Escape a value for HTML output (XSS defence). */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Absolute path prefix of the public folder, e.g. /BikeRental/public */
function base_path(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    return rtrim($dir, '/');
}

/** Build a URL to a route: url('bikes', ['status' => 'available']) */
function url(string $route = 'dashboard', array $params = []): string
{
    $query = http_build_query(['route' => $route] + $params);
    return base_path() . '/index.php?' . $query;
}

function asset(string $path): string
{
    return base_path() . '/assets/' . ltrim($path, '/');
}

function redirect(string $route, array $params = []): never
{
    header('Location: ' . url($route, $params));
    exit;
}

/** Hidden input carrying the CSRF token. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(\App\Support\Csrf::token()) . '">';
}

/** Old form input helper: old($old, 'field', 'default') */
function old(array $old, string $key, mixed $default = ''): string
{
    return e($old[$key] ?? $default);
}

function money(mixed $amount): string
{
    return number_format((float)$amount, 0, '.', ',') . ' RWF';
}

function status_badge(string $status): string
{
    return '<span class="badge badge-' . e($status) . '">' . e(ucfirst($status)) . '</span>';
}

/** Inline error message for a field. */
function field_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<span class="error-message">' . e($errors[$key]) . '</span>' : '';
}

/** CSS class for an input that has an error. */
function err_class(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' input-error' : '';
}

/** Small POST form with CSRF used for delete / return / cancel buttons. */
function post_button(string $route, int $id, string $label, string $class = 'btn btn-small', ?string $confirm = null): string
{
    return '<form method="post" action="' . e(url($route)) . '" class="inline-form"'
        . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>'
        . csrf_field() . '<input type="hidden" name="id" value="' . $id . '">'
        . '<button type="submit" class="' . e($class) . '">' . e($label) . '</button></form>';
}

/** "2h 15m" style duration from seconds. */
function duration_label(int $seconds): string
{
    $seconds = max(0, $seconds);
    $h = intdiv($seconds, 3600);
    $m = intdiv($seconds % 3600, 60);
    return $h > 0 ? $h . 'h ' . str_pad((string)$m, 2, '0', STR_PAD_LEFT) . 'm' : $m . 'm';
}

/** Friendly date/time: "21 Nov, 09:00". */
function when(?string $dt): string
{
    return $dt ? e(date('d M, H:i', strtotime($dt))) : '&ndash;';
}

/** Small inline SVG icon (feather-style, stroke = currentColor). Names are a fixed whitelist. */
function icon(string $name, int $size = 18): string
{
    static $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'bike'      => '<circle cx="5.5" cy="17.5" r="3.5"/><circle cx="18.5" cy="17.5" r="3.5"/><path d="M15 6h-3l-3 6h9.5M12 6l3.5 11.5M9 12l-3.5 5.5M15 6h2"/>',
        'users'     => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'receipt'   => '<path d="M4 2v20l3-2 3 2 3-2 3 2 3-2 1 .7V2l-1 .7-3-2-3 2-3-2-3 2z"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'shield'    => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'plus'      => '<path d="M12 5v14M5 12h14"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'menu'      => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'clock'     => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'check'     => '<path d="M20 6 9 17l-5-5"/>',
        'wrench'    => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94z"/>',
        'trend'     => '<path d="M23 6l-9.5 9.5-5-5L1 18"/><path d="M17 6h6v6"/>',
        'coins'     => '<circle cx="8" cy="8" r="6"/><path d="M18.09 10.37A6 6 0 1 1 10.34 18M7 6h1v4M16.71 13.88l.7.71-2.82 2.82"/>',
        'return'    => '<path d="M9 14 4 9l5-5"/><path d="M20 20v-7a4 4 0 0 0-4-4H4"/>',
        'search'    => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'user'      => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    ];
    $p = $paths[$name] ?? '';
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
         . 'stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/** Active-state class for sidebar links. */
function nav_active(string ...$routes): string
{
    $current = (string)($_GET['route'] ?? 'dashboard');
    return in_array($current, $routes, true) ? ' active' : '';
}
