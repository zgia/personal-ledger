<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ledgers', function (Blueprint $table) {
            $table->string('default_currency', 3)->default('EUR');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->string('currency', 3)->default('EUR');
            $table->index(['ledger_id', 'currency', 'occurred_on']);
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['ledger_id', 'currency', 'occurred_on']);
            $table->dropColumn('currency');
        });

        Schema::table('ledgers', function (Blueprint $table) {
            $table->dropColumn('default_currency');
        });
    }
};
