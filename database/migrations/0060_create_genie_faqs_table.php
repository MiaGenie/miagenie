<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FAQs (translatable question and answer), the categories they belong to and the pages
 * (`App\Enums\GeniePage` values) whose quick help lists them. A FAQ without categories is listed
 * under "General"; one without pages is only on the FAQs page.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('genie_faqs', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->json('question');
            $table->json('answer');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('genie_faq_category', function (Blueprint $table) {
            $table->foreignId('faq_id')->constrained('genie_faqs')->cascadeOnDelete();
            $table->foreignId('faq_category_id')->constrained('genie_faq_categories')->cascadeOnDelete();

            $table->primary(['faq_id', 'faq_category_id']);
        });

        Schema::create('genie_faq_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faq_id')->constrained('genie_faqs')->cascadeOnDelete();
            $table->string('page');

            $table->unique(['faq_id', 'page']);
            $table->index('page');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('genie_faq_pages');
        Schema::dropIfExists('genie_faq_category');
        Schema::dropIfExists('genie_faqs');
    }
};
