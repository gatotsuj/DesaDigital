<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Villager extends Model
{
    //
    use HasFactory;

    protected $fillable = [
        'family_id',
        'nik',
        'name',
        'birth_place',
        'birth_date',
        'gender',
        'religion',
        'education',
        'occupation',
        'marital_status',
        'blood_type',
        'is_head_of_family',
        'phone',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'is_head_of_family' => 'boolean',
    ];

    /**
     * Relasi ke keluarga
     */
    public function family()
    {
        return $this->belongsTo(Family::class);
    }

    /**
     * Relasi ke dokumen yang diajukan
     */
    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    /**
     * Mendapatkan umur warga
     */
    public function getAgeAttribute()
    {
        return $this->birth_date->age;
    }

    /**
     * Mendapatkan tempat tanggal lahir
     */
    public function getBirthInfoAttribute()
    {
        return "{$this->birth_place}, {$this->birth_date->format('d F Y')}";
    }
}
