<?php

declare(strict_types=1);

namespace App\Infrastructure\Pago\Redsys;

use App\Domain\Pago\Enums\EstadoConsultaPago;
use App\Domain\Pago\Service\VerificadorPagoInterface;
use App\Domain\Pago\ValueObjects\ResultadoConsultaPago;
use Symfony\Contracts\HttpClient\Exception\HttpExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class RedsysVerificadorPago implements VerificadorPagoInterface
{
    private const ENDPOINT_PRUEBAS =
        'https://sis-t.redsys.es:25443/apl02/services/SerClsWSConsulta';

    private const ENDPOINT_PRODUCCION =
        'https://sis.redsys.es/apl02/services/SerClsWSConsulta';

    private const SIGNATURE_VERSION = 'HMAC_SHA256_V1';

    public function __construct(
        private HttpClientInterface $httpClient,
        private string $merchantCode,
        private string $terminal,
        private string $secretKey,
        private bool $testMode = true,
    ) {}

    public function consultar(string $localizador): ResultadoConsultaPago
    {
        $localizador = trim($localizador);

        if ('' === $localizador) {
            throw new \InvalidArgumentException('El localizador de la reserva no puede estar vacío.');
        }

        try {
            $soap = $this->construirPeticionSoap($localizador);

            $response = $this->httpClient->request(
                'POST',
                $this->testMode
                    ? self::ENDPOINT_PRUEBAS
                    : self::ENDPOINT_PRODUCCION,
                [
                    'headers' => [
                        'Content-Type' => 'text/xml;charset=utf-8',
                        'Accept' => 'text/xml',
                        'SOAPAction' => 'consultaOperaciones',
                    ],
                    'body' => $soap,
                    'timeout' => 30,
                    'verify_peer' => true,
                    'verify_host' => true,
                ],
            );

            $statusCode = $response->getStatusCode();

            if ($statusCode < 200 || $statusCode >= 300) {
                return new ResultadoConsultaPago(
                    estado: EstadoConsultaPago::Error,
                    mensajeError: sprintf(
                        'Redsys ha devuelto el código HTTP %d.',
                        $statusCode,
                    ),
                );
            }

            return $this->interpretarRespuesta(
                $response->getContent(false),
                $localizador,
            );
        } catch (TransportExceptionInterface) {
            return new ResultadoConsultaPago(
                estado: EstadoConsultaPago::Error,
                mensajeError: 'No se ha podido establecer comunicación con Redsys.',
            );
        } catch (HttpExceptionInterface) {
            return new ResultadoConsultaPago(
                estado: EstadoConsultaPago::Error,
                mensajeError: 'Error HTTP durante la consulta a Redsys.',
            );
        } catch (\RuntimeException $exception) {
            return new ResultadoConsultaPago(
                estado: EstadoConsultaPago::Error,
                mensajeError: $exception->getMessage(),
            );
        }
    }

    private function construirPeticionSoap(string $localizador): string
    {
        $payload = sprintf(
            '<Version Ds_Version="0.0"><Message><Transaction>'
            .'<Ds_MerchantCode>%s</Ds_MerchantCode>'
            .'<Ds_Terminal>%s</Ds_Terminal>'
            .'<Ds_Order>%s</Ds_Order>'
            .'<Ds_TransactionType>0</Ds_TransactionType>'
            .'</Transaction></Message></Version>',
            $this->escaparXml($this->merchantCode),
            $this->escaparXml($this->terminal),
            $this->escaparXml($localizador),
        );

        $signature = $this->generarFirma($localizador, $payload);

        $messages = sprintf(
            '<Messages>%s<Signature>%s</Signature>'
            .'<SignatureVersion>%s</SignatureVersion></Messages>',
            $payload,
            $signature,
            self::SIGNATURE_VERSION,
        );

        return '<?xml version="1.0"?>'
            .'<soapenv:Envelope'
            .' xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/"'
            .' xmlns:web="http://webservices.apl02.redsys.es">'
            .'<soapenv:Header/>'
            .'<soapenv:Body>'
            .'<web:consultaOperaciones>'
            .'<cadenaXML><![CDATA['
            .$messages
            .']]></cadenaXML>'
            .'</web:consultaOperaciones>'
            .'</soapenv:Body>'
            .'</soapenv:Envelope>';
    }

    private function generarFirma(
        string $localizador,
        string $payload,
    ): string {
        $key = base64_decode($this->secretKey, true);

        if (false === $key) {
            throw new \RuntimeException('La clave secreta de Redsys no tiene un formato Base64 válido.');
        }

        $longitud = (int) (ceil(strlen($localizador) / 8) * 8);

        $pedidoRellenado = $localizador
            .str_repeat("\0", $longitud - strlen($localizador));

        $claveDerivada = openssl_encrypt(
            $pedidoRellenado,
            'des-ede3-cbc',
            $key,
            OPENSSL_RAW_DATA,
            str_repeat("\0", 8),
        );

        if (false === $claveDerivada) {
            throw new \RuntimeException('No se ha podido generar la clave de firma de Redsys.');
        }

        $claveDerivada = substr($claveDerivada, 0, $longitud);

        return base64_encode(
            hash_hmac('sha256', $payload, $claveDerivada, true),
        );
    }

    private function interpretarRespuesta(
        string $xml,
        string $localizador,
    ): ResultadoConsultaPago {
        $documentoSoap = $this->cargarXml($xml);

        if (null === $documentoSoap) {
            return new ResultadoConsultaPago(
                estado: EstadoConsultaPago::Error,
                mensajeError: 'Redsys ha devuelto una respuesta SOAP inválida.',
            );
        }

        $xpathSoap = new \DOMXPath($documentoSoap);

        $nodosRespuesta = $xpathSoap->query(
            '//*[local-name()="consultaOperacionesReturn"]',
        );

        if (false === $nodosRespuesta || 1 !== $nodosRespuesta->length) {
            return new ResultadoConsultaPago(
                estado: EstadoConsultaPago::Error,
                mensajeError: 'La respuesta SOAP no contiene consultaOperacionesReturn.',
            );
        }

        $contenido = $nodosRespuesta->item(0)?->textContent;

        if (null === $contenido || '' === trim($contenido)) {
            return new ResultadoConsultaPago(
                estado: EstadoConsultaPago::Error,
                mensajeError: 'Redsys ha devuelto una respuesta vacía.',
            );
        }

        $documentoRespuesta = $this->cargarXml($contenido);

        if (null === $documentoRespuesta) {
            return new ResultadoConsultaPago(
                estado: EstadoConsultaPago::Error,
                mensajeError: 'El contenido devuelto por Redsys no es XML válido.',
            );
        }

        $xpath = new \DOMXPath($documentoRespuesta);

        /*
         * CODIGO indica si Redsys ha procesado correctamente
         * la petición de consulta.
         *
         * No indica si el pago ha sido autorizado.
         */
        $nodosCodigo = $xpath->query(
            '/*[local-name()="RETORNOXML"]/*[local-name()="CODIGO"]',
        );

        if (false === $nodosCodigo || 1 !== $nodosCodigo->length) {
            return new ResultadoConsultaPago(
                estado: EstadoConsultaPago::Error,
                mensajeError: 'La respuesta de Redsys no contiene un código de consulta válido.',
            );
        }

        $codigoError = trim($nodosCodigo->item(0)->textContent);

        if ('' === $codigoError) {
            return new ResultadoConsultaPago(
                estado: EstadoConsultaPago::Error,
                mensajeError: 'Redsys ha devuelto un código de consulta vacío.',
            );
        }

        if ('0' !== $codigoError) {
            return new ResultadoConsultaPago(
                estado: EstadoConsultaPago::Error,
                codigoError: $codigoError,
                mensajeError: 'Redsys no ha podido procesar la consulta de la operación.',
            );
        }

        $nodosOperacion = $xpath->query(
            '/*[local-name()="RETORNOXML"]/*[local-name()="OPERACION"]',
        );

        if (false === $nodosOperacion || 1 !== $nodosOperacion->length) {
            return new ResultadoConsultaPago(
                estado: EstadoConsultaPago::Error,
                mensajeError: 'La respuesta de Redsys no contiene una operación válida.',
            );
        }

        /*
         * No confiamos en ningún dato de la operación
         * hasta verificar su firma.
         */
        if (!$this->verificarFirmaRespuesta($xpath, $localizador)) {
            return new ResultadoConsultaPago(
                estado: EstadoConsultaPago::Error,
                mensajeError: 'La firma de la respuesta de Redsys no es válida.',
            );
        }

        $codigoRespuesta = $this->obtenerCampoOperacion(
            $xpath,
            'Ds_Response',
        );

        if (null === $codigoRespuesta || '' === $codigoRespuesta) {
            return new ResultadoConsultaPago(
                estado: EstadoConsultaPago::Error,
                mensajeError: 'La operación no contiene un código de respuesta válido.',
            );
        }

        $importe = $this->obtenerCampoOperacion(
            $xpath,
            'Ds_Amount',
        );

        if (
            null === $importe
            || !ctype_digit($importe)
            || strlen($importe) > strlen((string) PHP_INT_MAX)
            || (
                strlen($importe) === strlen((string) PHP_INT_MAX)
                && strcmp($importe, (string) PHP_INT_MAX) > 0
            )
        ) {
            return new ResultadoConsultaPago(
                estado: EstadoConsultaPago::Error,
                mensajeError: 'La operación contiene un importe inválido.',
            );
        }

        return new ResultadoConsultaPago(
            estado: '0000' === $codigoRespuesta
                ? EstadoConsultaPago::Confirmado
                : EstadoConsultaPago::NoConfirmado,
            codigoRespuesta: $codigoRespuesta,
            importeCentimos: (int) $importe,
        );

    }

    private function verificarFirmaRespuesta(
        \DOMXPath $xpath,
        string $localizador,
    ): bool {
        $importe = $this->obtenerCampoOperacion($xpath, 'Ds_Amount');
        $pedido = $this->obtenerCampoOperacion($xpath, 'Ds_Order');
        $codigoComercio = $this->obtenerCampoOperacion($xpath, 'Ds_MerchantCode');
        $moneda = $this->obtenerCampoOperacion($xpath, 'Ds_Currency');
        $codigoRespuesta = $this->obtenerCampoOperacion($xpath, 'Ds_Response');
        $tipoTransaccion = $this->obtenerCampoOperacion($xpath, 'Ds_TransactionType');
        $pagoSeguro = $this->obtenerCampoOperacion($xpath, 'Ds_SecurePayment');
        $firma = $this->obtenerCampoOperacion($xpath, 'Ds_Signature');

        if (
            null === $importe
            || null === $pedido
            || null === $codigoComercio
            || null === $moneda
            || null === $codigoRespuesta
            || null === $tipoTransaccion
            || null === $pagoSeguro
            || null === $firma
        ) {
            return false;
        }

        if (
            $pedido !== $localizador
            || $codigoComercio !== $this->merchantCode
            || '978' !== $moneda
            || '0' !== $tipoTransaccion
        ) {
            return false;
        }

        $terminal = $this->obtenerCampoOperacion($xpath, 'Ds_Terminal');

        if ($terminal !== $this->terminal) {
            return false;
        }

        $clave = base64_decode($this->secretKey, true);

        if (false === $clave) {
            return false;
        }

        $longitud = (int) (ceil(strlen($pedido) / 8) * 8);

        $pedidoRellenado = $pedido
            .str_repeat("\0", $longitud - strlen($pedido));

        $claveDerivada = openssl_encrypt(
            $pedidoRellenado,
            'des-ede3-cbc',
            $clave,
            OPENSSL_RAW_DATA,
            str_repeat("\0", 8),
        );

        if (false === $claveDerivada) {
            return false;
        }

        $claveDerivada = substr($claveDerivada, 0, $longitud);

        $cadenaFirma = $importe
            .$pedido
            .$codigoComercio
            .$moneda
            .$codigoRespuesta
            .$tipoTransaccion
            .$pagoSeguro;

        $firmaEsperada = hash_hmac(
            'sha256',
            $cadenaFirma,
            $claveDerivada,
            true,
        );

        $firmaRecibida = base64_decode($firma, true);

        if (false === $firmaRecibida) {
            return false;
        }

        return hash_equals($firmaEsperada, $firmaRecibida);
    }

    /**
     * Obtiene un campo de OPERACION.
     *
     * Devuelve null si el campo no existe o aparece más de una vez.
     */
    private function obtenerCampoOperacion(
        \DOMXPath $xpath,
        string $campo,
    ): ?string {
        $nodos = $xpath->query(
            sprintf(
                '/*[local-name()="RETORNOXML"]'
                .'/*[local-name()="OPERACION"]'
                .'/*[local-name()="%s"]',
                $campo,
            ),
        );

        if (false === $nodos || 1 !== $nodos->length) {
            return null;
        }

        return trim($nodos->item(0)->textContent);
    }

    private function cargarXml(string $contenido): ?\DOMDocument
    {
        $documento = new \DOMDocument();

        $erroresAnteriores = libxml_use_internal_errors(true);

        try {
            $cargado = $documento->loadXML(
                $contenido,
                LIBXML_NONET | LIBXML_NOBLANKS,
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($erroresAnteriores);
        }

        if (!$cargado) {
            return null;
        }

        return $documento;
    }

    private function escaparXml(string $valor): string
    {
        return htmlspecialchars(
            $valor,
            ENT_XML1 | ENT_QUOTES,
            'UTF-8',
        );
    }
}
