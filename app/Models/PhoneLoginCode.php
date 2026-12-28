<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A one-time sign-in code for a phone. See the create migration and App\Services\PhoneOtp. */
class PhoneLoginCode extends Model
{
    protected $fillable = ['phone', 'code_hash', 'attempts', 'expires_at', 'consumed_at', 'ip'];

    protected $hidden = ['code_hash'];

    protected $casts = [
        'expires_at' => 'datetime',
        'consumed_at' => 'datetime',
    ];
}
