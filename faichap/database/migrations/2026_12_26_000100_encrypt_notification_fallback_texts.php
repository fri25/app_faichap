<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/** Le texte de repli peut contenir un code de connexion : il est désormais chiffré. */
return new class extends Migration
{
    public function up(): void
    {
        $this->rewrite(fn (string $text) => Crypt::encryptString($text));
    }

    public function down(): void
    {
        $this->rewrite(fn (string $text) => Crypt::decryptString($text));
    }

    private function rewrite(callable $change): void
    {
        DB::table('notification_logs')->whereNotNull('fallback_text')->orderBy('id')
            ->each(fn (object $log) => DB::table('notification_logs')->where('id', $log->id)->update(['fallback_text' => $change($log->fallback_text)]));
    }
};
