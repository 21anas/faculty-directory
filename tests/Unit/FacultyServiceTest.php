<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\HttpException;
use App\Core\ValidationException;
use App\Repositories\FacultyRepository;
use App\Services\FacultyService;
use Tests\DatabaseTestCase;

/** Module 4: faculty management (FR-01 to FR-04, FR-24 to FR-28, FR-30). */
final class FacultyServiceTest extends DatabaseTestCase
{
    private function valid(array $override = []): array
    {
        return $override + [
            'name' => 'Dr. Test Person', 'title' => 'Lecturer', 'email' => 'test@nvu.example.edu',
            'biography' => 'Test biography', 'department_id' => 1, 'published' => true,
            'courses' => [1, 2], 'expertise' => [2], 'interests' => [1, 9],
        ];
    }

    public function testCreateSavesRecordAndLinks(): void
    {
        $id = (new FacultyService())->create($this->valid());
        $f = (new FacultyRepository())->findById($id);
        $this->assertSame('Dr. Test Person', $f->name);
        $this->assertCount(2, $f->courses);
        $this->assertCount(1, $f->expertise);
        $this->assertCount(2, $f->interests);
    }

    public function testMissingRequiredFieldsSaveNothing(): void
    {
        $before = $this->rowCount('SELECT COUNT(*) FROM faculty');
        try {
            (new FacultyService())->create($this->valid(['name' => '', 'department_id' => 0]));
            $this->fail('Expected validation error');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('name', $e->errors);
            $this->assertArrayHasKey('department_id', $e->errors);
        }
        $this->assertSame($before, $this->rowCount('SELECT COUNT(*) FROM faculty'));
    }

    public function testInvalidEmailIsRejected(): void
    {
        $this->expectException(ValidationException::class);
        (new FacultyService())->create($this->valid(['email' => 'laila-at-nvu']));
    }

    public function testCourseFromAnotherUniversityIsRejected(): void
    {
        try {
            // Department 1 is at Nile Valley University; course 7 (SE201) belongs to Delta Institute.
            (new FacultyService())->create($this->valid(['courses' => [1, 7]]));
            $this->fail('Expected validation error');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('courses', $e->errors);
        }
    }

    public function testUnknownDepartmentIsRejected(): void
    {
        $this->expectException(ValidationException::class);
        (new FacultyService())->create($this->valid(['department_id' => 999]));
    }

    public function testUpdateReplacesLinks(): void
    {
        (new FacultyService())->update(1, $this->valid(['name' => 'Dr. Laila Hassan', 'courses' => [3], 'expertise' => [], 'interests' => []]));
        $f = (new FacultyRepository())->findById(1);
        $this->assertSame(['CS330'], array_map(fn ($c) => $c->courseCode, $f->courses));
        $this->assertSame([], $f->expertise);
    }

    public function testUpdateOfMissingRecordIsNotFound(): void
    {
        $this->expectException(HttpException::class);
        (new FacultyService())->update(9999, $this->valid());
    }

    public function testDeleteRemovesRecordAndJunctionRows(): void
    {
        $this->assertGreaterThan(0, $this->rowCount('SELECT COUNT(*) FROM faculty_course WHERE faculty_id = 1'));
        (new FacultyService())->delete(1);
        $this->assertSame(0, $this->rowCount('SELECT COUNT(*) FROM faculty WHERE faculty_id = 1'));
        $this->assertSame(0, $this->rowCount('SELECT COUNT(*) FROM faculty_course WHERE faculty_id = 1'));
        $this->assertSame(0, $this->rowCount('SELECT COUNT(*) FROM faculty_expertise WHERE faculty_id = 1'));
        $this->assertSame(0, $this->rowCount('SELECT COUNT(*) FROM faculty_interest WHERE faculty_id = 1'));
    }

    public function testDeleteOfMissingRecordIsNotFound(): void
    {
        $this->expectException(HttpException::class);
        (new FacultyService())->delete(9999);
    }

    public function testSaveIsOneTransaction(): void
    {
        // A link to a course that does not exist breaks the FK inside the transaction;
        // the faculty row must be rolled back as well.
        $before = $this->rowCount('SELECT COUNT(*) FROM faculty');
        $repo = new FacultyRepository();
        $f = new \App\Models\Faculty(null, 1, 'Rollback Person', null, null, null, true);
        try {
            $repo->save($f, [999999], [], []);
            $this->fail('Expected a database error');
        } catch (\PDOException) {
        }
        $this->assertSame($before, $this->rowCount('SELECT COUNT(*) FROM faculty'));
    }
}
