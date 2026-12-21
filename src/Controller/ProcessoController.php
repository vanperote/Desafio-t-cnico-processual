<?php

namespace App\Controller;

use App\Service\ConsultaProcessos;
use App\Service\SimuladorDeEstados;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

final class ProcessoController extends AbstractController
{
    /** Conteúdo do painel lateral (offcanvas) de detalhes. */
    #[Route('/processos/{id}/detalhes', name: 'processo_detalhes', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    public function detalhes(int $id, Request $request, ConsultaProcessos $consulta, SimuladorDeEstados $simulador): Response
    {
        $simulador->aplicar($request);

        $detalhe = $consulta->detalhar($id) ?? throw new NotFoundHttpException('Processo não encontrado.');

        $response = $this->render('processo/_detalhes.html.twig', ['detalhe' => $detalhe]);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
