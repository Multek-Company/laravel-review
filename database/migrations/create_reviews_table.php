<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->morphs('reviewable');
            $table->nullableMorphs('author');
            $table->string('title')->nullable();
            $table->text('body')->nullable();
            $table->decimal('rating', 3, 1)->unsigned();
            $table->string('status', 20)->default('approved');
            $table->text('reply')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index('rating');
            $table->index('status');
            $table->index(['reviewable_type', 'reviewable_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
