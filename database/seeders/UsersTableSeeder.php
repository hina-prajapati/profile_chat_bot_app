<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Faker\Factory as Faker;

class UsersTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        $faker = Faker::create();

        foreach (range(1, 20) as $index) { // create 20 fake records
            DB::table('users')->insert([
                'mem_id'       => strtoupper('MEM' . $faker->unique()->numberBetween(1000, 9999)),
                'name'         => $faker->name,
                'phone'        => $faker->unique()->numerify('9#########'), // fake 10-digit phone
                'native_place' => $faker->city,
            ]);
        }
    }
}
