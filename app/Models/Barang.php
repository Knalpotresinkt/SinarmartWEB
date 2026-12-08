<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Barang extends Model
{
    protected $table = 'barang';
    protected $primaryKey = 'kode';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kode', 'nama', 'kategori', 'satuan',
        'harga_beli', 'harga_jual', 'stok', 'stok_minimum', 'aktif'
    ];
}