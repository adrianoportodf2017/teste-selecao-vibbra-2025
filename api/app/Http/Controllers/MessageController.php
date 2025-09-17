<?php
// app/Http/Controllers/MessageController.php
namespace App\Http\Controllers;
use App\Models\Message;
use App\Models\Deal;
use App\Models\Bid;
use App\Models\User;
use Illuminate\Http\Request;

class MessageController extends Controller
{
  public function index(Request $r, $dealId)
  {
    $user = $r->user();             // exige token p/ ver seu chat
    if (!$user) return response()->json(['message'=>'Unauthenticated'], 401);

    $deal = Deal::findOrFail($dealId);
    $peerId = (int) $r->query('with_user');  // destinatário (dono ou interessado)

    // se não informar with_user:
    // - se eu não sou o dono -> peer é o dono
    // - se eu sou o dono -> 400 (o front deve escolher o interessado)
    if (!$peerId) {
      if ($deal->user_id !== $user->id) $peerId = $deal->user_id;
      else return response()->json(['message'=>'with_user obrigatório para o dono do deal'], 400);
    }

    // conversa 1:1 (eu<->peer)
    $msgs = Message::where('deal_id', $deal->id)
      ->where(function($q) use ($user, $peerId) {
        $q->where(function($q){
            $q->whereColumn('messages.user_id', 'messages.user_id'); // no-op só p/ agrupar
          })
          ->where(function($q) use ($user, $peerId){
            $q->where('user_id', $user->id)->where('to_user_id', $peerId);
          })
          ->orWhere(function($q) use ($user, $peerId){
            $q->where('user_id', $peerId)->where('to_user_id', $user->id);
          });
      })
      ->orderBy('id')
      ->get();

    return response()->json($msgs->map(fn($m)=>['message'=>$this->toMessage($m)]));
  }

  public function store(Request $r, $dealId)
  {
    $user = $r->user();
    if (!$user) return response()->json(['message'=>'Unauthenticated'], 401);

    $deal = Deal::findOrFail($dealId);
    $data = $r->validate([
      'message'   => 'required|string',
      'title'     => 'nullable|string|max:100',
      'to_user_id'=> 'nullable|integer', // obrigatório se o dono estiver enviando
    ]);

    // Definir o destinatário:
    // - se NÃO sou o dono => destino é o dono
    // - se sou o dono => precisa do to_user_id (interessado)
    $toUserId = $deal->user_id !== $user->id
      ? $deal->user_id
      : (int) ($data['to_user_id'] ?? 0);

    if ($deal->user_id === $user->id && !$toUserId) {
      return response()->json(['message'=>'to_user_id obrigatório para o dono do deal'], 422);
    }

    $m = Message::create([
      'deal_id'   => $deal->id,
      'user_id'   => $user->id,
      'to_user_id'=> $toUserId,
      'title'     => $data['title'] ?? 'Mensagem',
      'message'   => $data['message'],
    ]);

    return response()->json(['message'=>$this->toMessage($m)], 201);
  }

  public function update(Request $r, $dealId, $messageId)
  {
    $user = $r->user(); if (!$user) return response()->json(['message'=>'Unauthenticated'], 401);
    $m = Message::where('deal_id',$dealId)->whereKey($messageId)->firstOrFail();
    $deal = Deal::findOrFail($dealId);

    $isAuthor    = $m->user_id === $user->id;
    $isDealOwner = $deal->user_id === $user->id;

    $data = $r->validate([
      'title'   => 'sometimes|nullable|string|max:100',
      'message' => 'sometimes|string',
    ]);

    if (!($isAuthor || $isDealOwner)) {
      return response()->json(['message'=>'Sem permissão'], 403);
    }

    $m->update($data);
    return response()->json(['message'=>$this->toMessage($m->refresh())]);
  }

  private function toMessage(Message $m): array
  {
    return [
      'id'        => $m->id,
      'user_id'   => $m->user_id,
      'to_user_id'=> $m->to_user_id,
      'title'     => $m->title,
      'message'   => $m->message,
    ];
  }
  public function conversations(Request $r, $dealId)
  {
    $user = $r->user(); if (!$user) return response()->json(['message'=>'Unauthenticated'], 401);
    $deal = Deal::findOrFail($dealId);
    if ($deal->user_id !== $user->id) return response()->json(['message'=>'Apenas o dono do deal vê as conversas'], 403);

    // Participantes = quem deu lances + quem já mandou msg (exceto o dono)
    $bidUserIds = Bid::where('deal_id', $dealId)->pluck('user_id');
    $msgUserIds = Message::where('deal_id', $dealId)
      ->where('user_id', '!=', $deal->user_id)->pluck('user_id');
    $participantIds = $bidUserIds->merge($msgUserIds)->unique()->values();

    if ($participantIds->isEmpty()) return response()->json(['items' => []]);

    $users = User::whereIn('id', $participantIds)->get()->keyBy('id');

    // Última mensagem por participante (eu <-> ele)
    $lastMsgs = Message::where('deal_id', $dealId)
      ->where(function($q) use ($deal) {
        $q->where('user_id', $deal->user_id)->orWhere('to_user_id', $deal->user_id);
      })
      ->orderByDesc('id')
      ->get()
      ->groupBy(function($m) use ($deal) {
        // chave = id do "outro" usuário da conversa
        return $m->user_id === $deal->user_id ? $m->to_user_id : $m->user_id;
      })
      ->map->first(); // pega a mais recente

    // Não lidas para o dono: mensagens que vieram do participante -> dono e read_at IS NULL
    $unread = Message::where('deal_id', $dealId)
      ->where('to_user_id', $deal->user_id)
      ->whereNull('read_at')
      ->selectRaw('user_id, COUNT(*) as c')
      ->groupBy('user_id')
      ->pluck('c','user_id');

    $items = [];
    foreach ($participantIds as $pid) {
      $u = $users[$pid] ?? null;
      $lm = $lastMsgs->get($pid);
      $items[] = [
        'user' => [
          'id' => (int)$pid,
          'name' => $u?->name ?? "Usuário #$pid",
          'avatar_url' => $u?->avatar_url, // ok se nulo
        ],
        'last_message' => $lm ? [
          'id' => $lm->id,
          'from_me' => $lm->user_id === $deal->user_id,
          'title' => $lm->title,
          'message' => $lm->message,
          'created_at' => $lm->created_at?->toISOString(),
        ] : null,
        'unread' => (int)($unread[$pid] ?? 0),
      ];
    }

    // Ordena por última mensagem desc
    usort($items, function($a,$b){
      $ta = $a['last_message']['id'] ?? 0;
      $tb = $b['last_message']['id'] ?? 0;
      return $tb <=> $ta;
    });

    return response()->json(['items' => $items]);
  }

  /** Marca como lida a conversa (mensagens do peer -> eu) */
  public function markRead(Request $r, $dealId)
  {
    $user = $r->user(); if (!$user) return response()->json(['message'=>'Unauthenticated'], 401);
    $peerId = (int) $r->input('with_user');
    if (!$peerId) return response()->json(['message'=>'with_user é obrigatório'], 422);

    Message::where('deal_id', $dealId)
      ->where('user_id', $peerId)
      ->where('to_user_id', $user->id)
      ->whereNull('read_at')
      ->update(['read_at' => now()]);

    return response()->json(['ok' => true]);
  }
}
