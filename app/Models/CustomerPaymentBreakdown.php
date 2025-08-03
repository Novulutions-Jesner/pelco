<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerPaymentBreakdown extends Model
{
    use HasFactory;

    protected $table = 'customer_payment_breakdown';
    protected $guarded = ['id', 'created_at', 'updated_at'];

}
