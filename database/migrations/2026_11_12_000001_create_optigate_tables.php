<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. ERP Persons (Students, Staff, Contractors, Visitors)
        Schema::create('erp_persons', function (Blueprint $table) {
            $table->id();
            $table->string('reg_no')->unique()->comment('Admission or Staff payroll number');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('national_id')->nullable();
            $table->string('category')->default('student'); // student, staff, contractor, visitor
            $table->string('department')->nullable();
            $table->string('course')->nullable();
            $table->string('enrolment_status')->default('ACTIVE'); // ACTIVE, INACTIVE, SUSPENDED, DEFERRED
            $table->decimal('fee_balance', 12, 2)->default(0.00);
            $table->decimal('allowed_balance', 12, 2)->default(0.00);
            $table->boolean('has_hold')->default(false);
            $table->string('hold_reason')->nullable();
            $table->date('due_date')->nullable();
            $table->string('card_no')->nullable();
            $table->boolean('biometric_enrolled')->default(false);
            $table->timestamp('biometric_enrolled_at')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
        });

        // 2. Access Settings
        Schema::create('access_settings', function (Blueprint $table) {
            $table->id();
            $table->string('stack_type')->default('zkbio'); // zkbio, biotime, standalone_push, standalone_sdk, fake
            $table->string('base_url')->nullable();
            $table->string('auth_type')->default('token'); // token, jwt, none
            $table->text('credentials_enc')->nullable();
            $table->string('allowed_level')->default('ACTIVE-GATE');
            $table->json('devices')->nullable(); // list of ip:port
            $table->string('sync_mode')->default('both'); // event, nightly, both
            $table->string('nightly_time')->default('02:00');
            $table->boolean('dry_run')->default(true);
            $table->integer('max_blocks_per_run')->default(50); // safety brake
            $table->integer('grace_days')->default(7);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        // 3. Access Person Map (Sync mapping between ERP person and ZKTeco entity)
        Schema::create('access_person_map', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('erp_person_id')->index();
            $table->string('zk_person_id')->index();
            $table->string('stack_type')->default('zkbio');
            $table->string('last_state')->default('UNKNOWN'); // ALLOWED, BLOCKED, UNKNOWN
            $table->timestamp('last_synced_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->foreign('erp_person_id')->references('id')->on('erp_persons')->onDelete('cascade');
        });

        // 4. Access Devices (Gate Turnstiles, Controllers)
        Schema::create('access_device', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('ip')->nullable();
            $table->integer('port')->default(4370);
            $table->string('serial_no')->unique()->nullable();
            $table->string('stack_type')->default('zkbio');
            $table->string('site')->default('Main Gate');
            $table->string('direction')->default('BOTH'); // IN, OUT, BOTH
            $table->timestamp('last_seen')->nullable();
            $table->string('status')->default('ONLINE'); // ONLINE, OFFLINE, MAINTENANCE
            $table->timestamps();
        });

        // 5. Access Decision Log (Policy Engine Decisions)
        Schema::create('access_decision', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('erp_person_id')->index();
            $table->string('decision'); // ALLOW, BLOCK
            $table->string('reason_code'); // FEE_BALANCE, ENROLMENT_INACTIVE, HOLD, OVERRIDE, OK
            $table->string('source')->default('POLICY_ENGINE'); // POLICY_ENGINE, NIGHTLY_SYNC, EVENT_HOOK, MANUAL_RECONCILE
            $table->text('details')->nullable();
            $table->timestamp('decided_at');
            $table->timestamps();

            $table->foreign('erp_person_id')->references('id')->on('erp_persons')->onDelete('cascade');
        });

        // 6. Access Overrides (Gate Officer / Finance Overrides)
        Schema::create('access_override', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('erp_person_id')->index();
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->text('reason');
            $table->dateTime('valid_from');
            $table->dateTime('valid_to');
            $table->string('status')->default('PENDING'); // PENDING, APPROVED, REJECTED, EXPIRED
            $table->text('approval_notes')->nullable();
            $table->timestamps();

            $table->foreign('erp_person_id')->references('id')->on('erp_persons')->onDelete('cascade');
            $table->foreign('requested_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();
        });

        // 7. Command Queue (for Push ADMS & SDK / device retries)
        Schema::create('access_command_queue', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('device_id')->nullable();
            $table->string('command');
            $table->json('payload')->nullable();
            $table->string('status')->default('QUEUED'); // QUEUED, SENT, SUCCESS, FAILED
            $table->integer('attempts')->default(0);
            $table->timestamp('last_attempt_at')->nullable();
            $table->text('response_log')->nullable();
            $table->timestamps();
        });

        // 8. Access Transactions (Turnstile Swipes / Taps)
        Schema::create('access_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('erp_person_id')->nullable()->index();
            $table->unsignedBigInteger('device_id')->nullable()->index();
            $table->timestamp('event_time')->useCurrent();
            $table->string('direction')->default('IN'); // IN, OUT
            $table->string('result')->default('GRANTED'); // GRANTED, DENIED
            $table->string('verify_type')->default('FINGERPRINT'); // FINGERPRINT, CARD, FACE, PASSWORD
            $table->string('reason')->nullable();
            $table->json('raw')->nullable();
            $table->timestamps();
        });

        // 9. Access Audit Log
        Schema::create('access_audit_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name')->nullable();
            $table->string('action');
            $table->string('target')->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->string('ip')->nullable();
            $table->timestamps();
        });

        // 10. Help Desk / Support Requests
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_no')->unique();
            $table->unsignedBigInteger('erp_person_id')->nullable();
            $table->string('name');
            $table->string('reg_no')->nullable();
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('category')->default('denied_entry'); // denied_entry, fee_clearance, fingerprint_issue, other
            $table->string('subject');
            $table->text('description');
            $table->string('status')->default('OPEN'); // OPEN, IN_PROGRESS, RESOLVED, CLOSED
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('access_audit_log');
        Schema::dropIfExists('access_transaction');
        Schema::dropIfExists('access_command_queue');
        Schema::dropIfExists('access_override');
        Schema::dropIfExists('access_decision');
        Schema::dropIfExists('access_device');
        Schema::dropIfExists('access_person_map');
        Schema::dropIfExists('access_settings');
        Schema::dropIfExists('erp_persons');
    }
};
