<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'description',
        'image',
        'quantity',
        'min_stock',
        'price',
    ];
 
    protected $casts = [
        'price'     => 'float',
        'quantity'  => 'integer',
        'min_stock' => 'integer',
    ];
 
    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
