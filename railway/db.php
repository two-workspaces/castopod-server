<?php
// Database checks for railway-start.
//   php db.php check   -> exit 0 connected, 2 credentials or database refused, 3 unreachable.
//                         Prints "empty" (no tables), "installed" (an owner exists) or
//                         "unfinished" (tables but no owner), then " marked" when an install
//                         was begun by this template and never finished.
//   php db.php begin   -> creates the marker table before an install starts
//   php db.php finish  -> drops it once the owner exists
//   php db.php reset   -> drops the tables of an install that never finished; exit 5 (and
//                         nothing dropped) when the database holds users or podcasts
const MARKER = 'railway_install_unfinished';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$name = getenv('CP_DATABASE_NAME') ?: '';
$prefix = getenv('CP_DATABASE_PREFIX') ?: 'cp_';
try {
    $db = mysqli_init();
    $db->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
    @$db->real_connect(getenv('CP_DATABASE_HOSTNAME') ?: '', getenv('CP_DATABASE_USERNAME') ?: '',
        getenv('CP_DATABASE_PASSWORD') ?: '', $name, (int) (getenv('CP_DATABASE_PORT') ?: 3306));
    $db->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    echo $e->getCode(), ' ', $e->getMessage(), "\n";
    // The server answered and refused: wrong user or password, no rights, no such database.
    exit(in_array($e->getCode(), [1044, 1045, 1049, 1698], true) ? 2 : 3);
}
$tables = [];
foreach ($db->query('SELECT table_name AS n, table_type AS t FROM information_schema.tables WHERE table_schema = DATABASE()') as $row) {
    $tables[$row['n']] = $row['t'];
}
$marked = isset($tables[MARKER]);
unset($tables[MARKER]);
$count = fn (string $table, string $where = '1'): int => isset($tables[$prefix . $table])
    ? (int) $db->query("SELECT COUNT(*) FROM `{$prefix}{$table}` WHERE {$where}")->fetch_row()[0] : 0;

try {
    switch ($argv[1] ?? '') {
        case 'check':
            // users.is_owner comes with a later migration than the users table itself.
            $owner = false;
            if (isset($tables[$prefix . 'users'])) {
                $has = $db->query("SHOW COLUMNS FROM `{$prefix}users` LIKE 'is_owner'")->num_rows;
                $owner = $has && $count('users', 'is_owner = 1');
            }
            echo ! $tables ? 'empty' : ($owner ? 'installed' : 'unfinished'), $marked ? ' marked' : '', "\n";
            exit(0);
        case 'begin':
            $db->query('CREATE TABLE IF NOT EXISTS `' . MARKER . '` (started_at DATETIME NOT NULL)');
            exit(0);
        case 'finish':
            $db->query('DROP TABLE IF EXISTS `' . MARKER . '`');
            exit(0);
        case 'reset':
            foreach (['users', 'podcasts', 'episodes'] as $table) {
                if ($count($table)) {
                    echo "its {$prefix}{$table} table is not empty\n";
                    exit(5);
                }
            }
            $db->query('SET FOREIGN_KEY_CHECKS = 0');
            foreach ($tables as $table => $type) {
                $db->query(($type === 'VIEW' ? 'DROP VIEW' : 'DROP TABLE') . ' `' . str_replace('`', '``', $table) . '`');
            }
            // The statistics' stored procedures: their migrations fail when one is there already.
            foreach ($db->query('SELECT routine_name AS n, routine_type AS t FROM information_schema.routines WHERE routine_schema = DATABASE()')->fetch_all(MYSQLI_ASSOC) as $row) {
                if (str_starts_with($row['n'], $prefix)) {
                    $db->query('DROP ' . ($row['t'] === 'FUNCTION' ? 'FUNCTION' : 'PROCEDURE') . ' `' . str_replace('`', '``', $row['n']) . '`');
                }
            }
            echo count($tables), "\n";
            exit(0);
    }
} catch (mysqli_sql_exception $e) {
    echo $e->getMessage(), "\n";
    exit(4);
}
exit(64);
