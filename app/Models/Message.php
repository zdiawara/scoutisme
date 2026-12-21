<?php

namespace App\Models;

use App\Traits\Audit;
use EloquentFilter\Filterable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Message extends Model
{
    use Audit, Filterable, HasUuids, LogsActivity;

    protected $fillable = [
        'objet',
        'contenu',
        'destinataires',
        'critere',
    ];

    protected $hidden = ['attachments'];

    protected $casts = [
        'destinataires' => 'array',
        'critere' => 'array',
        'attachments' => 'array',
    ];

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(MessageDelivery::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->useLogName('message')
            ->setDescriptionForEvent(function (string $eventName) {
                if ($eventName === 'updated') {
                    return 'Message '.$this->objet.' modifié';
                }
                if ($eventName === 'created') {
                    return 'Message '.$this->objet.' crée';
                }

                return "Message {$eventName}";
            });
    }
}
