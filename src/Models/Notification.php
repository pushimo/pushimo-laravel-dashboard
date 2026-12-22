<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One line of the history: titles and results only, never the text of a message.
 *
 * @property int                             $id
 * @property string                          $uid
 * @property string                          $event
 * @property string                          $title
 * @property string                          $status     sent, failed or skipped
 * @property ?string                         $reason
 * @property string                          $priority
 * @property ?int                            $devices
 * @property \Illuminate\Support\Carbon      $created_at
 */
class Notification extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'pushimo_dashboard_notifications';
    protected $guarded = [];
    protected $casts = ['devices' => 'integer', 'created_at' => 'datetime'];

    public function getConnectionName(): ?string
    {
        return config('pushimo-dashboard.database_connection') ?: parent::getConnectionName();
    }
}
