<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

if (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}

/*
 * Prepara um banco de teste limpo (sufixo _test) a cada execução:
 * cria o banco se preciso, aplica as migrations e carrega os dados fictícios.
 * Defina SKIP_DB_SETUP=1 para pular (ex.: rodar só a suíte Unit sem banco).
 */
if (!getenv('SKIP_DB_SETUP')) {
    $console = escapeshellarg(PHP_BINARY).' '.escapeshellarg(dirname(__DIR__).'/bin/console').' --env=test --no-interaction --quiet ';
    foreach ([
        'doctrine:database:drop --force --if-exists',
        'doctrine:database:create',
        'doctrine:migrations:migrate',
        'doctrine:fixtures:load',
    ] as $comando) {
        passthru($console.$comando, $codigo);
        if (0 !== $codigo) {
            fwrite(STDERR, "Falha ao preparar o banco de teste: {$comando}\n");
            exit(1);
        }
    }
}
