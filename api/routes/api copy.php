<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (mocks)
|--------------------------------------------------------------------------
| Todas as respostas abaixo seguem os formatos esperados pela doc.
| Várias rotas exigem header: authorization: "XXXXXXX"
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

/** Ping simples */
Route::get('/', function () {
    return response()->json(['message' => 'API funcionando!']);
});

/** -------- Helpers de mock -------- */
$mockLocation = [
    'lat' => -15.793889,
    'lng' => -47.882778,
    'address' => 'SCS Quadra 1',
    'city' => 'Brasilia',
    'state' => 'DF',
    'zip_code' => 70000000,
];

$mockUser = function () use ($mockLocation) {
    return [
        'id' => 123,
        'name' => 'Adriano Alves',
        'email' => 'adriano.porto@sparkoop.com',
        'login' => 'adriano',
        'password' => 'secret',
        'location' => $mockLocation,
    ];
};

/** Helper pra montar deal */
$makeDeal = function (int $id, int $type, float $value, string $description, array $photos, ?string $tradeFor = null) use ($mockLocation) {
    return [
      'id' => $id,
      'type' => $type,          // 1 Venda, 2 Troca, 3 Desejo
      'value' => $value,
      'description' => $description,
      'trade_for' => $type === 2 ? ($tradeFor ?? 'Notebook usado') : null,
      'location' => $mockLocation,
      'urgency' => ['type' => 2, 'limit_date' => '2025-12-31'],
      'photos' => array_map(fn($src) => ['src' => $src], $photos),
    ];
  };
  
  /** Catálogo fixo (IDs 101–108) */
  $mockDeal = [
    101 => $makeDeal(101, 1, 2999.90, 'Notebook Samsung Book i7, 16GB, SSD 512GB', [
        'https://blogdomaisvendido.com/wp-content/uploads/2025/03/Notebook-Samsung-Book-Intel-Core-I7-800x544.jpg',
        'https://i.zst.com.br/thumbs/12/24/34/-1162794354.jpg',
      ]),
      102 => $makeDeal(102, 1, 119.90, 'Teclado HP K45 USB ABNT2', [
        'https://cdn.awsli.com.br/600x450/2179/2179851/produto/319586494/teclado-hp-k45--3--jbn4kb74xo.jpeg',
        'https://picsum.photos/seed/tecladohp/800/544',
      ]),
      103 => $makeDeal(103, 2, 0.0, 'Teclado Tomate TEC-TOM-3 (troca por mouse gamer)', [
        'https://cdn.sistemawbuy.com.br/arquivos/a4456ac015133534fb513a1cb95ceb43/produtos/67008d67b40ea/tec-tom-3-6700941d8ca52.jpg',
        'https://picsum.photos/seed/tecladotomate/800/544',
      ], 'Mouse gamer'),
      104 => $makeDeal(104, 1, 89.90, 'Mouse Logitech G203 RGB, 8000 DPI', [
        'https://picsum.photos/seed/mouse1/800/544',
        'https://picsum.photos/seed/mouse2/800/544',
      ]),
      105 => $makeDeal(105, 1, 69.90, 'Mouse sem fio Microsoft 1850', [
        'https://picsum.photos/seed/mousewireless/800/544',
        'https://picsum.photos/seed/mouseoffice/800/544',
      ]),
      106 => $makeDeal(106, 3, 2500.00, 'Desejo: Notebook Dell Inspiron 15 (i5, 16GB RAM)', [
        'https://picsum.photos/seed/notebook-dell/800/544',
        'https://picsum.photos/seed/notebook-dell-2/800/544',
      ]),
      107 => $makeDeal(107, 1, 799.90, 'Monitor Samsung 24" Full HD 75Hz', [
        'https://picsum.photos/seed/monitor24/800/544',
        'https://picsum.photos/seed/monitor24b/800/544',
      ]),
      108 => $makeDeal(108, 1, 249.90, 'Headset HyperX Cloud Stinger', [
        'https://picsum.photos/seed/headset1/800/544',
        'https://picsum.photos/seed/headset2/800/544',
      ]),
    ];
 
  

$requireAuth = function (Request $request) {
    if (!$request->hasHeader('authorization')) {
        return response()->json(['message' => 'Unauthorized'], 401);
    }
    return null;
};

/** =========================
 *  AUTENTICAÇÃO
 *  ========================= */
