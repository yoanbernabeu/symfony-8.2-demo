<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('tenant:users:import', description: 'Importe des utilisateurs depuis un CSV')]
final class ImportTenantUsersCommand
{
    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'Le fichier CSV à importer')] string $file,
        #[Option(description: 'Le nom du tenant')] string $tenant = 'acme',
        #[Option(description: 'Simuler sans rien écrire')] bool $dryRun = false,
    ): int {
        $rows = array_map(str_getcsv(...), array_slice(file($file, \FILE_IGNORE_NEW_LINES | \FILE_SKIP_EMPTY_LINES), 1));

        $io->title(\sprintf('Import dans le tenant "%s"%s', $tenant, $dryRun ? ' (dry-run)' : ''));
        $io->table(['Email', 'Nom'], $rows);
        $io->success(\sprintf('%d utilisateur(s) %s.', \count($rows), $dryRun ? 'à importer' : 'importé(s)'));

        return Command::SUCCESS;
    }
}
