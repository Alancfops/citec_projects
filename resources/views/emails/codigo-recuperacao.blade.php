<x-mail-citec>
  <p style="margin:0 0 12px;">Olá, {{ $usuario->nome }}!</p>
  <p style="margin:0 0 16px;">Recebemos um pedido para criar uma nova senha no Gerenciador de Projetos. Digite este código na tela de login:</p>
  <p style="margin:0 0 20px;font-size:30px;font-weight:bold;letter-spacing:6px;font-family:'Courier New',monospace;">{{ $codigo }}</p>
  <p style="margin:0;">O código vale por {{ $minutos }} minutos e só pode ser usado uma vez. Se não foi você quem pediu, ignore este email: a sua senha continua a mesma.</p>
</x-mail-citec>
