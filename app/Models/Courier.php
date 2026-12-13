<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Courier extends Model
{
    use HasFactory;

    public const VEHICLE_TYPES = ['bicycle', 'motorcycle', 'car', 'van'];

    protected $fillable = [
        'name', 'phone', 'email', 'vehicle_type',
        'license_plate', 'city', 'level', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $words = preg_split('/\s+/', trim($term), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($words as $word) {
            $query->where('name', 'like', "%{$word}%");
        }

        return $query;
    }

    /** @param  array<int, int>  $levels */
    public function scopeOfLevels(Builder $query, array $levels): Builder
    {
        return $query->whereIn('level', $levels);
    }
}
