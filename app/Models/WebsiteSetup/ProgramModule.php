<?php

namespace App\Models\WebsiteSetup;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgramModule extends Model
{
    protected $guarded = ['id'];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(ProgramUnit::class, 'program_unit_id');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(ProgramClass::class, 'program_module_id')->orderBy('sort_order');
    }

    /** A Resource attached to this Module itself (e.g. "Module 1.4 test")
     *  rather than to one of its Lessons - see ProgramClassMaterial. */
    public function materials(): HasMany
    {
        return $this->hasMany(ProgramClassMaterial::class, 'program_module_id')->orderBy('sort_order');
    }
}
