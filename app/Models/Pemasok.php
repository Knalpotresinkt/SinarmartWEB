<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pemasok extends Model
{
    protected $table = 'pemasok';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = ['nama', 'kontak'];
}