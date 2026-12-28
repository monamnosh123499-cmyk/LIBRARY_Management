<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OtpVerification extends Model
{
    protected $fillable = [
        'email',
        'phone',
        'code',
        'expires_at',
        'verified_at',
    ];
    public function casts(): array
    {
        return[
            'expires_at'  => 'datetime',
            'verified_at' => 'datetime',
        ];
    }
    public function isExpired():bool
    {
        return now()->greaterThan($this->expires_at);
    }
    public function isVerified():bool
    {
        return ! is_null($this->verified_at);
    }
}
