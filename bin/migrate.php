<?php

// Applies migrations/*.sql in file name order; applied versions are recorded in schema_migrations.

require __DIR__ . '/../vendor/autoload.php';

$pdo = Okarabudka\AuthModule\DatabaseConfig::fromEnvironment()->createPdo();

$pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(255) NOT NULL PRIMARY KEY)');
$applied = $pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);

$files = glob(__DIR__ . '/../migrations/*.sql');
sort($files);

foreach ($files as $file) {
    $version = basename($file, '.sql');
    if (in_array($version, $applied, true)) {
        continue;
    }
    $pdo->exec(file_get_contents($file));
    $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (?)')->execute([$version]);
    echo "Applied $version\n";
}
