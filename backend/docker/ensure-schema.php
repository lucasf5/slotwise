<?php

$schema = getenv('DB_SCHEMA') ?: 'public';

if ($schema === 'public') {
    exit(0);
}

if (preg_match('/^[a-z_][a-z0-9_]*$/', $schema) !== 1) {
    fwrite(STDERR, "Invalid DB_SCHEMA value.\n");
    exit(1);
}

$url = parse_url((string) getenv('DB_URL'));

if (! isset($url['host'], $url['user'], $url['path'])) {
    fwrite(STDERR, "DB_URL must be set to create the schema.\n");
    exit(1);
}

$pdo = new PDO(
    sprintf('pgsql:host=%s;port=%d;dbname=%s', $url['host'], $url['port'] ?? 5432, ltrim($url['path'], '/')),
    urldecode($url['user']),
    urldecode($url['pass'] ?? ''),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
);

$pdo->exec(sprintf('CREATE SCHEMA IF NOT EXISTS "%s"', $schema));
