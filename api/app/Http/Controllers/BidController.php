<?php
// app/Http/Controllers/BidController.php
namespace App\Http\Controllers;

use App\Models\Bid;
use App\Models\Deal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BidController extends Controller
{
  // Lista: dono vê todos; não-dono vê só seus lances + o aceito
  public function index(Request $r, $dealId) {
    $user = $r->user();
    if (!$user) return response()->json(['message'=>'Unauthenticated'], 401);

    $deal = Deal::findOrFail($dealId);
    $isDealOwner = $deal->user_id === $user->id;

    $q = Bid::where('deal_id', $dealId)->orderByDesc('id');

    if (!$isDealOwner) {
      $q->where(function($w) use ($user) {
        $w->where('user_id', $user->id)->orWhere('accepted', true);
      });
    }

    $bids = $q->get();
    return response()->json($bids->map(fn($b)=>['bid'=>$this->toBid($b)]));
  }

  public function show(Request $r, $dealId, $bidId) {
    $user = $r->user();
    if (!$user) return response()->json(['message'=>'Unauthenticated'], 401);

    $deal = Deal::findOrFail($dealId);
    $b = Bid::where('deal_id', $dealId)->whereKey($bidId)->firstOrFail();

    $isDealOwner = $deal->user_id === $user->id;
    if (!$isDealOwner && $b->user_id !== $user->id && !$b->accepted) {
      return response()->json(['message'=>'Forbidden'], 403);
    }

    return response()->json(['bid'=>$this->toBid($b)]);
  }

  public function store(Request $r, $dealId) {
    $user = $r->user();
    if (!$user) return response()->json(['message'=>'Unauthenticated'], 401);

    $deal = Deal::findOrFail($dealId);

    $data = $r->validate([
      'value'       => 'required|numeric|min:0',
      'description' => 'nullable|string',
    ]);

    $bid = Bid::create([
      'deal_id'     => $deal->id,
      'user_id'     => $user->id,
      'accepted'    => false,
      'value'       => $data['value'],
      'description' => $data['description'] ?? null,
    ]);

    return response()->json(['bid'=>$this->toBid($bid)], 201);
  }

  public function update(Request $r, $dealId, $bidId) {
    $user = $r->user();
    if (!$user) return response()->json(['message'=>'Unauthenticated'], 401);

    $deal = Deal::findOrFail($dealId);
    $bid  = Bid::where('deal_id', $dealId)->whereKey($bidId)->firstOrFail();

    $isBidOwner  = $bid->user_id === $user->id;
    $isDealOwner = $deal->user_id === $user->id;

    $data = $r->validate([
      'value'       => 'sometimes|numeric|min:0',
      'description' => 'sometimes|nullable|string',
      'accepted'    => 'sometimes|boolean',
    ]);

    // autor do lance pode editar valor/descrição
    if ($isBidOwner) {
      if (array_key_exists('value', $data))       $bid->value = $data['value'];
      if (array_key_exists('description', $data)) $bid->description = $data['description'];
    }

    // dono do deal pode aceitar/rejeitar
    if ($isDealOwner && array_key_exists('accepted', $data)) {
      DB::transaction(function () use ($data, $dealId, $bid) {
        if ($data['accepted']) {
          // marca todos como não aceitos e aceita só este
          Bid::where('deal_id', $dealId)->update(['accepted' => false]);
          $bid->accepted = true;
        } else {
          $bid->accepted = false;
        }
        $bid->save();
      });

      // reload após transação
      $bid->refresh();
      return response()->json(['bid'=>$this->toBid($bid)]);
    }

    // salva alterações do autor (se houver)
    if ($isBidOwner && $bid->isDirty()) {
      $bid->save();
    }

    if (!$isBidOwner && !$isDealOwner) {
      return response()->json(['message'=>'Forbidden'], 403);
    }

    return response()->json(['bid'=>$this->toBid($bid)]);
  }

  private function toBid(Bid $b): array {
    return [
      'id'          => (int)$b->id,
      'user_id'     => (int)$b->user_id,
      'accepted'    => (bool)$b->accepted,
      'value'       => (float)$b->value,
      'description' => $b->description,
      'created_at'  => optional($b->created_at)->toIso8601String(),
    ];
  }
}
