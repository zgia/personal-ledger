<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'app:backup {--path= : 备份目录，默认 storage/app/backups}';

    protected $description = '使用 SQLite VACUUM INTO 创建一致性数据库备份';

    public function handle(): int
    {
        $connection = config('database.default');

        if ($connection !== 'sqlite') {
            $this->error('当前仅支持 SQLite 数据库备份。');

            return self::FAILURE;
        }

        $databasePath = config('database.connections.sqlite.database');

        if (! $databasePath || ! File::exists($databasePath)) {
            $this->error('找不到 SQLite 数据库文件。');

            return self::FAILURE;
        }

        $directory = $this->option('path') ?: storage_path('app/backups');
        File::ensureDirectoryExists($directory);
        $target = rtrim($directory, '/').'/personal-ledger-'.now()->format('Ymd-His').'.sqlite';

        $escapedTarget = str_replace("'", "''", $target);

        try {
            DB::statement("VACUUM INTO '{$escapedTarget}'");
        } catch (\Throwable $exception) {
            $this->error('备份失败：'.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info('数据库已备份到：'.$target);

        return self::SUCCESS;
    }
}
