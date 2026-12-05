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
    Schema::table('users', function (Blueprint $table) {
        $table->string('role')->default('candidate');

        $table->foreignId('company_id')
            ->nullable()
            ->constrained()
            ->nullOnDelete();

        $table->index(['role', 'company_id']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->dropIndex(['role', 'company_id']);
        $table->dropConstrainedForeignId('company_id');
        $table->dropColumn('role');
    });
}
};
