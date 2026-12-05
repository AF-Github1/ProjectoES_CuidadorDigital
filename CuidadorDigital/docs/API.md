# API RESTful (`/api/v1`)

Plataforma Web de Aluguer de Equipamento e Veículos de Construção — documentação resumida da API JSON autenticada com **Laravel Sanctum**.

## Autenticação e Limites de Pedidos

Todos os endpoints sob `/api/v1` estão protegidos por rate limiting (`60` pedidos/minuto por utilizador/IP; `POST /api/v1/auth/login` tem limite próprio de `10` tentativas/minuto).

Obtenha um token pessoal com `POST /api/v1/auth/login` e envie-o nos pedidos seguintes no cabeçalho:

```http
Authorization: Bearer <TOKEN>
Accept: application/json
```

### Exemplo de login (`curl`)

```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email":"client@client.com","password":"password","device_name":"curl"}'
```

Resposta (`200 OK` — cliente):

```json
{
  "token": "1|...",
  "type": "client",
  "user": { "id_user": 1, "name": "...", "email": "client@client.com", "phone": "...", "address": "..." }
}
```

Resposta (`200 OK` — administrador):

```json
{
  "token": "2|...",
  "type": "admin",
  "user": { "id_admin": 1, "name": "...", "email": "admin@admin.com", "permission": "full" }
}
```

## Endpoints

| Método e Caminho | Autenticação / Permissão | Descrição |
|---|---|---|
| `POST /api/v1/auth/login` | Público (throttled `10/min`) | Autentica cliente ou admin e emite token Sanctum |
| `POST /api/v1/auth/logout` | Sanctum | Revoga o token atual |
| `GET /api/v1/auth/me` | Sanctum | Devolve `{type, user}` autenticado |
| `GET /api/v1/equipment` | Público | Lista paginada com filtros `q`, `category`, `location`, `from`, `until`, `sort` |
| `GET /api/v1/equipment/{pin}` | Público | Detalhe de equipamento |
| `POST /api/v1/equipment` | Admin (`admin.manage-inventory`) | Cria equipamento (registado em auditoria) |
| `PUT / PATCH /api/v1/equipment/{pin}` | Admin (`admin.manage-inventory`) | Atualiza equipamento |
| `DELETE /api/v1/equipment/{pin}` | Admin (`admin.manage-inventory`) | Descarta equipamento (soft delete; preserva histórico) |
| `DELETE /api/v1/equipment/{pin}/purge` | Full Admin (`admin.purge-equipment`) | Purga permanente de equipamento e associações históricas |
| `GET /api/v1/categories` / `{id}` | Público | Lista/detalhe de categorias |
| `POST / PUT / PATCH / DELETE /api/v1/categories/{id}` | Admin (`admin.manage-inventory`) | CRUD de categorias (`POST` sem `{id}`) |
| `GET /api/v1/specifications` / `{cat_code}` | Público | Lista/detalhe de especificações |
| `POST / PUT / PATCH / DELETE /api/v1/specifications/{cat_code}` | Admin (`admin.manage-inventory`) | CRUD de especificações (`POST` sem `{cat_code}`) |
| `GET /api/v1/locations` / `{id}` | Público (`warehouse`) / Admin (todos) | Lista/detalhe de locais (`technician` e `worksite` restritos a administradores) |
| `POST / PUT / PATCH / DELETE /api/v1/locations/{id}` | Admin (`admin.manage-inventory`) | CRUD de armazéns/bases técnicas (`POST` sem `{id}`) |
| `GET /api/v1/technicians` / `{id}` | Admin (`admin.view`) | Lista/detalhe de técnicos |
| `POST / PUT / PATCH / DELETE /api/v1/technicians/{id}` | Admin (`admin.manage-inventory`) | CRUD de técnicos e respetiva base (`POST` sem `{id}`) |
| `GET /api/v1/status-records` / `{id}` | Admin (`admin.view`) | Lista/detalhe de indisponibilidades |
| `POST / PUT / PATCH / DELETE /api/v1/status-records/{id}` | Admin (`admin.manage-inventory`) | CRUD de indisponibilidades (`POST` sem `{id}`) |
| `GET /api/v1/rentals` | Sanctum | Cliente: próprios (com filtro `status`); Admin: todos (`status`, `client`, `overdue`, `pin`) |
| `POST /api/v1/rentals` | Cliente (`rent`) | Cria reserva (`pending_payment`) — `201 Created` |
| `GET /api/v1/rentals/{id}` | Próprio cliente ou Admin | Detalhe do aluguer |
| `PUT / PATCH /api/v1/rentals/{id}` | Full Admin (`admin.force-edit-clients`) | Alteração forçada (requer `reason`) |
| `DELETE /api/v1/rentals/{id}` | Próprio cliente ou Full Admin | Cancela aluguer (`status = cancelled`) |
| `POST /api/v1/rentals/{id}/pay` | Próprio cliente | Pagamento simulado (reserva o equipamento) |
| `POST /api/v1/rentals/{id}/return` | Próprio cliente ou Admin (`admin.process-rentals`) | Regista devolução |
| `POST /api/v1/rentals/{id}/extend` | Próprio cliente | Prolonga aluguer + pagamento simulado |
| `POST /api/v1/rentals/{id}/support` | Próprio cliente | Solicita assistência técnica (`support_type`, `description`, `technicians_requested` 1–3) |
| `GET /api/v1/clients` / `{id}` | Admin (`admin.view`) | Lista/detalhe de clientes |
| `POST / PUT / PATCH / DELETE /api/v1/clients/{id}` | Full Admin (`admin.force-edit-clients`) | CRUD de clientes (`POST` sem `{id}`) |

## Exemplos `curl`

### Pesquisar equipamentos disponíveis

```bash
curl "http://127.0.0.1:8000/api/v1/equipment?q=Komatsu&from=2026-12-05&until=2026-12-10" \
  -H "Accept: application/json"
```

### Criar e pagar um aluguer (cliente)

```bash
curl -X POST http://127.0.0.1:8000/api/v1/rentals \
  -H "Authorization: Bearer <CLIENT_TOKEN>" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"pins":[1001],"from":"2026-12-10","until":"2026-12-14"}'
```

### Criar uma categoria (admin)

```bash
curl -X POST http://127.0.0.1:8000/api/v1/categories \
  -H "Authorization: Bearer <ADMIN_TOKEN>" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"name":"Compressores","description":"Ar comprimido para obra"}'
```

## Códigos HTTP

- `200 OK` / `201 Created`: operação bem-sucedida
- `401 Unauthorized`: token ausente ou inválido
- `403 Forbidden`: sem permissão para o recurso/ação
- `404 Not Found`: recurso inexistente
- `422 Unprocessable Entity`: erro de validação ou regra de negócio (indisponibilidade, transição inválida)
- `429 Too Many Requests`: limite de pedidos por minuto excedido
