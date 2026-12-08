<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Penerimaan extends Model
{
    protected $table = 'penerimaan';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'no_faktur', 'pemasok_id', 'tanggal', 'status_verifikasi',
        'status_bayar', 'jatuh_tempo', 'dibuat_oleh', 'diverifikasi_oleh'
    ];

    public function pemasok()
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id', 'id');
    }

    public function details()
    {
        return $this->hasMany(DetailPenerimaan::class, 'penerimaan_id', 'id');
    }
}