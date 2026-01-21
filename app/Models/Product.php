<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class Product extends Model
{
        use HasFactory;
    protected $table = 'product_details';

  

    /**

     * Write code on Method

     *

     * @return response()

     */

    protected $fillable = [
        'product_name', 
        'product_price',
        'product_description',
        'product_image',
    ];


}
