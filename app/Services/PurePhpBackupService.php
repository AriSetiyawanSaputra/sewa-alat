<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PDO;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pure-PHP PDO Database Backup Generator.
 * 100% cPanel shared-hosting compatible: NEVER uses exec(), shell_exec(), proc_open(), system(), passthru(), or mysqldump.
 */
class PurePhpBackupService
{
    private const CHUNK_SIZE = 200;

    public function streamSqlDownload(User $actor): StreamedResponse
    {
        $timestamp = now()->format('Ymd_His');
        $filename = "sewaalat_backup_{$timestamp}.sql";

        // Audit every backup download before streaming
        LogAktivitas::query()->create([
            'id_user' => $actor->id,
            'aksi' => 'UNDUH_BACKUP_SQL',
            'tabel_terkait' => 'database',
            'id_referensi' => 0,
            'deskripsi' => "Admin {$actor->name} ({$actor->email}) mengunduh backup database Pure-PHP ({$filename}).",
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);

        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                return;
            }

            $this->writeSqlDump($output);
            fclose($output);
        }, $filename, [
            'Content-Type' => 'application/sql; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Write a complete SQL dump directly to a stream using pure PHP PDO.
     *
     * @param  resource  $stream
     */
    public function writeSqlDump($stream): void
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $databaseName = (string) $connection->getDatabaseName();
        /** @var PDO $pdo */
        $pdo = $connection->getPdo();

        $isMysql = in_array($driver, ['mysql', 'mariadb'], true);

        fwrite($stream, "-- ============================================================\n");
        fwrite($stream, "-- SewaAlat Pure-PHP PDO Database Backup\n");
        fwrite($stream, '-- Generated At : '.now()->toDateTimeString()." (UTC)\n");
        fwrite($stream, "-- Driver       : {$driver}\n");
        fwrite($stream, "-- Database     : {$databaseName}\n");
        fwrite($stream, "-- ============================================================\n\n");

        if ($isMysql) {
            fwrite($stream, "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n");
            fwrite($stream, "SET FOREIGN_KEY_CHECKS = 0;\n");
            fwrite($stream, "SET NAMES utf8mb4;\n\n");
        } else {
            fwrite($stream, "PRAGMA foreign_keys = OFF;\n");
            fwrite($stream, "SET FOREIGN_KEY_CHECKS = 0;\n\n");
        }

        $tables = $this->listTables($pdo, $driver);

        foreach ($tables as $tableName) {
            $quotedTable = $this->quoteIdentifier($tableName);

            fwrite($stream, "-- ------------------------------------------------------------\n");
            fwrite($stream, "-- Structure for table {$quotedTable}\n");
            fwrite($stream, "-- ------------------------------------------------------------\n");
            fwrite($stream, "DROP TABLE IF EXISTS {$quotedTable};\n");

            $createSql = $this->getCreateTableStatement($pdo, $driver, $tableName);
            if ($createSql !== null) {
                fwrite($stream, rtrim($createSql, ';').";\n\n");
            }

            $this->dumpTableRows($pdo, $stream, $tableName, $quotedTable);
        }

        if ($isMysql) {
            fwrite($stream, "SET FOREIGN_KEY_CHECKS = 1;\n");
        } else {
            fwrite($stream, "SET FOREIGN_KEY_CHECKS = 1;\n");
            fwrite($stream, "PRAGMA foreign_keys = ON;\n");
        }
    }

    /**
     * @return list<string>
     */
    private function listTables(PDO $pdo, string $driver): array
    {
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $stmt = $pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"');
            if ($stmt === false) {
                $stmt = $pdo->query('SHOW TABLES');
            }
            if ($stmt === false) {
                return [];
            }

            $tables = [];
            while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
                if (isset($row[0]) && is_string($row[0])) {
                    $tables[] = $row[0];
                }
            }

            return $tables;
        }

        // SQLite (for tests / local sqlite environments)
        $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");
        if ($stmt === false) {
            return [];
        }

        $tables = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if (isset($row['name']) && is_string($row['name'])) {
                $tables[] = $row['name'];
            }
        }

        return $tables;
    }

    private function getCreateTableStatement(PDO $pdo, string $driver, string $tableName): ?string
    {
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $quoted = $this->quoteIdentifier($tableName);
            $stmt = $pdo->query("SHOW CREATE TABLE {$quoted}");
            if ($stmt === false) {
                return null;
            }
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            return is_array($row) && isset($row['Create Table']) && is_string($row['Create Table'])
                ? $row['Create Table']
                : null;
        }

        $stmt = $pdo->prepare("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = :name");
        $stmt->execute(['name' => $tableName]);
        $sql = $stmt->fetchColumn();

        return is_string($sql) && $sql !== '' ? $sql : null;
    }

    /**
     * Stream table rows in memory-safe chunks using LIMIT/OFFSET.
     *
     * @param  resource  $stream
     */
    private function dumpTableRows(PDO $pdo, $stream, string $tableName, string $quotedTable): void
    {
        $offset = 0;

        while (true) {
            $sql = sprintf('SELECT * FROM %s LIMIT %d OFFSET %d', $quotedTable, self::CHUNK_SIZE, $offset);
            $stmt = $pdo->query($sql);
            if ($stmt === false) {
                break;
            }

            /** @var list<array<string, mixed>> $batch */
            $batch = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($batch === []) {
                break;
            }

            $columns = array_keys($batch[0]);
            $columnList = implode(', ', array_map(fn (string $c): string => $this->quoteIdentifier($c), $columns));

            $valueTuples = [];
            foreach ($batch as $row) {
                $escapedValues = [];
                foreach ($columns as $col) {
                    $val = $row[$col] ?? null;
                    if ($val === null) {
                        $escapedValues[] = 'NULL';
                    } elseif (is_bool($val)) {
                        $escapedValues[] = $val ? '1' : '0';
                    } elseif (is_int($val) || is_float($val)) {
                        $escapedValues[] = (string) $val;
                    } else {
                        $quoted = $pdo->quote((string) $val);
                        $escapedValues[] = $quoted !== false ? $quoted : "'".str_replace("'", "''", (string) $val)."'";
                    }
                }
                $valueTuples[] = '('.implode(', ', $escapedValues).')';
            }

            fwrite(
                $stream,
                "INSERT INTO {$quotedTable} ({$columnList}) VALUES\n".implode(",\n", $valueTuples).";\n\n",
            );

            if (count($batch) < self::CHUNK_SIZE) {
                break;
            }

            $offset += self::CHUNK_SIZE;
        }
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`'.str_replace('`', '``', $identifier).'`';
    }
}
