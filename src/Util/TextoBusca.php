<?php

namespace App\Util;

/**
 * Normaliza textos para busca: minúsculas, sem acentos e com espaços simples.
 * Usado tanto na gravação (Parte::nomeBusca) quanto no termo digitado pelo usuário.
 */
final class TextoBusca
{
    public static function normalizar(string $texto): string
    {
        $texto = mb_strtolower(trim($texto), 'UTF-8');
        $semAcento = class_exists(\Normalizer::class)
            ? preg_replace('/\p{Mn}+/u', '', \Normalizer::normalize($texto, \Normalizer::FORM_D) ?: $texto)
            : iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);

        return preg_replace('/\s+/u', ' ', (string) $semAcento) ?? '';
    }

    /** Escapa os curingas do LIKE (% e _) para que o termo do usuário seja tratado literalmente. */
    public static function escaparLike(string $termo): string
    {
        return addcslashes($termo, '%_\\');
    }
}
