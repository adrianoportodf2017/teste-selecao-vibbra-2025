<?php

namespace App\Http\Controllers;

use App\Models\Invite;
use Illuminate\Http\Request;

class InviteController extends Controller
{
    // Lista somente convites do usuário autenticado
    public function index(Request $r) {
        $authId = (int) $r->user()->id;
        $list = Invite::where('user_id', $authId)->latest('id')->get();

        return response()->json([
            'items' => $list->map(fn ($i) => ['invite' => $this->toInvite($i)])->values(),
        ]);
    }

    // Mostra um convite se (e só se) for do usuário autenticado
    public function show(Request $r, $inviteId) {
        $authId = (int) $r->user()->id;

        $invite = Invite::where('user_id', $authId)
            ->whereKey($inviteId) // importante: não use findOrFail() após where
            ->firstOrFail();

        return response()->json(['invite' => $this->toInvite($invite)]);
    }

    // Cria convite para o usuário autenticado
    public function store(Request $r) {
        $authId = (int) $r->user()->id;

        $data = $r->validate([
            'name'         => 'required|string|min:2',
            'email'        => 'required|email',
            'user_invited' => 'nullable|integer',
        ]);

        $i = Invite::create([
            'user_id'      => $authId,
            'user_invited' => $data['user_invited'] ?? null,
            'name'         => $data['name'],
            'email'        => $data['email'],
            'status'       => 'sent',
        ]);

        return response()->json(['invite' => $this->toInvite($i)], 201);
    }

    // Atualiza somente convites do usuário autenticado
    public function update(Request $r, $inviteId) {
        $authId = (int) $r->user()->id;

        $invite = Invite::where('user_id', $authId)
            ->whereKey($inviteId)
            ->firstOrFail();

        $data = $r->validate([
            'name'   => 'sometimes|string|min:2',
            'email'  => 'sometimes|email',
            'status' => 'sometimes|in:sent,accepted,declined,cancelled',
        ]);

        $invite->update($data);

        return response()->json(['invite' => $this->toInvite($invite->refresh())]);
    }

    // (Opcional) Deletar convite do próprio usuário
    public function destroy(Request $r, $inviteId) {
        $authId = (int) $r->user()->id;

        $invite = Invite::where('user_id', $authId)
            ->whereKey($inviteId)
            ->firstOrFail();

        $invite->delete();

        return response()->json(['ok' => true]);
    }

    private function toInvite(Invite $i): array {
        return [
            'id'           => (int) $i->id,
            'user_id'      => (int) $i->user_id,
            'user_invited' => $i->user_invited ? (int) $i->user_invited : null,
            'name'         => $i->name,
            'email'        => $i->email,
            'status'       => $i->status,
            'created_at'   => optional($i->created_at)->toIso8601String(),
            'updated_at'   => optional($i->updated_at)->toIso8601String(),
        ];
    }
}
