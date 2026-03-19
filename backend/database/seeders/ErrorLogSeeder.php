<?php

namespace Database\Seeders;

use App\Models\ErrorLog;
use App\Models\Hospital;
use App\Models\User;
use Illuminate\Database\Seeder;

class ErrorLogSeeder extends Seeder
{
    public function run(): void
    {
        $hospitals = Hospital::all();
        $users = User::all();

        $errors = [
            'Division by zero',
            'SQLSTATE[23000]: Integrity constraint violation: 1048 Column \'name\' cannot be null',
            'Route [login] not defined.',
            'Undefined variable $data',
            'Class "App\Http\Controllers\WrongController" not found',
            'Connection timeout',
            'The given data was invalid.',
        ];

        for ($i = 0; $i < 20; $i++) {
            ErrorLog::create([
                'user_id' => $users->random()->id,
                'hospital_id' => $hospitals->random()->id,
                'level' => collect(['error', 'critical', 'warning'])->random(),
                'message' => $errors[array_rand($errors)],
                'stack_trace' => '#0 /var/www/html/app/Http/Controllers/TestController.php(10): method()\n#1 /var/www/html/vendor/laravel/framework/src/Illuminate/Routing/Controller.php(54): callAction()\n...',
                'url' => '/api/v1/' . collect(['patients', 'appointments', 'billings'])->random(),
                'method' => collect(['GET', 'POST', 'PUT', 'DELETE'])->random(),
                'ip_address' => '192.168.1.' . rand(1, 254),
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36',
                'created_at' => now()->subDays(rand(0, 30))->subMinutes(rand(0, 1440)),
            ]);
        }
    }
}
