<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Welcome modals (translatable title and content), at most one per page
 * (`App\Enums\GeniePage` values), and which users have already seen or dismissed each one.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('genie_welcome_modals', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->json('title');
            $table->json('content');
            $table->string('page')->unique();
            $table->timestamps();
        });

        Schema::create('genie_welcome_modal_views', function (Blueprint $table) {
            $table->foreignId('welcome_modal_id')->constrained('genie_welcome_modals')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('viewed_at')->nullable();

            $table->primary(['welcome_modal_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('genie_welcome_modal_views');
        Schema::dropIfExists('genie_welcome_modals');
    }
};
