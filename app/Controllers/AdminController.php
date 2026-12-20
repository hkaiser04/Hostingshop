<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Controller, DB, I18n};
use App\Services\{Catalog, Orders, Settings};
use App\Services\Provisioning\Provisioning;

final class AdminController extends Controller
{
    private const SPEC_FIELDS = [
        'hosting' => ['web_quota_mb', 'traffic_gb', 'databases', 'mailboxes', 'domains', 'ftp'],
        'vm' => ['cores', 'ram_mb', 'disk_gb'],
        'voip' => ['channels'],
    ];

    private function page(string $tpl, array $data, string $title): void
    {
        $this->requireAdmin();
        $this->view($tpl, $data, $title);
    }

    public function dashboard(): void
    {
        $this->requireAdmin();
        $stat = fn(string $sql) => DB::val($sql);
        $this->view('admin/dashboard', [
            'stats' => [
                'orders_open' => $stat("SELECT COUNT(*) FROM orders WHERE status = 'pending'"),
                'services_failed' => $stat("SELECT COUNT(*) FROM services WHERE status = 'failed'"),
                'services_active' => $stat("SELECT COUNT(*) FROM services WHERE status = 'active'"),
                'customers' => $stat("SELECT COUNT(*) FROM users WHERE role = 'customer'"),
                'revenue' => $stat("SELECT COALESCE(SUM(subtotal), 0) FROM orders WHERE status = 'paid' AND paid_at >= '" . gmdate('Y-m-01') . "'"),
            ],
            'failed' => DB::all("SELECT * FROM services WHERE status = 'failed' ORDER BY id DESC LIMIT 10"),
            'recent' => DB::all('SELECT o.*, u.email FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.id DESC LIMIT 8'),
        ], t('admin.dashboard'));
    }

    public function orders(): void
    {
        $status = $this->input('status');
        $where = in_array($status, ['pending', 'paid', 'cancelled'], true) ? 'WHERE o.status = ?' : '';
        $this->page('admin/orders', [
            'orders' => DB::all("SELECT o.*, u.email FROM orders o JOIN users u ON u.id = o.user_id $where ORDER BY o.id DESC LIMIT 200", $where ? [$status] : []),
            'status' => $status,
        ], t('admin.orders'));
    }

    public function order(array $p): void
    {
        $o = Orders::find((int)$p['id']);
        if (!$o) {
            $this->requireAdmin();
            $this->notFound();
        }
        $this->page('admin/order', [
            'order' => $o, 'items' => Orders::items((int)$o['id']),
            'customer' => DB::one('SELECT * FROM users WHERE id = ?', [$o['user_id']]),
        ], t('admin.order') . ' ' . $o['number']);
    }

    public function markPaid(array $p): void
    {
        $this->requireAdmin();
        Orders::markPaid((int)$p['id'], 'manual');
        flash('ok', t('admin.done'));
        redirect(url('admin/orders/' . (int)$p['id']));
    }

    public function cancelOrder(array $p): void
    {
        $this->requireAdmin();
        Orders::cancel((int)$p['id']);
        flash('ok', t('admin.done'));
        redirect(url('admin/orders/' . (int)$p['id']));
    }

    public function services(): void
    {
        $status = $this->input('status');
        $where = in_array($status, ['pending', 'transferring', 'active', 'suspended', 'failed', 'terminated'], true) ? 'WHERE s.status = ?' : '';
        $this->page('admin/services', [
            'services' => DB::all("SELECT s.*, u.email FROM services s JOIN users u ON u.id = s.user_id $where ORDER BY s.id DESC LIMIT 200", $where ? [$status] : []),
            'status' => $status,
        ], t('admin.services'));
    }

    public function serviceAction(array $p): void
    {
        $this->requireAdmin();
        $id = (int)$p['id'];
        $ok = match ($p['action']) {
            'activate' => Provisioning::activate($id),
            'checktransfer' => Provisioning::checkTransfer($id) !== 'failed',
            'suspend', 'unsuspend', 'terminate' => Provisioning::action($id, $p['action']),
            default => false,
        };
        flash($ok ? 'ok' : 'error', $ok ? t('admin.done') : t('admin.failed') . ' ' . (DB::val('SELECT error FROM services WHERE id = ?', [$id]) ?? ''));
        redirect(url('admin/services'));
    }

    public function products(): void
    {
        $this->page('admin/products', ['groups' => array_combine(Catalog::TYPES, array_map(fn($t) => Catalog::products($t, false), Catalog::TYPES))], t('admin.products'));
    }

    public function productForm(array $p): void
    {
        $this->requireAdmin();
        if ($p['id'] === 'new') {
            $type = in_array($this->input('type'), Catalog::TYPES, true) ? $this->input('type') : 'hosting';
            $prod = ['id' => 0, 'type' => $type, 'slug' => '', 'name' => '{}', 'description' => '{}', 'features' => '{}', 'specs' => '{}',
                'price_monthly' => 0, 'price_yearly' => 0, 'setup_fee' => 0, 'active' => 1, 'featured' => 0, 'sort' => 100];
        } else {
            $prod = Catalog::product((int)$p['id']) ?? $this->notFound();
        }
        $this->view('admin/product', ['p' => $prod, 'fields' => self::SPEC_FIELDS[$prod['type']], 'specs' => Catalog::specs($prod)], t('admin.product'));
    }

