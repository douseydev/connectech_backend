<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Produit extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom', 'description', 'prix', 'stock', 'disponible', 'image', 'date_ajout', 'categorie_id', 'user_id',
        'image_public_id'
    ];

    // Relation avec la catégorie
    public function categorie()
    {
        return $this->belongsTo(Categorie::class);
    }

   
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
