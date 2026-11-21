<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Each student's campus, worked out from their university email domain
 * (config campustrade.campus_domains). A short code such as "bracu", never a university name.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('campus', 20)->nullable()->after('email')->index();
        });

        // Fill it for the users who already exist.
        DB::table('users')->select('id', 'email')->orderBy('id')->chunkById(500, function ($users) {
            foreach ($users as $user) {
                DB::table('users')->where('id', $user->id)->update(['campus' => User::campusForEmail($user->email)]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('campus');
        });
    }
};
