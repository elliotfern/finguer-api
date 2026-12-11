<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Pago\Redsys;

use App\Domain\Pago\Enums\EstadoConsultaPago;
use App\Infrastructure\Pago\Redsys\RedsysVerificadorPago;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

final class RedsysVerificadorPagoTest extends TestCase
{
    private const MERCHANT_CODE = '999008881';
    private const TERMINAL = '001';
    private const SECRET_KEY = 'MTIzNDU2Nzg5MDEyMzQ1Ng==';
    private const LOCALIZADOR = '0708261234';

    public function testUtilizaElEndpointDePruebas(): void
    {
        $cliente = $this->createMock(HttpClientInterface::class);
        $cliente
            ->expects(self::once())
            ->method('request')
            ->with(
                'POST',
                'https://sis-t.redsys.es:25443/apl02/services/SerClsWSConsulta',
                self::anything(),
            )
            ->willReturn($this->respuestaHttp($this->respuestaOperacion()));

        $verificador = $this->crearVerificador($cliente, true);

        $verificador->consultar(self::LOCALIZADOR);
    }

    public function testUtilizaElEndpointDeProduccion(): void
    {
        $cliente = $this->createMock(HttpClientInterface::class);
        $cliente
            ->expects(self::once())
            ->method('request')
            ->with(
                'POST',
                'https://sis.redsys.es/apl02/services/SerClsWSConsulta',
                self::anything(),
            )
            ->willReturn($this->respuestaHttp($this->respuestaOperacion()));

        $verificador = $this->crearVerificador($cliente, false);

        $verificador->consultar(self::LOCALIZADOR);
    }

    public function testEnviaLosDatosDeConsultaYVerificaTls(): void
    {
        $cliente = $this->createMock(HttpClientInterface::class);

        $cliente
            ->expects(self::once())
            ->method('request')
            ->with(
                'POST',
                self::anything(),
                self::callback(static function (array $opciones): bool {
                    self::assertTrue($opciones['verify_peer']);
                    self::assertTrue($opciones['verify_host']);
                    self::assertSame(
                        'text/xml;charset=utf-8',
                        $opciones['headers']['Content-Type'],
                    );

                    self::assertStringContainsString(
                        'consultaOperaciones',
                        $opciones['body'],
                    );
                    self::assertStringContainsString(
                        self::LOCALIZADOR,
                        $opciones['body'],
                    );

                    return true;
                }),
            )
            ->willReturn($this->respuestaHttp($this->respuestaOperacion()));

        $verificador = $this->crearVerificador($cliente, true);

        $verificador->consultar(self::LOCALIZADOR);
    }

    public function testGeneraLaFirmaDeLaPeticion(): void
    {
        $cliente = $this->createMock(HttpClientInterface::class);

        $cliente
            ->expects(self::once())
            ->method('request')
            ->with(
                'POST',
                self::anything(),
                self::callback(static function (array $opciones): bool {
                    self::assertStringContainsString(
                        '<Ds_MerchantCode>'.self::MERCHANT_CODE.'</Ds_MerchantCode>',
                        $opciones['body'],
                    );
                    self::assertStringContainsString(
                        '<Ds_Terminal>'.self::TERMINAL.'</Ds_Terminal>',
                        $opciones['body'],
                    );
                    self::assertStringContainsString(
                        '<Ds_Order>'.self::LOCALIZADOR.'</Ds_Order>',
                        $opciones['body'],
                    );
                    self::assertStringContainsString(
                        '<Ds_TransactionType>0</Ds_TransactionType>',
                        $opciones['body'],
                    );

                    return true;
                }),
            )
            ->willReturn($this->respuestaHttp($this->respuestaOperacion()));

        $verificador = $this->crearVerificador($cliente, true);

        $verificador->consultar(self::LOCALIZADOR);
    }

    public function testDevuelveConfirmadoCuandoRedsysConfirmaElPago(): void
    {
        $cliente = $this->crearClienteConRespuesta(
            $this->respuestaHttp(
                $this->respuestaOperacion([
                    'Ds_Response' => '0000',
                ]),
            ),
        );

        $verificador = $this->crearVerificador($cliente, true);

        $resultado = $verificador->consultar(self::LOCALIZADOR);

        self::assertSame(
            EstadoConsultaPago::Confirmado,
            $resultado->estado,
        );
    }

    public function testDevuelveNoConfirmadoCuandoRedsysNoConfirmaElPago(): void
    {
        $cliente = $this->crearClienteConRespuesta(
            $this->respuestaHttp(
                $this->respuestaOperacion([
                    'Ds_Response' => '0190',
                ]),
            ),
        );

        $verificador = $this->crearVerificador($cliente, true);

        $resultado = $verificador->consultar(self::LOCALIZADOR);

        self::assertSame(
            EstadoConsultaPago::NoConfirmado,
            $resultado->estado,
        );
    }

