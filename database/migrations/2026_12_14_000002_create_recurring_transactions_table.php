<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->enum('type', ['income', 'expense']);
            $table->decimal('amount', 15, 2);
            $table->string('description', 255)->nullable();
            $table->enum('payment_method', ['cash', 'bank_transfer', 'debit_card', 'credit_card', 'e_wallet', 'other']);
            $table->enum('frequency', ['weekly', 'monthly', 'yearly']);
            $table->date('start_date');   // also the anchor: day of week, day of month, date of year
            $table->date('next_date');    // the next occurrence that hasn't been recorded yet
            $table->date('end_date')->nullable();
            $table->boolean('active')->default(true); // false = paused
            $table->timestamps();

            $table->index(['user_id', 'active', 'next_date']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('recurring_transaction_id')->nullable()->after('category_id')
                ->constrained()->nullOnDelete();
            // One transaction per rule per date: running the rule twice never duplicates.
            $table->unique(['recurring_transaction_id', 'transaction_date']);
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique(['recurring_transaction_id', 'transaction_date']);
            $table->dropConstrainedForeignId('recurring_transaction_id');
        });
        Schema::dropIfExists('recurring_transactions');
    }
};
