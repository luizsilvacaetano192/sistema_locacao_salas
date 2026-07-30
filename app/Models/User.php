<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

final class User extends Authenticatable
{
    use HasFactory;
    use HasUlids;
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'cpf',
        'cpf_hash',
        'phone',
        'address',
        'clinic_name',
        'email_verified_at',
    ];

    protected $hidden = ['password', 'remember_token', 'cpf', 'cpf_hash'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'cpf' => 'encrypted',
            'address' => 'array',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function termAcceptances(): HasMany
    {
        return $this->hasMany(TermAcceptance::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function formattedAddress(): string
    {
        $address = $this->address ?? [];

        return implode(', ', array_filter([
            trim(($address['street'] ?? '').' '.($address['number'] ?? '')),
            $address['complement'] ?? null,
            $address['district'] ?? null,
            trim(($address['city'] ?? '').' - '.($address['state'] ?? '')),
            $address['postal_code'] ?? null,
        ]));
    }
}
