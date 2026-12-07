<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsEnvoi extends Model
{
    protected $fillable = [
        'entreprise_id',
        'personnel_id',
        'telephone',
        'message',
        'statut',
        'erreur',
        'envoye_par_id',
    ];

    public function personnel()
    {
        return $this->belongsTo(Personnel::class);
    }

    public function envoyePar()
    {
        return $this->belongsTo(User::class, 'envoye_par_id');
    }
}
