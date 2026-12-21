<?php

namespace App\Models;

use App\Traits\Audit;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Sanction extends Model
{
    use HasUuids, Audit, LogsActivity;

    public const TYPES = [
        'avertissement' => 'Avertissement',
        'blame' => 'Blâme',
        'suspension' => 'Suspension temporaire',
        'exclusion_temporaire' => 'Exclusion temporaire',
        'exclusion_definitive' => 'Exclusion définitive',
    ];

    protected $fillable = [
        'personne_id',
        'type',
        'motif',
        'date_sanction',
        'date_fin',
        'observations',
        'created_by',
        'modified_by',
    ];

    protected $casts = [
        'date_sanction' => 'date:Y-m-d',
        'date_fin' => 'date:Y-m-d',
    ];

    public function personne(): BelongsTo
    {
        return $this->belongsTo(Personne::class);
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->useLogName('sanction')
            ->setDescriptionForEvent(fn (string $eventName) => "Sanction {$eventName} pour la personne {$this->personne_id}");
    }
}
