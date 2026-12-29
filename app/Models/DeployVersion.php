<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeployVersion extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'commit_hash',
        'branch',
        'note',
        'environment',
        'recorded_by',
    ];
}
