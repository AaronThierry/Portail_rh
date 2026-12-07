<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnniversaireEnvoi extends Model
{
    protected $fillable = [
        'entreprise_id',
        'personnel_id',
        'date',
        'sms_tente',
        'sms_ok',
        'sms_erreur',
    ];

    protected $casts = [
        'date' => 'date',
        'sms_tente' => 'boolean',
        'sms_ok' => 'boolean',
    ];

    public function personnel()
    {
        return $this->belongsTo(Personnel::class);
    }

    public function entreprise()
    {
        return $this->belongsTo(Entreprise::class);
    }
}
