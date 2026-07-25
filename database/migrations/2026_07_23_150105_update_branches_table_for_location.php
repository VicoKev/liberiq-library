<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn(['city', 'phone']);
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->foreignUuid('quartier_id')->after('address')->constrained()->restrictOnDelete();
            $table->decimal('latitude', 10, 7)->after('quartier_id');
            $table->decimal('longitude', 10, 7)->after('latitude');
            $table->string('phone')->after('longitude');
        });
    }

    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('quartier_id');
            $table->dropColumn(['latitude', 'longitude', 'phone']);
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->string('city')->nullable();
            $table->string('phone')->nullable();
        });
    }
};
