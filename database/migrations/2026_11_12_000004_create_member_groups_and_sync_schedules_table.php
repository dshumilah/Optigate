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
        // 1. Create member_groups table
        Schema::create('member_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('type')->default('student'); // 'student', 'staff', 'extra'
            $table->text('description')->nullable();
            $table->string('default_policy')->default('FEE_ENROLMENT_CHECK'); // 'FEE_ENROLMENT_CHECK', 'ALLOW_FREE', 'RESTRICTED_HOURS'
            $table->string('badge_color')->default('blue'); // 'blue', 'emerald', 'purple', 'amber', 'rose', 'indigo', 'cyan', 'slate'
            $table->timestamps();
        });

        // 2. Create erp_sync_schedules table
        Schema::create('erp_sync_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('cron_expression')->default('0 2 * * *');
            $table->string('frequency_preset')->default('nightly'); // 'every_15_min', 'hourly', 'nightly', 'twice_daily', 'custom'
            $table->boolean('auto_sync_enabled')->default(true);
            $table->boolean('sync_students')->default(true);
            $table->boolean('sync_staff')->default(true);
            $table->integer('default_page_size')->default(100);
            $table->timestamp('last_sync_at')->nullable();
            $table->string('last_sync_status')->default('IDLE'); // 'IDLE', 'RUNNING', 'SUCCESS', 'FAILED'
            $table->text('last_sync_summary')->nullable();
            $table->timestamps();
        });

        // 3. Extend erp_persons table with group and External API fields
        Schema::table('erp_persons', function (Blueprint $table) {
            $table->unsignedBigInteger('group_id')->nullable()->index()->after('category');
            $table->string('usercode')->nullable()->after('reg_no');
            $table->string('gender')->nullable()->after('last_name');
            $table->string('job_title')->nullable()->after('department');
            $table->string('job_category')->nullable()->after('job_title');
            $table->string('employment_category')->nullable()->after('job_category');
            $table->string('programme_name')->nullable()->after('course');
            $table->string('study_level')->nullable()->after('programme_name');
            $table->string('academic_year')->nullable()->after('study_level');
            $table->string('semester')->nullable()->after('academic_year');
            $table->string('campus')->nullable()->after('semester');
        });

        // 4. Seed initial default Member Groups
        $now = now();
        $studentGroupId = DB::table('member_groups')->insertGetId([
            'name' => 'Full-Time Diploma Students',
            'code' => 'GRP_STUD_DIPLOMA',
            'type' => 'student',
            'description' => 'Students undertaking full-time TVET and National Diploma programmes subject to fee clearance and active enrolment.',
            'default_policy' => 'FEE_ENROLMENT_CHECK',
            'badge_color' => 'blue',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('member_groups')->insert([
            [
                'name' => 'TVET Certificate Students',
                'code' => 'GRP_STUD_CERT',
                'type' => 'student',
                'description' => 'Artisan and Certificate modular learners subject to fee policy checks.',
                'default_policy' => 'FEE_ENROLMENT_CHECK',
                'badge_color' => 'cyan',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Undergraduate Degree Students',
                'code' => 'GRP_STUD_DEGREE',
                'type' => 'student',
                'description' => 'Degree and collaborative university programme scholars.',
                'default_policy' => 'FEE_ENROLMENT_CHECK',
                'badge_color' => 'indigo',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $staffGroupId = DB::table('member_groups')->insertGetId([
            'name' => 'Academic Teaching Staff',
            'code' => 'GRP_STAFF_TEACH',
            'type' => 'staff',
            'description' => 'Lecturers, instructors, tutors, and academic heads granted unrestricted faculty gate access.',
            'default_policy' => 'ALLOW_FREE',
            'badge_color' => 'emerald',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('member_groups')->insert([
            [
                'name' => 'Administrative & Support Staff',
                'code' => 'GRP_STAFF_ADMIN',
                'type' => 'staff',
                'description' => 'Finance, HR, Registry, Library, and ICT administrative personnel.',
                'default_policy' => 'ALLOW_FREE',
                'badge_color' => 'purple',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Executive & Management',
                'code' => 'GRP_STAFF_EXEC',
                'type' => 'staff',
                'description' => 'Principal, Deputy Principals, Council Members, and Directors.',
                'default_policy' => 'ALLOW_FREE',
                'badge_color' => 'rose',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Contractors & Service Vendors',
                'code' => 'GRP_EXTRA_CONTRACTOR',
                'type' => 'extra',
                'description' => 'Third-party catering, facilities, and maintenance contractors under restricted operational hours.',
                'default_policy' => 'RESTRICTED_HOURS',
                'badge_color' => 'amber',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Official Visitors & Guests',
                'code' => 'GRP_EXTRA_VISITOR',
                'type' => 'extra',
                'description' => 'General visitors, auditors, guest lecturers, and external invigilators.',
                'default_policy' => 'RESTRICTED_HOURS',
                'badge_color' => 'slate',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        // 5. Seed default erp_sync_schedules
        DB::table('erp_sync_schedules')->insert([
            'cron_expression' => '0 2 * * *',
            'frequency_preset' => 'nightly',
            'auto_sync_enabled' => true,
            'sync_students' => true,
            'sync_staff' => true,
            'default_page_size' => 100,
            'last_sync_at' => $now,
            'last_sync_status' => 'SUCCESS',
            'last_sync_summary' => 'Initial seed baseline synchronization completed successfully.',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // 6. Assign existing seeded persons to default groups
        DB::table('erp_persons')
            ->where('category', 'student')
            ->update(['group_id' => $studentGroupId]);

        DB::table('erp_persons')
            ->where('category', 'staff')
            ->update(['group_id' => $staffGroupId]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('erp_persons', function (Blueprint $table) {
            $table->dropColumn([
                'group_id',
                'usercode',
                'gender',
                'job_title',
                'job_category',
                'employment_category',
                'programme_name',
                'study_level',
                'academic_year',
                'semester',
                'campus',
            ]);
        });

        Schema::dropIfExists('erp_sync_schedules');
        Schema::dropIfExists('member_groups');
    }
};
