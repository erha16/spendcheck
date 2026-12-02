<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->foreignId('reimbursement_claim_id')->nullable()
                ->after('operational_advance_id')->constrained('reimbursement_claims')->restrictOnDelete();
            $table->uuid('reimbursement_payment_key')->nullable()->unique('transactions_reimbursement_payment_key_unique');
            $table->index(['reimbursement_claim_id', 'type', 'status'], 'transactions_reimbursement_type_status_idx');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_reimbursement_payout_fields_valid CHECK (type <> 'reimburse_pay' OR (reimbursement_claim_id IS NOT NULL AND reimbursement_payment_key IS NOT NULL AND operational_advance_id IS NULL AND payment_method_id IS NULL AND source_cash_account_id IS NOT NULL AND destination_cash_account_id IS NULL AND vendor_id IS NULL AND fund_source_id IS NULL AND status IN ('posted', 'reversed')))");
            DB::statement("ALTER TABLE cash_movements ADD CONSTRAINT movements_reimburse_pay_outflow_valid CHECK (kind <> 'reimburse_pay' OR (direction = 'out' AND transaction_id IS NOT NULL AND transfer_leg IS NULL))");
        }
    }

    public function down(): void
    {
        if (DB::table('transactions')->where('type', 'reimburse_pay')->exists()) {
            throw new RuntimeException('Pembayaran reimburse tersimpan; migrasi dukungan pembayaran tidak dapat dibatalkan tanpa mengubah histori.');
        }

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE cash_movements DROP CONSTRAINT movements_reimburse_pay_outflow_valid');
            DB::statement('ALTER TABLE transactions DROP CONSTRAINT transactions_reimbursement_payout_fields_valid');
        }

        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropIndex('transactions_reimbursement_type_status_idx');
            $table->dropUnique('transactions_reimbursement_payment_key_unique');
            $table->dropConstrainedForeignId('reimbursement_claim_id');
        });
    }
};
