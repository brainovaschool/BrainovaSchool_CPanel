<?php

namespace App\Models\WebsiteSetup;

use App\Models\Staff\Staff;
use Illuminate\Database\Eloquent\Model;

/** One scheduled live session (meeting link + date/time) against a whole
 *  Program - see ProgramLiveClassController for who can create one and how
 *  enrolled students get notified. */
class ProgramLiveClass extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'starts_at' => 'datetime',
    ];

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function creator()
    {
        return $this->belongsTo(Staff::class, 'created_by_staff_id');
    }

    public function scopeUpcoming($query)
    {
        return $query->where('starts_at', '>=', now());
    }
}
