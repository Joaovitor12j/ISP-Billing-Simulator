<?php

declare(strict_types=1);

namespace Tests\Csrf;

use PHPUnit\Framework\TestCase;

use function App\Csrf\gerarTokenCsrf;
use function App\Csrf\tokenCsrfValido;

final class TokenCsrfValidoTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SESSION['csrf_token']);
    }

    public function test_deve_aceitar_token_quando_corresponde_ao_da_sessao(): void
    {
        $token = gerarTokenCsrf();

        $this->assertTrue(tokenCsrfValido($token));
    }

    public function test_deve_rejeitar_token_quando_nao_corresponde_ao_da_sessao(): void
    {
        gerarTokenCsrf();

        $this->assertFalse(tokenCsrfValido('token-invalido'));
    }

    public function test_deve_rejeitar_token_vazio(): void
    {
        gerarTokenCsrf();

        $this->assertFalse(tokenCsrfValido(''));
    }

    public function test_deve_rejeitar_quando_sessao_nao_possui_token_gerado(): void
    {
        unset($_SESSION['csrf_token']);

        $this->assertFalse(tokenCsrfValido('qualquer-token'));
    }
}
