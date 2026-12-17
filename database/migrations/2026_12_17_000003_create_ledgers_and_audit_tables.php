<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledgers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'is_default']);
        });

        Schema::create('ledger_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20)->default('viewer');
            $table->timestamps();

            $table->unique(['ledger_id', 'user_id']);
            $table->index(['user_id', 'ledger_id']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 30);
            $table->string('auditable_type');
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->timestamps();

            $table->index(['ledger_id', 'created_at']);
            $table->index(['auditable_type', 'auditable_id']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('current_ledger_id')->nullable()->index();
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->unsignedBigInteger('ledger_id')->nullable()->index();
            $table->softDeletes();
            $table->dropUnique(['user_id', 'name']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('ledger_id')->nullable()->index();
            $table->softDeletes();
        });

        DB::table('users')->orderBy('id')->chunkById(100, function ($users): void {
            foreach ($users as $user) {
                $ledgerId = DB::table('ledgers')->insertGetId([
                    'user_id'    => $user->id,
                    'name'       => '默认账本',
                    'is_default' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('users')->where('id', $user->id)->update([
                    'current_ledger_id' => $ledgerId,
                ]);

                DB::table('categories')->where('user_id', $user->id)->update([
                    'ledger_id' => $ledgerId,
                ]);

                DB::table('transactions')->where('user_id', $user->id)->update([
                    'ledger_id' => $ledgerId,
                ]);
            }
        });

        DB::statement('CREATE UNIQUE INDEX categories_ledger_name_active_unique ON categories (ledger_id, name) WHERE deleted_at IS NULL');

        Schema::table('categories', function (Blueprint $table) {
            $table->index(['ledger_id', 'sort']);
            $table->index(['ledger_id', 'is_active']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->index(['ledger_id', 'occurred_on']);
            $table->index(['ledger_id', 'category_id']);
            $table->index(['ledger_id', 'project']);
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['ledger_id', 'project']);
            $table->dropIndex(['ledger_id', 'category_id']);
            $table->dropIndex(['ledger_id', 'occurred_on']);
            $table->dropIndex(['ledger_id']);
            $table->dropSoftDeletes();
            $table->dropColumn('ledger_id');
        });

        DB::statement('DROP INDEX IF EXISTS categories_ledger_name_active_unique');

        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex(['ledger_id', 'is_active']);
            $table->dropIndex(['ledger_id', 'sort']);
            $table->dropIndex(['ledger_id']);
            $table->dropSoftDeletes();
            $table->dropColumn('ledger_id');
            $table->unique(['user_id', 'name']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['current_ledger_id']);
            $table->dropColumn('current_ledger_id');
        });

        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('ledger_members');
        Schema::dropIfExists('ledgers');
    }
};
