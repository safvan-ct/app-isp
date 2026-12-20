<?php
namespace App\Models;

use App\Enums\ApiRefusalReason;
use Illuminate\Database\Eloquent\Model;

/** The calls of one address that the API refused on one day for one reason. Written only by the WatchApi middleware. */
class ApiRefusal extends Model
{
    /** IP addresses are personal data: they are not kept longer. */
    public const KEEP_DAYS = 30;

    public $timestamps = false;

    protected $fillable = ['date', 'ip', 'reason', 'hits', 'last_url', 'user_agent', 'first_at', 'last_at'];

    protected $casts = [
        'date'     => 'date:Y-m-d',
        'reason'   => ApiRefusalReason::class,
        'hits'     => 'integer',
        'first_at' => 'datetime',
        'last_at'  => 'datetime',
    ];
}
