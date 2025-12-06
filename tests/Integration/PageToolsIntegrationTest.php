<?php
use PHPUnit\Framework\TestCase;

/**
 * Integration tests for PageTools against a real ProcessWire installation.
 * To run these tests, set the PROCESSWIRE_ROOT environment variable to point
 * to a ProcessWire site folder that contains site/index.php and has a working DB.
 * Example:
 * PROCESSWIRE_ROOT=/path/to/processwire/vendor/processwire/processwire php vendor/bin/phpunit --testsuite integration
 */
final class PageToolsIntegrationTest extends TestCase
{
    private static bool $enabled = false;

    public static function setUpBeforeClass(): void
    {
        $pwRoot = getenv('PROCESSWIRE_ROOT');
        if (!$pwRoot) return;
        $index = rtrim($pwRoot, DIRECTORY_SEPARATOR) . '/site/index.php';
        if (!file_exists($index)) return;
        require $index;
        if (!function_exists('wire')) return;
        self::$enabled = true;
    }

    protected function setUp(): void
    {
        if (!self::$enabled) $this->markTestSkipped('PROCESSWIRE_ROOT not configured — skip integration tests.');
    }

    public function testCreateAndDeletePageReal(): void
    {
        // Uses PageService to exercise DB-backed create + delete
        $svc = new \App\Services\PageService();

        // create
        $res = $svc->createPage(['title' => 'Integration Test Page', 'template' => 'basic', 'parent' => '/'], false);
        $this->assertTrue($res['success']);
        $this->assertArrayHasKey('page_id', $res);
        $pageId = $res['page_id'];

        // confirm retrieved
        $page = $svc->getPage($pageId);
        $this->assertNotNull($page);
        $this->assertEquals($pageId, $page->id ?? $pageId);

        // update
        $u = $svc->updateField($page, 'title', 'Integration Updated', false);
        $this->assertTrue($u['success']);

        // delete
        $d = $svc->deletePage($page, false);
        $this->assertTrue($d['success']);
    }
}
