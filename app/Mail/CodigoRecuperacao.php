<?php

namespace App\Mail;

use App\Models\Usuario;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// "Esqueci a senha": o código de 6 números que a pessoa digita na tela de login.
class CodigoRecuperacao extends Mailable
{
    public function __construct(public Usuario $usuario, public string $codigo) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Seu código para criar uma nova senha: {$this->codigo}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.codigo-recuperacao', with: ['minutos' => Usuario::MINUTOS_CODIGO]);
    }
}
