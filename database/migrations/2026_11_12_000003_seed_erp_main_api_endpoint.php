<?php

use Illuminate\Database\Migrations\Migration;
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
        // Remove legacy sample API configurations and keep only the single ExternalSyncApiController sample
        DB::table('integration_api_configs')->whereIn('code', ['PRIMARY_API', 'STUDENT_API'])->delete();
        DB::table('integration_api_configs')->where('code', 'like', 'TEST_API_%')->delete();

        // Upsert the single canonical ExternalSyncApiController sample configuration
        DB::table('integration_api_configs')->updateOrInsert(
            ['code' => 'ERP_MAIN_API'],
            [
                'name' => 'Optimum School Portal External Sync API',
                'environment' => 'development',
                'status' => 'active',
                'sync_trigger' => 'auto_on_request',
                'base_url' => 'http://127.0.0.1:1083/api',
                'version' => 'v1',
                'auth_type' => 'API_KEY',
                'api_key_masked' => 'sk_erp_live_****************',
                'api_secret' => 'sk_erp_live_1083_bearer_token',
                'assigned_modules' => 'STUDENTS, STAFF, ACADEMICS, COURSES, ENROLMENTS',
                'timeout_sec' => 30,
                'retries' => 3,
                'freshness_threshold_min' => 0,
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
        DB::table('integration_api_configs')->where('code', 'ERP_MAIN_API')->delete();
    }
};
