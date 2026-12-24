<?php
declare(strict_types=1);

// Brings an older database up to date. To change the tables: edit
// sql/schema.sql, add sql/upgrades/N.sql with the same change, and set
// SCHEMA_VERSION to N. Upgrades must be safe to run twice: use IF NOT EXISTS for
// tables, and one ALTER TABLE per table for columns (a repeat is skipped).

const SCHEMA_VERSION = 11;

/** Split an .sql file into statements. Our files have no semicolons inside a statement. */
function sql_statements(string $file): array
{
    $sql = preg_replace('/^--.*$/m', '', file_get_contents($file));
    return array_values(array_filter(array_map('trim', explode(';', $sql))));
}

function schema_version(): int
{
    try {
        return (int) query('SELECT MAX(version) FROM schema_info')->fetchColumn() ?: 1;
    } catch (PDOException $e) {
        if ($e->getCode() === '42S02') { // no such table: it arrived with version 2
            return 1;
        }
        throw $e;
    }
}

function set_schema_version(int $version): void
{
    query('REPLACE INTO schema_info (version) VALUES (?)', [$version]);
}

function upgrade_database(): void
{
    if (schema_version() >= SCHEMA_VERSION) {
        return;
    }
    query('SELECT 1 FROM users LIMIT 1'); // stops here, with a helpful message, if there are no tables at all
    query("SELECT GET_LOCK('charkeeper_upgrade', 30)")->fetchAll(); // one page load does the work, others wait
    try {
        for ($version = schema_version() + 1; $version <= SCHEMA_VERSION; $version++) {
            foreach (sql_statements(dirname(__DIR__) . "/sql/upgrades/$version.sql") as $statement) {
                try {
                    db()->exec($statement);
                } catch (PDOException $e) {
                    if (($e->errorInfo[1] ?? null) !== 1060) { // 1060: the column is already there
                        throw $e;
                    }
                }
            }
            set_schema_version($version);
        }
    } catch (PDOException $e) {
        throw new SetupError("CharKeeper couldn’t update its database tables. Load sql/upgrades/$version.sql with a MySQL user that can create tables, then reload.", 0, $e);
    } finally {
        query("SELECT RELEASE_LOCK('charkeeper_upgrade')")->fetchAll();
    }
}
