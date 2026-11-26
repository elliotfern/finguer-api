<?php

declare(strict_types=1);

namespace App\Command;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:db:ping',
    description: 'Comprueba conexión DBAL ejecutando SELECT 1'
)]
final class DbPingCommand extends Command
{
    public function __construct(private readonly Connection $conn)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $val = $this->conn->fetchOne('SELECT 1');
        $db  = $this->conn->fetchOne('SELECT DATABASE()');
        $ver = $this->conn->fetchOne('SELECT VERSION()');

        $output->writeln('SELECT 1 => '.$val);
        $output->writeln('DATABASE() => '.$db);
        $output->writeln('VERSION() => '.$ver);

        return Command::SUCCESS;
    }
}
