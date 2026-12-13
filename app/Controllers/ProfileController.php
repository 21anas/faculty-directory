<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\HttpException;
use App\Services\DirectoryService;

/** Module 3: public faculty profile (UC-3). */
final class ProfileController extends Controller
{
    public function show(): void
    {
        $id = $this->intParam('id');
        $faculty = (new DirectoryService())->getProfile($id);
        if ($faculty === null) {
            // Same message for unknown and unpublished profiles (FR-18, NFR-8).
            throw new HttpException(404, 'This faculty profile was not found. It may have been removed or is not public yet.');
        }
        $this->render('profile/show', ['title' => $faculty->name, 'faculty' => $faculty]);
    }
}
