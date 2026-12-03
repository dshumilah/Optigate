<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\AccessAuditLog;
use Illuminate\Support\Facades\Hash;

class CreateAdminUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'optigate:create-admin 
                            {--username=admin : The administrator username}
                            {--email=admin@optigate.mnp.ac.ke : The administrator email address}
                            {--password=Admin@12345 : The administrator default password}
                            {--name=Master System Administrator : The administrator full name}
                            {--role=super_admin : The system role (super_admin or it_admin)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create or reset the default master system administrator account for managing all system users';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $username = $this->option('username');
        $email = $this->option('email');
        $password = $this->option('password');
        $name = $this->option('name');
        $role = $this->option('role');

        $this->info("=================================================================");
        $this->info("   OptiGate — Master System Administrator Provisioning");
        $this->info("=================================================================");

        $user = User::where('username', $username)
            ->orWhere('email', $email)
            ->first();

        if ($user) {
            $user->update([
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'role' => $role,
                'password' => Hash::make($password),
                'mfa_enabled' => true,
            ]);
            $this->warn("Existing administrator account [#{$user->id}] updated successfully.");
        } else {
            $user = User::create([
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'role' => $role,
                'password' => Hash::make($password),
                'phone' => '+254700000000',
                'mfa_enabled' => true,
            ]);
            $this->info("New master administrator account [#{$user->id}] provisioned successfully.");
        }

        AccessAuditLog::log($user, 'ADMIN_ACCOUNT_PROVISIONED', 'Console CLI', null, [
            'username' => $username,
            'role' => $role,
            'email' => $email,
        ]);

        $this->newLine();
        $this->table(
            ['Field', 'Default Value', 'Access Level'],
            [
                ['Full Name', $user->name, 'Global System Owner'],
                ['Username', $user->username, 'Primary Login Handle'],
                ['Email', $user->email, 'Password Recovery & Notifications'],
                ['Role', $user->role, 'super_admin (Full Privileges)'],
                ['Password', $password, 'Change after initial login'],
                ['MFA Status', 'Enabled (Biometric / OTP)', 'High Security Enforcement'],
                ['Portal URL', url('/login'), 'Sign-In Gateway'],
            ]
        );

        $this->info("Master administrator is active and ready to manage the entire user base.");
        return Command::SUCCESS;
    }
}
