<?php
/** Home page. The design chosen in Admin → Einstellungen decides which layout is used. */
/** @var array $from @var array $tlds @var array $products @var array $os */
$design = \App\Services\Settings::design();
$hosting = $products['hosting']; $vms = $products['vm']; $trunks = $products['voip'];
$pct = yearly_saving($hosting);
require __DIR__ . '/home/' . $design . '.php';
