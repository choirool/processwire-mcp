<?php
use PHPUnit\Framework\TestCase;
use App\Tools\PagesTools;

final class PagesToolsTest extends TestCase
{
    public function testGetPageById(): void
    {
        $res = PagesTools::getPageById(['id' => 5]);
        $this->assertTrue($res['success']);
        $this->assertArrayHasKey('page', $res);
        $this->assertEquals(5, $res['page']['id']);
    }

    public function testGetPageByPath(): void
    {
        $res = PagesTools::getPageByPath(['path' => '/some/path']);
        $this->assertTrue($res['success']);
        $this->assertArrayHasKey('page', $res);
    }

    public function testFindPages(): void
    {
        $res = PagesTools::findPages(['selector' => '/prefix']);
        $this->assertTrue($res['success']);
        $this->assertArrayHasKey('pages', $res);
        $this->assertGreaterThanOrEqual(1, $res['total']);
    }

    public function testCreatePagePermissionDeniedWithoutToken(): void
    {
        $res = PagesTools::createPage(['title' => 'Test']);
        $this->assertFalse($res['success']);
        $this->assertEquals('permission_denied', $res['error']);
    }

    public function testCreatePageWithTokenSimulated(): void
    {
        // config.php default token is 'change-me-in-prod' — use it for test permission
        $res = PagesTools::createPage(['title' => 'Test', 'auth_token' => 'change-me-in-prod']);
        $this->assertTrue($res['success']);
        $this->assertArrayHasKey('page_id', $res);
    }

    public function testUpdatePageFieldsPermissionDeniedWithoutToken(): void
    {
        $res = PagesTools::updatePageFields(['id' => 6, 'fields' => ['title' => 'New']]);
        $this->assertFalse($res['success']);
        $this->assertEquals('permission_denied', $res['error']);
    }

    public function testUpdatePageFieldsWithToken(): void
    {
        $res = PagesTools::updatePageFields(['id' => 6, 'fields' => ['title' => 'New'], 'auth_token' => 'change-me-in-prod']);
        $this->assertTrue($res['success']);
        $this->assertArrayHasKey('new', $res);
    }

    public function testDeletePageRequiresToken(): void
    {
        $res = PagesTools::deletePage(['id' => 7]);
        $this->assertFalse($res['success']);
        $this->assertEquals('permission_denied', $res['error']);

        $res2 = PagesTools::deletePage(['id' => 7, 'auth_token' => 'change-me-in-prod']);
        $this->assertTrue($res2['success']);
    }

    public function testDuplicateAndMoveWithToken(): void
    {
        $dup = PagesTools::duplicatePage(['id' => 9, 'auth_token' => 'change-me-in-prod']);
        $this->assertTrue($dup['success']);
        $this->assertArrayHasKey('page_id', $dup);

        $mv = PagesTools::movePage(['id' => 9, 'new_parent' => 1, 'auth_token' => 'change-me-in-prod']);
        $this->assertTrue($mv['success']);
    }
}
