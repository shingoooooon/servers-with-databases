<?php

namespace Commands\Programs;

use Commands\AbstractCommand;
use Commands\Argument;
use Database\MySQLWrapper;
use Helpers\Settings;

class DbWipe extends AbstractCommand
{
    protected static ?string $alias = 'db-wipe';

    public static function getArguments(): array
    {
        return [
            (new Argument('backup'))->description('Create DB backup.')->required(false)->allowAsShort(true),
        ];
    }

    public function execute(): int
    {
        $backup = $this->getArgumentValue('backup');

        if($backup){
            $this->log('Creating Backup...');

            if (!$this->createBackup()) {
                $this->log('Backup failed. Aborting wipe.');
                return 1;
            }

            $this->log('Backup created.');
        }

        $this->wipe();
        $this->log('DB wiping...');

        return 0;
    }

    private function wipe(): void
    {
        $db = new MySQLWrapper();
        $dbName = $db->getDatabaseName();

        $db->query('SET FOREIGN_KEY_CHECKS = 0');
        $result = $db->query("SHOW TABLES");
        while($row = $result->fetch_row()){
            $table = $row[0];
            $db->query("DROP TABLE IF EXISTS `{$table}`");
            $this->log("Dropped table: {$table}");
        }
        $db->query('SET FOREIGN_KEY_CHECKS = 1');
    }

    private function createBackup(): bool
    {
        $user = Settings::env('DATABASE_USER');
        $password = Settings::env('DATABASE_USER_PASSWORD');
        $dbName = Settings::env('DATABASE_NAME');

        $backupFile = sprintf('backup_%s_%s.sql', $dbName, date('Ymd_His'));
        $errFile = tempnam(sys_get_temp_dir(), 'mysqldump_err_');

        $command = sprintf(
            'MYSQL_PWD=%s mysqldump -u %s %s > %s 2> %s',
            escapeshellarg($password),
            escapeshellarg($user),
            escapeshellarg($dbName),
            escapeshellarg($backupFile),
            escapeshellarg($errFile)
        );

        exec($command, $output, $exitCode);

        if ($exitCode !== 0) {
            $errorMessage = file_get_contents($errFile);
            @unlink($errFile);
            @unlink($backupFile);
            $this->log("mysqldump failed: " . trim($errorMessage));
            return false;
        }

        @unlink($errFile);

        $this->log("Backup saved to: {$backupFile}");
        return true;
    }
}
