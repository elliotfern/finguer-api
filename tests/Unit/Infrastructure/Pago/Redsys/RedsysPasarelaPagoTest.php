<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Pago\Redsys;

use App\Domain\Pago\ValueObjects\PagoRedsysParams;
use App\Infrastructure\Pago\Redsys\RedsysPasarelaPago;
use App\Infrastructure\Pago\Vendor\RedsysAPI;
use PHPUnit\Framework\TestCase;

final class RedsysPasarelaPagoTest extends TestCase
{
    private const MERCHANT_CODE = '999008881';
    private const TERMINAL = '001';
    private const SECRET_KEY = 'MTIzNDU2Nzg5MDEyMzQ1Ng==';
    private const MERCHANT_URL = 'https://example.test/redsys/notification';
    private const URL_OK = 'https://example.test/payment/ok';
    private const URL_KO = 'https://example.test/payment/ko';

    private function createPasarela(): RedsysPasarelaPago
    {
        return new RedsysPasarelaPago(
            merchantCode: self::MERCHANT_CODE,
            terminal: self::TERMINAL,
            secretKey: self::SECRET_KEY,
            merchantUrl: self::MERCHANT_URL,
            urlOk: self::URL_OK,
            urlKo: self::URL_KO,
        );
    }

    public function testPreparaParametrosYFirmaCorrectamente(): void
    {
        $localizador = '0708261234';
        $importe = 121.50;

        $resultado = $this->createPasarela()->prepararPago(
            $localizador,
            $importe,
        );

        $this->assertInstanceOf(PagoRedsysParams::class, $resultado);
        $this->assertNotSame('', $resultado->params);
        $this->assertNotSame('', $resultado->signature);

        $decoded = base64_decode($resultado->params, true);

        $this->assertIsString($decoded);

        $parametros = json_decode($decoded, true);

        $this->assertIsArray($parametros);

        $this->assertSame('12150', $parametros['DS_MERCHANT_AMOUNT']);
        $this->assertSame($localizador, $parametros['DS_MERCHANT_ORDER']);
        $this->assertSame(self::MERCHANT_CODE, $parametros['DS_MERCHANT_MERCHANTCODE']);
        $this->assertSame('978', $parametros['DS_MERCHANT_CURRENCY']);
        $this->assertSame('0', $parametros['DS_MERCHANT_TRANSACTIONTYPE']);
        $this->assertSame(self::TERMINAL, $parametros['DS_MERCHANT_TERMINAL']);
        $this->assertSame(self::MERCHANT_URL, $parametros['DS_MERCHANT_MERCHANTURL']);
        $this->assertSame(self::URL_OK, $parametros['DS_MERCHANT_URLOK']);
        $this->assertSame(self::URL_KO, $parametros['DS_MERCHANT_URLKO']);
    }

    public function testFirmaCoincideConLaGeneradaPorLaApiOficial(): void
    {
        $localizador = '0708261234';
        $importe = 121.50;

        $resultado = $this->createPasarela()->prepararPago(
            $localizador,
            $importe,
        );

        $api = new RedsysAPI();

        $api->setParameter('DS_MERCHANT_AMOUNT', '12150');
        $api->setParameter('DS_MERCHANT_ORDER', $localizador);
        $api->setParameter('DS_MERCHANT_MERCHANTCODE', self::MERCHANT_CODE);
        $api->setParameter('DS_MERCHANT_CURRENCY', '978');
        $api->setParameter('DS_MERCHANT_TRANSACTIONTYPE', '0');
        $api->setParameter('DS_MERCHANT_TERMINAL', self::TERMINAL);
        $api->setParameter('DS_MERCHANT_MERCHANTURL', self::MERCHANT_URL);
        $api->setParameter('DS_MERCHANT_URLOK', self::URL_OK);
        $api->setParameter('DS_MERCHANT_URLKO', self::URL_KO);

        $this->assertSame(
            $api->createMerchantParameters(),
            $resultado->params,
        );

        $this->assertSame(
            $api->createMerchantSignature(self::SECRET_KEY),
            $resultado->signature,
        );
    }
}
