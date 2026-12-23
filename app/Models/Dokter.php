<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Dokter extends Model
{
    protected $table = 'dokter';
    public $timestamps = false;
    protected $guarded = [];

    public function halamanAwal(): string
    {
        return ['admin' => 'kelola-dokter', 'apoteker' => 'riwayat-resep'][$this->role] ?? 'buat-qr-resep';
    }
}