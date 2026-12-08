<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CasePerson extends Model
{
    /** People associated with a case (FR-11), plus "other" for anyone else relevant. */
    public const ROLES = ['victim', 'suspect', 'witness', 'other'];

    protected $table = 'case_people';

    protected $fillable = [
        'case_id',
        'full_name',
        'role',
        'phone',
        'notes',
    ];

    public function case()
    {
        return $this->belongsTo(PoliceCase::class, 'case_id');
    }
}