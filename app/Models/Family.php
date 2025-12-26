<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Family extends Model
{
    //
    use HasFactory;

    protected $fillable = [
        'family_card_number',
        'head_of_family',
        'address',
        'rt',
        'rw',
        'postal_code',
    ];

    public function villagers()
    {
        return $this->hasmany(Villager::class);
    }

    public function getFullAddressAttribute()
    {
        return "{$this->address},RT{$this->rt}/RW{$this->rw}";
    }
}
