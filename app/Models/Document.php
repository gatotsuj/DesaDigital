<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    //
    use HasFactory;

    protected $fillable = [
        'villager_id',
        'document_type_id',
        'document_number',
        'purpose',
        'status',
        'notes',
        'completed_at',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
    ];

    /**
     * Relasi ke warga yang mengajukan
     */
    public function villager()
    {
        return $this->belongsTo(Villager::class);
    }

    /**
     * Relasi ke jenis dokumen
     */
    public function documentType()
    {
        return $this->belongsTo(DocumentType::class);
    }

    /**
     * Scope untuk filter berdasarkan status
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope untuk dokumen pending
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope untuk dokumen yang sudah selesai
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Cek apakah dokumen masih bisa diedit
     */
    public function isEditable()
    {
        return in_array($this->status, ['pending', 'processing']);
    }
}
