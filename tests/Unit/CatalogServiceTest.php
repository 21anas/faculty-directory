<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\ValidationException;
use App\Services\CatalogService;
use App\Services\LabelService;
use Tests\DatabaseTestCase;

/** Modules 5 to 7: universities, departments, courses and labels (FR-10, FR-29, FR-31, BR-6). */
final class CatalogServiceTest extends DatabaseTestCase
{
    public function testAddUniversityAndRejectDuplicateName(): void
    {
        $s = new CatalogService();
        $id = $s->saveUniversity(null, 'Canal University');
        $this->assertGreaterThan(3, $id);
        $this->expectException(ValidationException::class);
        $s->saveUniversity(null, 'Canal University');
    }

    public function testUniversityWithDepartmentsCannotBeDeleted(): void
    {
        $this->expectException(ValidationException::class);
        (new CatalogService())->deleteUniversity(1);
    }

    public function testEmptyUniversityCanBeDeleted(): void
    {
        $s = new CatalogService();
        $id = $s->saveUniversity(null, 'Temporary University');
        $this->assertSame('Temporary University', $s->deleteUniversity($id));
    }

    public function testDepartmentWithFacultyCannotBeDeleted(): void
    {
        $this->expectException(ValidationException::class);
        (new CatalogService())->deleteDepartment(1);
    }

    public function testDepartmentNameIsUniqueOnlyWithinItsUniversity(): void
    {
        $s = new CatalogService();
        // "Computer Science" exists at NVU (1) and RSU (3); adding it to DIT (2) is allowed.
        $this->assertGreaterThan(0, $s->saveDepartment(null, 2, 'Computer Science'));
        $this->expectException(ValidationException::class);
        $s->saveDepartment(null, 1, 'Computer Science');
    }

    public function testCourseCodeRules(): void
    {
        $s = new CatalogService();
        $id = $s->saveCourse(null, 3, 'cs499', 'Graduation Project');
        $this->assertSame('CS499', $s->requireCourse($id)->courseCode);
        $this->expectException(ValidationException::class);
        $s->saveCourse(null, 3, 'CS 499!', 'Bad code');
    }

    public function testCourseTaughtByFacultyCannotBeDeleted(): void
    {
        $this->expectException(ValidationException::class);
        (new CatalogService())->deleteCourse(1);
    }

    public function testLabelsAddRenameAndDelete(): void
    {
        $s = new LabelService('expertise');
        $id = $s->save(null, 'Robotics Control');
        $s->save($id, 'Robot Control');
        $this->assertSame('Robot Control', $s->get($id)->name);
        $this->assertSame('Robot Control', $s->delete($id));
    }

    public function testLabelInUseCannotBeDeleted(): void
    {
        $this->expectException(ValidationException::class);
        (new LabelService('interest'))->delete(1);
    }
}
