<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('occurred_on');
            $table->string('project', 120);
            $table->unsignedBigInteger('amount');
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->text('remark')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'occurred_on']);
            $table->index(['user_id', 'category_id']);
            $table->index(['user_id', 'project']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
