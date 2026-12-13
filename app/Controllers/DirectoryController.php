<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\ValidationException;
use App\Search\SearchCriteria;
use App\Services\DirectoryService;

/** Module 2: public directory, browse and search / filter (UC-1, UC-2). */
final class DirectoryController extends Controller
{
    public function index(): void
    {
        $config = require BASE_PATH . '/config/config.php';
        $service = new DirectoryService(null, $config['page_size']);
        $criteria = SearchCriteria::fromQuery($_GET);
        $result = null;
        $errors = [];
        try {
            $result = $service->search($criteria);
        } catch (ValidationException $e) {
            $errors = $e->errors;
        }
        $this->render('directory/index', [
            'title'    => 'Find a faculty member',
            'criteria' => $criteria,
            'result'   => $result,
            'errors'   => $errors,
            'options'  => $service->filterOptions(),
        ]);
    }
}
