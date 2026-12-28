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
        Schema::create('questions', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('author');
            $table->string('title');
            $table->longText('description');
            $table->dateTime('posted_at')->index();
            $table->unsignedInteger('view_count')->default(0);
            $table->unsignedInteger('subscribers_count')->default(0);
            $table->string('complexity', 16);
            $table->unsignedInteger('complexity_votes')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
