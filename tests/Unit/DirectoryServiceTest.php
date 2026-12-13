<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\ValidationException;
use App\Search\SearchCriteria;
use App\Services\DirectoryService;
use Tests\DatabaseTestCase;

/** Module 2 and 3: public search and profile (FR-05 to FR-18). */
final class DirectoryServiceTest extends DatabaseTestCase
{
    private function names(array $items): array
    {
        return array_map(fn ($f) => $f->name, $items);
    }

    public function testBrowseShowsOnlyPublishedProfiles(): void
    {
        $r = (new DirectoryService(null, 100))->search(new SearchCriteria());
        $this->assertSame(16, $r->total); // 18 records, 2 unpublished
        $this->assertNotContains('Dr. Tamer Nabil', $this->names($r->items));
    }

    public function testResultsAreSortedByNameAndPaged(): void
    {
        $r = (new DirectoryService(null, 10))->search(new SearchCriteria(page: 2));
        $this->assertSame(2, $r->pages());
        $this->assertCount(6, $r->items);
        $names = $this->names($r->items);
        $sorted = $names;
        sort($sorted);
        $this->assertSame($sorted, $names);
    }

    public function testSearchByPartOfName(): void
    {
        $r = (new DirectoryService())->search(new SearchCriteria(name: 'hassan'));
        $this->assertSame(['Dr. Laila Hassan'], $this->names($r->items));
    }

    public function testFiltersCombineWithAnd(): void
    {
        // Machine Learning expertise exists at NVU and DIT; with university 2 only DIT members remain.
        $r = (new DirectoryService())->search(new SearchCriteria(universityId: 2, expertiseId: 1));
        $this->assertSame(['Dr. Ahmed Zaki', 'Dr. Yasmin Gamal'], $this->names($r->items));
    }

    public function testFilterByCourseAndInterest(): void
    {
        $this->assertSame(['Dr. Ahmed Zaki', 'Dr. Yasmin Gamal'], $this->names((new DirectoryService())->search(new SearchCriteria(courseId: 9))->items));
        $this->assertSame(['Dr. Ahmed Zaki'], $this->names((new DirectoryService())->search(new SearchCriteria(interestId: 8))->items));
    }

    public function testNoResults(): void
    {
        $r = (new DirectoryService())->search(new SearchCriteria(name: 'Nobody Here'));
        $this->assertSame(0, $r->total);
    }

    public function testInvalidCriteriaGiveGuidance(): void
    {
        try {
            (new DirectoryService())->search(new SearchCriteria(name: 'a'));
            $this->fail('Expected validation error');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('q', $e->errors);
        }
    }

    /** Boundary value analysis on the name criterion (valid lengths 2 to 100). */
    public function testNameLengthBoundaries(): void
    {
        $s = new DirectoryService();
        $this->assertArrayHasKey('q', $s->validate(new SearchCriteria(name: 'a')));                  // 1: invalid
        $this->assertSame([], $s->validate(new SearchCriteria(name: 'ab')));                          // 2: valid
        $this->assertSame([], $s->validate(new SearchCriteria(name: str_repeat('a', 100))));          // 100: valid
        $this->assertArrayHasKey('q', $s->validate(new SearchCriteria(name: str_repeat('a', 101)))); // 101: invalid
        $this->assertSame([], $s->validate(new SearchCriteria()));                                    // empty: show all
    }

    public function testDepartmentFromAnotherUniversityIsRejected(): void
    {
        $this->expectException(ValidationException::class);
        (new DirectoryService())->search(new SearchCriteria(universityId: 1, departmentId: 4));
    }

    public function testProfileHasLinksAndHidesUnpublished(): void
    {
        $s = new DirectoryService();
        $p = $s->getProfile(1);
        $this->assertNotNull($p);
        $this->assertSame('Computer Science', $p->departmentName);
        $this->assertSame('Nile Valley University', $p->universityName);
        $this->assertCount(2, $p->courses);
        $this->assertCount(2, $p->expertise);
        $this->assertCount(2, $p->interests);
        $this->assertNull($s->getProfile(6), 'Unpublished profile must not be public');
        $this->assertNull($s->getProfile(9999), 'Unknown profile');
    }
}
