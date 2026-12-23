<?php
namespace App\Enum;

enum Deductible: int
{
    case Zero = 0;
    case Min = 150;
    case LowerMid = 300;
    case UpperMid = 500;
    case Max = 1000;

    public function label(): string
    {
        return match ($this) {
            Deductible::Zero => $this->value . ' €',
            Deductible::Min => $this->value . ' €',
            Deductible::LowerMid => $this->value . ' €',
            Deductible::UpperMid => $this->value . ' €',
            Deductible::Max => $this->value . ' €',
        };
    }
    public function discount(): float
    {
        return match ($this) {
            Deductible::Zero => 0.0,
            Deductible::Min => 0.05,
            Deductible::LowerMid => 0.1,
            Deductible::UpperMid => 0.2,
            Deductible::Max => 0.25,
        };
    }
}
