<?php
use PHPUnit\Framework\TestCase;
use App\Tools\PageTools;

final class PageToolsTest extends TestCase
{
    public function testGetCurrentPageById(): void
    {
        $res = PageTools::getCurrentPage(['id' => 5]);
        $this->assertArrayHasKey('success', $res);
        $this->assertTrue($res['success']);
        $this->assertArrayHasKey('page', $res);
        $this->assertEquals(5, $res['page']['id']);
    }

    public function testGetPageChildren(): void
    {
        $res = PageTools::getPageChildren(['id' => 5, 'limit' => 2]);
        $this->assertTrue($res['success']);
        $this->assertArrayHasKey('children', $res);
        $this->assertLessThanOrEqual(2, $res['total']);
    }

    public function testUpdatePageFieldRequiresPermission(): void
    {
        $res = PageTools::updatePageField(['id' => 5, 'field' => 'title', 'value' => 'x']);
        $this->assertFalse($res['success']);
        $this->assertEquals('permission_denied', $res['error']);
    }
}
