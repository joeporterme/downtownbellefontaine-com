<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive only: a "Featured" flag so the team can pin listings to the top of
 * the directory and category pages. Every existing listing starts unfeatured.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('businesses', 'is_featured')) {
            return;
        }

        Schema::table('businesses', function (Blueprint $table) {
            $table->boolean('is_featured')->default(false)->after('status')->index();
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('businesses', 'is_featured')) {
            Schema::table('businesses', function (Blueprint $table) {
                $table->dropIndex(['is_featured']);
                $table->dropColumn('is_featured');
            });
        }
    }
};
