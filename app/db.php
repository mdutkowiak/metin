<?php
function db(): PDO {
    static $pdo;
    if ($pdo) return $pdo;
    $dir = cfg('data_dir');
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    // Losowa nazwa pliku chroni bazę także wtedy, gdy serwer nie czyta .htaccess.
    $found = glob($dir . '/baza-*.sqlite');
    $file = $found ? $found[0] : $dir . '/baza-' . bin2hex(random_bytes(12)) . '.sqlite';
    $pdo = new PDO('sqlite:' . $file, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $pdo->exec('PRAGMA foreign_keys = ON');
    if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() === 0) {
        $pdo->exec('BEGIN IMMEDIATE');
        if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() === 0) { create_schema($pdo); require_once __DIR__ . '/seed.php'; seed($pdo); $pdo->exec('PRAGMA user_version = 1'); }
        $pdo->exec('COMMIT');
    }
    if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() === 1) {
        $pdo->exec('BEGIN IMMEDIATE');
        if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() === 1) {
            $pdo->exec('ALTER TABLE characters ADD COLUMN uriel_until INTEGER');
            $pdo->exec('ALTER TABLE characters ADD COLUMN uriel_pct INTEGER');
            // Źródło: pl-wiki, „Serwery Yohara Boost 2026”, sekcja „Potęga mądrości”.
            $pdo->prepare('INSERT INTO settings VALUES (?, ?)')->execute(['uriel', '[{"from":1,"to":40,"pct":50,"hours":2},{"from":41,"to":80,"pct":100,"hours":4},{"from":81,"to":100,"pct":200,"hours":6},{"from":101,"to":120,"pct":200,"hours":8}]']);
            $pdo->exec('PRAGMA user_version = 2');
        }
        $pdo->exec('COMMIT');
    }
    if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() === 2) {
        $pdo->exec('BEGIN IMMEDIATE');
        if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() === 2) { require_once __DIR__ . '/seed.php'; seed_xmas_2026($pdo); $pdo->exec('PRAGMA user_version = 3'); }
        $pdo->exec('COMMIT');
    }
    if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() === 3) {
        $pdo->exec('BEGIN IMMEDIATE');
        if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() === 3) {
            $pdo->exec('ALTER TABLE users ADD COLUMN totp TEXT');
            $pdo->exec('ALTER TABLE users ADD COLUMN totp_step INTEGER NOT NULL DEFAULT 0');
            $pdo->exec('CREATE TABLE backup_codes (user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, hash TEXT NOT NULL, PRIMARY KEY (user_id, hash))');
            $pdo->exec('CREATE TABLE pending (hash TEXT PRIMARY KEY, login TEXT NOT NULL, email TEXT NOT NULL, pass TEXT NOT NULL, expires INTEGER NOT NULL)');
            $pdo->exec('PRAGMA user_version = 4');
        }
        $pdo->exec('COMMIT');
    }
    if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() === 4) {
        $pdo->exec('BEGIN IMMEDIATE');
        if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() === 4) {
            $pdo->exec('ALTER TABLE users ADD COLUMN google TEXT');
            $pdo->exec('ALTER TABLE users ADD COLUMN google_email TEXT');
            $pdo->exec('CREATE UNIQUE INDEX i_google ON users(google) WHERE google IS NOT NULL');
            $pdo->exec('PRAGMA user_version = 5');
        }
        $pdo->exec('COMMIT');
    }
    if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() === 5) {
        $pdo->exec('BEGIN IMMEDIATE');
        if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() === 5) {
            $pdo->exec('CREATE TABLE metin_timers (map TEXT NOT NULL, ch INTEGER NOT NULL, until INTEGER NOT NULL, user_id INTEGER REFERENCES users(id) ON DELETE SET NULL, PRIMARY KEY (map, ch))');
            $pdo->exec('CREATE TABLE metin_marks (id INTEGER PRIMARY KEY AUTOINCREMENT, map TEXT NOT NULL, stone TEXT NOT NULL, x INTEGER NOT NULL, y INTEGER NOT NULL, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, created TEXT NOT NULL)');
            $pdo->exec('CREATE INDEX i_marks ON metin_marks(map)');
            $pdo->exec('PRAGMA user_version = 6');
        }
        $pdo->exec('COMMIT');
    }
    if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() === 6) {
        $pdo->exec('BEGIN IMMEDIATE');
        if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() === 6) {
            // Liczniki metinów działają teraz w kółko; dawno zakończone nie mają ożyć po aktualizacji.
            $pdo->exec('DELETE FROM metin_timers WHERE until <= ' . time());
            $pdo->exec('ALTER TABLE metin_timers ADD COLUMN len INTEGER');
            $pdo->exec('ALTER TABLE metin_timers ADD COLUMN started INTEGER');
            $pdo->exec('ALTER TABLE metin_timers ADD COLUMN prev TEXT');
            $pdo->exec('ALTER TABLE characters ADD COLUMN bio_until INTEGER');
            $pdo->prepare('INSERT OR IGNORE INTO settings VALUES (?, ?)')->execute(['bio_hours', '22']); // pl-wiki: „Badania Biologa 1–8”, co 22 godziny
            $pdo->exec('PRAGMA user_version = 7');
        }
        $pdo->exec('COMMIT');
    }
    if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() === 7) {
        $pdo->exec('BEGIN IMMEDIATE');
        if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() === 7) { require_once __DIR__ . '/seed.php'; seed_newyear_2027($pdo); $pdo->exec('PRAGMA user_version = 8'); }
        $pdo->exec('COMMIT');
    }
    if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() === 8) {
        $pdo->exec('BEGIN IMMEDIATE');
        if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() === 8) { require_once __DIR__ . '/seed.php'; seed_anniversary_2027($pdo); $pdo->exec('PRAGMA user_version = 9'); }
        $pdo->exec('COMMIT');
    }
    if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() === 9) {
        $pdo->exec('BEGIN IMMEDIATE');
        if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() === 9) {
            $pdo->exec('CREATE TABLE parties (id INTEGER PRIMARY KEY AUTOINCREMENT, owner_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, until INTEGER, active INTEGER NOT NULL)');
            $pdo->exec('CREATE TABLE party_members (party_id INTEGER NOT NULL REFERENCES parties(id) ON DELETE CASCADE, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                invited_by INTEGER REFERENCES users(id) ON DELETE CASCADE, joined INTEGER NOT NULL DEFAULT 0, seen INTEGER NOT NULL DEFAULT 0, at INTEGER NOT NULL, PRIMARY KEY (party_id, user_id))');
            $pdo->exec('CREATE UNIQUE INDEX i_party_one ON party_members(user_id) WHERE joined = 1');
            $pdo->prepare('INSERT OR IGNORE INTO settings VALUES (?, ?)')->execute(['leader_hours', '3']); // en-wiki: „Book of the Leader+”, 3 godziny
            $pdo->exec('PRAGMA user_version = 10');
        }
        $pdo->exec('COMMIT');
    }
    return $pdo;
}
/** Jednorazowy kod do założenia konta administratora, zapisany obok bazy. */
function setup_code_file(): string { return cfg('data_dir') . '/kod-administratora.txt'; }
function setup_code(): string {
    $f = setup_code_file();
    if (!is_file($f)) { file_put_contents($f, strtoupper(bin2hex(random_bytes(6))) . "\n", LOCK_EX); @chmod($f, 0600); }
    $c = trim((string)file_get_contents($f));
    if (strlen($c) < 8) throw new RuntimeException('Nie można odczytać kodu administratora.');
    return $c;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []): ?array { return q($sql, $p)->fetch() ?: null; }
