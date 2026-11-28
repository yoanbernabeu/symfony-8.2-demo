<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\CommandChain;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

// Le groupe "tenant" et son option partagée --name, déclarés une seule fois
#[AsCommand('tenant', description: 'Gère les tenants', options: [
    new InputOption('name', null, InputOption::VALUE_REQUIRED, 'Le nom du tenant', 'acme'),
])]
final class TenantCommands
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/data/users.csv')] private string $usersFile,
    ) {
    }

    // php bin/console tenant --name=acme users import data/new-users.csv --dry-run
    #[AsCommand('users:import', description: 'Importe des utilisateurs depuis un CSV')]
    public function importUsers(
        SymfonyStyle $io,
        CommandChain $chain,
        #[Argument(description: 'Le fichier CSV à importer')] string $file,
        #[Option(description: 'Simuler sans rien écrire')] bool $dryRun = false,
    ): int {
        $tenant = $this->tenant($chain);
        $rows = array_map(str_getcsv(...), array_slice(file($file, \FILE_IGNORE_NEW_LINES | \FILE_SKIP_EMPTY_LINES), 1));

        $io->title(\sprintf('Import dans le tenant "%s"%s', $tenant, $dryRun ? ' (dry-run)' : ''));
        $io->table(['Email', 'Nom'], $rows);
        $io->success(\sprintf('%d utilisateur(s) %s.', \count($rows), $dryRun ? 'à importer' : 'importé(s)'));

        return Command::SUCCESS;
    }

    // php bin/console tenant --name=globex users list
    #[AsCommand('users:list', description: 'Liste les utilisateurs d\'un tenant')]
    public function listUsers(SymfonyStyle $io, CommandChain $chain): int
    {
        $tenant = $this->tenant($chain);
        $rows = array_map(str_getcsv(...), array_slice(file($this->usersFile, \FILE_IGNORE_NEW_LINES | \FILE_SKIP_EMPTY_LINES), 1));
        $rows = array_values(array_filter($rows, static fn (array $row) => $row[0] === $tenant));

        $io->title(\sprintf('Utilisateurs du tenant "%s"', $tenant));
        $io->table(['Tenant', 'Email', 'Nom'], $rows);

        return Command::SUCCESS;
    }

    // L'option --name n'existe que dans la syntaxe à espaces : "tenant --name=globex users list".
    // Avec "tenant:users:list", le groupe n'est pas exécuté et getInput('tenant') renvoie null.
    private function tenant(CommandChain $chain): string
    {
        return $chain->getInput('tenant')?->getOption('name') ?? 'acme';
    }
}
