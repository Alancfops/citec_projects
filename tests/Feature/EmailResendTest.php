<?php

namespace Tests\Feature;

use Illuminate\Mail\Transport\ResendTransport;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

// Na produção os e-mails do sistema (senha temporária, código de "esqueci a senha") saem pelo Resend
// (MAIL_MAILER=resend + RESEND_API_KEY). Só resolve o transporte; nenhum e-mail é enviado.
class EmailResendTest extends TestCase
{
    public function test_com_mailer_resend_o_transporte_e_o_do_resend(): void
    {
        config(['mail.default' => 'resend', 'services.resend.key' => 're_chave_de_teste']);

        $transporte = Mail::mailer()->getSymfonyTransport();

        $this->assertInstanceOf(ResendTransport::class, $transporte);
        $this->assertSame('resend', (string) $transporte);
    }
}