Route::post('/authenticate', function (Request $request) use ($mockUser) {
    // payload esperado: { login, password }
    return response()->json([
        'token' => 'fake-jwt-token',
        'user' => $mockUser(),
    ]);
});

Route::post('/authenticate/sso', function (Request $request) use ($mockUser) {
    // payload esperado: { login, app_token }
    return response()->json([
        'token' => 'fake-jwt-token',
        'user' => $mockUser(),
    ]);
});

/** =========================
 *  USUÁRIOS
 *  ========================= */
Route::get('/user/{id}', function (Request $request, $id) use ($mockUser, $requireAuth) {
    if ($resp = $requireAuth($request)) return $resp;
    return response()->json([
        'user' => $mockUser(),
    ]);
});

Route::post('/user', function (Request $request) use ($mockUser, $requireAuth) {
    if ($resp = $requireAuth($request)) return $resp;
    // payload conforme doc; aqui só ecoamos um user fake
    return response()->json([
        'user' => $mockUser(),
    ]);
});

Route::put('/user/{id}', function (Request $request, $id) use ($mockUser, $requireAuth) {
    if ($resp = $requireAuth($request)) return $resp;
    return response()->json([
        'user' => $mockUser(),
    ]);
});

/** =========================
 *  NEGOCIAÇÕES (DEALS)
 *  ========================= */
/** GET /deal/{id} -> busca no catálogo pelos IDs acima */
Route::get('/deal/{id}', function (Illuminate\Http\Request $request, $id) use (&$mockDeal, $requireAuth) {
    if ($resp = $requireAuth($request)) return $resp;
    $id = (int) $id;
    $deal = $mockDeal[$id] ?? reset($mockDeal); // fallback no primeiro
    return response()->json(['deal' => $deal]);
});

Route::post('/deal/search', function (Request $request) use (&$mockDeal) {
    $type       = $request->input('type');        // 1|2|3
    $valueStart = $request->input('value_start'); // número
    $valueEnd   = $request->input('value_end');   // número
    $term       = $request->input('term');        // string
  
    $filtered = array_values(array_filter($mockDeal, function ($d) use ($type, $valueStart, $valueEnd, $term) {
      if ($type && (int)$d['type'] !== (int)$type) return false;
      if ($valueStart !== null && $valueStart !== '' && (float)$d['value'] < (float)$valueStart) return false;
      if ($valueEnd   !== null && $valueEnd   !== '' && (float)$d['value'] > (float)$valueEnd)   return false;
      if ($term && stripos($d['description'], $term) === false) return false;
      return true;
    }));
  
    // formato esperado pelo frontend: [{ deal: {...} }, ...]
    return response()->json(array_map(fn($d) => ['deal' => $d], $filtered));
  });

Route::post('/deal', function (Request $request) use ($makeDeal, $requireAuth) {
    if ($resp = $requireAuth($request)) return $resp;
    // exemplo simples: cria “fake” com ID 999
    return response()->json([
        'deal' => $makeDeal(999, 1, 250.0, 'Novo item criado', [
            'https://picsum.photos/seed/new1/800/544',
            'https://picsum.photos/seed/new2/800/544',
        ]),
    ]);
});

Route::put('/deal/{id}', function (Request $request, $id) use ($makeDeal, $requireAuth) {
    if ($resp = $requireAuth($request)) return $resp;
    // exemplo simples: retorna o item “atualizado”
    return response()->json([
        'deal' => $makeDeal((int)$id, 1, 275.0, 'Item atualizado', [
            'https://picsum.photos/seed/upd1/800/544',
            'https://picsum.photos/seed/upd2/800/544',
        ]),
    ]);
});

/** =========================
 *  BIDS (OFERTAS EM NEGOCIAÇÃO)
 *  ========================= */
Route::get('/deal/{id}/bid/{bidId}', function (Request $request, $id, $bidId) use ($requireAuth) {
    if ($resp = $requireAuth($request)) return $resp;
    return response()->json([
        'bid' => [
            'user_id' => 101,
            'accepted' => false,
            'value' => 180.50,
            'description' => 'Posso retirar amanhã.',
        ],
    ]);
});

Route::get('/deal/{id}/bid', function (Request $request, $id) use ($requireAuth) {
    if ($resp = $requireAuth($request)) return $resp;
    return response()->json([
        ['bid' => ['user_id' => 101, 'accepted' => false, 'value' => 180.50, 'description' => 'Posso retirar amanhã.']],
        ['bid' => ['user_id' => 102, 'accepted' => true,  'value' => 199.90, 'description' => 'Fecho agora!']],
    ]);
});

