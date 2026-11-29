<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pre_reg_campaigns') && !Schema::hasColumn('pre_reg_campaigns', 'theme')) {
            Schema::table('pre_reg_campaigns', function (Blueprint $table) {
                $table->string('theme', 60)->default('default')->after('registration_mode');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pre_reg_campaigns') && Schema::hasColumn('pre_reg_campaigns', 'theme')) {
            Schema::table('pre_reg_campaigns', function (Blueprint $table) {
                $table->dropColumn('theme');
            });
        }
    }
};
