<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentType extends Model
{
    //
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'description',
        'requirements',
        'is_active',
    ];

    protected $casts = [
        'requirements' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Relasi ke dokumen
     */
    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    /**
     * Scope untuk jenis dokumen yang aktif
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
