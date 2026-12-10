<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['reviewed_by', 'transfer_reference', 'required_amount', 'required_currency', 'received_amount', 'received_currency', 'reason'])]
class ShamCashReview extends Model
{
    use BelongsToStore;
    public function details(): array
    {
        return [
            'reason' => $this->reason,
            'required_amount' => (string) $this->required_amount,
            'required_currency' => $this->required_currency,
            'received_amount' => (string) $this->received_amount,
            'received_currency' => $this->received_currency,
            'shortfall' => $this->reason === 'underpaid'
                ? (string) BigDecimal::of((string) $this->required_amount)->minus((string) $this->received_amount)
                : null,
            'message' => __('payment.sham_cash_'.$this->reason, ['amount' => $this->required_amount, 'currency' => $this->required_currency]),
        ];
    }
}
