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
        if (!Schema::hasTable('gate_visitors')) {
            Schema::create('gate_visitors', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('id_number');
                $table->string('phone');
                $table->string('organization')->nullable();
                $table->string('host_name')->nullable();
                $table->string('purpose')->nullable();
                $table->string('gate_allowed')->default('Main Gate');
                $table->string('pass_code')->unique();
                $table->timestamp('valid_until');
                $table->string('status')->default('CHECKED_IN'); // CHECKED_IN, CHECKED_OUT, EXPIRED
                $table->timestamp('check_in_at')->nullable();
                $table->timestamp('check_out_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('gate_incidents')) {
            Schema::create('gate_incidents', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('incident_type')->default('TAILGATING');
                $table->string('severity')->default('MEDIUM'); // LOW, MEDIUM, HIGH, CRITICAL
                $table->unsignedBigInteger('gate_device_id')->nullable();
                $table->string('gate_name')->nullable();
                $table->string('reg_no')->nullable();
                $table->string('reported_by')->nullable();
                $table->text('description')->nullable();
                $table->string('status')->default('OPEN'); // OPEN, INVESTIGATING, RESOLVED
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('gate_incidents');
        Schema::dropIfExists('gate_visitors');
    }
};
