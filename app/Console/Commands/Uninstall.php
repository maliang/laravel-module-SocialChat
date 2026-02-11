<?php

namespace Modules\SocialChat\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class Uninstall extends Command
{
    protected $signature = 'socialchat:uninstall {--force : 强制执行}';
    protected $description = '卸载 SocialChat 模块';

    protected array $tables = [
        'sc_group_requests',
        'sc_group_members',
        'sc_groups',
        'sc_friend_requests',
        'sc_friendships',
    ];

    public function handle(): int
    {
        $this->warn('Uninstalling SocialChat module...');

        if (!$this->option('force') && !$this->confirm('This will delete all social chat data. Continue?')) {
            return self::SUCCESS;
        }

        Schema::disableForeignKeyConstraints();
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::drop($table);
                $this->line("  Dropped: {$table}");
            }
        }
        Schema::enableForeignKeyConstraints();

        $this->info('SocialChat module uninstalled successfully!');
        return self::SUCCESS;
    }
}
