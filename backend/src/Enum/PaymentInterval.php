<?php
namespace App\Enum;
enum PaymentInterval: int
{
    case Monthly = 12;
    case Quarterly = 4;
    case Yearly = 1;
}
