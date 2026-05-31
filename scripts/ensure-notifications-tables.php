<?php

/**
 * Crea tablas de notificaciones si faltan (BD creada con SQL manual sin migraciones CI).
 * Ejecutar: /Applications/MAMP/bin/php/php8.3.30/bin/php scripts/ensure-notifications-tables.php
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$envFile = $root . '/.env';
if (! is_file($envFile)) {
    fwrite(STDERR, "No se encontró .env\n");
    exit(1);
}

/** @var array<string, string> $env */
$env = [];
foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    $line = trim($line);
    if ($line === '' || str_starts_with($line, '#')) {
        continue;
    }
    if (! str_contains($line, '=')) {
        continue;
    }
    [$key, $value] = array_map('trim', explode('=', $line, 2));
    $env[$key] = trim($value, " \t\"'");
}

$host = $env['database.default.hostname'] ?? 'localhost';
$user = $env['database.default.username'] ?? 'root';
$pass = $env['database.default.password'] ?? 'root';
$name = $env['database.default.database'] ?? 'obra';
$port = (int) ($env['database.default.port'] ?? 3306);

$mysqli = @new mysqli($host, $user, $pass, $name, $port);
if ($mysqli->connect_errno) {
    fwrite(STDERR, 'MySQL: ' . $mysqli->connect_error . "\n");
    exit(1);
}

$mysqli->set_charset('utf8mb4');

$sqlPath = $root . '/sql/2026-05-16-instalador-notificaciones.sql';
if (! is_file($sqlPath)) {
    fwrite(STDERR, "No se encontró: {$sqlPath}\n");
    exit(1);
}

$sql = file_get_contents($sqlPath);
if ($sql === false || trim($sql) === '') {
    fwrite(STDERR, "Archivo SQL vacío.\n");
    exit(1);
}

/** Quita comentarios SQL (-- y bloques /* */) antes de partir sentencias. */
function stripSqlComments(string $sql): string
{
    $sql = preg_replace('/--[^\n]*\n/', "\n", $sql) ?? $sql;
    $sql = preg_replace('/\/\*.*?\*\//s', '', $sql) ?? $sql;

    return trim($sql);
}

/** @var list<string> $statements */
$statements = array_filter(
    array_map('trim', preg_split('/;\s*\n/', stripSqlComments($sql)) ?: []),
    static fn (string $s): bool => $s !== ''
);

foreach ($statements as $statement) {
    if ($statement === '') {
        continue;
    }
    if (! $mysqli->query($statement)) {
        fwrite(STDERR, 'Error SQL: ' . $mysqli->error . "\n");
        exit(1);
    }
    echo 'OK: ' . substr(preg_replace('/\s+/', ' ', $statement) ?? $statement, 0, 72) . "…\n";
}

$migrationVersion = '2026-05-16-100000';
$escaped = $mysqli->real_escape_string($migrationVersion);
$check = $mysqli->query("SELECT 1 FROM migrations WHERE version = '{$escaped}' LIMIT 1");
if ($check && $check->num_rows === 0) {
    $batchRes = $mysqli->query('SELECT COALESCE(MAX(batch), 0) AS b FROM migrations');
    $batch = 1;
    if ($batchRes && ($row = $batchRes->fetch_assoc())) {
        $batch = max(1, (int) ($row['b'] ?? 0));
    }
    $class = $mysqli->real_escape_string('App\\Database\\Migrations\\NotificationsAndPlacementRequests');
    $time = time();
    $insert = "INSERT INTO migrations (version, class, `group`, namespace, time, batch)
        VALUES ('{$escaped}', '{$class}', 'default', 'App', {$time}, {$batch})";
    if (! $mysqli->query($insert)) {
        fwrite(STDERR, 'Aviso: no se pudo registrar migración: ' . $mysqli->error . "\n");
    } else {
        echo "Migración {$migrationVersion} registrada.\n";
    }
}

$mysqli->close();
echo "Listo: tablas de notificaciones verificadas.\n";
