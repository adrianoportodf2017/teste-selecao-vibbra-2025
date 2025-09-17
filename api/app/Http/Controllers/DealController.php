<?php
// app/Http/Controllers/DealController.php
namespace App\Http\Controllers;
use App\Models\Deal;
use App\Models\DealPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DealController extends Controller
{
  public function show($id) {
    $deal = Deal::with(['photos', 'user'])->findOrFail($id);
    return response()->json(['deal' => $this->toDeal($deal)]);
  }

  public function store(Request $r) {
    $data = $r->validate([
      'type'=>'required|integer|in:1,2,3',
      'value'=>'required|numeric',
      'description'=>'required|string|min:3',
      'trade_for'=>'nullable|string',
      'location.lat'=>'required|numeric',
      'location.lng'=>'required|numeric',
      'location.address'=>'nullable|string',
      'location.city'=>'nullable|string',
      'location.state'=>'nullable|string|max:2',
      'location.zip_code'=>'nullable|integer',
      'urgency.type'=>'required|integer|in:1,2,3,4',
      'urgency.limit_date'=>'nullable|date',
      'photos'=>'array',
      'photos.*.src'=>'required|string',
    ]);
    $u = $r->user();
    $deal = Deal::create([
      'user_id'=>$u->id,
      'type'=>$data['type'],
      'value'=>$data['value'],
      'description'=>$data['description'],
      'trade_for'=>$data['trade_for'] ?? null,
      'lat'=>$data['location']['lat'] ?? null,
      'lng'=>$data['location']['lng'] ?? null,
      'address'=>$data['location']['address'] ?? null,
      'city'=>$data['location']['city'] ?? null,
      'state'=>$data['location']['state'] ?? null,
      'zip_code'=>$data['location']['zip_code'] ?? null,
      'urgency_type'=>$data['urgency']['type'],
      'urgency_limit_date'=>$data['urgency']['type']==4 ? ($data['urgency']['limit_date'] ?? null) : null,
    ]);

    $this->syncPhotosUpdate($deal, $data['photos'] ?? []);

    return response()->json(['deal'=>$this->toDeal($deal->fresh('photos'))]);
  }

  public function update(Request $r, $id) {
    $deal = Deal::with('photos')->findOrFail($id);

    if ($r->user()->id !== $deal->user_id) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }
     

    $data = $r->validate([
        'type'                    => 'sometimes|integer|in:1,2,3',
        'value'                   => 'sometimes|numeric',
        'description'             => 'sometimes|string|min:3',
        'trade_for'               => 'nullable|string',
        'location.lat'            => 'nullable|numeric',
        'location.lng'            => 'nullable|numeric',
        'location.address'        => 'nullable|string',
        'location.city'           => 'nullable|string',
        'location.state'          => 'nullable|string|max:2',
        'location.zip_code'       => 'nullable|integer',
        'urgency.type'            => 'sometimes|integer|in:1,2,3,4',
        'urgency.limit_date'      => 'nullable|date',
        'photos'                  => 'array',
        'photos.*.id'             => 'sometimes|integer|exists:deal_photos,id',  
        'photos.*.src'            => 'required_without:photos.*.id|string',
      ]);

    $update = [];
    foreach (['type','value','description','trade_for'] as $f) if (isset($data[$f])) $update[$f]=$data[$f];
    if (isset($data['location'])) {
      foreach (['lat','lng','address','city','state','zip_code'] as $f) if (array_key_exists($f,$data['location'])) $update[$f]=$data['location'][$f];
    }
    if (isset($data['urgency'])) {
      $update['urgency_type']=$data['urgency']['type'];
      $update['urgency_limit_date']=$data['urgency']['type']==4 ? ($data['urgency']['limit_date'] ?? null) : null;
    }
    $deal->update($update);

    if (isset($data['photos'])) {
        $this->syncPhotosUpdate($deal, $data['photos']); // <- novo
      }
    
      return response()->json(['deal' => $this->toDeal($deal->fresh('photos'))]);
    }

 public function search(Request $r) {
    $type       = $r->input('type');
    $valueStart = $r->input('value_start');
    $valueEnd   = $r->input('value_end');
    $term       = $r->input('term');
    $lat        = $r->input('lat');
    $lng        = $r->input('lng');
    $radiusKm   = (float) $r->input('radius', 50); // opcional: raio padrão 50km

    $q = Deal::query()->with('photos');

    if ($type) $q->where('type', (int)$type);
    if ($valueStart !== null && $valueStart !== '') $q->where('value', '>=', (float)$valueStart);
    if ($valueEnd   !== null && $valueEnd   !== '') $q->where('value', '<=', (float)$valueEnd);
    if ($term) $q->where('description','like','%'.$term.'%');

    $driver = DB::getDriverName(); // 'mysql', 'sqlite', etc.

    if ($lat && $lng) {
        if ($driver === 'mysql') {
            // Haversine em MySQL (ok em produção/dev MySQL):contentReference[oaicite:2]{index=2}
            $haversine = "(6371 * acos(cos(radians(?)) * cos(radians(lat)) * cos(radians(lng) - radians(?)) + sin(radians(?)) * sin(radians(lat))))";
            $q->select('*')
              ->selectRaw("$haversine AS distance", [$lat, $lng, $lat])
              ->orderBy('distance');
        } else {
            // Fallback para SQLite: filtra por bounding box em SQL, calcula distância em PHP
            $degLat = $radiusKm / 110.574; // ~km por grau lat
            $degLng = $radiusKm / (111.320 * max(cos(deg2rad((float)$lat)), 0.000001)); // evita div/0

            $minLat = (float)$lat - $degLat;
            $maxLat = (float)$lat + $degLat;
            $minLng = (float)$lng - $degLng;
            $maxLng = (float)$lng + $degLng;

            $q->whereBetween('lat', [$minLat, $maxLat])
              ->whereBetween('lng', [$minLng, $maxLng])
              ->latest('id'); // ordem provisória; ordenaremos na Collection depois
        }
    } else {
        $q->latest('id');
    }

    // Busca base
    $baseList = $q->limit(200)->get(); // pega um pouco mais no fallback para ordenar em memória

    if ($lat && $lng && $driver !== 'mysql') {
        // Calcula distância precisa em PHP e ordena (SQLite)
        $withDist = $baseList->map(function ($d) use ($lat, $lng) {
            $d->distance = $this->haversineKm((float)$lat, (float)$lng, (float)$d->lat, (float)$d->lng);
            return $d;
        })->sortBy('distance')->values()->take(50);
        $list = $withDist;
    } else {
        $list = $baseList->take(50);
    }

    // Formato exigido pelo front: [{deal:{...}}]
    $payload = $list->map(fn($d) => ['deal' => $this->toDeal($d)])->values();

    return response()->json($payload);
}

