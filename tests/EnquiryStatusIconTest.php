<?php

declare(strict_types=1);

namespace Tests\Services\Enquiries;

use Osmium\Services\Enquiries\Models\EnquiryStatusIcon;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../models/EnquiryStatusIcon.php';

final class EnquiryStatusIconTest extends TestCase
{
    public function testTheIconIsAPulsingAmberEnvelopeThatOpensEnquiries(): void
    {
        $icon = EnquiryStatusIcon::icon(1);

        $this->assertSame('bx bx-envelope bx-flashing', $icon['icon']);
        $this->assertSame('warning', $icon['color']);
        $this->assertSame('enquiries/', $icon['path']);
    }

    public function testTheTooltipCountsWhatIsWaiting(): void
    {
        $this->assertSame('1 undelivered enquiry', EnquiryStatusIcon::icon(1)['title']);
        $this->assertSame('3 undelivered enquiries', EnquiryStatusIcon::icon(3)['title']);
    }
}
