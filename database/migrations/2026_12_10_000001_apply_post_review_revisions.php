<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A. Tabel baru: opening_balance_items
        Schema::create('opening_balance_items', function (Blueprint $table) {
            $table->id();
            $table->date('cutoff_date');
            $table->enum('status', ['draft', 'locked'])->default('draft');
            $table->enum('item_type', ['cash_bank', 'other_asset', 'inventory', 'payable', 'receivable']);
            $table->foreignId('account_id')->nullable()->constrained('accounts')->restrictOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->restrictOnDelete();
            $table->foreignId('product_batch_id')->nullable()->constrained('product_batches')->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->restrictOnDelete();
            $table->string('counterparty_name', 150)->nullable();
            $table->string('reference_number', 60)->nullable();
            $table->date('due_date')->nullable();
            $table->integer('qty')->nullable();
            $table->decimal('unit_cost', 18, 4)->nullable();
            $table->decimal('amount', 18, 2)->default(0);
            $table->decimal('paid_amount', 18, 2)->default(0);
            $table->foreignId('journal_id')->nullable()->constrained('journals')->restrictOnDelete();
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('locked_at')->nullable();
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'item_type']);
        });

        // B.1 product_units
        Schema::table('product_units', function (Blueprint $table) {
            $table->boolean('is_default_purchase')->default(false)->after('selling_price');
        });

        // B.2 product_batches
        Schema::table('product_batches', function (Blueprint $table) {
            $table->enum('source_type', ['goods_receipt', 'opening_balance', 'adjustment'])
                ->default('goods_receipt')
                ->after('product_id');
            $table->integer('quarantined_qty')->default(0)->after('remaining_qty');
        });

        DB::table('product_batches')
            ->whereNull('goods_receipt_id')
            ->update(['source_type' => 'opening_balance']);

        // B.3 purchase_returns
        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->foreignId('goods_receipt_id')
                ->nullable()
                ->after('purchase_order_id')
                ->constrained('goods_receipts')
                ->nullOnDelete();
            $table->enum('settlement_type', ['debt_cut', 'refund', 'replacement'])
                ->default('debt_cut')
                ->after('reason');
            $table->enum('status', ['completed', 'pending_replacement'])
                ->default('completed')
                ->after('settlement_type');
            $table->foreignId('refund_account_id')
                ->nullable()
                ->after('status')
                ->constrained('accounts')
                ->restrictOnDelete();
            $table->dateTime('resolved_at')->nullable()->after('refund_account_id');
            $table->foreignId('resolved_by')
                ->nullable()
                ->after('resolved_at')
                ->constrained('users')
                ->restrictOnDelete();
        });

        // B.4 purchase_return_items
        Schema::table('purchase_return_items', function (Blueprint $table) {
            $table->foreignId('product_batch_id')
                ->nullable()
                ->after('purchase_order_item_id')
                ->constrained('product_batches')
                ->restrictOnDelete();
            $table->foreignId('product_unit_id')
                ->nullable()
                ->after('product_batch_id')
                ->constrained('product_units')
                ->restrictOnDelete();
            $table->decimal('conversion_factor', 15, 4)->default(1)->after('product_unit_id');
            $table->integer('qty_base')->default(0)->after('qty');
        });

        // B.5 stock_movements
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->string('notes', 255)->nullable()->after('balance_hpp');
        });

        // B.6 journals
        Schema::table('journals', function (Blueprint $table) {
            $table->string('template_type', 50)->nullable()->after('description');
        });

        // B.7 Pastikan COA wajib (Piutang Usaha & Modal Pemilik) ada tanpa menimpa 1-1300 Persediaan
        $hasReceivable = DB::table('accounts')
            ->where('code', '1-1400')
            ->orWhere('name', 'Piutang Usaha')
            ->exists();

        if (! $hasReceivable) {
            DB::table('accounts')->insertOrIgnore([
                'code' => '1-1400',
                'name' => 'Piutang Usaha',
                'type' => 'asset',
                'normal_balance' => 'debit',
                'is_cash' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $hasCapital = DB::table('accounts')
            ->where('code', '3-1100')
            ->orWhereIn('name', ['Modal Pemilik', 'Modal Awal'])
            ->exists();

        if (! $hasCapital) {
            DB::table('accounts')->insertOrIgnore([
                'code' => '3-1100',
                'name' => 'Modal Pemilik',
                'type' => 'equity',
                'normal_balance' => 'credit',
                'is_cash' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('journals', function (Blueprint $table) {
            $table->dropColumn('template_type');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropColumn('notes');
        });

        Schema::table('purchase_return_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_unit_id');
            $table->dropConstrainedForeignId('product_batch_id');
            $table->dropColumn(['conversion_factor', 'qty_base']);
        });

        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->dropConstrainedForeignId('resolved_by');
            $table->dropConstrainedForeignId('refund_account_id');
            $table->dropConstrainedForeignId('goods_receipt_id');
            $table->dropColumn(['settlement_type', 'status', 'resolved_at']);
        });

        Schema::table('product_batches', function (Blueprint $table) {
            $table->dropColumn(['source_type', 'quarantined_qty']);
        });

        Schema::table('product_units', function (Blueprint $table) {
            $table->dropColumn('is_default_purchase');
        });

        Schema::dropIfExists('opening_balance_items');
    }
};

