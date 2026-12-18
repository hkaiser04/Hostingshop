<?php
declare(strict_types=1);
// Demo catalogue. Included by bin/install.php. Prices are NET (excl. VAT). Edit them in /admin afterwards.

use App\Core\DB;

$j = static fn(array $a) => json_encode($a, JSON_UNESCAPED_UNICODE);
$add = static function (string $type, string $slug, array $name, array $desc, array $feat, array $specs, float $m, float $y, float $setup, int $featured, int $sort) use ($j): void {
    DB::insert('products', [
        'type' => $type, 'slug' => $slug, 'name' => $j($name), 'description' => $j($desc), 'features' => $j($feat),
        'specs' => $j($specs), 'price_monthly' => $m, 'price_yearly' => $y, 'setup_fee' => $setup, 'featured' => $featured, 'sort' => $sort,
    ]);
};

// ---- Web hosting (ISPConfig)
$add('hosting', 'start', ['de' => 'Web Start', 'en' => 'Web Start'],
    ['de' => 'Für Visitenkarten-Seiten und kleine Projekte.', 'en' => 'For small sites and first projects.'],
    ['de' => ['PHP 8.x mit PHP-FPM', 'Kostenloses Let\'s Encrypt SSL', 'Tägliche Backups'], 'en' => ['PHP 8.x with PHP-FPM', 'Free Let\'s Encrypt SSL', 'Daily backups']],
    ['web_quota_mb' => 5000, 'traffic_gb' => 100, 'databases' => 2, 'mailboxes' => 5, 'domains' => 1, 'ftp' => 2], 3.90, 39.00, 0, 0, 10);
$add('hosting', 'business', ['de' => 'Web Business', 'en' => 'Web Business'],
    ['de' => 'Mehr Platz und mehrere Domains für Agenturen und Shops.', 'en' => 'More space and several domains for agencies and shops.'],
    ['de' => ['PHP 8.x mit PHP-FPM', 'Kostenloses Let\'s Encrypt SSL', 'Tägliche Backups', 'Mehrere Domains'], 'en' => ['PHP 8.x with PHP-FPM', 'Free Let\'s Encrypt SSL', 'Daily backups', 'Multiple domains']],
    ['web_quota_mb' => 25000, 'traffic_gb' => 500, 'databases' => 10, 'mailboxes' => 50, 'domains' => 5, 'ftp' => 10], 9.90, 99.00, 0, 1, 20);
$add('hosting', 'pro', ['de' => 'Web Pro', 'en' => 'Web Pro'],
    ['de' => 'Großzügige Ressourcen für stark besuchte Projekte.', 'en' => 'Generous resources for busy projects.'],
    ['de' => ['PHP 8.x mit PHP-FPM', 'Kostenloses Let\'s Encrypt SSL', 'Tägliche Backups', 'Viele Domains'], 'en' => ['PHP 8.x with PHP-FPM', 'Free Let\'s Encrypt SSL', 'Daily backups', 'Many domains']],
    ['web_quota_mb' => 100000, 'traffic_gb' => 2000, 'databases' => 50, 'mailboxes' => 250, 'domains' => 25, 'ftp' => 50], 24.90, 249.00, 0, 0, 30);

// ---- Virtual machines (Proxmox)
$add('vm', 'vm-s', ['de' => 'VM S', 'en' => 'VM S'],
    ['de' => 'Einstiegs-VPS für Tests, Bots und kleine Dienste.', 'en' => 'Entry VPS for tests, bots and small services.'],
    ['de' => ['Dedizierte vCPU', 'NVMe-Speicher', 'Root-Zugriff', 'IPv4 inklusive'], 'en' => ['Dedicated vCPU', 'NVMe storage', 'Root access', 'IPv4 included']],
    ['cores' => 1, 'ram_mb' => 2048, 'disk_gb' => 30], 5.90, 59.00, 0, 0, 10);
$add('vm', 'vm-m', ['de' => 'VM M', 'en' => 'VM M'],
    ['de' => 'Ausgewogen für Webanwendungen und Datenbanken.', 'en' => 'Balanced for web apps and databases.'],
    ['de' => ['Dedizierte vCPU', 'NVMe-Speicher', 'Root-Zugriff', 'IPv4 inklusive'], 'en' => ['Dedicated vCPU', 'NVMe storage', 'Root access', 'IPv4 included']],
    ['cores' => 2, 'ram_mb' => 4096, 'disk_gb' => 60], 11.90, 119.00, 0, 1, 20);
$add('vm', 'vm-l', ['de' => 'VM L', 'en' => 'VM L'],
    ['de' => 'Für anspruchsvolle Workloads und Container-Hosts.', 'en' => 'For demanding workloads and container hosts.'],
    ['de' => ['Dedizierte vCPU', 'NVMe-Speicher', 'Root-Zugriff', 'IPv4 inklusive'], 'en' => ['Dedicated vCPU', 'NVMe storage', 'Root access', 'IPv4 included']],
    ['cores' => 4, 'ram_mb' => 8192, 'disk_gb' => 120], 23.90, 239.00, 0, 0, 30);

// ---- SIP trunks
$add('voip', 'trunk-2', ['de' => 'SIP-Trunk 2', 'en' => 'SIP trunk 2'],
    ['de' => 'Für kleine Teams: zwei gleichzeitige Gespräche.', 'en' => 'For small teams: two simultaneous calls.'],
    ['de' => ['Registrierung per Benutzer/Passwort', 'Codecs: G.711, G.722', 'Gesprächsminuten nach Verbrauch'], 'en' => ['Registration with user/password', 'Codecs: G.711, G.722', 'Call minutes billed by usage']],
    ['channels' => 2], 4.90, 49.00, 0, 0, 10);
$add('voip', 'trunk-10', ['de' => 'SIP-Trunk 10', 'en' => 'SIP trunk 10'],
    ['de' => 'Für Unternehmen mit eigener Telefonanlage.', 'en' => 'For companies running their own PBX.'],
    ['de' => ['Registrierung per Benutzer/Passwort', 'Codecs: G.711, G.722', 'Gesprächsminuten nach Verbrauch'], 'en' => ['Registration with user/password', 'Codecs: G.711, G.722', 'Call minutes billed by usage']],
    ['channels' => 10], 14.90, 149.00, 0, 1, 20);
$add('voip', 'trunk-30', ['de' => 'SIP-Trunk 30', 'en' => 'SIP trunk 30'],
    ['de' => 'Für Callcenter und große Standorte.', 'en' => 'For call centres and large sites.'],
    ['de' => ['Registrierung per Benutzer/Passwort', 'Codecs: G.711, G.722', 'Gesprächsminuten nach Verbrauch'], 'en' => ['Registration with user/password', 'Codecs: G.711, G.722', 'Call minutes billed by usage']],
    ['channels' => 30], 34.90, 349.00, 0, 0, 30);

// ---- Domains
foreach ([['at', 14.00, 14.00], ['com', 11.90, 13.90], ['de', 8.90, 8.90], ['eu', 9.90, 9.90], ['net', 12.90, 14.90], ['org', 12.90, 14.90], ['io', 39.00, 49.00], ['co.at', 12.00, 12.00]] as $i => [$t, $reg, $ren]) {
    DB::insert('tld_prices', ['tld' => $t, 'price_register' => $reg, 'price_renew' => $ren, 'price_transfer' => $reg, 'sort' => $i]);
}
