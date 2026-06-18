<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('auctions', function (Blueprint $table) {
            $table->decimal('bid_increment', 12, 2)->default(10000)->after('starting_price');
            $table->timestamp('start_time')->nullable()->after('bid_increment');
        });

        DB::statement("ALTER TABLE auctions MODIFY COLUMN status ENUM('scheduled','active','ended') DEFAULT 'active'");
    }

    public function down(): void
    {
        Schema::table('auctions', function (Blueprint $table) {
            $table->dropColumn(['bid_increment', 'start_time']);
        });

        DB::statement("ALTER TABLE auctions MODIFY COLUMN status ENUM('active','closed') DEFAULT 'active'");
    }
};
