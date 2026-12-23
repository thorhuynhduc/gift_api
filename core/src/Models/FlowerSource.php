<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;

class FlowerSource extends Model
{
    protected $table = 'flower_sources';
    protected $fillable = ['name', 'platform', 'address', 'note', 'status'];
    protected $casts = [
        'status' => 'string',
    ];

    public function ingredients()
    {
        return $this->hasMany(Ingredient::class);
    }
}
