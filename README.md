# Teste Vibrra — Marketplace de tecnologia para freelancers

> **Stack**: Backend **Laravel** (PHP 8.3) • Banco **SQLite** (dev) / **MySQL** (opcional) • Frontend **React + Vite (TypeScript)** • **Docker Compose** • **Nginx** (proxy) • **PHP‑FPM** • **Node 20** • **Redis** (cache/queues – opcional)

**🔗 Links de teste**

* Frontend: [https://teste-vibbra-front-end.vercel.app/](https://teste-vibbra-front-end.vercel.app/)
* API: [https://api-teste-vibbra.agenciatecnet.com.br/api](https://api-teste-vibbra.agenciatecnet.com.br/api)

---

## 1) Visão geral

Marketplace onde profissionais de uma rede de indicação podem **comprar, vender ou trocar** produtos de tecnologia (notebooks, mouses, teclados etc.), com foco em **agilidade** e **redução de custos**.

**Público‑alvo:** freelancers que precisam montar/otimizar seu setup de trabalho rapidamente.

---

## 2) Como subir o projeto

### 2.1 Dev rápido (sem Docker)

```bash
# Backend
cd api
composer install
cp .env.example .env
php artisan key:generate
# Banco local (padrão: SQLite). Se preferir MySQL, ajuste o .env.
php artisan migrate:fresh --seed

# Frontend
cd ../web
npm install
npm run dev # Vite em http://localhost:5173
```

### 2.2 Com Docker (stack completa)

```bash
# build + up
docker compose up -d --build

# (opcional) recriar base com seeds
docker exec -it api php artisan migrate:fresh --seed
```

> Em produção, gerar o build do frontend e servir estático no Nginx; expor Laravel via FPM/FCGI.

---

## 3) Arquitetura (visão rápida)

* **Frontend (React + Vite + TS)**

  * Rotas: `/login`, `/` (home), `/deals/create`, `/deals/create/:id` (editar com pré‑preenchimento), `/deals/:id` (detalhes), `/deals/my-deals`, `/invites`, `/logout`.
  * **My Deals** em cards, com botão **Editar** → `/deals/create/{id}`; clique no card → detalhes em `/deals/{id}`.
  * **DealForm**: cria/edita deal, validações, **MapPicker** para localização, fotos (base64), urgência, parse de moeda; ao salvar navega para detalhes.
  * **Header/Perfil**: avatar com fallback; menu abre modal com dados do usuário (de `localStorage`), permite editar (exceto e‑mail) e trocar senha; removido toggle dark/light.
  * **Chat estilo Telegram**:

    * `MessagesList` **não** envia `user_id` (vem do token);
    * quando o **dono** do deal envia, precisa `to_user_id`;
    * `ConversationsList` (apenas para o dono) com contagem de não lidas e seleção do contato.

* **Services (front)**

  * `authService` (login, sso, logout – salva `token` e `user` no `localStorage`).
  * `dealsService`:

    * `getDealById`, `search`, `create`, `update`, `getMyDeals`, `getMyOfferDeals`, `bids`, `messages`, `delivery`;
    * **novos**: `getConversations(id)`, `markConversationRead(id, with_user)`;
    * `getDealMessages(id, { with_user })` aceita `with_user`.
  * `usersService` (get/create/update).
  * `invitesService` (CRUD dos convites do usuário).

* **Backend (Laravel)**

  * Controllers usam `$request->user()` como remetente (via token/JWT).
  * Mensagens: tabela com `to_user_id` e `read_at`.
  * Endpoints de mensagens:

    * GET exige `with_user` (para filtrar a conversa);
    * POST exige `to_user_id` **quando o solicitante é o dono** do deal.
  * **Novos endpoints**:

    * `/deal/{id}/conversations` — lista interessados/conversas do deal (para o dono);
    * `/deal/{id}/message/read` — marca como lidas (por conversa).
  * `DealController::toDeal` inclui `user_id` (dono) no payload de resposta.
  * Seeds/factories (users 1..8) e correções: `HasFactory`, path do SQLite, config Docker.

---

## 4) Configurações

### 4.1 .env (Laravel)

Por padrão usamos **SQLite** em dev.

```env
DB_CONNECTION=sqlite
DB_DATABASE=/var/www/html/database/database.sqlite
```

> Para MySQL, ajuste `DB_CONNECTION=mysql` e demais variáveis (`DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).

### 4.2 Frontend (Vite)

```env
VITE_API_URL=http://localhost # ou a URL publicada pelo Nginx
```

---

## 5) Domínio e Regras

**Entidades**: `User`, `Deal` (negociação), `Message`, `Bid` (oferta), `Delivery`, `Invite`.

**Regras‑chave**:

* Só o **criador** pode **editar** o deal e **aprovar** ofertas.
* Ao **aceitar** uma oferta, o deal é marcado como `closed` (por ora 1 transação por deal).
* Mensagens visíveis ao criador e às partes da conversa (remetente/destinatário).
* Entrega vinculada à oferta **aceita**.

**Enums** (deal):

* Tipo: `Venda` | `Troca` | `Desejo`.
* Urgência: `Baixa` | `Média` | `Alta` | `Data` (com `limit_date`).

---

## 6) API — Backend (Laravel)

### 6.1 Autenticação

* `POST /api/auth/login` → `{ email, password }` → `{ token, user }`
* `POST /api/auth/sso` → `{ token: <jwt_externo> }` → `{ token, user }`
* `POST /api/auth/logout`

### 6.2 Deals

* `GET /api/deals?lat&lng&radius&category&status&page` — ordena por distância quando `lat/lng` presentes.
* `POST /api/deals` — cria.
* `GET /api/deals/{id}` — detalhes.
* `PUT /api/deals/{id}` — editar (apenas criador).
* `DELETE /api/deals/{id}` — cancela (`cancelled`).
* `POST /api/deals/{id}/photos` — upload (multipart; jpg/png/webp ≤ 5MB).

### 6.3 Mensagens

* `GET /api/deals/{id}/messages?with_user={userId}` — conversa entre o solicitante e `with_user`.
* `POST /api/deals/{id}/messages` — `{ to_user_id?, body }` (se solicitante é **dono** → **obrigatório** `to_user_id`).
* `POST /api/deals/{id}/message/read` — `{ with_user }` — marca como lidas.
* `GET /api/deals/{id}/conversations` — lista conversas/interessados (somente dono).

### 6.4 Ofertas

* `POST /api/deals/{id}/bids` — `{ amount_cents, message? }`
* `GET /api/deals/{id}/bids`
* `POST /api/bids/{id}/accept` | `POST /api/bids/{id}/reject`
* `POST /api/bids/{id}/withdraw`

### 6.5 Entrega

* `POST /api/bids/{id}/delivery` — criar/atualizar (`{ carrier?, tracking_code?, eta_date? }`).
* `GET /api/bids/{id}/delivery`

### 6.6 Áreas do usuário

* `GET /api/me/deals` — criadas por mim.
* `GET /api/me/participations` — onde enviei oferta/mensagem.

### 6.7 Convites

* `GET /api/invites`
* `POST /api/invites`
* `POST /api/invites/{id}/resend`

> **Observação**: para simular integração externa, ver seção **8)** com mapeamento para a especificação Sr. Vibbraneo.

---

## 7) Frontend — Páginas e UX

* **Home**: feed priorizado por proximidade (Geolocation API; fallback mostra todas). Filtros: categoria, modalidade, preço, distância.
* **DealView**: abas **Detalhes • Mensagens • Ofertas • Entrega** (condicional). Ações variam por perfil (criador/visitante).
* **Minhas negociações**: duas listas (criadas por mim • minhas ofertas/mensagens).
* **Convites**: listagem + criação.
* **Feedback**: toasts de sucesso/erro, skeletons, loading, empty states. Paginação/infinite scroll.

**Estado & Data Fetching**: TanStack Query (cache/revalidação) + Context (auth com JWT). Persistência em `localStorage`.

---

## 8) Integração/Simulação — Especificação Sr. Vibbraneo

A API oficial está restrita; seguimos os contratos **base** e os mapeamos para as rotas internas.

| Externo (Vibbraneo)                    | Interno (Laravel)                                                        | Observações                                                    |            |                                            |
| -------------------------------------- | ------------------------------------------------------------------------ | -------------------------------------------------------------- | ---------- | ------------------------------------------ |
| `POST /authenticate`                   | `POST /api/auth/login`                                                   | ambos retornam `{ token, user }`                               |            |                                            |
| `POST /authenticate/sso`               | `POST /api/auth/sso`                                                     | SSO por token JWT externo                                      |            |                                            |
| `GET /deal/{id}`                       | `GET /api/deals/{id}`                                                    | inclui `user_id` (dono)                                        |            |                                            |
| `POST /deal/search`                    | `GET /api/deals?...`                                                     | nosso search usa querystring (lat/lng/radius/filters)          |            |                                            |
| `POST /deal`                           | `POST /api/deals`                                                        | criação de deal                                                |            |                                            |
| `PUT /deal/{id}`                       | `PUT /api/deals/{id}`                                                    | edição pelo criador                                            |            |                                            |
| `GET/POST/PUT /deal/{id}/bid[...]`     | `GET/POST /api/deals/{id}/bids`, \`POST /api/bids/{id}/accept            | reject                                                         | withdraw\` | status: `sent/accepted/rejected/withdrawn` |
| `GET/POST/PUT /deal/{id}/message[...]` | `GET/POST /api/deals/{id}/messages`, `POST /api/deals/{id}/message/read` | `with_user` no GET; `to_user_id` obrigatório para dono no POST |            |                                            |
| `GET/POST /deal/{id}/delivery`         | `GET/POST /api/bids/{id}/delivery`                                       | entrega vinculada à oferta                                     |            |                                            |
| `GET/POST/PUT /user/{id}/invite[...]`  | `GET/POST /api/invites`                                                  | convites pertencem ao usuário autenticado                      |            |                                            |

Para **mock** local da API externa, usar JSON Server (`mock/db.json`) ou MSW no front.

---

## 9) Segurança

* JWT curto + refresh httpOnly.
* CORS restrito.
* Uploads validados (tipo/tamanho; varredura básica).
* Rate limit em rotas sensíveis.
* Validação/sanitização e **Policies/Gates**.

---

## 10) Testes

* **Backend**: Pest/PhpUnit (Feature + Policies), Factories + Seeders.
* **Frontend**: Vitest + Testing Library; E2E (Playwright): login → criar deal → ofertar → aceitar.
* **Contracts**: schemas (zod) para validar respostas.

---

## 11) Roadmap

**MVP**

* Autenticação (local + SSO)
* Deals + fotos
* Mensagens P2P
* Ofertas (enviar/aceitar/rejeitar)
* Minhas áreas
* Convites

**Pós‑MVP**

* Pagamentos/Escrow
* Notificações (push/e‑mail)
* WebSocket (chat tempo real)
* Integração de transportadoras
* Reputação/avaliações
* Busca full‑text

---

## 12) Comandos úteis (Makefile opcional)

```makefile
setup: ## instala deps e sobe base
	cd api && composer install && php artisan key:generate && php artisan migrate --seed
	cd web && npm i

up: ## sobe stack docker
	docker compose up -d --build

down:
	docker compose down -v

seed:
	cd api && php artisan migrate:fresh --seed
```

---

## 13) Convenções & Notas

* `authService` persiste `{ token, user }` no `localStorage`.
* Sempre derive o usuário autenticado do **token** no backend; **nunca** confie em `user_id` vindo do client.
* Mensagens: `to_user_id` **apenas** necessário quando o remetente é o **dono** do deal (para selecionar a conversa).
* Endpoints que listam mensagens aceitam `with_user` (ID do outro participante) para filtrar a thread.

---

## 14) Troubleshooting rápido

* **Login ok, mas mensagens 403**: verifique se o solicitante é parte do deal; políticas podem bloquear.
* **Fotos não sobem**: confirme `multipart/form-data`, tamanho ≤ 5MB e tipos (jpg/png/webp).
* **Geolocalização negada**: a Home faz fallback para listagem geral (sem ordenação por distância).
