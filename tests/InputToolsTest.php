<?php
use PHPUnit\Framework\TestCase;
use App\Tools\InputTools;

final class InputToolsTest extends TestCase
{
    public function testGetQueryParam(): void
    {
        $_GET['qtest'] = 'hello';
        $res = InputTools::getQueryParam(['key' => 'qtest']);
        $this->assertTrue($res['success']);
        $this->assertEquals('hello', $res['value']);
        unset($_GET['qtest']);
    }

    public function testGetPostParam(): void
    {
        $_POST['p'] = 'postval';
        $res = InputTools::getPostParam(['key' => 'p']);
        $this->assertTrue($res['success']);
        $this->assertEquals('postval', $res['value']);
        unset($_POST['p']);
    }

    public function testGetCookieParam(): void
    {
        $_COOKIE['c'] = 'cookieval';
        $res = InputTools::getCookieParam(['key' => 'c']);
        $this->assertTrue($res['success']);
        $this->assertEquals('cookieval', $res['value']);
        unset($_COOKIE['c']);
    }

    public function testGetUrlSegmentAndPageNumberDefault(): void
    {
        $_SERVER['REQUEST_URI'] = '/a/b/c';
        $res = InputTools::getUrlSegment(['index' => 1]);
        $this->assertTrue($res['success']);
        $this->assertEquals('b', $res['value']);

        $res2 = InputTools::getPageNumber(['default' => 2]);
        $this->assertTrue($res2['success']);
        $this->assertEquals(2, $res2['value']);
        unset($_SERVER['REQUEST_URI']);
    }
}
