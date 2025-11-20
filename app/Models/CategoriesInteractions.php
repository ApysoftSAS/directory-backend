<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class CategoriesInteractions extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'categories_interactions';
    protected $primaryKey = 'category_interaction_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'category_interaction_id',
        'category_id',
        'count',
    ];
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }
}
