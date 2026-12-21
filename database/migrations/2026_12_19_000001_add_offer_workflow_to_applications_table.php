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
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement(
                "ALTER TABLE applications MODIFY COLUMN status ENUM('pending', 'under_review', 'shortlisted', 'interviewed', 'offered', 'accepted', 'declined', 'rejected', 'withdrawn') NOT NULL DEFAULT 'pending'"
            );
        } elseif ($driver === 'sqlite') {
            Schema::table('applications', function (Blueprint $table) {
                $table->string('status', 32)->default('pending')->change();
            });
        }

        Schema::table('applications', function (Blueprint $table) {
            $table->decimal('offer_salary', 10, 2)->nullable()->after('company_notes');
            $table->date('offer_start_date')->nullable()->after('offer_salary');
            $table->date('offer_expires_at')->nullable()->after('offer_start_date');
            $table->text('offer_notes')->nullable()->after('offer_expires_at');
            $table->timestamp('offer_sent_at')->nullable()->after('offer_notes');
            $table->timestamp('offer_responded_at')->nullable()->after('offer_sent_at');
            $table->text('offer_decline_reason')->nullable()->after('offer_responded_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn([
                'offer_salary',
                'offer_start_date',
                'offer_expires_at',
                'offer_notes',
                'offer_sent_at',
                'offer_responded_at',
                'offer_decline_reason',
            ]);
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(
                "ALTER TABLE applications MODIFY COLUMN status ENUM('pending', 'under_review', 'shortlisted', 'interviewed', 'accepted', 'rejected', 'withdrawn') NOT NULL DEFAULT 'pending'"
            );
        }
    }
};
