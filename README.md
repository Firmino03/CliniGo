<p align="center">
  <img src="docs/img/logo.png" alt="CliniGo" width="120">
</p>

<h1 align="center">CliniGo</h1>

<p align="center">
  API REST para gestão de clínicas: pacientes, médicos, especialidades e prontuários,<br>
  com autenticação por token, autorização por perfil e testes automatizados.
</p>

<p align="center">
  <img alt="Versão" src="https://img.shields.io/badge/vers%C3%A3o-v0.7.0-2563eb">
  <img alt="Status" src="https://img.shields.io/badge/status-em%20desenvolvimento-f59e0b">
  <img alt="PHP" src="https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white">
  <img alt="Laravel" src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white">
  <img alt="MySQL" src="https://img.shields.io/badge/MySQL-4479A1?logo=mysql&logoColor=white">
  <img alt="Testes" src="https://img.shields.io/badge/testes-PHPUnit-3b9c5a">
</p>

<p align="center">
  <a href="#resumo-rápido">Resumo</a> ·
  <a href="#o-que-este-projeto-demonstra">O que demonstra</a> ·
  <a href="#decisões-técnicas">Decisões</a> ·
  <a href="#api">API</a> ·
  <a href="#como-executar">Como executar</a> ·
  <a href="#roadmap">Roadmap</a>
</p>

## Resumo rápido

