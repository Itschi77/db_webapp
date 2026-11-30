<?php

namespace Tests\Feature;

use App\Services\DunningMailService;
use RuntimeException;
use Tests\TestCase;

class DunningMailServiceTest extends TestCase
{
    public function test_test_mode_forces_internal_recipient(): void
    {
        config([
            'dunning.mail.external_delivery_enabled' => false,
            'dunning.mail.force_recipient' => 'intern@example.test',
        ]);

        $result = app(DunningMailService::class)->resolveRecipient('kunde@example.org');

        $this->assertSame('intern@example.test', $result['recipient']);
        $this->assertSame('kunde@example.org', $result['intendedRecipient']);
        $this->assertFalse($result['externalDelivery']);
    }

    public function test_external_mode_requires_valid_customer_email(): void
    {
        config([
            'dunning.mail.external_delivery_enabled' => true,
            'dunning.mail.force_recipient' => 'intern@example.test',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('keine gültige E-Mail-Adresse');

        app(DunningMailService::class)->resolveRecipient('');
    }
}
