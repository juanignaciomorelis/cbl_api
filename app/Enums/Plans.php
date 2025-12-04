<?php

namespace App\Enums;

enum Plans: int
{
    case Individuo = 1;
    case Basic = 2;
    case Standard = 3;
    case Pro = 4;
    case Full = 5;
    case Prueba = 6;
    case Contable = 7;
    case Contadores = 7;
    case Free = 99;
    case Freemium = 100;
    case BasicNew = 101;
    case StandardNew = 102;
    case ProNew = 103;
    case FullNew = 104;
    case Enterprise = 105;
}
