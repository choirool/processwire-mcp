<?php
use PHPUnit\Framework\TestCase;
use App\Services\PageService;

final class PageServiceTest extends TestCase
{
    public function testGetPageByIdReturnsStubWhenNoPw(): void
    {
        $svc = new PageService();
        $page = $svc->getPage(42);
        $this->assertNotNull($page);
        $this->assertEquals(42, $page->id);
    }

    public function testToArrayReturnsSuccess(): void
    {
        $svc = new PageService();
        $page = $svc->getPage(1);
        $arr = $svc->toArray($page);
        $this->assertArrayHasKey('success', $arr);
        $this->assertTrue($arr['success']);
        $this->assertArrayHasKey('page', $arr);
    }

    public function testUpdateFieldSimulated(): void
    {
        $svc = new PageService();
        $page = $svc->getPage(33);
        $res = $svc->updateField($page, 'title', 'New Title', true);
        $this->assertTrue($res['success']);
        $this->assertTrue($res['simulated']);
    }
}
