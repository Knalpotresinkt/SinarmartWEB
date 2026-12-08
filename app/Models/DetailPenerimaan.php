<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPenerimaan extends Model
{
    protected $table = 'detail_penerimaan';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'penerimaan_id', 'kode_barang', 'jumlah_faktur',
        'jumlah_baik', 'jumlah_rusak', 'catatan'
    ];

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'kode_barang', 'kode');
    }
}