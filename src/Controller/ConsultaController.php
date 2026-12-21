<?php

namespace App\Controller;

use App\Dto\FiltroProcesso;
use App\Repository\SituacaoRepository;
use App\Service\ConsultaProcessos;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ConsultaController extends AbstractController
{
    public function __construct(
        private readonly ConsultaProcessos $consulta,
        private readonly SituacaoRepository $situacoes,
    ) {
    }

    #[Route('/', name: 'consulta', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $filtro = FiltroProcesso::deRequest($request);

        return $this->render('consulta/index.html.twig', [
            'resultado' => $this->consulta->buscar($filtro),
            'situacoes' => $this->situacoes->todasOrdenadas(),
            'ordens' => FiltroProcesso::ORDENS,
        ]);
    }
}
