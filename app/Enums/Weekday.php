<?php

namespace App\Enums;

enum Weekday: int
{
    case Senin = 1;
    case Selasa = 2;
    case Rabu = 3;
    case Kamis = 4;
    case Jumat = 5;
    case Sabtu = 6;

    public function label(): string
    {
        return $this->name;
    }
}
