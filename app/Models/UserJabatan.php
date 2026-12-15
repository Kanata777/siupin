<?php

// Simpan sebagai: app/Models/UserJabatan.php (file baru)

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserJabatan extends Model
{
    protected $table = 'user_jabatan';
    protected $guarded = [];
    public $timestamps = false;
}