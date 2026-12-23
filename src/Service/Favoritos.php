<?php

namespace App\Service;

use App\Entity\Favorito;
use App\Repository\FavoritoRepository;
use App\Repository\ProcessoRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Marcar/desmarcar favorito. As duas operações são idempotentes. */
final class Favoritos
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProcessoRepository $processos,
        private readonly FavoritoRepository $favoritos,
    ) {
    }

    public function marcar(int $processoId): void
    {
        if (null !== $this->favoritos->doProcesso($processoId)) {
            return;
        }

        $processo = $this->processos->find($processoId)
            ?? throw new NotFoundHttpException('Processo não encontrado.');

        try {
            $this->em->persist(new Favorito($processo));
            $this->em->flush();
        } catch (UniqueConstraintViolationException) {
            // Duplo clique / duas abas: outra requisição já gravou. O estado final é o desejado.
        }
    }

    public function desmarcar(int $processoId): void
    {
        $favorito = $this->favoritos->doProcesso($processoId);
        if (null !== $favorito) {
            $this->em->remove($favorito);
            $this->em->flush();
        }
    }
}