Route::post('/deal/{id}/bid', function (Request $request, $id) use ($requireAuth) {
    if ($resp = $requireAuth($request)) return $resp;
    // payload: user_id, accepted, value, description
    return response()->json([
        'bid' => [
            'user_id' => (int)($request->input('user_id', 101)),
            'accepted' => (bool)($request->input('accepted', false)),
            'value' => (float)($request->input('value', 150)),
            'description' => $request->input('description', 'Lance criado.'),
        ],
    ]);
});

Route::put('/deal/{id}/bid/{bidId}', function (Request $request, $id, $bidId) use ($requireAuth) {
    if ($resp = $requireAuth($request)) return $resp;
    return response()->json([
        'bid' => [
            'user_id' => (int)($request->input('user_id', 101)),
            'accepted' => (bool)($request->input('accepted', false)),
            'value' => (float)($request->input('value', 170)),
            'description' => $request->input('description', 'Lance atualizado.'),
        ],
    ]);
});

/** =========================
 *  MENSAGENS DA NEGOCIAÇÃO
 *  ========================= */
Route::get('/deal/{id}/message/{messageId}', function (Request $request, $id, $messageId) use ($requireAuth) {
    if ($resp = $requireAuth($request)) return $resp;
    return response()->json([
        'message' => [
            'user_id' => 201,
            'title' => 'Dúvida sobre o produto',
            'message' => 'Ainda está na garantia?',
        ],
    ]);
});

Route::get('/deal/{id}/message', function (Request $request, $id) use ($requireAuth) {
    if ($resp = $requireAuth($request)) return $resp;
    return response()->json([
        ['message' => ['user_id' => 201, 'title' => 'Dúvida', 'message' => 'Ainda está na garantia?']],
        ['message' => ['user_id' => 101, 'title' => 'Resposta', 'message' => 'Sim, até 12/2025.']],
    ]);
});

Route::post('/deal/{id}/message', function (Request $request, $id) use ($requireAuth) {
    if ($resp = $requireAuth($request)) return $resp;
    // payload: user_id, title, message
    return response()->json([
        'message' => [
            'user_id' => (int)($request->input('user_id', 201)),
            'title' => $request->input('title', 'Mensagem'),
            'message' => $request->input('message', 'Mensagem criada.'),
        ],
    ]);
});

Route::put('/deal/{id}/message/{messageId}', function (Request $request, $id, $messageId) use ($requireAuth) {
    if ($resp = $requireAuth($request)) return $resp;
    return response()->json([
        'message' => [
            'user_id' => (int)($request->input('user_id', 201)),
            'title' => $request->input('title', 'Mensagem atualizada'),
            'message' => $request->input('message', 'Conteudo atualizado.'),
        ],
    ]);
});

/** =========================
 *  MINHAS NEGOCIAÇÕES (FALTANTES)
 *  ========================= */
Route::get('/me/deals', function (Request $request) use (&$mockDeal, $requireAuth) {
    if ($resp = $requireAuth($request)) return $resp;

    // mock: "minhas" negociações (escolha alguns IDs do catálogo)
    $myIds = [101, 103, 107]; // ajuste como quiser
    $mine = array_values(array_filter($mockDeal, fn($d) => in_array($d['id'], $myIds)));

    return response()->json(['deals' => $mine]);
});

Route::get('/me/offers', function (Request $request) use (&$mockDeal, $requireAuth) {
    if ($resp = $requireAuth($request)) return $resp;

    // mock: negociações onde eu participei (com oferta e/ou mensagem)
    $items = [
        [
            'deal' => $mockDeal[102],
            'bid' => [
                'user_id' => 999,
                'accepted' => false,
                'value' => 109.90,
                'description' => 'Pago hoje via Pix.',
            ],
            'last_message' => [
                'user_id' => 999,
                'title' => 'Dúvida',
                'message' => 'Tem nota fiscal?',
            ],
        ],
        [
            'deal' => $mockDeal[104],
            // sem bid, apenas mensagem
            'last_message' => [
                'user_id' => 999,
                'title' => 'Interesse',
                'message' => 'Pode reservar?',
            ],
        ],
        [
            'deal' => $mockDeal[106],
            // oferta aceita
            'bid' => [
                'user_id' => 999,
                'accepted' => true,
                'value' => 2500.00,
                'description' => 'Fechado!',
            ],
        ],
    ];

    return response()->json(['items' => $items]);
});


