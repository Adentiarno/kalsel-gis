<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void {
        Schema::table('spots', function (Blueprint $table) {
            if (!Schema::hasColumn('spots','description')) {
                $table->text('description')->nullable()->after('slug');
            }
        });
    }

    public function down(): void {
        Schema::table('spots', function (Blueprint $table) {
            if (Schema::hasColumn('spots','description')) {
                $table->dropColumn('description');
            }
        });
    }
};
