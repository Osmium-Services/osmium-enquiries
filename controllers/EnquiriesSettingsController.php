<?php

declare(strict_types=1);

namespace Osmium\Services\Enquiries\Controllers;

use Osmium\Modules\Admin\Core\AdminController;
use Osmium\Services\Enquiries\Models\EnquirySettings;

/**
 * Enquiries settings: a full-page form POST/redirect flow.
 *
 * Routes:
 *   - index() → /admin/settings/enquiries/  (GET shows the form, POST saves it)
 */
class EnquiriesSettingsController extends AdminController
{
    private const PAGE = 'settings/enquiries/';

    public function index(): void
    {
        $notAdmin = !$this->isAdmin();
        if ($notAdmin) $this->redirect('enquiries/');

        $isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
        if ($isPost) $this->handleSubmit();

        $this->data['admin']['enquirySettings'] = EnquirySettings::get();
        $this->data['admin']['settingsSaved'] = $_SESSION['enquiries_saved'] ?? false;
        $this->data['admin']['settingsError'] = $_SESSION['enquiries_error'] ?? false;
        unset($_SESSION['enquiries_saved'], $_SESSION['enquiries_error']);

        $this->setView('enquiries/settings.phtml');
    }

    private function handleSubmit(): void
    {
        $csrfValid = $this->admin->auth->validateCsrf();
        if (!$csrfValid) $this->fail('Invalid form submission. Please try again.');

        $settings = [
            'formPage' => \trim((string) ($_POST['form_page'] ?? '')),
            'thankYouPage' => \trim((string) ($_POST['thank_you_page'] ?? '')),
            'blockedEmailText' => \trim((string) ($_POST['blocked_email_text'] ?? '')),
            'formTitles' => \trim((string) ($_POST['form_titles'] ?? '')),
        ];

        $pagesValid = EnquirySettings::isSitePath($settings['formPage']) && EnquirySettings::isSitePath($settings['thankYouPage']);
        if (!$pagesValid) $this->fail('Pages must be paths on this site, starting with a single / - nothing was saved.');

        EnquirySettings::save($settings);
        $this->admin->model->changelog->log(description: 'Updated Enquiries settings', recordType: 'settings');

        $_SESSION['enquiries_saved'] = true;
        $this->redirect(self::PAGE);
    }

    private function fail(string $message): void
    {
        $_SESSION['enquiries_error'] = $message;
        $this->redirect(self::PAGE);
    }
}
