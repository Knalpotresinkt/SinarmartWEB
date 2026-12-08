<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaksi extends Model
{
    protected $table = 'transaksi';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'no_transaksi', 'kunci_idempoten', 'shift_id', 'waktu',
        'subtotal', 'diskon', 'total', 'metode_bayar', 'nominal_bayar', 'kembalian'
    ];

    public function shift()
    {
        return $this->belongsTo(Shift::class, 'shift_id', 'id');
    }

    public function details()
    {
        return $this->hasMany(DetailTransaksi::class, 'transaksi_id', 'id');
    }
}