<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    protected $guarded = [];
    protected function casts(): array { return ['completed_at' => 'datetime', 'amount' => 'integer']; }
    public function invoice(): BelongsTo { return $this->belongsTo(Invoice::class); }
    public function refund(): HasOne { return $this->hasOne(Refund::class); }
}
