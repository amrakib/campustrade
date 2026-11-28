<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/* F21: public questions under a listing; the seller's one answer lives on the question's row. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listing_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asker_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->text('answer')->nullable();
            $table->timestampTz('answered_at')->nullable();
            $table->timestampsTz();

            $table->index(['listing_id', 'created_at']);
        });

        DB::statement('ALTER TABLE listing_questions ADD CONSTRAINT listing_questions_answer_has_time CHECK ((answer IS NULL) = (answered_at IS NULL))');
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_questions');
    }
};
