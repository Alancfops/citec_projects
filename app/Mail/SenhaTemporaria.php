<?php

namespace App\Mail;

use App\Models\Usuario;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Boas-vindas com a senha temporária: a pessoa entra com ela e cria a própria senha.
class SenhaTemporaria extends Mailable
{
    public function __construct(public Usuario $usuario, public string $senha) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Seu acesso ao Gerenciador de Projetos da CITEC');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.senha-temporaria', with: ['dias' => Usuario::DIAS_SENHA_TEMPORARIA]);
    }
}
