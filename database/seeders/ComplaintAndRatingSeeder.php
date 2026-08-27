<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Complaint;
use App\Models\Rating;
use App\Models\User;
use App\Models\Bus;
use App\Models\Driver;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;

class ComplaintAndRatingSeeder extends Seeder
{
    public function run()
    {
        // 1. إنشاء 10 مستخدمين أولاً لاستخدامهم في الشكاوي والتقييمات
        for ($i = 1; $i <= 10; $i++) {
            User::create([
                'name' => "User Test $i",
                'email' => "user$i@example.com",
                'email_verified_at' => null,
                'password' => Hash::make('password123'),
                'uuid' => Str::uuid(),
                'age' => rand(18, 50),
                'gender' => $i % 2 == 0 ? 'male' : 'female',
                'phone' => '09' . rand(10000000, 99999999),
                'role' => 'user',
            ]);
        }

        // جلب البيانات لربطها
        $userIds = User::where('role', 'user')->pluck('id')->toArray();
        $busIds = Bus::pluck('id')->toArray();
        $driverIds = Driver::pluck('id')->toArray();

        // 2. إنشاء 10 شكاوي (Complaints)
        for ($i = 0; $i < 10; $i++) {
            Complaint::create([
                'uuid' => Str::uuid(),
                'bus_id' => $busIds[array_rand($busIds)],
                'user_id' => $userIds[array_rand($userIds)],
                'type' => 'driver',
                'description' => 'شكوى تجريبية بخصوص قيادة السائق أو التعامل مع الركاب رقم ' . ($i + 1),
                'status' => 'pending',
                'incidentDate' => Carbon::now()->subDays(rand(1, 10)),
                'images' => null, // أو يمكنك وضع 'default.jpg'
                'tracking_code' => null,
            ]);
        }

        // 3. إنشاء 10 تقييمات (Ratings)
        for ($i = 0; $i < 10; $i++) {
            Rating::create([
                'uuid' => Str::uuid(),
                'rate' => rand(1, 5),
                'user_id' => $userIds[array_rand($userIds)],
                'comment' => 'تعليق تقييم تجريبي رقم ' . ($i + 1),
                'driver_id' => $driverIds[array_rand($driverIds)],
                'type' => 'driver',
            ]);
        }
    }
}