<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPesananPemasok extends Model
{
    protected $table = 'detail_pesanan_pemasok';
    protected $primaryKey = 'id_detail_po';
    public $timestamps = false;

    protected $fillable = ['id_pesanan', 'id_barang', 'qty_pesan', 'harga_satuan', 'subtotal'];

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }
}