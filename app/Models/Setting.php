<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Key/value settings stored in the database (for example the delay threshold). */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];
}
