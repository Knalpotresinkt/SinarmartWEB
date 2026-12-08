<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatHarga extends Model
{
    protected $table = 'riwayat_harga';
    protected $primaryKey = 'id_riwayat';
    public $timestamps = false;

    protected $fillable = [
        'id_barang', 'harga_beli_lama', 'harga_beli_baru',
        'harga_jual_lama', 'harga_jual_baru', 'diubah_oleh', 'disetujui_oleh', 'keterangan'
    ];

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }
}