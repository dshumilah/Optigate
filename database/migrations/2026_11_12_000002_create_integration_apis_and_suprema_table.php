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
        // 1. Central API Configurations
        Schema::create('integration_api_configs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('environment')->default('development'); // development, staging, production
            $table->string('status')->default('disabled'); // active, disabled
            $table->string('sync_trigger')->default('auto_on_request'); // auto_on_request, scheduled, manual
            $table->string('base_url');
            $table->string('version')->default('v1');
            $table->string('auth_type')->default('BEARER'); // BEARER, API_KEY, BASIC, NONE
            $table->string('api_key_masked')->default('samp****************');
            $table->text('api_secret')->nullable();
            $table->string('assigned_modules')->nullable(); // STUDENTS, ACADEMICS, etc.
            $table->integer('timeout_sec')->default(30);
            $table->integer('retries')->default(3);
            $table->integer('freshness_threshold_min')->default(0);
            $table->timestamps();
        });

        // 2. Suprema BioStar 2 Settings
        Schema::create('suprema_settings', function (Blueprint $table) {
            $table->id();
            $table->string('server_url')->default('https://biostar2.mnp.ac.ke:8795');
            $table->boolean('cloud_enabled')->default(false);
            $table->string('login_id')->default('admin');
            $table->text('login_password')->nullable();
            $table->string('device_group')->default('MAIN_CAMPUS_GATES');
            $table->boolean('sync_users')->default(true);
            $table->boolean('sync_fingerprints')->default(true);
            $table->boolean('sync_face_templates')->default(true);
            $table->boolean('sync_rfid_cards')->default(true);
            $table->string('status')->default('ONLINE');
            $table->timestamps();
        });

        DB::table('suprema_settings')->insert([
            'server_url' => 'https://biostar2.mnp.ac.ke:8795',
            'cloud_enabled' => false,
            'login_id' => 'admin',
            'login_password' => 'BioStar@2026',
            'device_group' => 'MAIN_CAMPUS_GATES',
            'sync_users' => true,
            'sync_fingerprints' => true,
            'sync_face_templates' => true,
            'sync_rfid_cards' => true,
            'status' => 'ONLINE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('suprema_settings');
        Schema::dropIfExists('integration_api_configs');
    }
};
