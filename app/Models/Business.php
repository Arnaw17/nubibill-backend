<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Business extends FirestoreModel
{
    protected $table = 'businesses';

    public function businessSubtype(): BelongsTo
    {
        return $this->belongsTo(BusinessSubtypeMaster::class, 'business_sub_type_id', 'id');
    }
}
