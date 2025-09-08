<?php

namespace App\Services;

use App\Models\Broker;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class BrokerService
{
    /**
     * @param array{broker_name:string,email:string,password:string} $data
     * @throws \Illuminate\Validation\ValidationException
     */
    public function create(array $data): Broker
    {
        $name = trim($data['broker_name'] ?? '');
        $email = strtolower(trim($data['email'] ?? ''));
        $pass = (string) ($data['password'] ?? '');

        // Validasi ringan sebelum transaksi
        if ($name === '' || $email === '' || $pass === '') {
            throw ValidationException::withMessages([
                'general' => ['broker_name, email, dan password wajib diisi.'],
            ]);
        }

        // Validasi aplikasi (cegah hit DB yang tidak perlu)
        if (Broker::where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'email' => ['Email sudah terdaftar.'],
            ]);
        }

        try {
            return DB::transaction(function () use ($name, $email, $pass) {
                $brokerId = $this->generateBrokerCode();           // BRK-00001, BRK-00002, ...
                $apiKey = $this->uniqueKeyHex(32, 'api_key');     // 32 chars hex
                $secretKey = $this->uniqueKeyHex(64, 'secret_key');  // 64 chars hex

                /** @var \App\Models\Broker $broker */
                $broker = Broker::create([
                    'broker_id' => $brokerId,
                    'broker_name' => $name,
                    'email' => $email,
                    'password' => Hash::make($pass),
                    'api_key' => $apiKey,
                    'secret_key' => $secretKey,
                ]);

                // (opsional) assign role "Broker"
                if (method_exists($broker, 'assignRole')) {
                    try {
                        $broker->assignRole('Broker');
                    } catch (\Throwable $e) {
                        // ignore—jangan gagalkan pendaftaran hanya karena role gagal
                    }
                }

                return $broker;
            });
        } catch (QueryException $e) {
            // Guard race condition untuk unique index (mysql duplicate key = 1062)
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                // Tentukan kolom mana yang tabrakan, default: email
                throw ValidationException::withMessages([
                    'email' => ['Email sudah terdaftar.'],
                ]);
            }
            throw $e;
        }
    }

    /** List broker — JANGAN expose api_key/secret_key di list publik. */
    public function list()
    {
        return Broker::query()
            ->select(['id', 'broker_id', 'broker_name', 'email', 'created_at'])
            ->latest('id')
            ->get();
    }

    /**
     * Generate broker code inkremental: BRK-00001, BRK-00002, ...
     * (Butuh indeks unik di kolom broker_id untuk keamanan).
     */
    protected function generateBrokerCode(): string
    {
        $latest = Broker::orderByDesc('id')->value('broker_id');

        if ($latest && preg_match('/^BRK-(\d{5})$/', $latest, $m)) {
            $num = (int) $m[1] + 1;
        } else {
            $num = 1;
        }

        return 'BRK-' . str_pad((string) $num, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Generate token hex unik (aman secara kriptografi) dan pastikan unik di DB.
     * $length = jumlah karakter hex (genap).
     */
    protected function uniqueKeyHex(int $length, string $column): string
    {
        do {
            // contoh: length 32 → 16 bytes random → 32 char hex
            $token = bin2hex(random_bytes((int) ($length / 2)));
        } while (Broker::where($column, $token)->exists());

        return $token;
    }
}
