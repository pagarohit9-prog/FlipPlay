<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class CreatorSeeder extends Seeder
{
    public function run(): void
    {
        $creator = User::firstOrCreate(
            ['email' => 'creator@flipplay.test'],
            [
                'name' => 'Creator FlipPlay',
                'password' => 'creator12345',
            ]
        );

        // forceFill dipakai khusus seeder; role tetap tidak bisa diisi melalui register.
        $creator->forceFill(['role' => 'creator'])->save();
    }
}
