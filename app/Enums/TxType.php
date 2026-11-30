<?php

namespace App\Enums;

enum TxType: string
{
    case ClientPayment = 'client_payment';
    case DriverDisbursement = 'driver_disbursement';
    case Fuel = 'fuel';
    case Expense = 'expense';

    public function label(): string
    {
        return match ($this) {
            self::ClientPayment => 'Client payment',
            self::DriverDisbursement => 'Driver per-diem / advance',
            self::Fuel => 'Fuel',
            self::Expense => 'Other expense',
        };
    }
}