/** =========================
 *  FRETE (DELIVERY)
 *  ========================= */
Route::get('/deal/{id}/delivery', function (Request $request, $id) use ($mockLocation, $requireAuth) {
    if ($resp = $requireAuth($request)) return $resp;

    return response()->json([
        'delivery' => [
            'from' => $mockLocation,
            'to' => [
                'lat' => -23.55052,
                'lng' => -46.633308,
                'address' => 'Av. Paulista, 1000',
                'city' => 'Sao Paulo',
                'state' => 'SP',
                'zip_code' => 01310000,
            ],
            'value' => 59.90,
        ],
        'steps' => [
            ['location' => 'Brasilia/DF', 'incoming_date' => '2025-08-20 09:00:00', 'outcoming_date' => '2025-08-20 18:00:00'],
            ['location' => 'Uberaba/MG', 'incoming_date' => '2025-08-21 08:30:00', 'outcoming_date' => '2025-08-21 17:00:00'],
            ['location' => 'Sao Paulo/SP', 'incoming_date' => '2025-08-22 10:00:00', 'outcoming_date' => '2025-08-22 16:00:00'],
        ],
    ]);
});

Route::post('/deal/{id}/delivery', function (Request $request, $id) use ($mockLocation, $requireAuth) {
    if ($resp = $requireAuth($request)) return $resp;

    $userId = (int)($request->input('user_id', 1));
    return response()->json([
        'delivery' => [
            'from' => $mockLocation,
            'to' => [
                'lat' => -22.906847,
                'lng' => -43.172897,
                'address' => 'Centro',
                'city' => 'Rio de Janeiro',
                'state' => 'RJ',
                'zip_code' => 20000000,
            ],
            'value' => 42.75,
        ],
        'steps' => [
            ['location' => 'Brasilia/DF', 'incoming_date' => '2025-08-20 09:00:00', 'outcoming_date' => '2025-08-20 18:00:00'],
            ['location' => 'Volta Redonda/RJ', 'incoming_date' => '2025-08-21 12:00:00', 'outcoming_date' => '2025-08-21 15:30:00'],
            ['location' => 'Rio de Janeiro/RJ', 'incoming_date' => '2025-08-22 10:00:00', 'outcoming_date' => '2025-08-22 15:00:00'],
        ],
    ]);
});

/** =========================
 *  CONVITES (INVITES)
 *  ========================= */
Route::get('/user/{id}/invite/{inviteId}', function (Request $request, $id, $inviteId) use ($requireAuth) {
    if ($resp = $requireAuth($request)) return $resp;
    return response()->json([
        'invite' => [
            'name' => 'Convidado Exemplo',
            'email' => 'convidado@example.com',
            'user' => (int)$id,
            'user_invited' => (int)$inviteId,
        ],
    ]);
});

Route::get('/user/{id}/invite', function (Request $request, $id) use ($requireAuth) {
    if ($resp = $requireAuth($request)) return $resp;
    return response()->json([
        ['invite' => ['name' => 'Maria', 'email' => 'maria@example.com', 'user' => (int)$id, 'user_invited' => 501]],
        ['invite' => ['name' => 'Joao',  'email' => 'joao@example.com',  'user' => (int)$id, 'user_invited' => 502]],
    ]);
});

Route::post('/user/{id}/invite', function (Request $request, $id) use ($requireAuth) {
    if ($resp = $requireAuth($request)) return $resp;
    return response()->json([
        'invite' => [
            'name' => $request->input('name', 'Novo Convidado'),
            'email' => $request->input('email', 'novo@example.com'),
            'user' => (int)$id,
            'user_invited' => (int)$request->input('user_invited', 600),
        ],
    ]);
});

Route::put('/user/{id}/invite/{inviteId}', function (Request $request, $id, $inviteId) use ($requireAuth) {
    if ($resp = $requireAuth($request)) return $resp;
    return response()->json([
        'invite' => [
            'name' => $request->input('name', 'Convidado Atualizado'),
            'email' => $request->input('email', 'atualizado@example.com'),
            'user' => (int)$id,
            'user_invited' => (int)$inviteId,
        ],
    ]);
});
