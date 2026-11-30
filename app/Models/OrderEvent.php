<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['admin_id', 'kind', 'from_state', 'to_state'];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
}
