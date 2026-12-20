<?php

return [
    'sham_cash_reference_conflict' => 'The transfer reference or payment status changed. Your change was not saved. Review the current status before trying again.',
    'amount_mismatch' => 'The amount does not match. This order requires :amount :currency.',
    'currency_mismatch' => 'The order must be paid in :currency.',
    'sham_cash_underpaid' => 'The amount received is less than required. This order requires :amount :currency. Contact the store to resolve the transfer.',
    'sham_cash_overpaid' => 'The amount received is more than required. This order requires :amount :currency. The transfer is awaiting review.',
    'sham_cash_currency_mismatch' => 'The transfer currency differs from the order currency. This order requires :amount :currency. The transfer is awaiting review.',
    'sham_cash_matched' => 'The received amount and currency match the order.',
];
