<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * F10: the buyer must be able to see their handover code again on the order page, which a hash can't give back.
 * The code is stored encrypted instead (Laravel's "encrypted" cast on Order), so it needs a text column.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->renameColumn('handover_code_hash', 'handover_code'));
        Schema::table('orders', fn (Blueprint $table) => $table->text('handover_code')->nullable()->comment('F10 one-time code, encrypted')->change());

        // Old rows hold bcrypt hashes the cast can't decrypt: clear them, and give orders already
        // waiting for handover a fresh code so their buyer can see one.
        DB::table('orders')->update(['handover_code' => null]);
        DB::table('orders')->where('status', 'confirmed')->pluck('id')->each(fn (int $id) => DB::table('orders')->where('id', $id)
            ->update(['handover_code' => Crypt::encryptString(str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT))]));
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->string('handover_code')->nullable()->comment('F10 one-time code, hashed')->change());
        Schema::table('orders', fn (Blueprint $table) => $table->renameColumn('handover_code', 'handover_code_hash'));
    }
};
