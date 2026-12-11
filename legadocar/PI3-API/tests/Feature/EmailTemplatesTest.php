<?php

namespace Tests\Feature;

use App\Mail\DynamicTemplateMail;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Fixtures\EmailTemplateFixtures;
use Tests\TestCase;

class EmailTemplatesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.name' => 'LegadoCar',
            'app.url' => 'http://localhost:8000',
            'mail.default' => 'array',
            'mail.from.address' => 'no-reply@example.invalid',
            'mail.from.name' => 'LegadoCar',
        ]);
    }

    public static function templates(): iterable
    {
        foreach (EmailTemplateFixtures::templates() as $template => $fixture) {
            yield $template => [$template, $fixture['payload'], $fixture['expected']];
        }
    }

    #[DataProvider('templates')]
    public function test_messages_embed_the_brand_logo_and_preserve_their_payload(string $template, array $payload, array $expected): void
    {
        $sent = Mail::mailer('array')->to('qa@example.invalid')->send(
            new DynamicTemplateMail('Assunto de teste', $template, $payload)
        );
        $email = $sent->getOriginalMessage();
        $html = $email->getHtmlBody();
        $attachments = $email->getAttachments();

        $this->assertCount(1, $attachments, 'A logo precisa viajar dentro do e-mail.');
        $logo = $attachments[0];
        $this->assertSame('inline', $logo->getDisposition());
        $this->assertSame('image', $logo->getMediaType());
        $this->assertSame('png', $logo->getMediaSubtype());
        $this->assertSame(file_get_contents(public_path('images/logo.png')), $logo->getBody());
        $this->assertStringContainsString('src="cid:'.$logo->getContentId().'"', $html);
        $this->assertStringNotContainsString('src="http', $html);
        $this->assertStringContainsString('Content-ID: <'.$logo->getContentId().'>', $email->toString());
        $this->assertSame('Assunto de teste', $email->getSubject());

        $text = $this->text($html);
        foreach ($expected as $value) {
            $this->assertStringContainsString($value, $text);
        }
    }

    public function test_browser_preview_includes_the_same_logo_without_an_external_request(): void
    {
        $html = $this->render('verificationMail', ['name' => 'Marina Oliveira', 'code' => '012345']);

        $this->assertSame(1, preg_match('/src="data:image\/png;base64,([^"]+)"/s', $html, $image));
        $this->assertSame(file_get_contents(public_path('images/logo.png')), base64_decode($image[1], true));
        $this->assertStringNotContainsString('src="cid:', $html);
        $this->assertStringNotContainsString('localhost', $html);
    }

    public static function invitationLinks(): iterable
    {
        yield 'convite' => ['vehicleTransferInvite', 'invite_url'];
        yield 'cadastro' => ['vehicleTransferInvitationBuyerRegistration', 'registration_url'];
    }

    #[DataProvider('invitationLinks')]
    public function test_invitation_button_and_fallback_keep_the_complete_link(string $template, string $key): void
    {
        $payload = EmailTemplateFixtures::templates()[$template]['payload'];
        $html = $this->render($template, $payload);
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
        $links = (new DOMXPath($document))->query('//a');

        $this->assertCount(2, $links);
        foreach ($links as $link) {
            $this->assertSame($payload[$key], $link->getAttribute('href'));
        }
        $this->assertStringContainsString($payload[$key], $this->text($html));
        $this->assertStringNotContainsString('nao-exibir-codigo-cru', $html);
    }

    public function test_registration_invitation_accepts_an_absent_buyer_name(): void
    {
        $payload = EmailTemplateFixtures::templates()['vehicleTransferInvitationBuyerRegistration']['payload'];
        unset($payload['buyer_name']);

        $text = $this->text($this->render('vehicleTransferInvitationBuyerRegistration', $payload));

        $this->assertStringContainsString('Olá!', $text);
        $this->assertStringNotContainsString('Olá, !', $text);
    }

    public function test_dynamic_names_and_vehicle_details_are_escaped(): void
    {
        $payload = EmailTemplateFixtures::templates()['vehicleTransferOwner']['payload'];
        $payload['owner_name'] = '<script>alert("nome")</script>';
        $payload['vehicle_model'] = '<img src=x onerror=alert(1)>';

        $html = $this->render('vehicleTransferOwner', $payload);

        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
    }

    public static function maintenanceDeadlines(): iterable
    {
        yield 'vencido' => [-2, 'Vencido há 2 dias'];
        yield 'vencido ontem' => [-1, 'Vencido há 1 dia'];
        yield 'hoje' => [0, 'Vence hoje'];
        yield 'amanhã' => [1, 'Vence amanhã'];
        yield 'futuro' => [7, 'Faltam 7 dias'];
    }

    #[DataProvider('maintenanceDeadlines')]
    public function test_maintenance_deadlines_are_clear_including_the_due_date(int $days, string $expected): void
    {
        $payload = EmailTemplateFixtures::templates()['maintenance-alert']['payload'];
        $payload['days_remaining'] = $days;

        $text = $this->text($this->render('maintenance-alert', $payload));

        $this->assertStringContainsString($expected, $text);
        $this->assertStringContainsString('24/11/2026', $text);
        $this->assertStringNotContainsString('0 dias', $text);
    }

    public function test_mileage_only_alert_omits_absent_date_and_optional_fields(): void
    {
        $payload = EmailTemplateFixtures::templates()['maintenance-alert']['payload'];
        $payload = array_replace($payload, [
            'days_remaining' => null, 'date_due' => null, 'current_mileage' => null,
            'alert_description' => null, 'service_type' => null,
            'vehicle_name' => null, 'vehicle_plate' => null,
        ]);

        $text = $this->text($this->render('maintenance-alert', $payload));

        $this->assertStringContainsString('Quilometragem atingida', $text);
        $this->assertStringContainsString('60.000 km', $text);
        foreach (['Data prevista', 'Observações', 'Atual:', '24/11/2026', 'ABC1D23'] as $absent) {
            $this->assertStringNotContainsString($absent, $text);
        }
    }

    public function test_date_only_alert_omits_mileage_details(): void
    {
        $payload = EmailTemplateFixtures::templates()['maintenance-alert']['payload'];
        $payload = array_replace($payload, ['mileage_reached' => false, 'mileage_due' => null, 'current_mileage' => null]);

        $text = $this->text($this->render('maintenance-alert', $payload));

        $this->assertStringContainsString('24/11/2026', $text);
        $this->assertStringNotContainsString('Quilometragem', $text);
        $this->assertStringNotContainsString(' km', $text);
    }

    private function render(string $template, array $payload): string
    {
        return (new DynamicTemplateMail('Assunto de teste', $template, $payload))->render();
    }

    private function text(string $html): string
    {
        return preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
