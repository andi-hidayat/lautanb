<?php

namespace App\Models;

use Database\Factories\AttendanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'nik',
    'name',
    'email',
    'check_in',
    'check_in_location_type',
    'check_in_coordinate',
    'check_out',
    'check_out_location_type',
    'check_out_coordinate',
])]
class Attendance extends Model
{
    /** @use HasFactory<AttendanceFactory> */
    use HasFactory;
}
