<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "Last looked at" times, used for the sidebar notification badges.
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('orders_seen_at')->nullable()->after('is_active');
            $table->timestamp('payments_seen_at')->nullable()->after('orders_seen_at');
        });

        DB::table('users')->update(['orders_seen_at' => now(), 'payments_seen_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['orders_seen_at', 'payments_seen_at']);
        });
    }
};
