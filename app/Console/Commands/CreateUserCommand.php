<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\CategoryService;
use App\Services\LedgerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateUserCommand extends Command
{
    protected $signature = 'app:user:create
        {--name= : 显示名称}
        {--username= : 登录用户名}
        {--password= : 登录密码（不建议在命令行中明文传入）}';

    protected $description = '创建一个本地账本用户并初始化默认账本与分类';

    public function handle(CategoryService $categoryService, LedgerService $ledgerService): int
    {
        $name     = $this->option('name') ?: $this->ask('显示名称');
        $username = $this->option('username') ?: $this->ask('登录用户名');
        $password = $this->option('password') ?: $this->secret('登录密码（至少 8 位）');

        $validator = Validator::make([
            'name'     => $name,
            'username' => $username,
            'password' => $password,
        ], [
            'name'     => ['required', 'string', 'max:80'],
            'username' => ['required', 'string', 'max:80', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
        ], [
            'username.unique'     => '该用户名已经存在。',
            'username.alpha_dash' => '用户名只能包含字母、数字、下划线和连字符。',
            'password.min'        => '密码至少需要 8 位。',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = User::create([
            'name'     => trim($name),
            'username' => trim($username),
            'password' => Hash::make($password),
        ]);

        $ledgerService->ensureDefaultLedger($user);
        $categoryService->createDefaultsFor($user);

        $this->info("用户 {$user->username} 已创建，并已初始化默认账本与分类。");

        return self::SUCCESS;
    }
}
