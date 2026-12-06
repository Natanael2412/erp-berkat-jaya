<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_batches', function (Blueprint $table) {
            $table->enum('status', ['active', 'exhausted', 'written_off'])->default('active')->after('received_date');
            $table->dateTime('written_off_at')->nullable()->after('status');
            $table->foreignId('written_off_by')->nullable()->after('written_off_at')->constrained('users')->restrictOnDelete();
            $table->string('write_off_reason', 255)->nullable()->after('written_off_by');
        });

        DB::table('product_batches')->where('remaining_qty', '<=', 0)->update(['status' => 'exhausted']);
        DB::table('product_batches')->where('remaining_qty', '>', 0)->update(['status' => 'active']);

        Schema::table('product_batches', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->enum('type', ['opening', 'purchase', 'purchase_return', 'sale', 'sale_void', 'write_off'])->change();
        });

        Schema::table('accounts', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('is_cash');
        });

        DB::table('accounts')->insertOrIgnore([
            'code' => '5-1300',
            'name' => 'Beban Write-off Persediaan',
            'type' => 'expense',
            'normal_balance' => 'debit',
            'is_cash' => false,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('sales', function (Blueprint $table) {
            $table->string('payment_reference', 100)->nullable()->after('payment_method');
        });

        Schema::table('supplier_payments', function (Blueprint $table) {
            $table->string('proof_path', 255)->nullable()->after('account_id');
        });
    }

    public function down(): void
    {
        Schema::table('supplier_payments', function (Blueprint $table) {
            $table->dropColumn('proof_path');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn('payment_reference');
        });

        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });

        DB::table('stock_movements')->where('type', 'write_off')->delete();

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->enum('type', ['opening', 'purchase', 'purchase_return', 'sale', 'sale_void'])->change();
        });

        Schema::table('product_batches', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('received_date');
        });

        DB::table('product_batches')->where('status', 'active')->update(['is_active' => true]);
        DB::table('product_batches')->where('status', '!=', 'active')->update(['is_active' => false]);

        Schema::table('product_batches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('written_off_by');
            $table->dropColumn(['status', 'written_off_at', 'write_off_reason']);
        });
    }
};