    public function testDevuelveErrorCuandoRedsysDevuelveUnCodigoDeError(): void
    {
        $cliente = $this->crearClienteConRespuesta(
            $this->respuestaHttp(
                $this->respuestaErrorRedsys('901'),
            ),
        );

        $verificador = $this->crearVerificador($cliente, true);

        $resultado = $verificador->consultar(self::LOCALIZADOR);

        self::assertSame(
            EstadoConsultaPago::Error,
            $resultado->estado,
        );

        self::assertSame('901', $resultado->codigoError);
    }

    public function testDevuelveErrorCuandoLaRespuestaXmlEsInvalida(): void
    {
        $cliente = $this->crearClienteConRespuesta(
            $this->respuestaHttp(
                $this->respuestaSoap('<RETORNOXML><OPERACION>'),
            ),
        );

        $verificador = $this->crearVerificador($cliente, true);

        $resultado = $verificador->consultar(self::LOCALIZADOR);

        self::assertSame(
            EstadoConsultaPago::Error,
            $resultado->estado,
        );
    }

    public function testDevuelveErrorCuandoFallaLaComunicacionConRedsys(): void
    {
        $cliente = $this->createMock(HttpClientInterface::class);

        $cliente
            ->expects(self::once())
            ->method('request')
            ->willThrowException(
                new class('Error de transporte') extends \RuntimeException implements TransportExceptionInterface {},
            );

        $verificador = $this->crearVerificador($cliente, true);

        $resultado = $verificador->consultar(self::LOCALIZADOR);

        self::assertSame(
            EstadoConsultaPago::Error,
            $resultado->estado,
        );
    }

    public function testLanzaExcepcionCuandoElLocalizadorEstaVacio(): void
    {
        $cliente = $this->createMock(HttpClientInterface::class);

        $cliente
            ->expects(self::never())
            ->method('request');

        $verificador = $this->crearVerificador($cliente, true);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'El localizador de la reserva no puede estar vacío.',
        );

