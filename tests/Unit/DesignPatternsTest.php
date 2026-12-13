<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Database;
use App\Models\Faculty;
use Tests\DatabaseTestCase;

/** Checks the three design patterns of Lecture 9 that the code applies. */
final class DesignPatternsTest extends DatabaseTestCase
{
    public function testSingletonReturnsTheSameConnection(): void
    {
        $this->assertSame(Database::connection(), Database::connection());
        $constructor = (new \ReflectionClass(Database::class))->getConstructor();
        $this->assertTrue($constructor->isPrivate(), 'Singleton constructor must be private');
    }

    public function testModelIsImmutable(): void
    {
        $f = new Faculty(1, 1, 'Dr. Test', 'Lecturer', null, null, true);
        $this->expectException(\Error::class);
        $f->name = 'Changed'; // readonly property: PHP refuses the change
    }
}