/**
 * Distância Haversine em KM (mesma fórmula do MySQL, mas em PHP).
 */
private function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $R = 6371; // km
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLng/2) * sin($dLng/2);
    $c = 2 * atan2(sqrt($a), max(1e-12, sqrt(1-$a)));
    return $R * $c;
}

  private function syncPhotosUpdate(Deal $deal, array $photos): void
{
  $existing = $deal->photos()->get()->keyBy('id'); // fotos atuais
  $keepIds  = [];

  foreach ($photos as $p) {
    // se veio id de uma foto existente -> manter
    if (!empty($p['id']) && $existing->has((int)$p['id'])) {
      $keepIds[] = (int)$p['id'];
      continue;
    }

    // nova foto (sem id) -> cria (mesma lógica do syncPhotos anterior)
    $src = $p['src'] ?? '';

    if (is_string($src) && str_starts_with($src, 'data:image')) {
      [$meta, $b64] = explode(',', $src, 2);
      preg_match('#data:(image/[^;]+)#i', $meta, $m);
      $mime = $m[1] ?? 'image/jpeg';
      $bin  = base64_decode($b64, true);
      if ($bin === false) { continue; }

      $created = \App\Models\DealPhoto::create([
        'deal_id'   => $deal->id,
        'src'       => '', // NOT NULL safety
        'image_b64' => $b64,
        'mime'      => $mime,
        'size'      => strlen($bin),
        'checksum'  => hash('sha256', $bin),
      ]);
      $keepIds[] = (int)$created->id;
      continue;
    }

    // URL http(s) ou caminho relativo (legado)
    if (is_string($src) && $src !== '') {
      $created = \App\Models\DealPhoto::create([
        'deal_id' => $deal->id,
        'src'     => $src,
      ]);
      $keepIds[] = (int)$created->id;
    }
  }

  // remove tudo que não veio na lista
  if (count($keepIds)) {
    $deal->photos()->whereNotIn('id', $keepIds)->delete();
  } else {
    $deal->photos()->delete();
  }
}

  public static function toDeal(Deal $d): array {
    return [
        'id'          => $d->id,
         'user_id'     => (int) $d->user_id,

         'user' => [
            'id'         => (int) $d->user_id,
            'name'       => $d->user?->name,
            'avatar_url' => $d->user?->avatar_url,
        ],

        'type'        => $d->type,
        'value'       => (float) $d->value,
        'description' => $d->description,
        'trade_for'   => $d->trade_for,
        'location'    => [
            'lat'      => $d->lat,
            'lng'      => $d->lng,
            'address'  => $d->address,
            'city'     => $d->city,
            'state'    => $d->state,
            'zip_code' => $d->zip_code,
        ],
        'urgency'     => [
            'type'       => $d->urgency_type,
            'limit_date' => $d->urgency_limit_date?->format('Y-m-d'),
        ],
        'photos' => $d->photos->map(function ($p) {
            $url = !empty($p->image_b64)
              ? route('deal-photo.show', $p->id) // servido do DB
              : ($p->src ?? null);               // legado
      
            return [
              'id'  => (int) $p->id,   
              'src' => $url,
            ];
          })->values()->all(),
        ];
} 

public function destroy(Request $r, $id)
{
    $deal = Deal::with(['photos'])->findOrFail($id);

    // só o dono pode excluir
    if (!$r->user() || $r->user()->id !== $deal->user_id) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }

    // se seus FKs não estão com cascade, apague manualmente o que precisar:
    // $deal->bids()->delete();
    // $deal->messages()->delete();
    // $deal->deliveries()->delete();

    // fotos (armazenadas no DB)
    $deal->photos()->delete();

    $deal->delete();

    return response()->noContent(); // 204
}
}
