<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$tables = [
    'users', 'password_reset_tokens', 'admins', 'categories', 'polls', 'poll_questions', 'poll_options',
    'short_links', 'poll_link_visitors', 'poll_responses', 'poll_response_answers',
    'poll_response_answer_options', 'audit_logs', 'api_tokens', 'cache', 'cache_locks', 'jobs',
    'job_batches', 'failed_jobs', 'sessions',
];
$pdo = DB::connection()->getPdo();
$inserts = ["\n-- Seed data snapshot from the local database. Recreate/refresh with php artisan migrate:fresh --seed."];

foreach ($tables as $table) {
    foreach (DB::table($table)->get() as $row) {
        $values = [];
        foreach ((array) $row as $value) {
            if ($value === null) $values[] = 'NULL';
            elseif (is_int($value) || is_float($value)) $values[] = (string) $value;
            else $values[] = $pdo->quote((string) $value);
        }
        $columns = implode(', ', array_map(fn ($name) => '`'.str_replace('`', '``', $name).'`', array_keys((array) $row)));
        $inserts[] = 'INSERT INTO `'.$table.'` ('.$columns.') VALUES ('.implode(', ', $values).');';
    }
}

$path = dirname(__DIR__).'/db-dump.sql';
$sql = file_get_contents($path);
$sql = preg_replace('/\n-- Seed data snapshot from the local database\..*$/s', '', $sql);
file_put_contents($path, rtrim($sql)."\n".implode("\n", $inserts)."\n");
fwrite(STDOUT, 'Appended '.(count($inserts) - 1).' seeded rows to db-dump.sql'.PHP_EOL);
