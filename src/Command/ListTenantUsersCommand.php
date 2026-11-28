<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand('tenant:users:list', description: 'Liste les utilisateurs d\'un tenant')]
final class ListTenantUsersCommand
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/data/users.csv')] private string $usersFile,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Le nom du tenant')] string $tenant = 'acme',
    ): int {
        $rows = array_map(str_getcsv(...), array_slice(file($this->usersFile, \FILE_IGNORE_NEW_LINES | \FILE_SKIP_EMPTY_LINES), 1));
        $rows = array_values(array_filter($rows, static fn (array $row) => $row[0] === $tenant));

        $io->title(\sprintf('Utilisateurs du tenant "%s"', $tenant));
        $io->table(['Tenant', 'Email', 'Nom'], $rows);

        return Command::SUCCESS;
    }
}
