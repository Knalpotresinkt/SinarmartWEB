<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesananPemasok extends Model
{
    protected $table = 'pesanan_pemasok';
    protected $primaryKey = 'id_pesanan';
    public $timestamps = false;

    protected $fillable = [
        'nomor_po', 'id_pemasok', 'id_pengguna', 'tanggal_pesan',
        'total_estimasi', 'status_pesanan', 'catatan'
    ];

    public function pemasok()
    {
        return $this->belongsTo(Pemasok::class, 'id_pemasok', 'id_pemasok');
    }

    public function details()
    {
        return $this->hasMany(DetailPesananPemasok::class, 'id_pesanan', 'id_pesanan');
    }
}