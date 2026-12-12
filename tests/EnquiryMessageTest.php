<?php

declare(strict_types=1);

namespace Tests\Services\Enquiries;

use Osmium\Services\Enquiries\Models\EnquiryDelivery;
use Osmium\Services\Enquiries\Models\EnquiryMessage;
use Osmium\Services\Enquiries\Models\EnquirySettings;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../models/EnquiryMessage.php';
require_once __DIR__ . '/../models/EnquiryDelivery.php';
require_once __DIR__ . '/../models/EnquirySettings.php';

final class EnquiryMessageTest extends TestCase
{
    /**
     * @param array<string, mixed> $over
     * @return array{title: string, name: string, email: string, subject: string, message: string}
     */
    private function enquiry(array $over = []): array
    {
        return EnquiryMessage::clean($over + ['name' => 'Sam', 'email' => 'Sam@Example.com', 'message' => 'Hello'], 'selling = New Selling Enquiry');
    }

    public function testCleanStripsTagsAndLowersTheEmail(): void
    {
        $enquiry = $this->enquiry(['name' => ' <b>Sam</b> ']);

        $this->assertSame('Sam', $enquiry['name']);
        $this->assertSame('sam@example.com', $enquiry['email']);
        $this->assertTrue(EnquiryMessage::isValid($enquiry));
    }

    public function testNameMessageAndEmailAreRequired(): void
    {
        $this->assertFalse(EnquiryMessage::isValid($this->enquiry(['name' => ''])));
        $this->assertFalse(EnquiryMessage::isValid($this->enquiry(['message' => ''])));
        $this->assertFalse(EnquiryMessage::isValid($this->enquiry(['email' => 'nope'])));
    }

    public function testSpamRules(): void
    {
        $this->assertTrue(EnquiryMessage::isSpam($this->enquiry(['email' => 'a@b.ru']), ''));
        $this->assertTrue(EnquiryMessage::isSpam($this->enquiry(['email' => 'a@b.cn']), ''));
        $this->assertTrue(EnquiryMessage::isSpam($this->enquiry(['message' => 'Привет']), ''));
        $this->assertTrue(EnquiryMessage::isSpam($this->enquiry(['email' => 'a@mydomain.co.uk']), 'other, @MyDomain'));
        $this->assertFalse(EnquiryMessage::isSpam($this->enquiry(), ''));
    }

    public function testSubjectUsesTheVisitorsSubjectElseTheirName(): void
    {
        $this->assertSame('New Contact Form Message from Sam', EnquiryMessage::emailSubject($this->enquiry()));
        $this->assertSame('New Selling Enquiry: My van', EnquiryMessage::emailSubject($this->enquiry(['form' => 'selling', 'subject' => "My\nvan"])));
        $this->assertSame(EnquiryMessage::DEFAULT_TITLE, EnquiryMessage::title('unknown', 'selling = X'));
    }

    public function testLinksAreFlaggedInTheEmail(): void
    {
        $this->assertStringStartsWith('Possible SPAM', EnquiryMessage::emailText($this->enquiry(['message' => 'see http://x']), 'Site'));
        $this->assertStringStartsWith('You have received', EnquiryMessage::emailText($this->enquiry(), 'Site'));
    }

    public function testOnlyALiveSiteEmailsTheBusiness(): void
    {
        $config = (object) ['site' => (object) ['environment' => 'dev', 'adminEmail' => 'admin@x.test'], 'company' => (object) ['enquiryRecipients' => ['sales@x.test']]];
        $this->assertSame('admin@x.test', EnquiryDelivery::recipients($config, 'co@x.test')[0]['email']);

        $config->site->environment = 'live';
        $this->assertSame('sales@x.test', EnquiryDelivery::recipients($config, 'co@x.test')[0]['email']);

        $config->company->enquiryRecipients = [];
        $this->assertSame('co@x.test', EnquiryDelivery::recipients($config, 'co@x.test')[0]['email']);
    }

    public function testOnlyPathsOnThisSiteAreAllowed(): void
    {
        $this->assertTrue(EnquirySettings::isSitePath('/contact-us/'));
        $this->assertFalse(EnquirySettings::isSitePath('//evil.test/'));
        $this->assertFalse(EnquirySettings::isSitePath('https://evil.test/'));
        $this->assertFalse(EnquirySettings::isSitePath('/\\evil.test'));
        $this->assertFalse(EnquirySettings::isSitePath(''));
    }

    public function testSettingsRoundTripAndDefaults(): void
    {
        $path = \sys_get_temp_dir() . '/enquiries-' . \uniqid() . '/s.json.php';
        $this->assertSame(EnquirySettings::DEFAULTS, EnquirySettings::get($path));

        EnquirySettings::save(['formPage' => '/contact-us/', 'junk' => 'x'], $path);
        $this->assertSame('/contact-us/', EnquirySettings::get($path)['formPage']);
        $this->assertArrayNotHasKey('junk', EnquirySettings::get($path));
        \unlink($path);
        \rmdir(\dirname($path));
    }
}
