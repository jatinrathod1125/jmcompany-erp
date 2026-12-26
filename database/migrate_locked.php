<?php

/*
 * Serialized migrate + seed for multi-instance deploys (Vercel).
 *
 * Problem: every cold-start instance ran `php artisan migrate --force`
 * at the same time against the shared Postgres (Neon). Two instances
 * both saw "jobs" (skeleton cache/jobs/sessions migrations) as
 * pending and both issued CREATE TABLE, so one died with a duplicate
 * pg_type / relation-already-exists error and never booted.
 *
 * Fix: when the connection is Postgres, hold a Postgres advisory
 * lock for the whole migrate+seed, so exactly one instance migrates
 * and the rest wait, then see every migration as already "Ran" and
 * skip it. The lock is transaction-scoped (pg_advisory_xact_lock)
 * inside an explicit transaction kept open on a dedicated PDO
 * connection: that pins a server connection even through Neon's
 * transaction-mode pooler, where a session-level lock would not be
 * held reliably. COMMIT/ROLLBACK (or the connection dying) releases
 * it, so a crashed instance can never wedge the lock forever.
 *
 * Migrate/seed themselves are also retried a few times: during the
 * rollout of this fix an old, unlocked instance may still be racing,
 * and once it finishes its migrations are recorded, so a retry then
 * succeeds instead of failing on the duplicate-table error.
 *
 * Non-Postgres (local SQLite demo) has no shared database to race
 * on, so it just runs migrate+seed with the same retries.
 */

// Two-int32 advisory lock key, unique to this app's boot migration.
const LOCK_KEY_1 = 727272;
const LOCK_KEY_2 = 20261226;

function logLine(string $message): void
{
    fwrite(STDERR, '[migrate-locked] '.$message.PHP_EOL);
}

function runArtisan(string $command, int $attempts): bool
{
    for ($attempt = 1; $attempt <= $attempts; $attempt++) {
        logLine("php artisan {$command} (attempt {$attempt}/{$attempts})");
        passthru('php artisan '.$command.' --force --no-interaction', $exitCode);
        if ($exitCode === 0) {
            return true;
        }
        logLine("php artisan {$command} exited {$exitCode}");
        if ($attempt < $attempts) {
            // Another (pre-fix, unlocked) instance may still be
            // migrating; give it time to record its migrations so
            // the retry sees them as done instead of colliding.
            sleep(3 * $attempt);
        }
    }

    return false;
}

function migrateAndSeed(): bool
{
    return runArtisan('migrate', 5) && runArtisan('db:seed', 3);
}

/**
 * Build a PDO for the configured Postgres database, or return null
 * when this boot is not using Postgres.
 */
function postgresPdo(): ?PDO
{
    $connection = getenv('DB_CONNECTION') ?: '';
    $url = getenv('DB_URL') ?: (getenv('DATABASE_URL') ?: '');

    if ($connection !== 'pgsql' && ! str_starts_with($url, 'postgres')) {
        return null;
    }

    if ($url !== '') {
        $parts = parse_url($url);
        if ($parts === false || empty($parts['host'])) {
            logLine('ERROR: could not parse DATABASE_URL/DB_URL for advisory lock.');
            exit(1);
        }
        parse_str($parts['query'] ?? '', $query);
        $dsn = 'pgsql:host='.$parts['host']
            .';port='.($parts['port'] ?? 5432)
            .';dbname='.ltrim($parts['path'] ?? '/postgres', '/');
        // Neon requires TLS; preserve whatever the URL asks for and
        // default to require for non-local hosts.
        $sslMode = $query['sslmode']
            ?? (in_array($parts['host'], ['localhost', '127.0.0.1'], true) ? 'prefer' : 'require');
        $dsn .= ';sslmode='.$sslMode;
        $user = isset($parts['user']) ? urldecode($parts['user']) : null;
        $pass = isset($parts['pass']) ? urldecode($parts['pass']) : null;
    } else {
        $dsn = 'pgsql:host='.(getenv('DB_HOST') ?: '127.0.0.1')
            .';port='.(getenv('DB_PORT') ?: 5432)
            .';dbname='.(getenv('DB_DATABASE') ?: 'postgres')
            .';sslmode='.(getenv('DB_SSLMODE') ?: 'prefer');
        $user = getenv('DB_USERNAME') ?: null;
        $pass = getenv('DB_PASSWORD') ?: null;
    }

    // Neon can be asleep on first connect; retry the connection too.
    $lastError = null;
    for ($attempt = 1; $attempt <= 5; $attempt++) {
        try {
            return new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 15,
            ]);
        } catch (PDOException $e) {
            $lastError = $e;
            logLine("Postgres connect attempt {$attempt}/5 failed: ".$e->getMessage());
            sleep(3 * $attempt);
        }
    }

    logLine('ERROR: could not connect to Postgres for advisory lock: '.$lastError->getMessage());
    exit(1);
}

$pdo = postgresPdo();

if ($pdo === null) {
    // SQLite / local: nothing shared to serialize against.
    exit(migrateAndSeed() ? 0 : 1);
}

// Wait for the lock instead of racing. Bounded so a genuinely stuck
// holder surfaces as a failed boot (which the platform retries)
// rather than an instance that hangs forever.
$timeoutSeconds = (int) (getenv('MIGRATE_LOCK_TIMEOUT') ?: 180);
$deadline = time() + $timeoutSeconds;
$locked = false;

while (time() < $deadline) {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT pg_try_advisory_xact_lock(?, ?)');
    $stmt->execute([LOCK_KEY_1, LOCK_KEY_2]);
    if ($stmt->fetchColumn()) {
        $locked = true;
        break; // transaction stays open = lock stays held
    }
    $pdo->rollBack();
    logLine('Another instance is migrating; waiting for advisory lock...');
    sleep(2);
}

if (! $locked) {
    logLine("ERROR: advisory lock not acquired within {$timeoutSeconds}s; refusing to migrate unlocked.");
    exit(1);
}

logLine('Advisory lock acquired; migrating + seeding serialized.');

try {
    $ok = migrateAndSeed();
} finally {
    // COMMIT releases the transaction-scoped advisory lock. The
    // lock-holding transaction itself wrote nothing.
    if ($pdo->inTransaction()) {
        $pdo->commit();
    }
    $pdo = null;
}

logLine($ok ? 'Migrate + seed done; lock released.' : 'Migrate/seed failed; lock released.');
exit($ok ? 0 : 1);
