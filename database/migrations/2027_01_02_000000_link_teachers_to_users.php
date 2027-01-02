<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu guru paling banyak punya satu akun masuk, dan sebaliknya.
        Schema::table('teachers', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->unique()->after('code')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('teachers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
