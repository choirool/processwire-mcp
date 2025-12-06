<?php
use PHPUnit\Framework\TestCase;
use App\Tools\SanitizerTools;

final class SanitizerToolsTest extends TestCase
{
    public function testSanitizeText(): void
    {
        $input = ['value' => '<b>hi</b> hello'];
        $res = SanitizerTools::sanitizeText($input);
        $this->assertTrue($res['success']);
        $this->assertStringNotContainsString('<', $res['value']);
    }

    public function testSanitizeIntFloatBoolean(): void
    {
        $ri = SanitizerTools::sanitizeInt(['value' => '123']);
        $this->assertEquals(123, $ri['value']);

        $rf = SanitizerTools::sanitizeFloat(['value' => '1.25']);
        $this->assertEquals(1.25, $rf['value']);

        $rb = SanitizerTools::sanitizeBoolean(['value' => 'true']);
        $this->assertTrue($rb['value']);
    }

    public function testSanitizeEmailUrlDate(): void
    {
        $e = SanitizerTools::sanitizeEmail(['value' => 'user@example.com']);
        $this->assertTrue($e['success']);

        $u = SanitizerTools::sanitizeUrl(['value' => 'https://example.com']);
        $this->assertTrue($u['success']);

        $d = SanitizerTools::sanitizeDate(['value' => '2020-01-01']);
        $this->assertTrue($d['success']);
    }
}
