<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Search\CourseFilter;
use App\Search\NameFilter;
use App\Search\SearchCriteria;
use App\Search\UniversityFilter;
use PHPUnit\Framework\TestCase;

/** Each filter class decides alone whether it applies and what SQL it adds (polymorphism). */
final class SearchFilterTest extends TestCase
{
    public function testCriteriaIgnoresNonNumericIds(): void
    {
        $c = SearchCriteria::fromQuery(['q' => ' Laila ', 'university' => 'abc', 'department' => '0', 'course' => '3', 'page' => '-2']);
        $this->assertSame('Laila', $c->name);
        $this->assertNull($c->universityId);
        $this->assertNull($c->departmentId);
        $this->assertSame(3, $c->courseId);
        $this->assertSame(1, $c->page);
    }

    public function testFilterAppliesOnlyWhenItsCriterionIsSet(): void
    {
        $empty = new SearchCriteria();
        $this->assertFalse((new NameFilter())->appliesTo($empty));
        $this->assertFalse((new UniversityFilter())->appliesTo($empty));
        $this->assertTrue((new UniversityFilter())->appliesTo(new SearchCriteria(universityId: 2)));
    }

    public function testNameFilterEscapesWildcards(): void
    {
        [$sql, $params] = (new NameFilter())->condition(new SearchCriteria(name: '50%_off'));
        $this->assertStringContainsString('LIKE :name', $sql);
        $this->assertSame('%50\\%\\_off%', $params['name']);
    }

    public function testCourseFilterUsesBoundParameter(): void
    {
        [$sql, $params] = (new CourseFilter())->condition(new SearchCriteria(courseId: 7));
        $this->assertStringContainsString(':course_id', $sql);
        $this->assertSame(['course_id' => 7], $params);
    }

    public function testQueryStringForPagination(): void
    {
        $c = new SearchCriteria(name: 'Omar', universityId: 1);
        $this->assertSame(['q' => 'Omar', 'university' => 1, 'page' => 2], $c->toQuery(2));
        $this->assertSame(['q' => 'Omar', 'university' => 1], $c->toQuery(1));
    }
}
