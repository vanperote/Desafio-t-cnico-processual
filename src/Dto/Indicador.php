<?php

namespace App\Dto;

final class Indicador
{
    public function __construct(
        public readonly string $chave,
        public readonly string $rotulo,
        public readonly int $valor,
    ) {
    }
}
