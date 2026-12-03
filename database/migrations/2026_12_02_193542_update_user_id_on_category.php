<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable();
        });

        $fallbackUserId = DB::table('users')->orderBy('id')->value('id');

        foreach (DB::table('categories')->whereNull('user_id')->pluck('id') as $categoryId) {
            $ownerId = DB::table('budgets')
                ->where('category_id', $categoryId)
                ->whereNotNull('user_id')
                ->orderBy('user_id')
                ->value('user_id') ?? $fallbackUserId;

            if ($ownerId !== null) {
                DB::table('categories')->where('id', $categoryId)->update(['user_id' => $ownerId]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('user_id');
        });
    }
};
