<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The waiting list before launch (owner, 2026-12-12): the name and mobile of people who want an SMS when Hutana starts
 * selling, one row per mobile, where they joined (cart or /waitlist), the signed-in customer when there is one, the IP
 * for abuse, and when they were sent the launch SMS.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waitlist_entries', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('name', 80);
            $table->string('mobile', 11)->unique();
            $table->string('source', 16);
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waitlist_entries');
    }
};
