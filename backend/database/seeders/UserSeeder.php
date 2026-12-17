<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Never seed weak demo accounts into production.
        if (app()->environment('production')) {
            $this->command?->warn('UserSeeder skipped in production.');

            return;
        }

        $now = now();
        $password = Hash::make('password');
        $faker = fake('id_ID');

        foreach ([
            ['Demo Pemohon', 'pemohon@demo.test', 'pemohon'],
            ['Demo Penilai', 'penilai@demo.test', 'penilai'],
            ['Demo Admin', 'admin@demo.test', 'admin'],
        ] as [$name, $email, $role]) {
            $demoUser = User::firstOrNew(['email' => $email]);
            $demoUser->forceFill([
                'name'              => $name,
                'password'          => $password,
                'email_verified_at' => $now,
                'is_active'         => true,
            ])->save();
            $demoUser->syncRoles([$role]);
        }

        foreach ([['pemohon', 1000], ['penilai', 1000]] as [$role, $total]) {
            $rows = [];
            for ($i = 1; $i <= $total; $i++) {
                $rows[] = [
                    'name'              => $faker->name(),
                    'email'             => "{$role}{$i}@example.test",
                    'password'          => $password,
                    'email_verified_at' => $now,
                    'is_active'         => true,
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ];
            }

            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('users')->insertOrIgnore($chunk);
            }

            $roleId = DB::table('roles')->where('name', $role)->value('id');
            $ids = DB::table('users')->where('email', 'like', "{$role}%@example.test")->pluck('id');

            $pivot = $ids->map(fn ($id) => [
                'role_id' => $roleId, 'model_type' => User::class, 'model_id' => $id,
            ])->all();

            foreach (array_chunk($pivot, 1000) as $chunk) {
                DB::table('model_has_roles')->insertOrIgnore($chunk);
            }
        }
    }
}
