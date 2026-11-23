<?php

declare(strict_types=1);

// Applies migrations/*.sql in file name order; applied versions are recorded in schema_migrations.

require __DIR__ . '/../vendor/autoload.php';

$pdo = Okarabudka\AuthModule\DatabaseConfig::fromEnvironment()->createPdo();

$pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(255) NOT NULL PRIMARY KEY)');
$statement = $pdo->prepare('SELECT version FROM schema_migrations');
$statement->execute();
$applied = $statement->fetchAll(PDO::FETCH_COLUMN);

$files = glob(__DIR__ . '/../migrations/*.sql');
if ($files === false) {
    throw new RuntimeException('Cannot list migrations.');
}
sort($files);

foreach ($files as $file) {
    $version = basename($file, '.sql');
    if (in_array($version, $applied, true)) {
        continue;
    }
    $sql = file_get_contents($file);
    if ($sql === false) {
        throw new RuntimeException('Cannot read ' . $file);
    }
    $pdo->exec($sql);
    $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (?)')->execute([$version]);
    echo "Applied {$version}\n";
}
