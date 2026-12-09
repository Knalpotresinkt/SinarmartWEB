<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesananRestok extends Model
{
    protected $table = 'pesanan_restok';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'no_pesanan', 'pemasok_id', 'kode_barang', 'jumlah_pesan',
        'tanggal', 'status', 'catatan', 'dibuat_oleh'
    ];

    public function pemasok()
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id', 'id');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'kode_barang', 'kode');
    }
}