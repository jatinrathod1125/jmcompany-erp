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
 *
 * This script is launched in the background by the Dockerfile CMD
 * (the web server binds $PORT first), so nothing here is on the
 * startup-timeout clock; the CMD retry loop re-runs it on failure.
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

function migrateAndSeed(bool $migrate = true, bool $seed = true): bool
{
    return (! $migrate || runArtisan('migrate', 5))
        && (! $seed || runArtisan('db:seed', 3));
}

/**
 * Migration names that must be recorded before boot can skip artisan.
 * Overlay migrations are read from disk so new files are picked up
 * automatically; the three Laravel skeleton migrations live in the
 * container image, not this repo, so they are listed explicitly.
 */
function expectedMigrations(): array
{
    $names = [
        '0001_01_01_000000_create_users_table',
        '0001_01_01_000001_create_cache_table',
        '0001_01_01_000002_create_jobs_table',
    ];
    foreach (glob(__DIR__.'/migrations/*.php') ?: [] as $file) {
        $names[] = basename($file, '.php');
    }

    return array_values(array_unique($names));
}

/**
 * Fast state check (a few indexed PDO queries, no artisan boot):
 * are all migrations recorded, and is seeding still needed?
 * Seeding is needed only when plans are missing, or demo mode is on
 * and either demo tenant (tea-post-cafe / jm-salon) is missing,
 * or a super-admin password is set
 * and that account is missing. Any doubt (missing table, query
 * error) reports work needed, so the safe slow path runs.
 *
 * @return array{migrations_complete: bool, seed_needed: bool}
 */
function databaseState(PDO $pdo): array
{
    $incomplete = ['migrations_complete' => false, 'seed_needed' => true];
    try {
        $tables = $pdo->query(
            "SELECT to_regclass('public.migrations') IS NOT NULL AS migrations,
                    to_regclass('public.plans') IS NOT NULL AS plans,
                    to_regclass('public.tenants') IS NOT NULL AS tenants,
                    to_regclass('public.users') IS NOT NULL AS users"
        )->fetch(PDO::FETCH_ASSOC);
        if (! $tables['migrations']) {
            return $incomplete;
        }

        $expected = expectedMigrations();
        $placeholders = implode(',', array_fill(0, count($expected), '?'));
        $stmt = $pdo->prepare(
            "SELECT count(DISTINCT migration) FROM migrations WHERE migration IN ({$placeholders})"
        );
        $stmt->execute($expected);
        $migrationsComplete = (int) $stmt->fetchColumn() >= count($expected);

        $seedNeeded = ! $tables['plans']
            || (int) $pdo->query('SELECT count(*) FROM plans')->fetchColumn() === 0;

        if (! $seedNeeded && filter_var(getenv('SEED_DEMO'), FILTER_VALIDATE_BOOLEAN)) {
            // Seed only while a demo tenant is missing. Once both
            // tea-post-cafe and jm-salon exist the demo reset is
            // done forever: extra real tenants (jm-pharmacy etc.)
            // never make seed_needed true here, and DemoV2Seeder
            // itself refuses to wipe when both demo slugs exist.
            $seedNeeded = ! $tables['tenants']
                || (int) $pdo->query(
                    "SELECT count(DISTINCT slug) FROM tenants"
                    ." WHERE slug IN ('tea-post-cafe', 'jm-salon')"
                )->fetchColumn() < 2;
        }
        if (! $seedNeeded && filter_var(getenv('SEED_DEMO'), FILTER_VALIDATE_BOOLEAN) && $tables['tenants']) {
            // Pharmacy sample data (separate from demo reset): a
            // pharmacy tenant with no prescriptions/batches yet
            // needs one seed pass; PharmacySampleSeeder is
            // idempotent and DemoV2Seeder will not wipe (both
            // demo slugs already exist by this point).
            $hasRx = $pdo->query(
                "SELECT to_regclass('public.prescriptions') IS NOT NULL"
            )->fetchColumn();
            if ($hasRx) {
                $seedNeeded = (int) $pdo->query(
                    "SELECT count(*) FROM tenants t WHERE t.business_type = 'pharmacy'"
                    ." AND NOT EXISTS (SELECT 1 FROM prescriptions p WHERE p.tenant_id = t.id)"
                    ." AND NOT EXISTS (SELECT 1 FROM product_batches b WHERE b.tenant_id = t.id)"
                )->fetchColumn() > 0;
            }
        }
        if (! $seedNeeded && filter_var(getenv('SEED_DEMO'), FILTER_VALIDATE_BOOLEAN)) {
            // Super-admin samples (billing/leads/announcement/coupon):
            // one seed pass while any of them is still empty.
            foreach (['subscription_payments', 'leads', 'announcements', 'platform_coupons'] as $t) {
                $exists = $pdo->query("SELECT to_regclass('public.{$t}') IS NOT NULL")->fetchColumn();
                if ($exists && (int) $pdo->query("SELECT count(*) FROM {$t}")->fetchColumn() === 0) {
                    $seedNeeded = true;
                    break;
                }
            }
        }
        if (! $seedNeeded && filter_var(getenv('SEED_DEMO'), FILTER_VALIDATE_BOOLEAN) && $tables['tenants']) {
            $hasSalon = $pdo->query("SELECT to_regclass('public.salon_packages') IS NOT NULL")->fetchColumn();
            if ($hasSalon) {
                $seedNeeded = (int) $pdo->query(
                    "SELECT count(*) FROM tenants t WHERE t.business_type = 'salon'"
                    ." AND NOT EXISTS (SELECT 1 FROM salon_packages p WHERE p.tenant_id = t.id)"
                )->fetchColumn() > 0;
            }
        }
        if (! $seedNeeded && getenv('SUPER_ADMIN_PASSWORD')) {
            $seedNeeded = ! $tables['users']
                || (int) $pdo->query(
                    "SELECT count(*) FROM users WHERE email = 'admin@jmcompany.in'"
                )->fetchColumn() === 0;
        }

        return ['migrations_complete' => $migrationsComplete, 'seed_needed' => $seedNeeded];
    } catch (PDOException $e) {
        logLine('State check failed ('.$e->getMessage().'); running migrate/seed.');
        // A failed query can poison an open transaction (the lock
        // re-check runs inside one); roll back is the caller's job
        // only when it holds the lock, handled there.
        return $incomplete;
    }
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

// Fast path: schema complete and seed present -> start the server
// immediately. Booting artisan migrate+seed on every cold start
// blew Vercel's 60s startup timeout even when there was no work.
$state = databaseState($pdo);
if ($state['migrations_complete'] && ! $state['seed_needed']) {
    logLine('Migrations complete and seed present; skipping migrate/seed.');
    exit(0);
}
logLine('Migrations complete: '.($state['migrations_complete'] ? 'yes' : 'no')
    .'; seed needed: '.($state['seed_needed'] ? 'yes' : 'no').'.');

// Wait for the lock instead of racing. This runs in the background
// (server already bound), so the wait can outlast a slow first
// migrate+seed; if it still times out, the CMD loop retries and
// the fast path above usually short-circuits.
$timeoutSeconds = (int) (getenv('MIGRATE_LOCK_TIMEOUT') ?: 120);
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
    // Re-check under the lock: the instance we waited for may have
    // done everything, in which case artisan never boots at all.
    $state = databaseState($pdo);
    if ($state['migrations_complete'] && ! $state['seed_needed']) {
        logLine('Another instance finished migrate/seed; nothing to do.');
        $ok = true;
    } else {
        $ok = migrateAndSeed(! $state['migrations_complete'], $state['seed_needed']);
    }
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
