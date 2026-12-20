<?php
declare(strict_types=1);

namespace App\Core;

final class Schema
{
    public static function install(): void
    {
        $sqlite = DB::driver() === 'sqlite';
        $ai  = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $eng = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
        $dec = 'DECIMAL(10,2)';

        $tables = [
            "CREATE TABLE IF NOT EXISTS users (
                id $ai, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
                name VARCHAR(150) NOT NULL, company VARCHAR(150) NULL, street VARCHAR(190) NULL,
                zip VARCHAR(20) NULL, city VARCHAR(100) NULL, country CHAR(2) NOT NULL DEFAULT 'AT',
                vat_id VARCHAR(30) NULL, phone VARCHAR(40) NULL, lang CHAR(2) NOT NULL DEFAULT 'de',
                role VARCHAR(10) NOT NULL DEFAULT 'customer', registrar_ref TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            )$eng",
            "CREATE TABLE IF NOT EXISTS products (
                id $ai, type VARCHAR(10) NOT NULL, slug VARCHAR(60) NOT NULL, name TEXT NOT NULL,
                description TEXT NULL, features TEXT NULL, specs TEXT NULL,
                price_monthly $dec NOT NULL DEFAULT 0, price_yearly $dec NOT NULL DEFAULT 0,
                setup_fee $dec NOT NULL DEFAULT 0, active TINYINT NOT NULL DEFAULT 1,
                featured TINYINT NOT NULL DEFAULT 0, sort INT NOT NULL DEFAULT 0,
                UNIQUE (type, slug)
            )$eng",
            "CREATE TABLE IF NOT EXISTS tld_prices (
                tld VARCHAR(20) NOT NULL PRIMARY KEY, price_register $dec NOT NULL,
                price_renew $dec NOT NULL, price_transfer $dec NOT NULL DEFAULT 0,
                active TINYINT NOT NULL DEFAULT 1, sort INT NOT NULL DEFAULT 0
            )$eng",
            "CREATE TABLE IF NOT EXISTS orders (
                id $ai, user_id INT NOT NULL, number VARCHAR(20) NULL, kind VARCHAR(10) NOT NULL DEFAULT 'new',
                status VARCHAR(12) NOT NULL DEFAULT 'pending', subtotal $dec NOT NULL, vat_rate $dec NOT NULL DEFAULT 0,
                vat_amount $dec NOT NULL DEFAULT 0, total $dec NOT NULL, currency CHAR(3) NOT NULL DEFAULT 'EUR',
                payment_method VARCHAR(12) NOT NULL, payment_ref VARCHAR(190) NULL, billing TEXT NULL, note VARCHAR(255) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, paid_at DATETIME NULL
            )$eng",
            "CREATE TABLE IF NOT EXISTS order_items (
                id $ai, order_id INT NOT NULL, type VARCHAR(10) NOT NULL, product_id INT NULL, tld VARCHAR(20) NULL,
                service_id INT NULL, title VARCHAR(190) NOT NULL, period VARCHAR(10) NOT NULL DEFAULT 'monthly',
                years INT NOT NULL DEFAULT 1, unit_net $dec NOT NULL, setup_net $dec NOT NULL DEFAULT 0, config TEXT NULL
            )$eng",
            "CREATE TABLE IF NOT EXISTS services (
                id $ai, user_id INT NOT NULL, order_id INT NULL, type VARCHAR(10) NOT NULL, product_id INT NULL,
                label VARCHAR(190) NOT NULL, status VARCHAR(12) NOT NULL DEFAULT 'pending', period VARCHAR(10) NOT NULL DEFAULT 'monthly',
                years INT NOT NULL DEFAULT 1, next_due DATE NULL, config TEXT NULL, data TEXT NULL, secret TEXT NULL, error TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            )$eng",
            "CREATE TABLE IF NOT EXISTS provisioning_log (
                id $ai, service_id INT NOT NULL, action VARCHAR(20) NOT NULL, ok TINYINT NOT NULL,
                message TEXT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            )$eng",
            "CREATE TABLE IF NOT EXISTS login_attempts (
                id $ai, ip VARCHAR(45) NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            )$eng",
            "CREATE TABLE IF NOT EXISTS settings (
                k VARCHAR(64) NOT NULL PRIMARY KEY, v TEXT NULL
            )$eng",
            "CREATE TABLE IF NOT EXISTS password_resets (
                id $ai, user_id INT NOT NULL, token_hash CHAR(64) NOT NULL, expires_at DATETIME NOT NULL,
                used_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            )$eng",
        ];
        foreach ($tables as $sql) {
            DB::pdo()->exec($sql);
        }

        $indexes = [
            'CREATE INDEX idx_orders_user ON orders (user_id)',
            'CREATE INDEX idx_orders_status ON orders (status)',
            'CREATE INDEX idx_items_order ON order_items (order_id)',
            'CREATE INDEX idx_services_user ON services (user_id)',
            'CREATE INDEX idx_services_due ON services (status, next_due)',
            'CREATE INDEX idx_log_service ON provisioning_log (service_id)',
            'CREATE INDEX idx_attempts_ip ON login_attempts (ip, created_at)',
            'CREATE INDEX idx_resets_token ON password_resets (token_hash)',
        ];
        foreach ($indexes as $sql) {
            try {
                DB::pdo()->exec($sql);
            } catch (\PDOException) {
                // index exists already
            }
        }

        // Column migrations: safe to run on every install/upgrade, an existing column just throws and is skipped.
        $columns = [
            'ALTER TABLE users ADD COLUMN totp_secret TEXT NULL',
            'ALTER TABLE users ADD COLUMN totp_enabled TINYINT NOT NULL DEFAULT 0',
            'ALTER TABLE users ADD COLUMN totp_last_step INT NOT NULL DEFAULT 0',
            'ALTER TABLE users ADD COLUMN recovery_codes TEXT NULL',
            'ALTER TABLE users ADD COLUMN auth_version INT NOT NULL DEFAULT 0',
        ];
        foreach ($columns as $sql) {
            try {
                DB::pdo()->exec($sql);
            } catch (\PDOException) {
                // column exists already
            }
        }
    }
}
