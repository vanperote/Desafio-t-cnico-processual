<?php

namespace App\Controller;

use App\Service\ConsultaProcessos;
use App\Service\Favoritos;
use App\Service\SimuladorDeEstados;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

final class FavoritoController extends AbstractController
{
    public const CSRF_ID = 'favorito';

    #[Route('/favoritos', name: 'favoritos', methods: ['GET'])]
    public function index(ConsultaProcessos $consulta): Response
    {
        return $this->render('favoritos/index.html.twig', $consulta->favoritos());
    }

    /**
     * PUT marca e DELETE desmarca: verbos idempotentes, então repetir a requisição
     * (duplo clique, retentativa) nunca inverte o estado por engano - diferente de um "toggle".
     */
    #[Route('/favoritos/{id}', name: 'favorito_alterar', requirements: ['id' => Requirement::DIGITS], methods: ['PUT', 'DELETE'])]
    public function alterar(int $id, Request $request, Favoritos $favoritos, SimuladorDeEstados $simulador): JsonResponse
    {
        if (!$this->isCsrfTokenValid(self::CSRF_ID, (string) $request->headers->get('X-CSRF-Token'))) {
            throw new AccessDeniedHttpException('Token CSRF inválido.');
        }
        $simulador->aplicar($request);

        $favoritar = 'PUT' === $request->getMethod();
        $favoritar ? $favoritos->marcar($id) : $favoritos->desmarcar($id);

        return $this->json(['processo' => $id, 'favorito' => $favoritar]);
    }
}
