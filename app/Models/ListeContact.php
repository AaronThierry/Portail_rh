<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ListeContact extends Model
{
    protected $table = 'listes_contacts';

    protected $fillable = [
        'entreprise_id',
        'nom',
        'description',
        'created_by',
    ];

    public function entreprise()
    {
        return $this->belongsTo(Entreprise::class);
    }

    public function membres()
    {
        return $this->belongsToMany(Personnel::class, 'liste_contact_personnel');
    }
}
