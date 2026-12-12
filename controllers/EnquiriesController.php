<?php

declare(strict_types=1);

namespace Osmium\Services\Enquiries\Controllers;

use Osmium\Core\Library\OsmiumPDO;
use Osmium\Modules\Admin\Core\AdminController;
use Osmium\Services\Enquiries\Models\Enquiry;

/**
 * Enquiries admin: the messages whose email could not be sent.
 *
 * Routes:
 *   - index()  → /admin/enquiries/
 *   - action() → /admin/enquiries/action/   (AJAX delete)
 */
class EnquiriesController extends AdminController
{
    public function index(): void
    {
        $model = new Enquiry($this->database());
        $model->purgeOld();

        $this->data['admin']['lists'] = require __DIR__ . '/../lists/enquiries.php';
        $this->data['admin']['enquiries'] = $model->listAll();
        $this->data['admin']['isAdmin'] = $this->isAdmin();

        $this->setView('enquiries/index.phtml');
    }

    public function action(): void
    {
        \header('Content-Type: application/json');

        $isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
        if (!$isPost) $this->admin->jsonError('Method not allowed');

        $input = $this->admin->auth->getJsonInput();
        $csrfValid = $this->admin->auth->validateCsrfJson($input);
        if (!$csrfValid) $this->admin->jsonError('Invalid request token. Please refresh and try again.');

        $id = (int) ($input['id'] ?? 0);
        $isDelete = ($input['action'] ?? '') === 'delete' && $id > 0;
        if (!$isDelete) $this->admin->jsonError('Missing parameters');

        $this->delete($id);
    }

    private function delete(int $id): void
    {
        $model = new Enquiry($this->database());
        $enquiry = $model->getById($id);
        if (!$enquiry) $this->admin->jsonError('Enquiry not found');

        $model->delete($id);
        $this->admin->model->changelog->log(description: "Deleted enquiry {$id}", recordType: 'enquiry', recordId: $id); // No name: the log outlives the 30 days
        $this->admin->jsonSuccess(['success' => true, 'id' => $id]);
    }

    private function database(): OsmiumPDO
    {
        $database = $this->osmium->dataSource;
        $isMissing = $database === null;
        if ($isMissing) {
            throw new \LogicException('Database is not available.');
        }

        return $database;
    }
}
