<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One processed run of the demo job.
 *
 * @property int $id
 * @property string|null $worker
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class DemoRun extends Model
{
    protected $fillable = ['worker'];
}
