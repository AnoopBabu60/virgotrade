<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\Asset;
use Illuminate\Support\Facades\Hash;


class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $trader1 = User::create([
            'name' => 'Anoop Babu',
            'email' => 'anoop@test.com',
            'password' => Hash::make('PassAnoop@333'),
            'balance' => 100000.00,
        ]);

        Asset::create([
            'user_id' => $trader1->id,
            'symbol' => 'BTC',
            'amount' => 1.0,
            'locked_amount' => 0,
        ]);

        Asset::create([
            'user_id' => $trader1->id,
            'symbol' => 'ETH',
            'amount' => 10.0,
            'locked_amount' => 0,
        ]);



        //-----------------------


        $trader2 = User::create([
            'name' => 'Alan',
            'email' => 'alan@test.com',
            'password' => Hash::make('PassAlan@333'),
            'balance' => 150000.00,
        ]);

        Asset::create([
            'user_id' => $trader2->id,
            'symbol' => 'BTC',
            'amount' => 0.5,
            'locked_amount' => 0,
        ]);

        Asset::create([
            'user_id' => $trader2->id,
            'symbol' => 'ETH',
            'amount' => 20.0,
            'locked_amount' => 0,
        ]);


        //-----------------------

        $trader3 = User::create([
            'name' => 'John',
            'email' => 'john@test.com',
            'password' => Hash::make('PassJohn@333'),
            'balance' => 200000.00, 
        ]);

        Asset::create([
            'user_id' => $trader3->id,
            'symbol' => 'BTC',
            'amount' => 2.0,
            'locked_amount' => 0,
        ]);

        Asset::create([
            'user_id' => $trader3->id,
            'symbol' => 'ETH',
            'amount' => 50.0,
            'locked_amount' => 0,
        ]);

    }
}
