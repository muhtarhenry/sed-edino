<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Level marker (acuan program): System & Policy, District Ecosystem, School Leadership, Teaching Practice. */
class MarkerLevel extends Model
{
    protected $table = 'marker_level';

    protected $fillable = ['kode', 'label', 'urutan'];
}