    public function productSave(array $p): void
    {
        $this->requireAdmin();
        $isNew = $p['id'] === 'new';
        $type = $this->input('type');
        if (!in_array($type, Catalog::TYPES, true)) {
            $this->notFound();
        }
        $slug = strtolower((string)preg_replace('/[^a-z0-9-]+/i', '-', $this->input('slug')));
        $slug = trim($slug, '-');
        if ($slug === '') {
            flash('error', t('admin.slug_required'));
            redirect(url('admin/products/' . $p['id'], $isNew ? ['type' => $type] : []));
        }
        $name = $desc = $feat = [];
        foreach (I18n::langs() as $l) {
            $name[$l] = trim((string)($_POST["name_$l"] ?? ''));
            $desc[$l] = trim((string)($_POST["desc_$l"] ?? ''));
            $feat[$l] = array_values(array_filter(array_map('trim', explode("\n", (string)($_POST["features_$l"] ?? '')))));
        }
        $specs = [];
        foreach (self::SPEC_FIELDS[$type] as $f) {
            $specs[$f] = (int)($_POST["spec_$f"] ?? 0);
        }
        $row = [
            'type' => $type, 'slug' => $slug,
            'name' => json_encode($name, JSON_UNESCAPED_UNICODE), 'description' => json_encode($desc, JSON_UNESCAPED_UNICODE),
            'features' => json_encode($feat, JSON_UNESCAPED_UNICODE), 'specs' => json_encode($specs),
            'price_monthly' => round((float)str_replace(',', '.', $this->input('price_monthly', '0')), 2),
            'price_yearly' => round((float)str_replace(',', '.', $this->input('price_yearly', '0')), 2),
            'setup_fee' => round((float)str_replace(',', '.', $this->input('setup_fee', '0')), 2),
            'active' => isset($_POST['active']) ? 1 : 0, 'featured' => isset($_POST['featured']) ? 1 : 0,
            'sort' => (int)$this->input('sort', '100'),
        ];
        try {
            if ($isNew) {
                DB::insert('products', $row);
            } else {
                DB::update('products', $row, 'id = ?', [(int)$p['id']]);
            }
        } catch (\PDOException $e) {
            flash('error', t('admin.slug_taken'));
            redirect(url('admin/products/' . $p['id'], $isNew ? ['type' => $type] : []));
        }
        flash('ok', t('admin.done'));
        redirect(url('admin/products'));
    }

    public function settings(): void
    {
        $this->page('admin/settings', ['design' => Settings::get('design', Settings::DEFAULT_DESIGN)], t('admin.settings'));
    }

    public function settingsSave(): void
    {
        $this->requireAdmin();
        $design = $this->input('design');
        if (!in_array($design, Settings::DESIGNS, true)) {
            flash('error', t('admin.settings_invalid'));
            redirect(url('admin/settings'));
        }
        Settings::set('design', $design);
        flash('ok', t('admin.settings_saved'));
        redirect(url('admin/settings'));
    }

    public function tlds(): void
    {
        $this->page('admin/tlds', ['tlds' => Catalog::tlds(false)], t('admin.tlds'));
    }

    public function tldSave(): void
    {
        $this->requireAdmin();
        foreach ((array)($_POST['tld'] ?? []) as $tld => $f) {
            $tld = strtolower((string)$tld);
            DB::update('tld_prices', [
                'price_register' => round((float)str_replace(',', '.', (string)($f['register'] ?? 0)), 2),
                'price_renew' => round((float)str_replace(',', '.', (string)($f['renew'] ?? 0)), 2),
                'price_transfer' => round((float)str_replace(',', '.', (string)($f['transfer'] ?? 0)), 2),
                'active' => isset($f['active']) ? 1 : 0,
            ], 'tld = ?', [$tld]);
        }
        $new = strtolower(ltrim($this->input('new_tld'), '.'));
        if ($new !== '' && preg_match('/^[a-z0-9]+(\.[a-z0-9]+)?$/', $new)) {
            try {
                DB::insert('tld_prices', [
                    'tld' => $new,
                    'price_register' => round((float)str_replace(',', '.', $this->input('new_register', '0')), 2),
                    'price_renew' => round((float)str_replace(',', '.', $this->input('new_renew', '0')), 2),
                    'sort' => 100,
                ]);
            } catch (\PDOException) {
                flash('error', t('admin.slug_taken'));
            }
        }
        flash('ok', t('admin.done'));
        redirect(url('admin/tlds'));
    }

    public function users(): void
    {
        $this->page('admin/users', [
            'users' => DB::all('SELECT u.*, (SELECT COUNT(*) FROM services s WHERE s.user_id = u.id) AS services FROM users u ORDER BY u.id DESC LIMIT 300'),
        ], t('admin.users'));
    }

    /** For customers who lost their device and recovery codes. Also signs out their existing sessions. */
    public function reset2fa(array $p): void
    {
        $this->requireAdmin();
        DB::update('users', ['totp_secret' => null, 'totp_enabled' => 0, 'totp_last_step' => 0, 'recovery_codes' => null], 'id = ?', [(int)$p['id']]);
        DB::run('UPDATE users SET auth_version = auth_version + 1 WHERE id = ?', [(int)$p['id']]);
        flash('ok', t('admin.twofa_reset_done'));
        redirect(url('admin/users'));
    }

    public function log(): void
    {
        $this->page('admin/log', [
            'rows' => DB::all('SELECT l.*, s.label, s.type FROM provisioning_log l LEFT JOIN services s ON s.id = l.service_id ORDER BY l.id DESC LIMIT 200'),
        ], t('admin.log'));
    }
}
