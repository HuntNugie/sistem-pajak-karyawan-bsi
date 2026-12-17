<?php

namespace App;

enum StatusPtkp: string
{
    case Tk0 = 'TK/0';
    case Tk1 = 'TK/1';
    case Tk2 = 'TK/2';
    case Tk3 = 'TK/3';
    case K0 = 'K/0';
    case K1 = 'K/1';
    case K2 = 'K/2';
    case K3 = 'K/3';

    public function kategoriTer(): string
    {
        return match ($this) {
            self::Tk0, self::Tk1, self::K0 => 'A',
            self::Tk2, self::Tk3, self::K1, self::K2 => 'B',
            self::K3 => 'C',
        };
    }

    public function statusPerkawinan(): string
    {
        return explode('/', $this->value)[0];
    }

    public function tanggungan(): int
    {
        return (int) explode('/', $this->value)[1];
    }

    public function labelPerkawinan(): string
    {
        return $this->statusPerkawinan() === 'K' ? 'Kawin' : 'Tidak kawin';
    }

    public function nominalDefault(): int
    {
        return 54_000_000 + (4_500_000 * ($this->tanggungan() + (int) ($this->statusPerkawinan() === 'K')));
    }

    public function label(): string
    {
        return $this->labelPerkawinan().', '.$this->tanggungan().' tanggungan';
    }
}
