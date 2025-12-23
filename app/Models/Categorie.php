<?php

namespace App\Models;

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Categorie extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom', 'description', 'date_creation'
    ];


    public function produits()
    {
        return $this->hasMany(Produit::class);
    }
}
