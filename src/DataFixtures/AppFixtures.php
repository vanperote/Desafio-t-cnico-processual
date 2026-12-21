<?php

namespace App\DataFixtures;

use App\Entity\Assunto;
use App\Entity\Classe;
use App\Entity\Favorito;
use App\Entity\Parte;
use App\Entity\Polo;
use App\Entity\Processo;
use App\Entity\Situacao;
use App\Entity\TipoMovimento;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Dados de exemplo 100% fictícios (nomes, números CNJ e documentos inventados).
 * 14 processos, 3 situações, de 3 a 5 movimentações por processo, 4 favoritos.
 *
 * Carregar: php bin/console doctrine:fixtures:load
 */
final class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $situacoes = [];
        foreach ([['em_andamento', 'Em andamento', 1], ['aguardando_ato', 'Aguardando ato', 2], ['baixado', 'Baixado', 3]] as [$chave, $descricao, $ordem]) {
            $manager->persist($situacoes[$chave] = new Situacao($chave, $descricao, $ordem));
        }

        $polos = [];
        foreach ([Polo::ATIVO, Polo::PASSIVO, 'Terceiro', 'Interessado'] as $descricao) {
            $manager->persist($polos[$descricao] = new Polo($descricao));
        }

        $tipos = [];
        foreach (['Distribuição', 'Despacho', 'Decisão', 'Sentença', 'Juntada de petição', 'Juntada de documento', 'Conclusão ao juiz',
            'Expedição de intimação', 'Expedição de mandado', 'Audiência designada', 'Arquivamento', 'Trânsito em julgado'] as $descricao) {
            $manager->persist($tipos[$descricao] = new TipoMovimento($descricao));
        }

        $classes = [];
        $assuntos = [];
        $partes = [];
        $classe = static function (string $d) use (&$classes, $manager): Classe {
            return $classes[$d] ??= (static function () use ($d, $manager) { $c = new Classe($d); $manager->persist($c); return $c; })();
        };
        $assunto = static function (string $d) use (&$assuntos, $manager): Assunto {
            return $assuntos[$d] ??= (static function () use ($d, $manager) { $a = new Assunto($d); $manager->persist($a); return $a; })();
        };
        $parte = static function (string $nome, string $tipo, string $doc, string $adv = 'S') use (&$partes, $manager): Parte {
            return $partes[$nome] ??= (static function () use ($nome, $tipo, $doc, $adv, $manager) { $p = new Parte($nome, $tipo, $doc, $adv); $manager->persist($p); return $p; })();
        };

        // [número, classe, assunto, situação, distribuição, autor, réu, favorito, [[tipo, data, descrição], ...]]
        $dados = [
            ['0001234-56.2024.8.19.0001', 'Ação Civil Pública', 'Responsabilidade Civil', 'em_andamento', '2024-01-10', ['João da Silva', 'PF', '000.000.001-91'], ['Município de Vila Nova', 'PJ', '00.000.001/0001-91'], true, [
                ['Distribuição', '2024-01-10 09:00', 'Processo distribuído.'],
                ['Juntada de petição', '2026-11-10 16:48', 'Petição da parte autora.'],
                ['Conclusão ao juiz', '2026-11-14 09:15', 'Conclusos para decisão.'],
                ['Despacho', '2026-11-17 14:32', 'Proferido despacho.'],
            ]],
            ['0009876-11.2023.8.19.0001', 'Mandado de Segurança', 'Direito Administrativo', 'aguardando_ato', '2023-03-22', ['Maria Santos', 'PF', '000.000.002-72'], ['Estado do Rio Claro', 'PJ', '00.000.002/0001-72'], false, [
                ['Distribuição', '2023-03-22 10:12', 'Processo distribuído.'],
                ['Decisão', '2023-04-05 15:30', 'Liminar indeferida.'],
                ['Juntada de documento', '2026-11-03 11:20', 'Informações da autoridade coatora.'],
                ['Conclusão ao juiz', '2026-11-16 10:21', 'Conclusos para sentença.'],
            ]],
            ['0012345-77.2022.8.19.0001', 'Execução Fiscal', 'Dívida Ativa', 'em_andamento', '2022-06-01', ['Fazenda Estadual', 'PJ', '00.000.003/0001-53'], ['Empresa Alfa Ltda.', 'PJ', '00.000.004/0001-34'], true, [
                ['Distribuição', '2022-06-01 08:40', 'Processo distribuído.'],
                ['Expedição de mandado', '2022-07-15 13:00', 'Mandado de citação expedido.'],
                ['Juntada de petição', '2026-11-14 18:05', 'Exceção de pré-executividade.'],
            ]],
            ['0011111-22.2021.8.19.0001', 'Ação Previdenciária', 'Aposentadoria', 'baixado', '2021-02-18', ['Carlos Pereira', 'PF', '000.000.005-15'], ['Instituto de Previdência', 'PJ', '00.000.006/0001-06'], false, [
                ['Distribuição', '2021-02-18 09:30', 'Processo distribuído.'],
                ['Sentença', '2026-06-20 16:00', 'Pedido julgado procedente.'],
                ['Trânsito em julgado', '2026-09-01 00:00', 'Certificado o trânsito em julgado.'],
                ['Arquivamento', '2026-11-10 09:03', 'Autos arquivados definitivamente.'],
            ]],
            ['0020456-39.2024.8.19.0001', 'Procedimento Comum Cível', 'Contratos Bancários', 'aguardando_ato', '2024-05-07', ['Ana Ribeiro', 'PF', '000.000.007-87'], ['Banco Horizonte S.A.', 'PJ', '00.000.008/0001-68'], false, [
                ['Distribuição', '2024-05-07 14:10', 'Processo distribuído.'],
                ['Despacho', '2024-05-20 11:00', 'Cite-se.'],
                ['Expedição de intimação', '2026-11-09 15:40', 'Intimação da parte ré para réplica.'],
            ]],
            ['0031678-05.2023.8.19.0001', 'Cobrança', 'Condomínio', 'em_andamento', '2023-08-30', ['Condomínio Solar', 'PJ', '00.000.009/0001-49'], ['Pedro Almeida', 'PF', '000.000.010-30', 'N'], true, [
                ['Distribuição', '2023-08-30 10:00', 'Processo distribuído.'],
                ['Juntada de documento', '2026-10-28 09:45', 'Planilha de débitos atualizada.'],
                ['Audiência designada', '2026-11-08 11:12', 'Audiência de conciliação designada.'],
            ]],
            ['0044890-61.2022.8.19.0001', 'Indenização por Danos Morais', 'Responsabilidade Civil', 'baixado', '2022-09-12', ['Luciana Costa', 'PF', '000.000.011-11'], ['Construtora Pilar Ltda.', 'PJ', '00.000.012/0001-02'], false, [
                ['Distribuição', '2022-09-12 13:25', 'Processo distribuído.'],
                ['Sentença', '2026-08-14 17:00', 'Acordo homologado.'],
                ['Trânsito em julgado', '2026-11-05 17:25', 'Certificado o trânsito em julgado.'],
            ]],
            ['0052013-84.2024.8.19.0001', 'Ação Penal', 'Crimes contra o Patrimônio', 'em_andamento', '2024-02-02', ['Ministério Público', 'PJ', '00.000.013/0001-93'], ['Rafael Moura', 'PF', '000.000.014-64'], false, [
                ['Distribuição', '2024-02-02 08:00', 'Denúncia recebida.'],
                ['Audiência designada', '2026-09-15 14:00', 'Audiência de instrução designada.'],
                ['Decisão', '2026-11-04 13:50', 'Indeferido pedido de diligência.'],
            ]],
            ['0067234-18.2023.8.19.0001', 'Obrigação de Fazer', 'Planos de Saúde', 'aguardando_ato', '2023-11-21', ['Beatriz Lima', 'PF', '000.000.015-45'], ['Operadora Saúde Mais', 'PJ', '00.000.016/0001-26'], true, [
                ['Distribuição', '2023-11-21 16:20', 'Processo distribuído.'],
                ['Decisão', '2023-11-22 10:00', 'Tutela de urgência deferida.'],
                ['Conclusão ao juiz', '2026-11-01 08:44', 'Conclusos para decisão.'],
            ]],
            ['0078345-50.2021.8.19.0001', 'Ação de Despejo', 'Locação de Imóvel', 'baixado', '2021-04-09', ['Marcos Vieira', 'PF', '000.000.017-07'], ['Transportes Rota Sul', 'PJ', '00.000.018/0001-07'], false, [
                ['Distribuição', '2021-04-09 11:11', 'Processo distribuído.'],
                ['Sentença', '2025-12-01 15:00', 'Despejo decretado.'],
                ['Arquivamento', '2026-10-29 16:10', 'Autos arquivados.'],
            ]],
            ['0089456-93.2024.8.19.0001', 'Mandado de Segurança', 'Concurso Público', 'em_andamento', '2024-07-15', ['Fernanda Rocha', 'PF', '000.000.019-98'], ['Município de Vila Nova', 'PJ', '00.000.001/0001-91'], false, [
                ['Distribuição', '2024-07-15 09:50', 'Processo distribuído.'],
                ['Despacho', '2024-07-16 12:00', 'Notifique-se a autoridade coatora.'],
                ['Juntada de documento', '2026-10-27 10:05', 'Parecer do Ministério Público.'],
            ]],
            ['0090567-26.2022.8.19.0001', 'Procedimento Comum Cível', 'Seguro', 'aguardando_ato', '2022-10-03', ['Paulo Martins', 'PF', '000.000.020-21'], ['Seguradora Atlântica', 'PJ', '00.000.020/0001-21'], false, [
                ['Distribuição', '2022-10-03 15:15', 'Processo distribuído.'],
                ['Decisão', '2026-09-30 11:40', 'Deferida prova pericial.'],
                ['Expedição de mandado', '2026-10-24 14:18', 'Mandado de intimação do perito.'],
            ]],
            ['0101678-12.2025.8.19.0001', 'Procedimento Comum Cível', 'Direito do Consumidor', 'em_andamento', '2025-03-18', ['Gabriela Nunes', 'PF', '000.000.021-02'], ['Loja Virtual Ponto Certo Ltda.', 'PJ', '00.000.021/0001-02'], false, [
                ['Distribuição', '2025-03-18 10:30', 'Processo distribuído.'],
                ['Audiência designada', '2025-05-10 09:00', 'Audiência de conciliação designada.'],
                ['Despacho', '2026-10-20 17:05', 'Especifiquem as partes as provas.'],
            ]],
            ['0112789-47.2025.8.19.0001', 'Execução de Título Extrajudicial', 'Contratos Bancários', 'baixado', '2025-01-27', ['Banco Horizonte S.A.', 'PJ', '00.000.008/0001-68'], ['Oficina Mecânica Rápida ME', 'PJ', '00.000.022/0001-93'], false, [
                ['Distribuição', '2025-01-27 08:25', 'Processo distribuído.'],
                ['Juntada de petição', '2025-06-02 13:00', 'Notícia de pagamento integral.'],
                ['Sentença', '2025-06-20 15:45', 'Extinção pela satisfação da obrigação.'],
                ['Arquivamento', '2025-08-11 10:00', 'Autos arquivados.'],
            ]],
        ];

        foreach ($dados as [$numero, $nomeClasse, $nomeAssunto, $chaveSituacao, $distribuicao, $autor, $reu, $favorito, $movimentacoes]) {
            $processo = new Processo(
                $numero,
                $classe($nomeClasse),
                $assunto($nomeAssunto),
                $situacoes[$chaveSituacao],
                new \DateTimeImmutable($distribuicao),
                \sprintf('%s — %s.', $nomeClasse, $nomeAssunto),
            );
            $processo->adicionarParte($parte(...$autor), $polos[Polo::ATIVO]);
            $processo->adicionarParte($parte(...$reu), $polos[Polo::PASSIVO]);

            foreach ($movimentacoes as [$tipo, $data, $descricao]) {
                $processo->registrarMovimentacao($tipos[$tipo], new \DateTimeImmutable($data), $descricao);
            }
            $manager->persist($processo);

            if ($favorito) {
                $manager->persist(new Favorito($processo));
            }
        }

        $manager->flush();
    }
}
