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
        Schema::create('answers', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->string('author');
            $table->longText('body');
            $table->dateTime('posted_at')->index();
            $table->boolean('accepted')->default(false);
            $table->unsignedInteger('upvote_count')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('answers');
    }
};
