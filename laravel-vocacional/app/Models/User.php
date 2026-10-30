<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['id', 'document_type', 'name', 'email', 'password', 'gender', 'is_admin'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    protected $keyType = 'string';

    public $incrementing = false;

    protected $attributes = [
        'is_admin' => false,
    ];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function assessments(): HasMany
    {
        return $this->hasMany(VocationalAssessment::class);
    }

    /**
     * Obtiene los atributos que deben convertirse a otros tipos.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }
}
