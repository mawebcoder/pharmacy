<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The prices table (owner, 2026-12-17): a SKU's price record holds its selling price and its compare-at (box) price,
 * the discount between them as a generated column (compare_at_price − price, never written), plus the haraj price; a
 * change writes a new record and the latest one is the live price. Suppliers and commission are no longer part of a
 * price: the supplier and what we paid are set on the purchase document, which records the commission.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('variant_prices', function (Blueprint $table): void {
            $table->dropForeign(['provider_id']);
            $table->dropColumn(['provider_id', 'provider_cost', 'provider_choice', 'commission_percent', 'commission_source', 'is_near_expiry', 'expiry_date']);
            $table->renameColumn('official_price', 'compare_at_price');
        });

        Schema::table('variant_prices', function (Blueprint $table): void {
            $table->bigInteger('discount')->nullable()->virtualAs('CAST(compare_at_price AS SIGNED) - CAST(price AS SIGNED)')->after('price');
        });
    }

    public function down(): void
    {
        Schema::table('variant_prices', function (Blueprint $table): void {
            $table->dropColumn('discount');
            $table->renameColumn('compare_at_price', 'official_price');
        });

        Schema::table('variant_prices', function (Blueprint $table): void {
            $table->unsignedBigInteger('provider_id')->nullable()->after('official_price');
            $table->unsignedBigInteger('provider_cost')->nullable()->after('provider_id');
            $table->string('provider_choice', 24)->nullable()->after('provider_cost');
            $table->decimal('commission_percent', 5, 2)->nullable()->after('provider_choice');
            $table->string('commission_source', 24)->nullable()->after('commission_percent');
            $table->boolean('is_near_expiry')->default(false)->after('sale_price');
            $table->date('expiry_date')->nullable()->after('is_near_expiry');
            $table->foreign('provider_id')->references('id')->on('providers')->nullOnDelete();
        });
    }
};
