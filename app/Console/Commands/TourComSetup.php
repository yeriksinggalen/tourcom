<?php

namespace App\Console\Commands;

use App\Models\User;
use App\TourCom\Demo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class TourComSetup extends Command
{
    protected $signature = 'tourcom:setup {--email=} {--name=} {--demo : Tambahkan contoh pembelajaran ke workspace simulasi pertama}';

    protected $description = 'Buat administrator dan workspace pertama TourCom';

    public function handle(): int
    {
        if (DB::table('memberships')->exists()) {
            $this->info('Workspace sudah dikonfigurasi. Gunakan akun yang tersedia.');

            return self::SUCCESS;
        }
        $email = strtolower(trim($this->option('email') ?: $this->ask('Email administrator')));
        $name = trim($this->option('name') ?: $this->ask('Nama administrator', 'Pengelola TourCom'));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255 || ! $name || mb_strlen($name) > 255) {
            $this->error('Nama atau email tidak valid.');

            return self::FAILURE;
        }
        $password = '123456789';
        $created = DB::transaction(function () use ($name, $email, $password) {
            DB::table('roles')->where('name', 'Administrator')->lockForUpdate()->first();
            if (DB::table('memberships')->exists()) {
                return false;
            }
            // Existing accounts must retain their password and must not gain a role without verification.
            if (User::where('email', $email)->exists()) {
                throw new \RuntimeException('Email telah dipakai oleh akun yang ada. Pilih alamat baru untuk administrator pertama.');
            }
            $user = User::create(['name' => $name, 'email' => $email, 'password' => Hash::make($password)]);
            $id = DB::table('workspaces')->insertGetId(['name' => 'Studio PAR 307', 'mode' => 'simulation', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('memberships')->insert(['workspace_id' => $id, 'user_id' => $user->id, 'role_id' => DB::table('roles')->where('name', 'Administrator')->value('id'), 'created_at' => now(), 'updated_at' => now()]);
            Auth::setUser($user);
            if ($this->option('demo')) {
                Demo::fill($id, $user->id);
            }

            return true;
        });
        if ($created) {
            $this->info('Akun administrator siap. Simpan kredensial lokal ini.');
            $this->line("Email: $email");
            $this->line("Kata sandi: $password");
        }

        return self::SUCCESS;
    }
}
