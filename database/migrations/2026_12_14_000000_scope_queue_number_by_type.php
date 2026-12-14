<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['queue_date', 'queue_number']);
            $table->unique(['queue_date', 'type', 'queue_number']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['queue_date', 'type', 'queue_number']);
            $table->unique(['queue_date', 'queue_number']);
        });
    }
};
