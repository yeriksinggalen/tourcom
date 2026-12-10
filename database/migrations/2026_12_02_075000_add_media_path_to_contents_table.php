<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contents', function (Blueprint $t): void {
            $t->string('media_path')->nullable()->after('cta');
        });
    }

    public function down(): void
    {
        Schema::table('contents', function (Blueprint $t): void {
            $t->dropColumn('media_path');
        });
    }
};
