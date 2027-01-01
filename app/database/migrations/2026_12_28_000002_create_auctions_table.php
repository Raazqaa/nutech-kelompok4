<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auctions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 150);
            $table->text('description');
            $table->string('category', 50);
            $table->string('quantity', 80);
            $table->unsignedBigInteger('starting_price');
            $table->unsignedBigInteger('current_price');
            $table->unsignedBigInteger('min_increment')->default(1000);
            $table->timestamp('expires_at');
            $table->timestamp('ends_at');
            $table->string('status', 20)->default('open')->index();
            $table->foreignId('winner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auctions');
    }
};
