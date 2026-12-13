<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testRequiredFieldMissingIsReported(): void
    {
        $v = (new Validator())->required('name', '  ', 'Full name');
        $this->assertTrue($v->fails());
        $this->assertSame('Full name is required.', $v->errors()['name']);
    }

    public function testInvalidEmailIsReported(): void
    {
        $v = (new Validator())->email('email', 'not-an-email');
        $this->assertArrayHasKey('email', $v->errors());
    }

    public function testEmptyEmailIsAllowed(): void
    {
        $this->assertFalse((new Validator())->email('email', '')->fails());
    }

    public function testMaxLength(): void
    {
        $v = (new Validator())->maxLength('title', str_repeat('a', 81), 80, 'Title');
        $this->assertSame('Title must be at most 80 characters.', $v->errors()['title']);
    }

    public function testFirstErrorPerFieldIsKept(): void
    {
        $v = (new Validator())->required('name', '', 'Full name')->maxLength('name', '', 1, 'Full name');
        $this->assertCount(1, $v->errors());
    }
}
