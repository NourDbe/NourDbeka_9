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
    Schema::create('attachments', function (Blueprint $table) {
        $table->id();

        $table->morphs('attachable');

        $table->foreignId('uploaded_by')
            ->nullable()
            ->constrained('users')
            ->nullOnDelete();

        $table->string('original_name');
        $table->string('file_name')->unique();
        $table->string('disk')->default('private');
        $table->string('path');
        $table->string('mime_type');
        $table->unsignedBigInteger('size');

        $table->timestamps();

        $table->index(['mime_type', 'created_at']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
{
    Schema::dropIfExists('attachments');
}
};
