<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_checkins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('checkin_date');
            $table->integer('streak_day')->default(1)->comment('Hari ke-1 s/d ke-7');
            $table->enum('reward_type', ['balance', 'voucher'])->default('balance');
            $table->decimal('reward_amount', 12, 2)->default(0);
            $table->foreignId('voucher_id')->nullable()->constrained('merchant_vouchers')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'checkin_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_checkins');
    }
};
