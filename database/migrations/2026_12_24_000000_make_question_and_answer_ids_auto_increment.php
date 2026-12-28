<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->dropForeignKeys();

        DB::statement('ALTER TABLE `questions` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
        DB::statement('ALTER TABLE `answers` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');

        $this->addForeignKeys();
    }

    public function down(): void
    {
        $this->dropForeignKeys();

        DB::statement('ALTER TABLE `answers` MODIFY `id` BIGINT UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE `questions` MODIFY `id` BIGINT UNSIGNED NOT NULL');

        $this->addForeignKeys();
    }

    private function dropForeignKeys(): void
    {
        Schema::table('answers', function (Blueprint $table): void {
            $table->dropForeign(['question_id']);
        });

        Schema::table('question_tag', function (Blueprint $table): void {
            $table->dropForeign(['question_id']);
        });
    }

    private function addForeignKeys(): void
    {
        Schema::table('answers', function (Blueprint $table): void {
            $table->foreign('question_id')->references('id')->on('questions')->cascadeOnDelete();
        });

        Schema::table('question_tag', function (Blueprint $table): void {
            $table->foreign('question_id')->references('id')->on('questions')->cascadeOnDelete();
        });
    }
};
