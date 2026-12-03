<?php

use Osmium\Core\Features\IpRateLimiter;
use Osmium\Core\Library\MailerFactory;
use Osmium\Core\Library\ServiceHooks;
use Osmium\Core\Library\ServiceLoader;
use Osmium\Core\Models\ServiceModel;
use Osmium\Services\Enquiries\Models\Enquiry;
use Osmium\Services\Enquiries\Models\EnquiryDelivery;
use Osmium\Services\Enquiries\Models\EnquiryMessage;
use Osmium\Services\Enquiries\Models\EnquirySettings;

/**
 * Contact form endpoint (POST /api/enquiries). Fields: name, email, message, optionally subject and a form key, plus
 * the form's token and the zip honeypot, and the answer of any bot protection installed (form.verify). A visitor who
 * fails any check goes back to the contact page without being told which one. A message that passes is emailed to the
 * enquiry recipients; if that fails it is kept in admin instead. Either way the visitor goes to the thank-you page.
 */

$sg = $this->osmium->superGlobal;
$config = $this->osmium->config;
$settings = EnquirySettings::get();
$back = fn () => $this->osmium->header->redirect(targetURL: $settings['formPage'], statusCode: 302);

$notPost = $sg->get(type: 'SERVER', name: 'REQUEST_METHOD') !== 'POST';
if ($notPost) $back();

$botDetected = !empty($sg->get(type: 'POST', name: 'zip'));

$submittedToken = $sg->get(type: 'POST', name: 'token');
$sessionToken = $sg->get(type: 'SESSION', name: 'token');
$tokenIsValid = !empty($submittedToken)
    && !empty($sessionToken)
    && \hash_equals(known_string: $sessionToken, user_string: $submittedToken);

$tokenIssuedAt = $sg->get(type: 'SESSION', name: 'token_issued_at');
$submittedTooFast = ($tokenIssuedAt ? (\time() - (int) $tokenIssuedAt) : 0) < 4;

unset($_SESSION['token'], $_SESSION['token_issued_at']); // One token, one submission

// Any installed bot protection answers the form.verify hook; this service never names one
$protectionAnswers = (new ServiceHooks(new ServiceLoader(new ServiceModel($this->osmium->dataSource))))
    ->collect('form.verify', ['form' => 'contact', 'post' => $_POST, 'dataSource' => $this->osmium->dataSource]);
$protectionFailed = \in_array(false, $protectionAnswers, true); // Refuses only on an explicit false, as the other forms do

$enquiry = EnquiryMessage::clean(input: $_POST, formTitles: $settings['formTitles']);
$isSpam = EnquiryMessage::isSpam(enquiry: $enquiry, blockedEmailText: $settings['blockedEmailText']);
$invalid = !EnquiryMessage::isValid($enquiry);

$refused = $botDetected || !$tokenIsValid || $submittedTooFast || $protectionFailed || $isSpam || $invalid;
if ($refused) $back();

$ipAddress = $this->osmium->ipAddress->getVisitorIP($config->site->trustProxyHeaders ?? false);
$rateLimited = (new IpRateLimiter(namespace: 'enquiries', maxAttempts: 5, windowSeconds: 3600))->tooManyRequests($ipAddress);
if ($rateLimited) $back();

$companyEmail = (string) ($this->osmium->company()['email'] ?? '');
$recipients = EnquiryDelivery::recipients(config: $config, companyEmail: $companyEmail);
$mailer = MailerFactory::make($config);
$sent = EnquiryDelivery::send(mailer: $mailer, recipients: $recipients, enquiry: $enquiry, siteName: (string) $config->site->name);

$store = new Enquiry($this->osmium->dataSource);
$store->purgeOld();
if (!$sent) $store->create($enquiry);

$this->osmium->header->redirect(targetURL: $settings['thankYouPage'], statusCode: 302);
