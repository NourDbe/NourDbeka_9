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
    Schema::create('job_applications', function (Blueprint $table) {
        $table->id();

        $table->foreignId('job_posting_id')
            ->constrained()
            ->cascadeOnDelete();

        $table->foreignId('candidate_profile_id')
            ->constrained()
            ->cascadeOnDelete();

        $table->string('status')->default('submitted');

        $table->text('cover_letter')->nullable();

        $table->timestamp('applied_at')->useCurrent();

        $table->timestamps();

        $table->unique([
            'job_posting_id',
            'candidate_profile_id'
        ]);

        $table->index(['status', 'applied_at']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_applications');
    }
};
