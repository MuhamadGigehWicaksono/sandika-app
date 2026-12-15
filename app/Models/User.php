<?php

namespace App\Models;

use App\Services\Alias;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['nomor_induk', 'email', 'password', 'peran', 'alias_versi', 'aktif'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'aktif' => 'boolean',
            'alias_versi' => 'integer',
        ];
    }

    public static function cariByIdentitas(string $identitas): ?self
    {
        $identitas = trim($identitas);

        return static::query()
            ->where('nomor_induk', $identitas)
            ->orWhere('email', Str::lower($identitas))
            ->first();
    }

    public function adalahAdmin(): bool
    {
        return $this->peran === 'admin';
    }

    public function alias(): string
    {
        return app(Alias::class)->untuk($this->id, $this->alias_versi ?? 1);
    }

    public function penandaPemilik(): string
    {
        return app(Alias::class)->penandaPemilik($this->id);
    }

    /** 30602300127 -> 3060****127 */
    public function nomorIndukSamar(): string
    {
        return self::samarkanNomor($this->nomor_induk);
    }

    /** rina@mhs.kampus.ac.id -> r***@mhs.kampus.ac.id */
    public function emailSamar(): string
    {
        return self::samarkanEmail($this->email);
    }

    public static function samarkanNomor(string $nomor): string
    {
        return strlen($nomor) <= 7
            ? str_repeat('*', strlen($nomor))
            : substr($nomor, 0, 4).'****'.substr($nomor, -3);
    }

    public static function samarkanEmail(string $email): string
    {
        [$nama, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return $domain === '' ? '***' : mb_substr($nama, 0, 1).'***@'.$domain;
    }
}
