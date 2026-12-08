<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    // La tabla real no tiene columna "name": v1 guarda first_name/last_name por separado.
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
        'active_flag',
        'level',
    ];

    /**
     * Portal OMEC: el administrador (0) ve todo; el distribuidor (3) Inicio, Existencias y Productos (solo los registrados y enlazados).
     * Sin nivel asignado (pendiente de aprobar) o con un nivel retirado, solo Inicio.
     */
    public function puedeVer(string $modulo): bool
    {
        if ($modulo === 'inicio') {
            return true;
        }

        return $this->isAdmin() || ($this->esCliente() && in_array($modulo, ['productos', 'existencias'], true));
    }

    /** Portal OMEC: la única columna de precio es el Precio de Lista. */
    public function columnasPrecio(): array
    {
        return $this->isAdmin() || $this->esCliente() ? PriceRule::COLUMNAS : [];
    }

    /** Carrito y Cotizador: solo administrador. */
    public function puedeCotizar(): bool
    {
        return $this->isAdmin();
    }

    /** Distribuidor: ve existencias y precio de lista, sin avisos internos de catálogo. */
    public function esCliente(): bool
    {
        return $this->level !== null && (int) $this->level === 3;
    }

    public function puedeCopiarPrecios(): bool
    {
        return $this->isAdmin();
    }

    // users.level 0 = ADMINISTRADOR (mismo criterio que v1 para administración).
    public function isAdmin(): bool
    {
        return $this->level !== null && (int) $this->level === 0;
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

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
