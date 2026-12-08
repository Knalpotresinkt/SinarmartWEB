<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailRetur extends Model
{
    protected $table = 'detail_retur';
    protected $primaryKey = 'id_detail_retur';
    public $timestamps = false;

    protected $fillable = ['id_retur', 'id_barang', 'qty_retur', 'kondisi_barang', 'subtotal_retur'];

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }
}