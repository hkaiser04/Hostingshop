<?php
declare(strict_types=1);
/** php bin/check-lang.php  -> reports translation keys that are used in code but missing in a language file, and keys that differ between languages. */
$root = dirname(__DIR__);
$langs = [];
foreach (glob($root . '/lang/*.php') as $f) {
    $langs[basename($f, '.php')] = require $f;
}
$used = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    if ($f->getExtension() !== 'php' || str_contains($f->getPathname(), '/lang/') || str_contains($f->getPathname(), '/bin/')) {
        continue;
    }
    if (preg_match_all("/\bt\('([a-zA-Z0-9_.]+)'/", (string)file_get_contents($f->getPathname()), $m)) {
        array_push($used, ...$m[1]);
    }
}
$used = array_unique($used);
$bad = 0;
foreach ($langs as $code => $map) {
    foreach ($used as $k) {
        if (!str_ends_with($k, '.') && !array_key_exists($k, $map)) {
            echo "[$code] missing: $k\n";
            $bad++;
        }
    }
}
$all = array_unique(array_merge(...array_values(array_map('array_keys', $langs))));
foreach ($langs as $code => $map) {
    foreach ($all as $k) {
        if (!array_key_exists($k, $map)) {
            echo "[$code] not translated: $k\n";
            $bad++;
        }
    }
}
echo $bad === 0 ? "OK: " . count($used) . " keys used, all languages complete\n" : "$bad problem(s)\n";
exit($bad ? 1 : 0);
