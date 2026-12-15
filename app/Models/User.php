<?php

// Simpan sebagai: app/Models/User.php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// `role` sengaja TIDAK ada di Fillable: peran hanya boleh diubah lewat kode/SQL/artisan,
// tidak lewat input form.
#[Fillable(['name', 'username', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_USER        = 'user';

    /** Super Admin: boleh melihat seluruh rapat, undangan, dan status WhatsApp */
    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    /** Nama pengirim untuk pesan WA, mis. "Budi Santoso, Sekretaris Unit IT" */
    public function namaPengirim(): string
    {
        return filled($this->tugas) ? "{$this->name}, {$this->tugas}" : $this->name;
    }

    /** Pengirim pesan WA = pembuat rapat beserta jabatan/tugasnya */
    public static function pengirimRapat(Rapat $rapat): string
    {
        $user = $rapat->user_id ? static::find($rapat->user_id) : null;

        // Rapat lama tanpa pemilik tetap memakai kolom pengundang
        return $user?->namaPengirim() ?? ($rapat->pengundang ?: 'SDM');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}