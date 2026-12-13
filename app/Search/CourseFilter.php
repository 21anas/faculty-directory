<?php
declare(strict_types=1);

namespace App\Search;

/** Faculty who teach the selected course (FR-07). */
final class CourseFilter implements SearchFilter
{
    public function appliesTo(SearchCriteria $criteria): bool
    {
        return $criteria->courseId !== null;
    }

    public function condition(SearchCriteria $criteria): array
    {
        return ['EXISTS (SELECT 1 FROM faculty_course fc WHERE fc.faculty_id = f.faculty_id AND fc.course_id = :course_id)',
            ['course_id' => $criteria->courseId]];
    }
}