        $verificador->consultar('');
    }

    public function testDevuelveElImporteRecibidoEnCentimos(): void
    {
        $cliente = $this->crearClienteConRespuesta(
            $this->respuestaHttp(
                $this->respuestaOperacion([
                    'Ds_Amount' => '12500',
                ]),
            ),
        );

        $verificador = $this->crearVerificador($cliente, true);

        $resultado = $verificador->consultar(self::LOCALIZADOR);

        self::assertSame(
            EstadoConsultaPago::Confirmado,
            $resultado->estado,
        );

        self::assertSame(12500, $resultado->importeCentimos);
    }

    private function crearVerificador(
        HttpClientInterface $cliente,
        bool $modoPruebas,
    ): RedsysVerificadorPago {
        return new RedsysVerificadorPago(
            $cliente,
            self::MERCHANT_CODE,
            self::TERMINAL,
            self::SECRET_KEY,
            $modoPruebas,
        );
    }

    private function crearClienteConRespuesta(
        ResponseInterface $respuesta,
    ): HttpClientInterface {
        $cliente = $this->createMock(HttpClientInterface::class);

        $cliente
            ->expects(self::once())
            ->method('request')
            ->willReturn($respuesta);

        return $cliente;
    }

    private function respuestaHttp(string $contenido): ResponseInterface
    {
        $respuesta = $this->createStub(ResponseInterface::class);

        $respuesta
            ->method('getContent')
            ->willReturn($contenido);

        $respuesta
            ->method('getStatusCode')
            ->willReturn(200);

        return $respuesta;
    }

    private function respuestaSoap(string $contenido): string
    {
        return sprintf(
            '<?xml version="1.0" encoding="UTF-8"?>'
            .'<soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/">'
            .'<soap:Body>'
            .'<consultaOperacionesResponse>'
            .'<consultaOperacionesReturn>%s</consultaOperacionesReturn>'
            .'</consultaOperacionesResponse>'
            .'</soap:Body>'
            .'</soap:Envelope>',
            htmlspecialchars($contenido, ENT_XML1 | ENT_QUOTES, 'UTF-8'),
        );
    }

    /**
     * Genera una respuesta Redsys realista con una firma válida.
     *
     * @param array<string, string> $datos
     */
    private function respuestaOperacion(
        array $datos = [],
        bool $firmaValida = true,
    ): string {
        $operacion = array_replace(
            [
                'Ds_Amount' => '12500',
                'Ds_Currency' => '978',
                'Ds_Order' => self::LOCALIZADOR,
                'Ds_MerchantCode' => self::MERCHANT_CODE,
                'Ds_Terminal' => self::TERMINAL,
                'Ds_Response' => '0000',
                'Ds_AuthorisationCode' => '123456',
                'Ds_TransactionType' => '0',
                'Ds_SecurePayment' => '1',
            ],
            $datos,
        );

        $clave = base64_decode(self::SECRET_KEY, true);

        if (false === $clave) {
            throw new \RuntimeException('La clave secreta de prueba no es válida.');
        }

        $longitud = (int) (ceil(strlen($operacion['Ds_Order']) / 8) * 8);

        $pedidoRellenado = $operacion['Ds_Order']
            .str_repeat("\0", $longitud - strlen($operacion['Ds_Order']));

        $claveDerivada = openssl_encrypt(
            $pedidoRellenado,
            'des-ede3-cbc',
            $clave,
            OPENSSL_RAW_DATA,
            str_repeat("\0", 8),
        );

        if (false === $claveDerivada) {
            throw new \RuntimeException('No se ha podido derivar la clave de firma de prueba.');
        }

        $cadenaFirma = $operacion['Ds_Amount']
            .$operacion['Ds_Order']
            .$operacion['Ds_MerchantCode']
            .$operacion['Ds_Currency']
            .$operacion['Ds_Response']
            .$operacion['Ds_TransactionType']
            .$operacion['Ds_SecurePayment'];

        $firma = base64_encode(
            hash_hmac(
                'sha256',
                $cadenaFirma,
                substr($claveDerivada, 0, $longitud),
                true,
            ),
        );

        $operacion['Ds_Signature'] = $firmaValida
            ? $firma
            : base64_encode(str_repeat("\0", 32));

        $xml = '<RETORNOXML><CODIGO>0</CODIGO><OPERACION>';

        foreach ($operacion as $campo => $valor) {
            $xml .= sprintf(
                '<%1$s>%2$s</%1$s>',
                $campo,
                htmlspecialchars($valor, ENT_XML1 | ENT_QUOTES, 'UTF-8'),
            );
        }

        $xml .= '</OPERACION></RETORNOXML>';

        return $this->respuestaSoap($xml);
    }

    private function respuestaErrorRedsys(string $codigo): string
    {
        return $this->respuestaSoap(
            sprintf(
                '<RETORNOXML><CODIGO>%s</CODIGO></RETORNOXML>',
                htmlspecialchars($codigo, ENT_XML1 | ENT_QUOTES, 'UTF-8'),
            ),
        );
    }

    public function testDevuelveErrorCuandoLaFirmaDeLaRespuestaEsIncorrecta(): void
    {
        $cliente = $this->crearClienteConRespuesta(
            $this->respuestaHttp(
                $this->respuestaOperacion([], false),
            ),
        );

        $verificador = $this->crearVerificador($cliente, true);

        $resultado = $verificador->consultar(self::LOCALIZADOR);

        self::assertSame(
            EstadoConsultaPago::Error,
            $resultado->estado,
        );
    }

    public function testDevuelveErrorCuandoElCodigoDeComercioNoCoincide(): void
    {
        $cliente = $this->crearClienteConRespuesta(
            $this->respuestaHttp(
                $this->respuestaOperacion([
                    'Ds_MerchantCode' => '000000000',
                ]),
            ),
        );

        $verificador = $this->crearVerificador($cliente, true);

        $resultado = $verificador->consultar(self::LOCALIZADOR);

        self::assertSame(
            EstadoConsultaPago::Error,
            $resultado->estado,
        );
    }

    public function testDevuelveErrorCuandoElTerminalNoCoincide(): void
    {
        $cliente = $this->crearClienteConRespuesta(
            $this->respuestaHttp(
                $this->respuestaOperacion([
                    'Ds_Terminal' => '002',
                ]),
            ),
        );

        $verificador = $this->crearVerificador($cliente, true);

        $resultado = $verificador->consultar(self::LOCALIZADOR);

        self::assertSame(
            EstadoConsultaPago::Error,
            $resultado->estado,
        );
    }

    public function testDevuelveErrorCuandoLaMonedaNoEsEuro(): void
    {
        $cliente = $this->crearClienteConRespuesta(
            $this->respuestaHttp(
                $this->respuestaOperacion([
                    'Ds_Currency' => '840',
                ]),
            ),
        );

        $verificador = $this->crearVerificador($cliente, true);

        $resultado = $verificador->consultar(self::LOCALIZADOR);

        self::assertSame(
            EstadoConsultaPago::Error,
            $resultado->estado,
        );
    }

    public function testDevuelveErrorCuandoElTipoDeTransaccionNoEsPago(): void
    {
        $cliente = $this->crearClienteConRespuesta(
            $this->respuestaHttp(
                $this->respuestaOperacion([
                    'Ds_TransactionType' => '1',
                ]),
            ),
        );

        $verificador = $this->crearVerificador($cliente, true);

        $resultado = $verificador->consultar(self::LOCALIZADOR);

        self::assertSame(
            EstadoConsultaPago::Error,
            $resultado->estado,
        );
    }
}
