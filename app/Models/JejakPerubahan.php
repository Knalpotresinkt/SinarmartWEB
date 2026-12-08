<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JejakPerubahan extends Model
{
    protected $table = 'jejak_perubahan';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'waktu', 'pengguna_id', 'tabel', 'aksi', 'nilai_lama', 'nilai_baru', 'alasan'
    ];

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id', 'id');
    }

    public static function catat($tabel, $aksi, $lama = null, $baru = null, $alasan = '-')
    {
        self::create([
            'waktu' => now(),
            'pengguna_id' => auth()->id(),
            'tabel' => $tabel,
            'aksi' => $aksi,
            'nilai_lama' => is_array($lama) ? json_encode($lama) : $lama,
            'nilai_baru' => is_array($baru) ? json_encode($baru) : $baru,
            'alasan' => $alasan,
        ]);
    }
}