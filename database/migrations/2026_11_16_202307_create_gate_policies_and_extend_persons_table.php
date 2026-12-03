<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Create gate_policies table
        if (!Schema::hasTable('gate_policies')) {
            Schema::create('gate_policies', function (Blueprint $table) {
                $table->id();
                $table->string('name')->default('Default Gate Access Policy');
                $table->boolean('is_active')->default(true);
                $table->json('class_types')->nullable();
                $table->string('class_status')->default('ACTIVE'); // ACTIVE, ALL, SUSPENDED, DEFERRED
                $table->string('student_type')->default('ALL'); // ALL, REGULAR, EVENING, PART_TIME, DISTANCE
                $table->string('residence_type')->default('ALL'); // ALL, BOARDER, COMMUTER
                $table->string('fee_policy_source')->default('ERP'); // ERP, OPTIGATE
                $table->string('policy_type')->default('STUDENT_REPORTING'); // STUDENT_REPORTING, FEE_CLEARANCE, COMPREHENSIVE
                $table->decimal('balance_threshold', 12, 2)->default(0.00);
                $table->boolean('require_student_reported')->default(true);
                $table->integer('grace_days')->default(7);
                $table->timestamps();
            });
        }

        // 2. Extend erp_persons table with policy-specific attributes
        Schema::table('erp_persons', function (Blueprint $table) {
            if (!Schema::hasColumn('erp_persons', 'is_reported')) {
                $table->boolean('is_reported')->default(true)->after('enrolment_status');
            }
            if (!Schema::hasColumn('erp_persons', 'student_type')) {
                $table->string('student_type')->default('REGULAR')->after('is_reported');
            }
            if (!Schema::hasColumn('erp_persons', 'residence_type')) {
                $table->string('residence_type')->default('COMMUTER')->after('student_type'); // COMMUTER or BOARDER
            }
            if (!Schema::hasColumn('erp_persons', 'class_code')) {
                $table->string('class_code')->nullable()->after('residence_type');
            }
        });

        // 3. Seed default gate policy matching the UI configuration
        $defaultClasses = [
            'Regular Students Sep 2026',
            'Regular Students May 2026',
            'Regular May 2026',
            'Regular Students Jan 2026',
            'Regular Students Sep 2025',
            'Regular Students May 2025',
            'Regular Students Jan 2025',
            'Regular Students Sep 2024',
            'Regular Students May 2024',
            'Regular Students Sep 2023',
        ];

        DB::table('gate_policies')->updateOrInsert(
            ['id' => 1],
            [
                'name' => 'Default Institutional Policy',
                'is_active' => true,
                'class_types' => json_encode($defaultClasses),
                'class_status' => 'ACTIVE',
                'student_type' => 'ALL',
                'residence_type' => 'ALL',
                'fee_policy_source' => 'ERP',
                'policy_type' => 'STUDENT_REPORTING',
                'balance_threshold' => 0.00,
                'require_student_reported' => true,
                'grace_days' => 7,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('gate_policies');

        Schema::table('erp_persons', function (Blueprint $table) {
            $table->dropColumn(['is_reported', 'student_type', 'residence_type', 'class_code']);
        });
    }
};
