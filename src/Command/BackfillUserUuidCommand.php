<?php

declare(strict_types=1);

namespace App\Command;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:backfill-user-uuid',
    description: 'Rellena usuarios.uuid (BINARY(16)) con UUIDv7 para los registros existentes.'
)]
final class BackfillUserUuidCommand extends Command
{
    public function __construct(private readonly Connection $conn)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $pending = (int) $this->conn->fetchOne('SELECT COUNT(*) FROM usuarios WHERE uuid IS NULL');
        if ($pending <= 0) {
            $output->writeln('<info>No hay usuarios pendientes. Todo OK.</info>');
            return Command::SUCCESS;
        }

        $output->writeln("Pendientes: {$pending}");

        $batchSize = 500;
        $updatedTotal = 0;

        while (true) {
            $ids = $this->conn->fetchFirstColumn(
                'SELECT id FROM usuarios WHERE uuid IS NULL ORDER BY id ASC LIMIT :lim',
                ['lim' => $batchSize],
                ['lim' => ParameterType::INTEGER]
            );

            if (!$ids) {
                break;
            }

            $this->conn->beginTransaction();
            try {
                foreach ($ids as $id) {
                    $id = (int) $id;

                    // Generar UUIDv7
                    $uuidStr = Uuid::uuid7()->toString();

                    // Guardar en binario(16)
                    $bytes = Uuid::fromString($uuidStr)->getBytes();

                    $this->conn->executeStatement(
                        'UPDATE usuarios SET uuid = :uuid WHERE id = :id AND uuid IS NULL',
                        ['uuid' => $bytes, 'id' => $id],
                        ['uuid' => ParameterType::BINARY, 'id' => ParameterType::INTEGER]
                    );

                    $updatedTotal++;
                }

                $this->conn->commit();
                $output->writeln("Actualizados: {$updatedTotal}");
            } catch (\Throwable $e) {
                $this->conn->rollBack();
                $output->writeln('<error>Error: '.$e->getMessage().'</error>');
                return Command::FAILURE;
            }
        }

        $left = (int) $this->conn->fetchOne('SELECT COUNT(*) FROM usuarios WHERE uuid IS NULL');
        $output->writeln("Pendientes tras backfill: {$left}");

        return $left === 0 ? Command::SUCCESS : Command::FAILURE;
    }
}