function val(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }
function setting(string $k): string {
    static $all; if ($all === null || $k === '__reset') { $all = []; foreach (rows('SELECT k, v FROM settings') as $r) $all[$r['k']] = $r['v']; }
    return $all[$k] ?? '';
}
function set_setting(string $k, string $v): void { q('INSERT INTO settings (k, v) VALUES (?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v', [$k, $v]); setting('__reset'); }

function create_schema(PDO $d): void {
    $d->exec("
    CREATE TABLE settings (k TEXT PRIMARY KEY, v TEXT NOT NULL);
    CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, login TEXT NOT NULL UNIQUE COLLATE NOCASE, email TEXT NOT NULL UNIQUE COLLATE NOCASE,
        pass TEXT NOT NULL, is_admin INTEGER NOT NULL DEFAULT 0, blocked INTEGER NOT NULL DEFAULT 0, created TEXT NOT NULL, last_seen TEXT);
    CREATE TABLE remember (selector TEXT PRIMARY KEY, hash TEXT NOT NULL, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, expires INTEGER NOT NULL);
    CREATE TABLE resets (hash TEXT PRIMARY KEY, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, expires INTEGER NOT NULL);
    CREATE TABLE attempts (k TEXT NOT NULL, at INTEGER NOT NULL);
    CREATE INDEX i_att ON attempts(k, at);
    CREATE TABLE characters (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, name TEXT NOT NULL,
        start_level INTEGER NOT NULL, start_pct REAL NOT NULL, start_day TEXT NOT NULL, target_day TEXT, shared INTEGER NOT NULL DEFAULT 1, created TEXT NOT NULL);
    CREATE TABLE entries (character_id INTEGER NOT NULL REFERENCES characters(id) ON DELETE CASCADE, day TEXT NOT NULL, level INTEGER NOT NULL, pct REAL NOT NULL,
        PRIMARY KEY (character_id, day));
    CREATE TABLE events (id INTEGER PRIMARY KEY AUTOINCREMENT, kind TEXT NOT NULL, name TEXT NOT NULL, image TEXT NOT NULL DEFAULT '', link TEXT NOT NULL DEFAULT '',
        summary TEXT NOT NULL DEFAULT '', details TEXT NOT NULL DEFAULT '', items TEXT NOT NULL DEFAULT '', focus TEXT NOT NULL DEFAULT '', focus_note TEXT NOT NULL DEFAULT '',
        min_level INTEGER NOT NULL DEFAULT 0, starts_at TEXT, ends_at TEXT, visible INTEGER NOT NULL DEFAULT 1);
    CREATE TABLE slots (event_id INTEGER NOT NULL REFERENCES events(id) ON DELETE CASCADE, weekday INTEGER NOT NULL, hour INTEGER NOT NULL, PRIMARY KEY (event_id, weekday, hour));
    CREATE TABLE dates (id INTEGER PRIMARY KEY AUTOINCREMENT, at TEXT NOT NULL, title TEXT NOT NULL, note TEXT NOT NULL DEFAULT '', important INTEGER NOT NULL DEFAULT 0);
    CREATE TABLE hits (day TEXT NOT NULL, page TEXT NOT NULL, visitor TEXT NOT NULL, n INTEGER NOT NULL, PRIMARY KEY (day, page, visitor));
    ");
}
