<?php

namespace App\Support;

final class CashierAccess
{
    public const PERMISSIONS = ['view invoices', 'view payment', 'confirm payment'];

    public const ROUTES = ['payments.index', 'payments.show', 'payments.confirm', 'invoices.index', 'invoices.show'];
}
