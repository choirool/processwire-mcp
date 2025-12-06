<?php
use PHPUnit\Framework\TestCase;
use App\Tools\TemplatesTools;

final class TemplatesToolsTest extends TestCase
{
    public function testListTemplates(): void
    {
        $res = TemplatesTools::listTemplates();
        $this->assertTrue($res['success']);
        $this->assertGreaterThanOrEqual(1, $res['total']);
    }

    public function testGetTemplateFound(): void
    {
        $res = TemplatesTools::getTemplate(['name' => 'basic']);
        $this->assertTrue($res['success']);
        $this->assertArrayHasKey('template', $res);
    }

    public function testCreateTemplateRequiresPermission(): void
    {
        $res = TemplatesTools::createTemplate(['name' => 'x_template']);
        $this->assertFalse($res['success']);
        $this->assertEquals('permission_denied', $res['error']);

        $r2 = TemplatesTools::createTemplate(['name' => 'x_template', 'auth_token' => 'change-me-in-prod', 'simulate' => true]);
        $this->assertTrue($r2['success']);
    }
}
