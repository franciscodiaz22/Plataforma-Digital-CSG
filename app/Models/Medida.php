<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Medida extends Model
{
    use HasFactory;

    protected $table = 'medida';

    public $timestamps = false;

    protected $fillable = ['ancho', 'perfil', 'rin'];

    protected function casts(): array
    {
        return ['ancho' => 'integer', 'perfil' => 'integer', 'rin' => 'integer'];
    }

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'medida_id');
    }

    public function gomasUsadas(): HasMany
    {
        return $this->hasMany(GomaUsada::class, 'medida_id');
    }

    /** «205/55R16», o «90R17» si no tiene perfil (moto). */
    public function etiqueta(): string
    {
        return $this->perfil
            ? "{$this->ancho}/{$this->perfil}R{$this->rin}"
            : "{$this->ancho}R{$this->rin}";
    }

    /** Busca la medida o la crea (única por ancho + perfil + rin). */
    public static function obtener(int $ancho, ?int $perfil, int $rin): self
    {
        return static::query()
            ->where('ancho', $ancho)
            ->when($perfil, fn ($q) => $q->where('perfil', $perfil), fn ($q) => $q->whereNull('perfil'))
            ->where('rin', $rin)
            ->first()
            ?? static::create(['ancho' => $ancho, 'perfil' => $perfil ?: null, 'rin' => $rin]);
    }
}
