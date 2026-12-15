<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;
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
     * Sin conexión desde hace más de $dias días. Cuenta lo más reciente entre entrar al portal, usar la API con su token y el alta
     * de la cuenta (antes de existir no pudo conectarse), así que quien solo usa la API no se considera inactivo.
     */
    public function scopeSinConexion(Builder $q, int $dias): Builder
    {
        $sin = "'1970-01-01'";

        return $q->whereRaw("GREATEST(COALESCE(created_at, {$sin}), COALESCE(ultima_conexion, {$sin}), COALESCE((SELECT MAX(last_used_at) FROM api_tokens WHERE api_tokens.user_id = users.id), {$sin})) < ?", [now()->subDays($dias)]);
    }

    /** Cuentas activas que la revisión automática desactiva: los administradores nunca (para no quedarse sin acceso). */
    public function scopeParaDesactivar(Builder $q, int $dias): Builder
    {
        return $q->sinConexion($dias)->where('active_flag', 1)->where(fn ($q) => $q->whereNull('level')->orWhere('level', '!=', 0));
    }

    /** Anota que el usuario está usando el portal (como mucho una vez cada 10 minutos, para no escribir en cada clic). */
    public function registrarConexion(): void
    {
        if ($this->ultima_conexion === null || $this->ultima_conexion->lt(now()->subMinutes(10))) {
            DB::table('users')->where('id', $this->id)->update(['ultima_conexion' => now()]);
            $this->ultima_conexion = now();
        }
    }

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
            'ultima_conexion' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
