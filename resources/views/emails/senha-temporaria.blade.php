<x-mail-citec>
  <p style="margin:0 0 12px;">Olá, {{ $usuario->nome }}!</p>
  <p style="margin:0 0 16px;">A equipe CITEC criou o seu acesso ao Gerenciador de Projetos. Para entrar, use:</p>
  <p style="margin:0 0 4px;font-size:13px;color:#475569;">Email</p>
  <p style="margin:0 0 12px;font-weight:bold;">{{ $usuario->email }}</p>
  <p style="margin:0 0 4px;font-size:13px;color:#475569;">Senha temporária</p>
  <p style="margin:0 0 20px;font-size:22px;font-weight:bold;letter-spacing:2px;font-family:'Courier New',monospace;">{{ $senha }}</p>
  <p style="margin:0 0 20px;">Logo depois de entrar, o sistema vai pedir para você criar a sua própria senha. A senha temporária vale por {{ $dias }} dias.</p>
  <p style="margin:0;"><a href="{{ route('login') }}" style="display:inline-block;background:#FACC15;color:#1e293b;text-decoration:none;font-weight:bold;padding:12px 20px;border-radius:8px;">Entrar no Gerenciador</a></p>
</x-mail-citec>
