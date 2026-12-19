<?php
declare(strict_types=1);

/**
 * SQLite database connection & schema initializer for Shree Gurukrupa Metal Cast.
 */
function sgmcStorageDir(): string
{
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $uploads = $dir . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($uploads)) {
        @mkdir($uploads, 0755, true);
    }
    return $dir;
}

function sgmcDb(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dbPath = sgmcStorageDir() . DIRECTORY_SEPARATOR . 'sgmc.sqlite';
    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $pdo->exec('PRAGMA journal_mode = WAL;');
    $pdo->exec('PRAGMA foreign_keys = ON;');

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS admins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS inquiries (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            company_name TEXT NOT NULL,
            contact_person TEXT NOT NULL,
            phone TEXT NOT NULL,
            email TEXT NOT NULL,
            country TEXT NOT NULL,
            website TEXT NOT NULL DEFAULT "",
            product_category TEXT NOT NULL,
            required_quantity TEXT NOT NULL,
            quantity_unit TEXT NOT NULL,
            estimated_order_value TEXT NOT NULL DEFAULT "",
            message TEXT NOT NULL,
            visiting_card_path TEXT NOT NULL DEFAULT "",
            technical_drawing_path TEXT NOT NULL DEFAULT "",
            status TEXT NOT NULL DEFAULT "New",
            admin_notes TEXT NOT NULL DEFAULT "",
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS catalogue_requests (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            company_name TEXT NOT NULL DEFAULT "",
            person_name TEXT NOT NULL DEFAULT "",
            phone TEXT NOT NULL DEFAULT "",
            email TEXT NOT NULL,
            city TEXT NOT NULL DEFAULT "",
            country TEXT NOT NULL DEFAULT "",
            source_page TEXT NOT NULL DEFAULT "",
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );'
    );

    // Migrate existing catalogue_requests table if older schema lacks new profile columns.
    $catCols = array_column($pdo->query('PRAGMA table_info(catalogue_requests)')->fetchAll(), 'name');
    foreach (['company_name', 'person_name', 'phone', 'city', 'country'] as $colName) {
        if (!in_array($colName, $catCols, true)) {
            $pdo->exec('ALTER TABLE catalogue_requests ADD COLUMN ' . $colName . ' TEXT NOT NULL DEFAULT ""');
        }
    }

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS site_settings (
            setting_key TEXT PRIMARY KEY,
            setting_value TEXT NOT NULL,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS product_overrides (
            slug TEXT PRIMARY KEY,
            name TEXT NOT NULL,
            short_desc TEXT NOT NULL DEFAULT "",
            detailed_desc TEXT NOT NULL DEFAULT "",
            is_active INTEGER NOT NULL DEFAULT 1,
            sort_order INTEGER NOT NULL DEFAULT 0,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS analytics_events (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            event_type TEXT NOT NULL,
            page_path TEXT NOT NULL DEFAULT "",
            visitor_hash TEXT NOT NULL DEFAULT "",
            meta TEXT NOT NULL DEFAULT "",
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
        CREATE INDEX IF NOT EXISTS idx_analytics_created ON analytics_events (created_at);
        CREATE INDEX IF NOT EXISTS idx_analytics_type ON analytics_events (event_type);'
    );

    // Seed default admin account if none exists.
    $count = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
    if ($count === 0) {
        $stmt = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (:u, :h)');
        $stmt->execute([
            ':u' => 'admin',
            ':h' => password_hash('Sgmc@1996', PASSWORD_DEFAULT),
        ]);
    }

    return $pdo;
}

function sgmcGetSettings(): array
{
    static $cache = null;
    if (is_array($cache)) {
        return $cache;
    }
    $cache = [];
    try {
        $rows = sgmcDb()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
        foreach ($rows as $row) {
            $cache[(string) $row['setting_key']] = (string) $row['setting_value'];
        }
    } catch (Throwable $e) {
        $cache = [];
    }
    return $cache;
}

function sgmcGetProductOverrides(): array
{
    static $cache = null;
    if (is_array($cache)) {
        return $cache;
    }
    $cache = [];
    try {
        $rows = sgmcDb()->query('SELECT * FROM product_overrides')->fetchAll();
        foreach ($rows as $row) {
            $cache[(string) $row['slug']] = $row;
        }
    } catch (Throwable $e) {
        $cache = [];
    }
    return $cache;
}

function sgmcTrackEvent(string $eventType, string $pagePath = '', string $meta = ''): void
{
    try {
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        if ($ua !== '' && preg_match('/bot|crawl|spider|slurp|headless/i', $ua)) {
            return;
        }
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $visitorHash = substr(hash('sha256', date('Y-m-d') . '|' . $ip . '|' . $ua), 0, 16);
        $stmt = sgmcDb()->prepare(
            'INSERT INTO analytics_events (event_type, page_path, visitor_hash, meta) VALUES (:t, :p, :v, :m)'
        );
        $stmt->execute([
            ':t' => substr($eventType, 0, 48),
            ':p' => substr($pagePath, 0, 180),
            ':v' => $visitorHash,
            ':m' => substr($meta, 0, 255),
        ]);
    } catch (Throwable $e) {
        // Never break public page rendering on analytics write failure.
    }
}
