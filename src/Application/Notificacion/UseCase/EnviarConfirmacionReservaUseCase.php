<?php

declare(strict_types=1);

namespace App\Application\Notificacion\UseCase;

use App\Application\Notificacion\DTO\DatosConfirmacionReserva;
use App\Application\Notificacion\DTO\ResultadoEnvioConfirmacion;
use App\Application\Notificacion\Provider\DatosConfirmacionReservaProviderInterface;
use App\Application\Shared\Email\DTO\EmailMessage;
use App\Application\Shared\Email\EmailSenderInterface;
use App\Domain\Notificacion\Entity\Notificacion;
use App\Domain\Notificacion\Enums\EstadoNotificacion;
use App\Domain\Notificacion\Enums\TipoNotificacion;
use App\Domain\Notificacion\Repository\NotificacionRepositoryInterface;
use App\Domain\Reserva\Enums\EstadoReserva;
use App\Domain\Reserva\Repository\ReservaRepositoryInterface;
use App\Domain\Shared\ValueObjects\Email;

final readonly class EnviarConfirmacionReservaUseCase
{
    private const ASUNTO = 'Confirmación de su reserva en Finguer.com';

    private const DIRECCION_PARKING = 'Carrer de l\'Alt Camp, 9, 08830 Sant Boi de Llobregat, Barcelona';

    public function __construct(
        private ReservaRepositoryInterface $reservaRepository,
        private DatosConfirmacionReservaProviderInterface $datosProvider,
        private NotificacionRepositoryInterface $notificacionRepository,
        private EmailSenderInterface $emailSender,
    ) {
    }

    public function execute(int $reservaId, bool $forzar = false): ResultadoEnvioConfirmacion
    {
        if ($reservaId <= 0) {
            throw new \LogicException('El identificador de la reserva debe ser positivo.');
        }

        $reserva = $this->reservaRepository->findById($reservaId);

        if (null === $reserva) {
            throw new \LogicException(sprintf('No existe la reserva con ID %d.', $reservaId));
        }

        if (EstadoReserva::Pagada !== $reserva->estado()) {
            throw new \LogicException('Solo se pueden enviar confirmaciones de reservas pagadas.');
        }

        if (
            !$forzar
            && $this->notificacionRepository->existeEnviada(
                $reservaId,
                TipoNotificacion::ConfirmacionReserva,
            )
        ) {
            return ResultadoEnvioConfirmacion::omitido();
        }

        $datos = $this->datosProvider->obtener($reservaId);

        if (null === $datos) {
            $mensaje = 'No se han podido obtener los datos necesarios para confirmar la reserva.';

            $this->registrarNotificacion(
                $reservaId,
                null,
                EstadoNotificacion::Error,
                ['reserva_id' => $reservaId],
                $mensaje,
            );

            return ResultadoEnvioConfirmacion::error($mensaje);
        }

        try {
            $this->emailSender->send($this->crearMensaje($datos));
        } catch (\Throwable $exception) {
            $mensaje = $exception->getMessage();

            $this->registrarNotificacion(
                $reservaId,
                $datos->email,
                EstadoNotificacion::Error,
                $this->crearPayload($datos),
                $mensaje,
            );

            return ResultadoEnvioConfirmacion::error($mensaje);
        }

        $this->registrarNotificacion(
            $reservaId,
            $datos->email,
            EstadoNotificacion::Enviada,
            $this->crearPayload($datos),
            null,
        );

        return ResultadoEnvioConfirmacion::enviado();
    }

    private function crearMensaje(DatosConfirmacionReserva $datos): EmailMessage
    {
        $nombre = $this->escapar($datos->nombre);
        $localizador = $this->escapar($datos->localizador);
        $tipo = $this->escapar($datos->tipo);
        $limpieza = $this->escapar($datos->limpieza);
        $entrada = $datos->entrada->format('d/m/Y H:i');
        $salida = $datos->salida->format('d/m/Y H:i');
        $importe = number_format($datos->importe, 2, ',', '.').' €';
        $direccion = $this->escapar(self::DIRECCION_PARKING);

        $html = <<<HTML
            <p>Hola {$nombre},</p>

            <p>Su reserva en Finguer.com ha sido confirmada correctamente.</p>

            <h2>Datos de la reserva</h2>

            <ul>
                <li><strong>Localizador:</strong> {$localizador}</li>
                <li><strong>Tipo de reserva:</strong> {$tipo}</li>
                <li><strong>Entrada:</strong> {$entrada}</li>
                <li><strong>Salida:</strong> {$salida}</li>
                <li><strong>Servicio de limpieza:</strong> {$limpieza}</li>
                <li><strong>Importe:</strong> {$importe}</li>
            </ul>

            <h2>Ubicación del parking</h2>

            <p>{$direccion}</p>

            <p>Gracias por confiar en Finguer.com.</p>
            HTML;

        $texto = <<<TEXT
            Hola {$datos->nombre},

            Su reserva en Finguer.com ha sido confirmada correctamente.

            Datos de la reserva:
            Localizador: {$datos->localizador}
            Tipo de reserva: {$datos->tipo}
            Entrada: {$entrada}
            Salida: {$salida}
            Servicio de limpieza: {$datos->limpieza}
            Importe: {$importe}

            Ubicación del parking:
            {$direccion}

            Gracias por confiar en Finguer.com.
            TEXT;

        return new EmailMessage(
            to: $datos->email,
            toName: $datos->nombre,
            subject: self::ASUNTO,
            htmlBody: $html,
            textBody: $texto,
            bcc: [
                Email::fromString('hello@finguer.com'),
                Email::fromString('elliot@hispantic.com'),
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function crearPayload(
        DatosConfirmacionReserva $datos,
        bool $forzar = false,
    ): array {
        return [
            'reserva_id' => $datos->reservaId,
            'localizador' => $datos->localizador,
            'email' => $datos->email->value(),
            'nombre' => $datos->nombre,
            'entrada' => $datos->entrada->format(DATE_ATOM),
            'salida' => $datos->salida->format(DATE_ATOM),
            'tipo' => $datos->tipo,
            'limpieza' => $datos->limpieza,
            'importe' => $datos->importe,
            'force' => $forzar,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function registrarNotificacion(
        int $reservaId,
        ?Email $email,
        EstadoNotificacion $estado,
        array $payload,
        ?string $error,
    ): void {
        $this->notificacionRepository->registrar(
            new Notificacion(
                id: null,
                reservaId: $reservaId,
                tipo: TipoNotificacion::ConfirmacionReserva,
                estado: $estado,
                email: $email,
                payload: $payload,
                errorText: $error,
                createdAt: new \DateTimeImmutable(),
            ),
        );
    }

    private function escapar(string $valor): string
    {
        return htmlspecialchars(
            $valor,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8',
        );
    }
}
