<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel Periode Akuntansi / Closing Bulanan
        Schema::create('accounting_periods', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id');
            $table->integer('period_year');
            $table->integer('period_month');
            $table->enum('status', ['OPEN', 'CLOSED'])->default('OPEN');
            $table->timestamp('closed_at')->nullable();
            $table->unsignedBigInteger('closed_by')->nullable();
            $table->timestamps();

            $table->unique(['branch_id', 'period_year', 'period_month'], 'branch_period_unique');
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
            $table->foreign('closed_by')->references('id')->on('users')->nullOnDelete();
        });

        // 2. Tabel Header Jurnal
        Schema::create('journals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id');
            $table->string('voucher_no', 50)->unique(); // Misal: JRN-TU-261013-0001
            $table->date('transaction_date');
            $table->enum('source_type', ['POS', 'INVENTORY', 'EXPENSE', 'MANUAL', 'CLOSING'])->default('MANUAL');
            $table->string('reference_no', 50)->nullable()->index(); // Ref: No Nota, No SP, No GR, dll
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });

        // 3. Tabel Detail Entri Debit & Kredit
        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('journal_id');
            $table->unsignedBigInteger('account_id'); // Relasi ke chart_of_accounts
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);
            $table->string('memo', 255)->nullable();
            $table->timestamps();

            $table->foreign('journal_id')->references('id')->on('journals')->onDelete('cascade');
            $table->foreign('account_id')->references('id')->on('chart_of_accounts')->onDelete('cascade');
            $table->index(['journal_id', 'account_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('journals');
        Schema::dropIfExists('accounting_periods');
    }
};