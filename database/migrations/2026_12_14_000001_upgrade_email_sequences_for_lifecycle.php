<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private string $table = 'invoicezy_email_sequences';

    public function up(): void
    {
        // Users: global email opt-out
        $usersTable = (new User)->getTable();
        if (! Schema::hasColumn($usersTable, 'email_unsubscribed_at')) {
            Schema::table($usersTable, function (Blueprint $t) {
                $t->timestamp('email_unsubscribed_at')->nullable();
            });
        }

        // BUG FIX: scheduled_at had "ON UPDATE CURRENT_TIMESTAMP", so every status
        // update silently rewrote it. Make it a plain nullable timestamp.
        DB::statement("ALTER TABLE `{$this->table}` MODIFY `scheduled_at` TIMESTAMP NULL DEFAULT NULL");

        Schema::table($this->table, function (Blueprint $t) {
            $t->unsignedTinyInteger('day_number')->nullable()->after('user_id'); // 1..30 since registration
            $t->string('stage', 10)->nullable()->after('type');                  // W, A, B, C
            $t->char('token', 40)->nullable()->after('stage');                   // tracking token
            $t->timestamp('opened_at')->nullable()->after('sent_at');
            $t->unsignedInteger('open_count')->default(0)->after('opened_at');
            $t->timestamp('clicked_at')->nullable()->after('open_count');
            $t->unsignedInteger('click_count')->default(0)->after('clicked_at');
        });

        // Old one-shot sequence is replaced: never send its leftover pending rows.
        DB::table($this->table)
            ->whereNull('day_number')
            ->where('status', 'pending')
            ->update([
                'status' => 'skipped',
                'error'  => 'Replaced by lifecycle system',
            ]);

        Schema::table($this->table, function (Blueprint $t) {
            $t->dropUnique('email_sequences_user_id_type_unique');
            // One email per user per day (this is what makes sending idempotent)
            $t->unique(['user_id', 'day_number'], 'email_seq_user_day_unique');
            $t->unique('token', 'email_seq_token_unique');
            $t->index(['user_id', 'stage', 'status'], 'email_seq_user_stage_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table($this->table, function (Blueprint $t) {
            $t->dropIndex('email_seq_user_stage_status_idx');
            $t->dropUnique('email_seq_token_unique');
            $t->dropUnique('email_seq_user_day_unique');
        });

        Schema::table($this->table, function (Blueprint $t) {
            $t->dropColumn(['day_number', 'stage', 'token', 'opened_at', 'open_count', 'clicked_at', 'click_count']);
            $t->unique(['user_id', 'type'], 'email_sequences_user_id_type_unique');
        });
    }
};
