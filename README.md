# ISP Billing Simulator

Simulador de faturamento para um provedor de internet (ISP), desenvolvido em PHP procedural puro (sem framework) como entrega final do PDI técnico do IXC.

## Sobre o projeto

O sistema simula a operação de faturamento de um pequeno ISP: cadastro de planos e clientes, geração mensal de faturas com cálculo de valor pro-rata, registro de pagamentos, relatórios de receita e inadimplência, além de importação/exportação de dados em JSON. Todo o acesso administrativo é protegido por autenticação de sessão.

O objetivo do projeto não é produzir um produto pronto para produção, mas demonstrar, em um domínio de negócio coeso, o uso correto e idiomático de PHP procedural, SQL, Git, testes automatizados (PHPUnit), Docker e Composer — as metas técnicas avaliadas no PDI.

## Como rodar

Pré-requisitos: Docker e Docker Compose.

1. Copie o arquivo de variáveis de ambiente:

   ```bash
   cp .env.example .env
   ```

2. Suba os containers (PHP-FPM, Nginx e MariaDB):

   ```bash
   docker compose up -d
   ```

3. Instale as dependências do PHP dentro do container:

   ```bash
   docker compose exec php composer install
   ```

4. Acesse a aplicação em [http://localhost:8080/](http://localhost:8080/) (redireciona para o login se não houver sessão ativa).

O banco é criado e populado automaticamente pelo `docker/mysql/init.sql` (schema + seed do admin e de dados de exemplo — planos, clientes, faturas e pagamentos) na primeira subida dos containers.

### Credenciais do admin (seed)

| Usuário | Senha      |
|---------|------------|
| admin   | admin123   |

## Escopo de autorização

O sistema tem um único tipo de operador (`admins`), sem diferenciação de papéis (RBAC). Isso é intencional: o domínio simulado não apresenta múltiplos perfis de acesso, e a autenticação binária (`estaAutenticado()`) cobre a meta de "sessões e autorização de admins" avaliada no PDI. RBAC pode ser adicionado no futuro (coluna `role` em `admins` + uma função `exigirRole()`) caso surja um requisito de negócio real para isso.

## Testes

Toda a suíte PHPUnit deve ser executada dentro do container `php`:

```bash
docker compose exec php vendor/bin/phpunit
```

Para rodar um arquivo de teste específico:

```bash
docker compose exec php vendor/bin/phpunit tests/Fatura/CalcularValorProrataTest.php
```

## Mapeamento das metas técnicas do PDI

| Meta | Como foi endereçada | Branch/PR de referência |
|------|----------------------|---------------------------|
| PHP procedural — formulários e HTTP | Formulários em `templates/*/pagina.php` processados pelos scripts de `public/` (`clientes.php`, `planos.php`, `faturas.php`, `pagamento.php`), com escape de saída via `src/Http/escapeHtml.php` | `feature/cadastro-cliente-plano`, `feature/geracao-fatura`, `feature/pagamento` |
| PHP procedural — JSON | Exportação de fatura (`src/Fatura/exportarFaturaJson.php`, `public/exportar_fatura.php`) e importação de clientes (`src/Cliente/importarClientesJson.php`, `public/importar_clientes.php`) | `feature/import-export-json` |
| PHP procedural — sessões e cookies | Login, logout (`public/login.php`, `public/logout.php`) e guarda de rotas via `$_SESSION` em `src/Auth/autenticarAdmin.php`, `src/Auth/estaAutenticado.php`, `src/Auth/exigirAutenticacao.php`, `src/Auth/logout.php` | `feature/auth-sessao`, `feature/pagina-inicial-navegacao` |
| Segurança — CSRF | Token por sessão validado em todo formulário `POST` (`src/Csrf/gerarTokenCsrf.php`, `tokenCsrfValido.php`, `exigirCsrf.php`, `campoCsrfHtml.php`) | `fix/csrf-formularios` |
| Segurança — hardening de sessão e login | Cookie de sessão seguro (`src/Auth/iniciarSessaoSegura.php`) e bloqueio por tentativas falhas de login (`src/Auth/contaBloqueada.php`, `registrarTentativaFalha.php`, `resetarTentativasFalhas.php`) | `fix/hardening-sessao-login` |
| PHP procedural — lógica de negócio | Cálculo de pro-rata (`src/Fatura/calcularValorProrata.php`), validações de CPF e campos (`src/Cliente/validarCpf.php`, `validarCamposCliente.php`, `src/Plano/validarCamposPlano.php`), controle de status de fatura (`src/Fatura/atualizarStatusFatura.php`) | `feature/cadastro-cliente-plano`, `feature/geracao-fatura`, `feature/pagamento` |
| SQL — modelagem | Schema relacional com `planos`, `clientes`, `faturas`, `pagamentos` e `admins`, com chaves estrangeiras e índices (`docker/mysql/init.sql`) | `feature/schema-migrations` |
| SQL — CRUD | CRUD completo de planos (`src/Plano/`) e clientes (`src/Cliente/`) via PDO com prepared statements | `feature/cadastro-cliente-plano` |
| SQL — filtros | Listagem de faturas com filtros (`src/Fatura/listarFaturasComFiltro.php`) | `feature/geracao-fatura`, `feature/relatorios` |
| SQL — joins e agregações | Relatórios de receita por plano e mês e de inadimplência (`src/Relatorio/receitaPorPlanoEMes.php`, `src/Relatorio/inadimplencia.php`) | `feature/relatorios` |
| Git — fluxo de branches e commits | Uma branch `feature/*`/`chore/*` por entrega, merge via Pull Request para `main`, commits em conventional commits | todas as branches listadas nesta tabela |
| Git — `.gitignore` | Exclusão de `vendor/`, `.env`, `.idea/`, `node_modules/`, `*.log` e `CLAUDE.md` | `chore/setup-docker-composer` |
| PHPUnit — pro-rata | `tests/Fatura/CalcularValorProrataTest.php` | `feature/geracao-fatura` |
| PHPUnit — pagamento | `tests/Pagamento/RegistrarPagamentoTest.php` | `feature/pagamento` |
| PHPUnit — inadimplência | `tests/Relatorio/InadimplenciaTest.php` | `feature/relatorios` |
| PHPUnit — import | `tests/Cliente/ImportarClientesJsonTest.php` | `feature/import-export-json` |
| PHPUnit — auth | `tests/Auth/AutenticarAdminTest.php` | `feature/auth-sessao` |
| Docker — composição de containers | `docker-compose.yml` orquestrando `php` (PHP-FPM 8.3), `nginx` (proxy na porta 8080) e `db` (MariaDB 11.4), com `docker/php/Dockerfile` e `docker/nginx/default.conf` | `chore/setup-docker-composer` |
| Composer — autoload PSR-4 + files | `App\` mapeado para `src/` via PSR-4, com cada arquivo de funções procedurais registrado individualmente em `autoload.files` no `composer.json` | `chore/setup-docker-composer` (base) e atualizado a cada feature |
| Composer — dependências | `vlucas/phpdotenv` (runtime) e `phpunit/phpunit` (dev) | `chore/setup-docker-composer` |

## Estrutura de pastas

```
.
├── docker/
│   ├── mysql/init.sql        # schema + seed do admin e dados de exemplo
│   ├── nginx/default.conf
│   └── php/Dockerfile
├── docker-compose.yml
├── composer.json
├── phpunit.xml
├── public/                   # pontos de entrada HTTP
│   ├── index.php
│   ├── login.php
│   ├── logout.php
│   ├── clientes.php
│   ├── planos.php
│   ├── faturas.php
│   ├── pagamento.php
│   ├── relatorios.php
│   ├── importar_clientes.php
│   └── exportar_fatura.php
├── src/                      # funções procedurais por domínio
│   ├── Auth/
│   ├── Cliente/
│   ├── Csrf/
│   ├── Database/
│   ├── Fatura/
│   ├── Http/
│   ├── Pagamento/
│   ├── Plano/
│   └── Relatorio/
├── templates/                # views HTML por domínio
│   ├── auth/
│   ├── clientes/
│   ├── faturas/
│   ├── home/
│   ├── pagamentos/
│   ├── partials/
│   ├── planos/
│   └── relatorios/
└── tests/                    # PHPUnit espelhando src/
    ├── Auth/
    ├── Cliente/
    ├── Csrf/
    ├── Fatura/
    ├── Pagamento/
    ├── Plano/
    └── Relatorio/
```
