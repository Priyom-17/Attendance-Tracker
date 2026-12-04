<?php

namespace App\Services;

use App\Models\User;
use Google_Client;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class GoogleAuthService
{
    protected $client;

    public function __construct()
    {
        $this->client = new Google_Client([
            'client_id' => config('services.google.client_id'),
        ]);
    }

    public function authenticate($credential)
    {
        $payload = $this->client->verifyIdToken($credential);

        if (
            !$payload ||
            empty($payload['sub']) ||
            !filter_var($payload['email'] ?? null, FILTER_VALIDATE_EMAIL) ||
            !filter_var($payload['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)
        ) {
            return null;
        }

        $googleUser = User::where('google_id', $payload['sub'])->first();
        $emailUser = User::where('email', $payload['email'])->first();

        // Do not silently merge two different local accounts.
        if ($googleUser && $emailUser && $googleUser->id !== $emailUser->id) {
            return null;
        }

        $user = $googleUser ?: ($emailUser ?: new User());

        // A verified Google email may link an existing account once, but an
        // already-linked account cannot be claimed by a different Google ID.
        if (
            $user->exists &&
            $user->google_id &&
            !hash_equals((string) $user->google_id, (string) $payload['sub'])
        ) {
            return null;
        }

        if (!$user->exists) {
            $user->role = 'student';
            $user->password = Hash::make(Str::random(64));
        }

        $user->name = $payload['name'] ?? $user->name ?? $payload['email'];
        $user->email = $payload['email'];
        $user->google_id = $payload['sub'];
        $user->avatar = $payload['picture'] ?? $user->avatar;
        $user->email_verified_at = $user->email_verified_at ?: now();
        $user->save();

        return $user;
    }
}
