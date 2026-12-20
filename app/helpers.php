<?php
declare(strict_types=1);

use App\Core\{Config, I18n, Session};

function e(mixed $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function t(string $key, array $repl = []): string
{
    return I18n::t($key, $repl);
}

function lang(): string
{
    return I18n::lang();
}

function url(string $path = '/', array $query = [], ?string $lang = null): string
{
    $lang ??= I18n::lang();
    $u = '/' . $lang . '/' . ltrim($path, '/');
    return $query ? $u . '?' . http_build_query($query) : $u;
}

function asset(string $path): string
{
    $f = ROOT . '/public/assets/' . $path;
    return '/assets/' . $path . '?v=' . (is_file($f) ? filemtime($f) : 1);
}

function money(float|string|null $v): string
{
    $v = (float)$v;
    $cur = Config::get('app.currency_symbol', '€');
    return lang() === 'de'
        ? number_format($v, 2, ',', '.') . ' ' . $cur
        : $cur . number_format($v, 2, '.', ',');
}

/** Pick the current language out of a JSON map like {"de":"..","en":".."}. */
function tr(?string $json): string
{
    if ($json === null || $json === '') {
        return '';
    }
    $a = json_decode($json, true);
    if (!is_array($a)) {
        return $json;
    }
    $v = $a[lang()] ?? $a['en'] ?? (reset($a) ?: '');
    return is_array($v) ? implode(', ', $v) : (string)$v;
}

/** @return string[] */
function tr_list(?string $json): array
{
    $a = json_decode((string)$json, true);
    if (!is_array($a)) {
        return [];
    }
    $v = $a[lang()] ?? $a['en'] ?? [];
    return is_array($v) ? $v : [];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Session::csrf()) . '">';
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function redirect(string $to, int $code = 302): never
{
    header('Location: ' . $to, true, $code);
    exit;
}

function old(string $key, string $default = ''): string
{
    return e($_POST[$key] ?? $default);
}

function is_active(string $prefix): string
{
    $p = $GLOBALS['__path'] ?? '/';
    return str_starts_with($p, $prefix) && ($prefix !== '/' || $p === '/') ? ' aria-current="page"' : '';
}

function cfg(string $key, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

/** Human readable spec rows for a product: [[label, value], ...] */
function spec_val(string $key, mixed $v): string
{
    $v = (int)$v;
    $dec = lang() === 'de' ? ',' : '.';
    $gb = static fn(float $x): string => rtrim(rtrim(number_format($x, 1, $dec, ''), '0'), $dec);
    return match ($key) {
        'web_quota_mb' => $v >= 1000 ? $gb($v / 1000) . ' GB' : $v . ' MB',
        'ram_mb' => $v >= 1024 ? $gb($v / 1024) . ' GB' : $v . ' MB',
        'traffic_gb', 'disk_gb' => $v >= 1000 ? $gb($v / 1000) . ' TB' : $v . ' GB',
        default => (string)$v,
    };
}

function spec_list(array $specs): array
{
    $out = [];
    foreach ($specs as $k => $v) {
        $out[] = [t('spec.' . $k), spec_val((string)$k, $v)];
    }
    return $out;
}

/** Spec rows shown on home page plan cards (without FTP users). */
function home_specs(array $p): array
{
    $s = \App\Services\Catalog::specs($p);
    unset($s['ftp']);
    return spec_list($s);
}

/** Biggest saving of yearly over monthly billing among the given products, in percent. */
function yearly_saving(array $products): int
{
    $best = 0.0;
    foreach ($products as $p) {
        $m = (float)$p['price_monthly'] * 12;
        if ($m > 0 && (float)$p['price_yearly'] > 0) {
            $best = max($best, (1 - (float)$p['price_yearly'] / $m) * 100);
        }
    }
    return (int)round($best);
}

/** The featured product of a list, else the middle one. */
function featured_of(array $list): ?array
{
    foreach ($list as $p) {
        if ((int)$p['featured'] === 1) {
            return $p;
        }
    }
    return $list[1] ?? ($list[0] ?? null);
}

/** Item title with a "Transfer" suffix for domain transfers (stored in the item config). */
function item_title(array $item): string
{
    $cfg = json_decode((string)($item['config'] ?? ''), true);
    return (string)$item['title'] . (is_array($cfg) && ($cfg['mode'] ?? '') === 'transfer' ? ' (' . t('transfer.suffix') . ')' : '');
}

function badge(string $status): string
{
    return '<span class="badge s-' . e($status) . '"><i></i>' . e(t('status.' . $status)) . '</span>';
}

function country_options(string $selected): string
{
    $h = '';
    foreach (\App\Core\Countries::list() as $code => $name) {
        $h .= '<option value="' . e($code) . '"' . ($code === $selected ? ' selected' : '') . '>' . e($name) . '</option>';
    }
    return $h;
}

function period_label(string $period, int $years = 1, string $type = ''): string
{
    if ($type === 'domain') {
        return $years === 1 ? t('period.year1') : t('period.years', ['n' => $years]);
    }
    return $period === 'yearly' ? t('period.yearly') : t('period.monthly');
}

function other_lang_url(string $l): string
{
    $q = $_SERVER['QUERY_STRING'] ?? '';
    $p = $GLOBALS['__path'] ?? '/';
    return '/' . $l . ($p === '/' ? '/' : $p) . ($q !== '' ? '?' . $q : '');
}
