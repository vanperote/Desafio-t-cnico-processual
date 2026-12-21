<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

/**
 * Estrutura inicial, conforme o modelo de dados de apoio (+ situacao.chave/ordem, parte.nome_busca,
 * processo.numero_normalizado e a tabela favorito).
 *
 * Escrita com a API de Schema do Doctrine (e não SQL cru) para gerar o DDL correto tanto em
 * PostgreSQL quanto em MySQL/MariaDB.
 */
final class Version20261221120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Cria tabelas do módulo de consulta processual';
    }

    public function up(Schema $schema): void
    {
        $classe = $schema->createTable('classe');
        $classe->addColumn('cod_classe', Types::INTEGER, ['autoincrement' => true]);
        $classe->addColumn('descricao', Types::STRING, ['length' => 100]);
        $classe->setPrimaryKey(['cod_classe']);

        $assunto = $schema->createTable('assunto');
        $assunto->addColumn('cod_assunto', Types::INTEGER, ['autoincrement' => true]);
        $assunto->addColumn('descricao', Types::STRING, ['length' => 200]);
        $assunto->setPrimaryKey(['cod_assunto']);

        $situacao = $schema->createTable('situacao');
        $situacao->addColumn('cod_sit', Types::INTEGER, ['autoincrement' => true]);
        $situacao->addColumn('chave', Types::STRING, ['length' => 30]);
        $situacao->addColumn('descricao', Types::STRING, ['length' => 50]);
        $situacao->addColumn('ordem', Types::SMALLINT, ['default' => 0]);
        $situacao->setPrimaryKey(['cod_sit']);
        $situacao->addUniqueIndex(['chave'], 'UNIQ_90B2A374EB8ACFDC');

        $polo = $schema->createTable('polo');
        $polo->addColumn('cod_polo', Types::INTEGER, ['autoincrement' => true]);
        $polo->addColumn('descricao', Types::STRING, ['length' => 50]);
        $polo->setPrimaryKey(['cod_polo']);

        $tipo = $schema->createTable('tipo_movimento');
        $tipo->addColumn('cod_tipo_mov', Types::INTEGER, ['autoincrement' => true]);
        $tipo->addColumn('descricao', Types::STRING, ['length' => 200]);
        $tipo->setPrimaryKey(['cod_tipo_mov']);

        $parte = $schema->createTable('parte');
        $parte->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $parte->addColumn('nome', Types::STRING, ['length' => 200]);
        $parte->addColumn('nome_busca', Types::STRING, ['length' => 200]);
        $parte->addColumn('tipo', Types::STRING, ['length' => 2, 'fixed' => true]);
        $parte->addColumn('cpf_cnpj', Types::STRING, ['length' => 20]);
        $parte->addColumn('advogado', Types::STRING, ['length' => 1, 'fixed' => true]);
        $parte->setPrimaryKey(['id']);
        $parte->addIndex(['nome_busca'], 'idx_parte_nome_busca');

        $processo = $schema->createTable('processo');
        $processo->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $processo->addColumn('numero_processo', Types::STRING, ['length' => 30]);
        $processo->addColumn('numero_normalizado', Types::STRING, ['length' => 25]);
        $processo->addColumn('cod_classe', Types::INTEGER);
        $processo->addColumn('cod_assunto', Types::INTEGER);
        $processo->addColumn('cod_sit', Types::INTEGER);
        $processo->addColumn('data_distribuicao', Types::DATE_IMMUTABLE);
        $processo->addColumn('data_ultima_mov', Types::DATETIME_IMMUTABLE, ['notnull' => false]);
        $processo->addColumn('descricao', Types::TEXT, ['notnull' => false]);
        $processo->setPrimaryKey(['id']);
        $processo->addUniqueIndex(['numero_processo'], 'UNIQ_16E5B82DB7F27F4D');
        $processo->addIndex(['cod_classe'], 'IDX_16E5B82DE5F9B05A');
        $processo->addIndex(['cod_assunto'], 'IDX_16E5B82D9927FB74');
        $processo->addIndex(['cod_sit'], 'IDX_16E5B82D94AC4932');
        $processo->addIndex(['numero_normalizado'], 'idx_processo_numero_normalizado');
        $processo->addIndex(['data_ultima_mov'], 'idx_processo_data_ultima_mov');
        $processo->addForeignKeyConstraint('classe', ['cod_classe'], ['cod_classe'], [], 'FK_16E5B82DE5F9B05A');
        $processo->addForeignKeyConstraint('assunto', ['cod_assunto'], ['cod_assunto'], [], 'FK_16E5B82D9927FB74');
        $processo->addForeignKeyConstraint('situacao', ['cod_sit'], ['cod_sit'], [], 'FK_16E5B82D94AC4932');

        $vinculo = $schema->createTable('processo_parte');
        $vinculo->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $vinculo->addColumn('processo_id', Types::INTEGER);
        $vinculo->addColumn('parte_id', Types::INTEGER);
        $vinculo->addColumn('cod_polo', Types::INTEGER);
        $vinculo->setPrimaryKey(['id']);
        $vinculo->addIndex(['processo_id'], 'IDX_7523C5C6AAA822D2');
        $vinculo->addIndex(['parte_id'], 'IDX_7523C5C63BF3F87E');
        $vinculo->addIndex(['cod_polo'], 'IDX_7523C5C6536F2588');
        $vinculo->addUniqueIndex(['processo_id', 'parte_id', 'cod_polo'], 'uniq_processo_parte_polo');
        $vinculo->addForeignKeyConstraint('processo', ['processo_id'], ['id'], ['onDelete' => 'CASCADE'], 'FK_7523C5C6AAA822D2');
        $vinculo->addForeignKeyConstraint('parte', ['parte_id'], ['id'], [], 'FK_7523C5C63BF3F87E');
        $vinculo->addForeignKeyConstraint('polo', ['cod_polo'], ['cod_polo'], [], 'FK_7523C5C6536F2588');

        $movimentacao = $schema->createTable('movimentacao');
        $movimentacao->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $movimentacao->addColumn('processo_id', Types::INTEGER);
        $movimentacao->addColumn('cod_tipo_mov', Types::INTEGER);
        $movimentacao->addColumn('data_movimentacao', Types::DATETIME_IMMUTABLE);
        $movimentacao->addColumn('descricao', Types::TEXT);
        $movimentacao->setPrimaryKey(['id']);
        $movimentacao->addIndex(['processo_id'], 'IDX_C1BF366AAAA822D2');
        $movimentacao->addIndex(['cod_tipo_mov'], 'IDX_C1BF366A3CC4AF23');
        $movimentacao->addIndex(['processo_id', 'data_movimentacao'], 'idx_movimentacao_processo_data');
        $movimentacao->addForeignKeyConstraint('processo', ['processo_id'], ['id'], ['onDelete' => 'CASCADE'], 'FK_C1BF366AAAA822D2');
        $movimentacao->addForeignKeyConstraint('tipo_movimento', ['cod_tipo_mov'], ['cod_tipo_mov'], [], 'FK_C1BF366A3CC4AF23');

        $favorito = $schema->createTable('favorito');
        $favorito->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $favorito->addColumn('processo_id', Types::INTEGER);
        $favorito->addColumn('criado_em', Types::DATETIME_IMMUTABLE);
        $favorito->setPrimaryKey(['id']);
        $favorito->addUniqueIndex(['processo_id'], 'uniq_favorito_processo');
        $favorito->addForeignKeyConstraint('processo', ['processo_id'], ['id'], ['onDelete' => 'CASCADE'], 'FK_881067C7AAA822D2');
    }

    public function down(Schema $schema): void
    {
        foreach (['favorito', 'movimentacao', 'processo_parte', 'processo', 'parte', 'tipo_movimento', 'polo', 'situacao', 'assunto', 'classe'] as $tabela) {
            $schema->dropTable($tabela);
        }
    }
}
