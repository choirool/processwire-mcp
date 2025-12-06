<?php
use PHPUnit\Framework\TestCase;
use App\Tools\FieldsTools;

final class FieldsToolsTest extends TestCase
{
    public function testListFields(): void
    {
        $res = FieldsTools::listFields();
        $this->assertTrue($res['success']);
        $this->assertGreaterThanOrEqual(1, $res['total']);
    }

    public function testGetFieldFound(): void
    {
        $res = FieldsTools::getField(['name' => 'title']);
        $this->assertTrue($res['success']);
        $this->assertArrayHasKey('field', $res);
    }

    public function testCreateFieldRequiresPermission(): void
    {
        $res = FieldsTools::createField(['name' => 'test_field']);
        $this->assertFalse($res['success']);
        $this->assertEquals('permission_denied', $res['error']);

        $res2 = FieldsTools::createField(['name' => 'test_field', 'auth_token' => 'change-me-in-prod', 'simulate' => true]);
        $this->assertTrue($res2['success']);
    }
}
