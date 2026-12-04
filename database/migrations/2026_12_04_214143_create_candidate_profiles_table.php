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
    Schema::create('candidate_profiles', function (Blueprint $table) {
        $table->id();

        $table->foreignId('user_id')
            ->unique()
            ->constrained()
            ->cascadeOnDelete();

        $table->string('headline')->nullable();
        $table->text('bio')->nullable();

        $table->unsignedTinyInteger('years_of_experience')
            ->default(0);

        $table->string('education')->nullable();
        $table->string('city')->nullable();
        $table->string('country')->default('Syria');

        $table->string('portfolio_url')->nullable();
        $table->string('linkedin_url')->nullable();

        $table->timestamps();
        $table->softDeletes();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('candidate_profiles');
    }
};
