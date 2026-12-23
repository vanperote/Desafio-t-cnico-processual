<?php

namespace App\Controller;

use App\Dto\FiltroProcesso;
use App\Repository\SituacaoRepository;
use App\Service\ConsultaProcessos;
use App\Service\SimuladorDeEstados;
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

    /**
     * Página completa. Renderiza já com o resultado do filtro da URL: funciona sem JavaScript
     * (o formulário é um GET comum) e permite compartilhar/favoritar o link de uma busca.
     */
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

    /**
     * Fragmento HTML (indicadores + resultados) consumido por assets/js/consulta.js (fetch).
     * O HTML é gerado pelos mesmos componentes Twig da página, com escape automático.
     */
    #[Route('/processos/busca', name: 'consulta_busca', methods: ['GET'])]
    public function busca(Request $request, SimuladorDeEstados $simulador): Response
    {
        $simulador->aplicar($request);

        $response = $this->render('consulta/_resultados.html.twig', [
            'resultado' => $this->consulta->buscar(FiltroProcesso::deRequest($request)),
            'ordens' => FiltroProcesso::ORDENS,
        ]);
        $response->headers->set('Cache-Control', 'no-store');
        $response->setVary('Accept');

        return $response;
    }
}
