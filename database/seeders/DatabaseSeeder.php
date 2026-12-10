<?php

namespace Database\Seeders;

use App\Models\User;
use App\TourCom\Demo;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with RBAC roles, users, and demo workspace data.
     */
    public function run(): void
    {
        $password = Hash::make('123456789');

        $workspaceId = DB::table('workspaces')->where('name', 'Studio PAR 307')->value('id');
        if (! $workspaceId) {
            $workspaceId = DB::table('workspaces')->insertGetId([
                'name' => 'Studio PAR 307',
                'mode' => 'simulation',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $accounts = [
            ['email' => 'admin@tourcom.test', 'name' => 'Admin TourCom', 'role' => 'Administrator'],
            ['email' => 'lecturer@tourcom.test', 'name' => 'Dosen PAR 307', 'role' => 'Lecturer'],
            ['email' => 'student@tourcom.test', 'name' => 'Mahasiswa Praktik', 'role' => 'Student'],
            ['email' => 'manager@tourcom.test', 'name' => 'Manajer Destinasi', 'role' => 'Destination Manager'],
            ['email' => 'community@tourcom.test', 'name' => 'Manajer Komunitas', 'role' => 'Community Manager'],
            ['email' => 'creator@tourcom.test', 'name' => 'Kreator Konten', 'role' => 'Content Creator'],
            ['email' => 'reviewer@tourcom.test', 'name' => 'Reviewer Etika', 'role' => 'Ethics Reviewer'],
            ['email' => 'analyst@tourcom.test', 'name' => 'Analis Digital', 'role' => 'Digital Analyst'],
        ];

        $adminUser = null;

        foreach ($accounts as $account) {
            $user = User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => $password,
                    'email_verified_at' => now(),
                ]
            );

            if ($account['role'] === 'Administrator') {
                $adminUser = $user;
            }

            $roleId = DB::table('roles')->where('name', $account['role'])->value('id');
            if ($roleId) {
                DB::table('memberships')->updateOrInsert(
                    [
                        'workspace_id' => $workspaceId,
                        'user_id' => $user->id,
                        'role_id' => $roleId,
                    ],
                    [
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }

        if ($adminUser && ! DB::table('destinations')->where('workspace_id', $workspaceId)->exists()) {
            Auth::setUser($adminUser);
            Demo::fill($workspaceId, $adminUser->id);
        }
    }
}
