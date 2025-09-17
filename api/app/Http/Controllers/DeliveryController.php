<?php
// app/Http/Controllers/DeliveryController.php
namespace App\Http\Controllers;
use App\Models\Deal;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
  public function show($dealId) {
    $d = Deal::findOrFail($dealId);

    // Exemplo: calcula para SP com steps fixos (ajuste à sua lógica/carreto)
    $payload = [
      'from' => [
        'lat'=>$d->lat,'lng'=>$d->lng,'address'=>$d->address,'city'=>$d->city,'state'=>$d->state,'zip_code'=>$d->zip_code,
      ],
      'to' => [
        'lat' => -23.55052, 'lng' => -46.633308,
        'address' => 'Av. Paulista, 1000', 'city' => 'Sao Paulo', 'state' => 'SP', 'zip_code' => 01310000,
      ],
      'value' => 59.90,
      'steps' => [
        ['location' => 'Origem', 'incoming_date' => now()->subDay()->format('Y-m-d H:i:s'), 'outcoming_date' => now()->subDay()->endOfDay()->format('Y-m-d H:i:s')],
        ['location' => 'Hub', 'incoming_date' => now()->format('Y-m-d 08:00:00'), 'outcoming_date' => now()->format('Y-m-d 17:00:00')],
      ],
    ];

    return response()->json($payload); // ⬅️ o front espera Delivery direto, não {delivery:...}
  }

  public function calculate(Request $r, $dealId) {
    $userId = (int)$r->input('user_id', 1);
    // Calcule destino pelo usuário ou regra de negócio. Exemplo simples RJ:
    $payload = [
      'from' => $this->show($dealId)->getData(true)['from'] ?? null, // reaproveite se quiser
      'to' => ['lat'=>-22.906847,'lng'=>-43.172897,'address'=>'Centro','city'=>'Rio de Janeiro','state'=>'RJ','zip_code'=>20000000],
      'value' => 42.75,
      'steps' => [
        ['location'=>'Origem','incoming_date'=>now()->format('Y-m-d 09:00:00'),'outcoming_date'=>now()->format('Y-m-d 18:00:00')],
        ['location'=>'RJ','incoming_date'=>now()->addDay()->format('Y-m-d 10:00:00'),'outcoming_date'=>now()->addDay()->format('Y-m-d 15:00:00')],
      ],
    ];
    return response()->json($payload);
  }
}
