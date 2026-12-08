<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Retur extends Model
{
    protected $table = 'retur';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'no_retur', 'transaksi_id', 'kode_barang', 'jumlah',
        'alasan', 'tindakan', 'layak_jual', 'status', 'disetujui_oleh'
    ];

    public function transaksi()
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id', 'id');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'kode_barang', 'kode');
    }
}