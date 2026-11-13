<?php

namespace App\Support;

use RuntimeException;

// Qualquer falha no login pela conta CESMAC (rede, resposta estranha, token inválido). A mensagem é o
// detalhe técnico para o log; a pessoa vê só um aviso simples.
class SsoCesmacFalhou extends RuntimeException {}
