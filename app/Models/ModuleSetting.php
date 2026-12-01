<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModuleSetting extends Model
{
    protected $fillable = ['module', 'enabled', 'updated_by'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }

    public static function enabled(string $module): bool
    {
        return (bool) (static::query()->where('module', $module)->value('enabled') ?? true);
    }
}
