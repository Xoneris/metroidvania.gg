<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('managed_ad_daily_stats', function (Blueprint $table) {
            $table->id();
            // No foreign key, so the numbers stay when an ad is deleted.
            $table->unsignedBigInteger('managed_ad_id');
            $table->date('date');
            $table->string('page_type');
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('clicks')->default(0);

            $table->unique(['managed_ad_id', 'date', 'page_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('managed_ad_daily_stats');
    }
};
