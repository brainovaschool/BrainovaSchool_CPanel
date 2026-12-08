<?php

namespace App\Models\WebsiteSetup;

use Illuminate\Database\Eloquent\Model;

/** Admin-only pricing internals for a Program - complexity_factor,
 *  level_factor, teacher_pay_total, break_even_students - written only by
 *  the program CSV/package importer (see ProgramCsvImportService), from
 *  figures the Brainova Course Designer already calculated. The website
 *  never computes these itself (no pricing engine here by design) and
 *  never shows them anywhere public - see Program::internalCost() and
 *  the table's own migration for why this lives in its own table. */
class ProgramInternalCost extends Model
{
    protected $guarded = ['id'];

    public function program()
    {
        return $this->belongsTo(Program::class, 'program_id', 'id');
    }
}
