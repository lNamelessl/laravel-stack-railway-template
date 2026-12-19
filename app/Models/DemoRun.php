<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One processed run of the demo job.
 *
 * @property int $id
 * @property string|null $worker
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class DemoRun extends Model
{
    protected $fillable = ['worker'];
}
