<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * The review accounts, one per role, for the admin panel and the Registre,
 * all with the password "password". Touches no content, so it is safe to
 * run on a server that already holds the Clinic's data.
 *
 * Run with: php artisan db:seed --class=DemoAccountsSeeder --force
 */
class DemoAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['Administrateur', 'admin@clinique-fsjp.ne', User::ROLE_ADMIN],
            ['Coordinateur de la Clinique', 'editeurclinique@gmail.com', User::ROLE_COORDINATEUR],
            ['Membre de la Clinique', 'membreclinique@gmail.com', User::ROLE_MEMBRE],
        ];

        foreach ($accounts as [$name, $email, $role]) {
            User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'role' => $role,
                    'is_active' => true,
                ]
            );
        }

        // The Clinic signs in as admin@clinique-fsjp.ne. An earlier run of
        // this seeder made a second administrator under the development
        // address with the same password; it is switched off, not deleted,
        // so anything it wrote keeps its author.
        User::where('email', 'adminclinique@gmail.com')->update(['is_active' => false]);

        $this->call(RegistreSeeder::class);
    }
}
