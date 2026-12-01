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
        Schema::table('attachments', function (Blueprint $table) {
            $table->unsignedInteger('no_of_copies')->default(1)->after('filetype');
            $table->boolean('is_color_print')->default(false)->after('no_of_copies');
            $table->string('printed_pages', 30)->default('all')->after('is_color_print');
            $table->string('specific_pages')->nullable()->after('printed_pages');
            $table->unsignedInteger('total_pages')->default(1)->after('specific_pages');
            $table->decimal('total_cost', 8, 2)->nullable()->after('total_pages');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attachments', function (Blueprint $table) {
            $table->dropColumn([
                'no_of_copies',
                'is_color_print',
                'printed_pages',
                'specific_pages',
                'total_pages',
                'total_cost',
            ]);
        });
    }
};
