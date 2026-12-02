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
        Schema::table('user_location_histories', function (Blueprint $table) {

            $table->index(
                ['user_id', 'recorded_at'],
                'location_user_recorded_index'
            );

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_location_histories', function (Blueprint $table) {

            $table->dropIndex('location_user_recorded_index');

        });
    }
};