| | |
|---|---|
| **O que é** | Back-end de uma clínica: cadastro de pacientes, médicos e especialidades, registro de prontuários e controle de acesso por perfil. |
| **Para quê** | Projeto de estudo construído como um sistema real: API versionada (`/api/v1`), regras de negócio, integridade no banco, testes e histórico de entregas organizado. |
| **Stack** | PHP 8.3, Laravel 13, Laravel Sanctum, MySQL, PHPUnit. |
| **Situação** | Em desenvolvimento ativo, na versão **v0.7.0**. Ainda não está hospedado: roda localmente em poucos minutos (veja [Como executar](#como-executar)). |
| **Próximo passo** | Serviço em Java para agenda e relatórios em PDF (planejado, ainda sem código). |

## O que este projeto demonstra

| Competência | Onde ver no código |
|---|---|
| **API REST versionada**, com recursos, validação e códigos HTTP coerentes (200, 201, 204, 401, 403, 409, 422) | `routes/api.php`, `app/Http/Controllers/Api/V1/` |
| **Autenticação por token** (Laravel Sanctum) | `AuthController`, `AuthApiTest` |
| **Autorização por perfil e por dono do registro** (Policy) | `app/Policies/ProntuarioPolicy.php` |
| **Transação de banco**: cadastrar um médico cria o usuário e o perfil juntos, ou nada | `MedicoController::store` |
| **Integridade no banco**: chaves estrangeiras com `restrictOnDelete` e campos únicos; a API responde 409 ao excluir algo com vínculos | `database/migrations/` |
| **Validação isolada** em Form Requests e **formatação de saída** em API Resources | `app/Http/Requests/`, `app/Http/Resources/` |
| **Testes automatizados** de feature, com banco SQLite em memória | `tests/Feature/` |
| **Processo de engenharia**: Conventional Commits, versionamento semântico, um PR por entrega e tags anotadas | [Histórico de PRs](https://github.com/Firmino03/CliniGo/pulls?q=is%3Apr+is%3Aclosed) e [tags](https://github.com/Firmino03/CliniGo/tags) |

## Funcionalidades

| Funcionalidade | Situação |
|---|---|
| Login, logout e usuário autenticado (Sanctum) | ✅ Concluído |
| CRUD de pacientes, com busca por nome | ✅ Concluído |
| CRUD de especialidades | ✅ Concluído |
| CRUD de médicos, com criação da conta de acesso e filtro por especialidade | ✅ Concluído |
| CRUD de prontuários, com autorização por Policy | ✅ Concluído |
| Mensagens da API em português (pt-BR) | ✅ Concluído |
| Agenda de consultas e relatórios em PDF (serviço Java) | 🔜 Planejado |

## Decisões técnicas

**Usuário e médico por composição.** O médico *tem* um usuário (`medicos.user_id`, único), em vez de herdar dele. O login fica separado do perfil profissional, e o mesmo modelo de acesso serve a qualquer perfil.

**Perfil (`role`) fora do preenchimento em massa.** O `User` só aceita `name`, `email` e `password` em massa. O `role` é atribuído pelo código (por exemplo, `medico` ao cadastrar um médico), então nenhuma requisição consegue se promover a administrador.

**Integridade garantida no banco, não só no código.** Todas as chaves estrangeiras usam `restrictOnDelete`, e `crm`, `medicos.user_id` e `prontuarios.consulta_id` são únicos. Mesmo que uma regra falhe na aplicação, o banco impede o dado inconsistente.

**Prontuário derivado da consulta.** O cliente envia apenas `consulta_id` e `anotacoes`. Paciente e médico são copiados da consulta, o que impede um prontuário apontar para um paciente que não foi atendido naquela consulta. Só consultas com status `realizada` aceitam prontuário, e cada consulta tem no máximo um.

**Autorização por Policy.** Prontuário é dado clínico sensível (LGPD). A `ProntuarioPolicy` concentra a regra: o médico acessa apenas os próprios prontuários, o administrador acessa todos e a recepção não acessa. A regra fica em um só lugar e é coberta por testes.

**Laravel como dono do esquema do banco.** Só as migrations do Laravel alteram as tabelas. O serviço Java planejado vai compartilhar o mesmo MySQL, com um usuário de permissões limitadas. Por isso não existe `ConsultaController` no Laravel: o domínio da agenda ficará no serviço Java.

## Perfis e permissões

| Recurso | `admin` | `medico` | `recepcao` |
|---|---|---|---|
| Pacientes | tudo | tudo | tudo |
| Especialidades | tudo | tudo | tudo |
| Médicos: listar e ver | ✅ | ✅ | ✅ |
| Médicos: criar, editar e excluir | ✅ | ❌ 403 | ❌ 403 |
| Prontuários: listar e ver | todos | só os próprios | ❌ 403 |
| Prontuários: criar | qualquer consulta | só das próprias consultas | ❌ 403 |
| Prontuários: editar | todos | só os próprios | ❌ 403 |
| Prontuários: excluir | ✅ | ❌ 403 | ❌ 403 |

> A `ProntuarioPolicy` é a primeira Policy do projeto. Pacientes, especialidades e médicos ainda usam regras mais simples (qualquer usuário autenticado, ou verificação direta do perfil) e vão migrar para Policies em uma etapa própria.

## Arquitetura

```mermaid
flowchart LR
    Cliente["Clientes<br/>curl · Postman · front-end"]
    Laravel["<b>API Laravel</b><br/>login, cadastros, prontuários"]
    Java["<b>Serviço Java</b><br/>agenda e relatórios PDF<br/>(planejado)"]
    MySQL[("MySQL<br/>esquema gerido pelo Laravel")]

    Cliente -- "HTTP + Bearer token" --> Laravel
    Cliente -. "planejado" .-> Java
    Laravel --> MySQL
    Java -. "mesmo banco<br/>usuário com permissões limitadas" .-> MySQL

    classDef planned fill:#fff8e1,stroke:#f2a541,stroke-dasharray: 5 5,color:#5b3a00;
    class Java planned;
```

| Parte | Responsabilidade | Situação |
|---|---|---|
| **Laravel** | Login e tokens, usuários, pacientes, médicos, especialidades, prontuários | Em uso |
| **MySQL** | Banco único; a integridade é garantida nele (chaves estrangeiras e campos únicos) | Em uso |
| **Serviço Java** | Agenda (consultas, conflito de horário, status) e relatórios em PDF | Planejado |

O serviço Java é uma intenção de arquitetura e ainda não tem código. A tecnologia (Java puro com JDBC ou Spring Boot) e o contrato de comunicação com o Laravel serão definidos quando ele começar.

## API

Todas as rotas ficam sob `/api/v1`. Envie sempre o header `Accept: application/json`. As rotas protegidas exigem `Authorization: Bearer <token>`; sem token, a resposta é 401.

| Método | Rota | Acesso | Resposta |
|---|---|---|---|
| POST | `/login` | público | 200 com `token` e `user`; 401 se as credenciais forem inválidas; 422 se faltar dado |
| POST | `/logout` | token | 200; apaga o token usado |
| GET | `/me` | token | 200 com o usuário do token |
| GET | `/pacientes?busca=` | token | 200, lista paginada (15 por página) com busca por nome |
| POST | `/pacientes` | token | 201; 422 se a validação falhar |
| GET | `/pacientes/{id}` | token | 200 |
| PUT/PATCH | `/pacientes/{id}` | token | 200; 422 se a validação falhar |
| DELETE | `/pacientes/{id}` | token | 204; 409 se o paciente tiver consultas ou prontuários |
| GET | `/especialidades` | token | 200, lista paginada, em ordem alfabética |
| POST | `/especialidades` | token | 201; 422 se o nome faltar ou já existir |
| GET | `/especialidades/{id}` | token | 200 |
| PUT/PATCH | `/especialidades/{id}` | token | 200; 422 se a validação falhar |
| DELETE | `/especialidades/{id}` | token | 204; 409 se houver médicos vinculados |
| GET | `/medicos?busca=&especialidade_id=` | token | 200, lista paginada, com busca por nome e filtro por especialidade |
| POST | `/medicos` | admin | 201; cria o usuário (`role = medico`) e o médico na mesma transação; 403 para outros perfis; 422 se a validação falhar |
| GET | `/medicos/{id}` | token | 200, com nome, e-mail, CRM e especialidade |
| PUT/PATCH | `/medicos/{id}` | admin | 200; 403 para outros perfis; 422 se a validação falhar |
| DELETE | `/medicos/{id}` | admin | 204 (remove também o usuário); 403 para outros perfis; 409 se houver consultas, prontuários ou relatórios |
| GET | `/prontuarios?paciente_id=&medico_id=` | admin, médico | 200, lista paginada; o médico recebe só os próprios; 403 para recepção |
| POST | `/prontuarios` | admin, médico | 201; 403 se a consulta não for do médico; 422 se a consulta não existir, não estiver `realizada` ou já tiver prontuário |
| GET | `/prontuarios/{id}` | admin, médico dono | 200; 403 para os demais |
| PUT/PATCH | `/prontuarios/{id}` | admin, médico dono | 200 (só `anotacoes` muda); 403 para os demais; 422 se a validação falhar |
| DELETE | `/prontuarios/{id}` | admin | 204; 403 para os demais |

### Exemplo de uso

Os dados abaixo são fictícios.

```bash
# 1. Login (administrador criado pelo seed de desenvolvimento)
curl -X POST http://localhost:8000/api/v1/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"admin@clinigo.test","password":"password"}'
# -> {"token":"1|abc...","user":{"id":1,"name":"Admin CliniGo","role":"admin", ...}}

# 2. Listar médicos de uma especialidade, usando o token recebido
curl -H "Accept: application/json" -H "Authorization: Bearer 1|abc..." \
  "http://localhost:8000/api/v1/medicos?especialidade_id=1"
```

Cada médico da lista vem neste formato:

```json
{
  "id": 3,
  "nome": "Dra. Maria Souza",
  "email": "maria.souza@example.com",
  "crm": "PE-1234",
  "especialidade": { "id": 1, "nome": "Cardiologia" },
  "created_at": "2026-12-30T12:00:00.000000Z"
}
```

## Como executar

Requisitos: PHP 8.3+, Composer e MySQL.

```bash
git clone https://github.com/Firmino03/CliniGo.git
cd CliniGo/laravel-app

composer install
cp .env.example .env
php artisan key:generate

# crie o banco "clinigo" no MySQL e confira as variáveis DB_* no .env
php artisan migrate --seed
php artisan serve
```

O seed cria as especialidades, um administrador (`admin@clinigo.test`, senha `password`, **apenas para desenvolvimento**), 30 pacientes e 10 médicos fictícios. A API sobe em `http://localhost:8000/api/v1`.

### Testes

```bash
php artisan test
```

Os testes usam SQLite em memória (precisa da extensão `pdo_sqlite`) e não tocam o MySQL. A suíte cobre autenticação, pacientes, especialidades, médicos e prontuários, incluindo os cenários de autorização por perfil.

## Banco de dados

<details>
<summary><b>Diagrama das tabelas (DER)</b>: clique para abrir</summary>

Gerado a partir das migrations e dos models. **PK** é chave primária, **FK** é chave estrangeira e **UK** é restrição única.

```mermaid
erDiagram
    USERS ||--o| MEDICOS : "tem perfil de médico"
    ESPECIALIDADES ||--o{ MEDICOS : "classifica"
    PACIENTES ||--o{ CONSULTAS : "agenda"
    MEDICOS ||--o{ CONSULTAS : "atende"
    CONSULTAS ||--o| PRONTUARIOS : "gera"
    PACIENTES ||--o{ PRONTUARIOS : "possui"
    MEDICOS ||--o{ PRONTUARIOS : "registra"
    USERS ||--o{ RELATORIOS_PDF : "gera"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "tokens (polimórfico)"

    USERS {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at "nulo"
        varchar password
        enum role "admin, recepcao, medico (padrão recepcao)"
        varchar remember_token "nulo"
        timestamp created_at
        timestamp updated_at
    }

    ESPECIALIDADES {
        bigint id PK
        varchar nome UK
        timestamp created_at
        timestamp updated_at
    }

    MEDICOS {
        bigint id PK
        bigint user_id FK, UK "users.id"
        bigint especialidade_id FK "especialidades.id"
        varchar crm UK "20"
        timestamp created_at
        timestamp updated_at
    }

    PACIENTES {
        bigint id PK
        varchar nome "255"
        varchar cpf UK "11, nulo"
        date data_nascimento
        varchar telefone "15"
        timestamp created_at
        timestamp updated_at
    }

    CONSULTAS {
        bigint id PK
        bigint paciente_id FK "pacientes.id"
        bigint medico_id FK "medicos.id"
        datetime inicio
        datetime fim
        enum status "agendada, realizada, cancelada, faltou (padrão agendada)"
        timestamp created_at
        timestamp updated_at
    }

    PRONTUARIOS {
        bigint id PK
        bigint consulta_id FK, UK "consultas.id"
        bigint paciente_id FK "pacientes.id"
        bigint medico_id FK "medicos.id"
        text anotacoes
        timestamp created_at
        timestamp updated_at
    }

    RELATORIOS_PDF {
        bigint id PK
        bigint user_id FK "users.id"
        varchar tipo "50"
        json filtros
        varchar arquivo_path
        datetime gerado_em "padrão: agora"
    }

    PERSONAL_ACCESS_TOKENS {
        bigint id PK
        varchar tokenable_type "morph"
        bigint tokenable_id "morph"
        text name
        varchar token UK "64"
        text abilities "nulo"
        timestamp last_used_at "nulo"
        timestamp expires_at "nulo, indexado"
        timestamp created_at
        timestamp updated_at
    }
```

</details>

**Regras de integridade principais**

- Toda chave estrangeira usa `restrictOnDelete`: não se apaga um registro que ainda tem dependentes (a API responde 409).
- `medicos.user_id`, `medicos.crm`, `especialidades.nome` e `prontuarios.consulta_id` são únicos.
- `consultas` tem índice em `(medico_id, inicio, fim)`, pensado para a verificação de conflito de horário do serviço de agenda.

## Qualidade e processo de desenvolvimento

- **Conventional Commits** (`feat:`, `fix:`, `refactor:`, `test:`, `chore:`) e **versionamento semântico**: `feat` incrementa a versão menor, `fix` a de correção.
- **Uma entrega por branch e por Pull Request**, com descrição do que mudou, decisões e como testar.
- **Tags anotadas** em cada versão publicada (v0.4.0 a v0.7.0). Veja as [tags](https://github.com/Firmino03/CliniGo/tags).
- **Testes antes do merge**: cada recurso novo entra acompanhado dos seus testes de feature.

## Roadmap

- [x] Modelagem do banco: migrations, models, factories e seeders
- [x] Autenticação com Sanctum
- [x] CRUDs de pacientes, especialidades, médicos e prontuários
- [x] Policy de prontuários (perfil e dono do registro)
- [x] Mensagens da API em português
- [ ] Policies para pacientes, médicos e especialidades
- [ ] Expiração de tokens, limite de tentativas de login e CORS
- [ ] Documentação interativa da API (Scribe ou OpenAPI)
- [ ] Serviço Java: domínio de agenda, regra de conflito de horário e status de consulta
- [ ] Integração Laravel e Java
- [ ] Relatórios em PDF
- [ ] Docker Compose para subir o ambiente completo
- [ ] Integração contínua (executar os testes a cada Pull Request)
- [ ] Hospedagem em nuvem (plataforma a definir)
- [ ] Front-end consumindo a API

## Limitações conhecidas

Listadas aqui de propósito, porque são o que vem a seguir:

- Os tokens de acesso ainda não expiram e não há limite de tentativas no login.
- O CPF é validado só pelo formato e aparece completo nas respostas de pacientes. Em produção, seria mascarado.
- Pacientes e especialidades ainda não passam por Policies (veja [Perfis e permissões](#perfis-e-permissões)).
- O projeto ainda não está hospedado, e não há integração contínua configurada.

## Aviso

Todos os dados do projeto (seed, factories e exemplos) são fictícios. Se o sistema for usado com dados reais, é preciso aplicar a LGPD: base legal, controle de acesso, registro de acessos e proteção de dados de saúde, que são dados pessoais sensíveis.

## Autora

**Karolayne Firmino**, desenvolvedora fullstack em formação (Técnico em Informática para Internet, IFPE, campus Igarassu).

[LinkedIn](https://www.linkedin.com/in/karolayne-firmino) · [GitHub](https://github.com/Firmino03)