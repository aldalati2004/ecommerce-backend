<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name','description'])]
class PaymentMethod extends Model
{
    use SoftDeletes;
    public function payment(){
        return $this->hasMany(Payment::class,'payment_method_id');
    }
}
