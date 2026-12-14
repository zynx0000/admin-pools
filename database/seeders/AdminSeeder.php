<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('polls.admin_credentials') as $login => $data) {
            Admin::updateOrCreate(['login' => $login], ['name' => $data['name'], 'role' => $data['role'], 'password' => $data['password']]);
        }
    }
}
