<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets a strategy sub-field carry an icon the way a field does: `icon` holds the picked name
 * (`mdi:rocket-launch`) and `icon_path` its SVG path, so the strategy pages draw it beside the
 * sub-field's label without loading the icon set.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('genie_version_field_sub_fields', function (Blueprint $table) {
            $table->text('icon_path')->nullable()->after('icon');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('genie_version_field_sub_fields', function (Blueprint $table) {
            $table->dropColumn('icon_path');
        });
    }
};
