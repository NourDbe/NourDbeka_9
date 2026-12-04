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
    Schema::create('job_postings', function (Blueprint $table) {
        $table->id();

        $table->foreignId('company_id')
            ->constrained()
            ->cascadeOnDelete();

        $table->string('title');
        $table->string('slug')->unique();

        $table->longText('description');
        $table->text('requirements')->nullable();

        $table->decimal('salary_min', 12, 2)->nullable();
        $table->decimal('salary_max', 12, 2)->nullable();
        $table->string('salary_currency', 3)->default('USD');

        $table->string('city')->nullable();
        $table->string('country')->default('Syria');

        $table->string('employment_type');
        $table->string('status')->default('draft');

        $table->date('application_deadline')->nullable();
        $table->timestamp('published_at')->nullable();

        $table->timestamps();
        $table->softDeletes();

        $table->index(['status', 'application_deadline']);
        $table->index(['city', 'employment_type']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_postings');
    }
};
