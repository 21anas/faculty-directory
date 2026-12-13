<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\AuthService;
use Tests\DatabaseTestCase;

/** Module 1: administrator sign-in (FR-19 to FR-23, NFR-5 to NFR-7). */
final class AuthServiceTest extends DatabaseTestCase
{
    public function testValidCredentialsCreateSession(): void
    {
        $auth = new AuthService();
        $this->assertTrue($auth->login('admin', 'Admin@123'));
        $this->assertSame('admin', $auth->currentAdmin()['username']);
        $this->assertTrue($auth->verifyAdmin());
    }

    public function testWrongPasswordAndUnknownUserAreRejected(): void
    {
        $auth = new AuthService();
        $this->assertFalse($auth->login('admin', 'wrong'));
        $this->assertFalse($auth->login('ghost', 'Admin@123'));
        $this->assertFalse($auth->login('', ''));
        $this->assertNull($auth->currentAdmin());
    }

    public function testPasswordIsStoredHashed(): void
    {
        $hash = $this->pdo->query("SELECT password_hash FROM admin WHERE username = 'admin'")->fetchColumn();
        $this->assertNotSame('Admin@123', $hash);
        $this->assertTrue(password_verify('Admin@123', $hash));
    }

    public function testLogoutEndsSession(): void
    {
        $auth = new AuthService();
        $auth->login('admin', 'Admin@123');
        $auth->logout();
        $this->assertFalse($auth->verifyAdmin());
    }
}
