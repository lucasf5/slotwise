<?php

namespace Tests\Unit;

use App\Payments\PixBrCode;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PixBrCodeTest extends TestCase
{
    #[Test]
    public function crc16_matches_the_ccitt_false_check_value(): void
    {
        $this->assertSame('29B1', PixBrCode::crc16('123456789'));
    }

    #[Test]
    public function payload_follows_the_emv_layout_with_a_valid_checksum(): void
    {
        $payload = (new PixBrCode('pix@studio.example', 'Studio Aurora', 'Fortaleza', 12050, 'SW123ABC'))->payload();

        $this->assertStringStartsWith('000201', $payload);
        $this->assertStringContainsString('0014br.gov.bcb.pix0118pix@studio.example', $payload);
        $this->assertStringContainsString('5406120.50', $payload);
        $this->assertStringContainsString('5913STUDIO AURORA', $payload);
        $this->assertStringContainsString('6009FORTALEZA', $payload);
        $this->assertStringContainsString('62120508SW123ABC', $payload);
        $this->assertSame(PixBrCode::crc16(substr($payload, 0, -4)), substr($payload, -4));
    }

    #[Test]
    public function merchant_fields_are_transliterated_and_truncated(): void
    {
        $payload = (new PixBrCode('key', 'Salão Beleza & Bem-Estar Integrado Ltda', 'São José dos Campos', 100, 'TX1'))->payload();

        $this->assertStringContainsString('5925SALAO BELEZA BEMESTAR INT', $payload);
        $this->assertStringContainsString('6015SAO JOSE DOS CA', $payload);
    }

    #[Test]
    public function it_rejects_invalid_transaction_ids(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PixBrCode('key', 'Name', 'City', 100, 'invalid-txid!');
    }

    #[Test]
    public function it_rejects_non_positive_amounts(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PixBrCode('key', 'Name', 'City', 0, 'TX1');
    }
}
