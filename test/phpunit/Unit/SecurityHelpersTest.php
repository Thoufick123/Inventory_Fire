<?php

use PHPUnit\Framework\TestCase;

final class SecurityHelpersTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
        $_POST = [];
        $_GET = [];
        unset($_SERVER['HTTP_X_CSRF_TOKEN'], $_SERVER['HTTP_X_XSRF_TOKEN']);
    }

    public function testCsrfRejectsGetToken(): void
    {
        $_SESSION['_csrf_token'] = 'secret-token-123';
        $_GET['_csrf_token'] = 'secret-token-123';

        $this->assertFalse(CSRF::validate());
    }

    public function testCsrfAcceptsPostToken(): void
    {
        $_SESSION['_csrf_token'] = 'secret-token-123';
        $_POST['_csrf_token'] = 'secret-token-123';

        $this->assertTrue(CSRF::validate());
    }

    public function testCsrfAcceptsHeaderToken(): void
    {
        $_SESSION['_csrf_token'] = 'secret-token-123';
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'secret-token-123';

        $this->assertTrue(CSRF::validate());
    }

    public function testCsrfRejectsMismatchedToken(): void
    {
        $_SESSION['_csrf_token'] = 'secret-token-123';
        $_POST['_csrf_token'] = 'wrong-token';

        $this->assertFalse(CSRF::validate());
    }
}
