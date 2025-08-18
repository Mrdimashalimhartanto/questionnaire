<?php


// app/Services/BrokerLoginService.php
namespace App\Services;

use App\Models\Broker;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

class BrokerLoginService
{
  public function resolveUserForBroker(Broker $broker): User
  {
    // Cari user yang terhubung ke broker
    $user = User::where('broker_id', $broker->id)->first();

    if (!$user) {
      // Buat user “virtual” untuk login panel
      $email = strtolower($broker->broker_id) . '@broker.local';
      $user = User::create([
        'name' => $broker->broker_name ?? $broker->name ?? $broker->broker_id,
        'email' => $email,
        'password' => Hash::make(Str::random(32)), // random, tidak dipakai login
        'broker_id' => $broker->id,
      ]);

      // assign role Broker (Spatie)
      if (method_exists($user, 'assignRole')) {
        $user->assignRole('Broker');
      }
    }

    return $user;
  }
}
