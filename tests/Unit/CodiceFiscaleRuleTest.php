<?php

namespace Tests\Unit;

use App\Rules\CodiceFiscale;
use Tests\TestCase;

class CodiceFiscaleRuleTest extends TestCase
{
    public function test_it_accepts_a_16_character_value(): void
    {
        $this->assertRulePasses('RSSMRA85T10A562S');
    }

    public function test_it_rejects_a_shorter_value(): void
    {
        $this->assertRuleFails('RSSMRA85T10A562');
    }

    public function test_it_rejects_a_longer_value(): void
    {
        $this->assertRuleFails('RSSMRA85T10A562SS');
    }

    private function assertRulePasses(string $value): void
    {
        $failed = false;

        (new CodiceFiscale)->validate('codice_fiscale', $value, function () use (&$failed) {
            $failed = true;
        });

        $this->assertFalse($failed);
    }

    private function assertRuleFails(string $value): void
    {
        $failed = false;

        (new CodiceFiscale)->validate('codice_fiscale', $value, function () use (&$failed) {
            $failed = true;
        });

        $this->assertTrue($failed);
    }
}
