<?php

namespace App\Enums;

enum TxStatus: string
{
    case Matched = 'matched';     // attached to a trip and counted in P&L
    case Unmatched = 'unmatched'; // money received, but no valid Trip ID -> review queue
    case Pending = 'pending';     // STK push / B2C sent, waiting for Safaricom's callback
    case Failed = 'failed';
}
