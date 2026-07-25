<?php

declare(strict_types=1);

namespace Tests\Plano;

use PDO;
use PHPUnit\Framework\TestCase;

use function App\Database\getConnection;
use function App\Plano\criarPlano;
use function App\Plano\planoExiste;

final class PlanoExisteTest extends TestCase
{
    private PDO $conexao;
    private int $planoId;

    protected function setUp(): void
    {
        $this->conexao = getConnection();
        $this->planoId = criarPlano('Plano Teste Existe', 100, 100.00, 10);
    }

    protected function tearDown(): void
    {
        $this->conexao->prepare('DELETE FROM planos WHERE id = :id')->execute(['id' => $this->planoId]);
    }

    public function test_deve_retornar_true_quando_plano_existe(): void
    {
        $this->assertTrue(planoExiste($this->planoId));
    }

    public function test_deve_retornar_false_quando_plano_nao_existe(): void
    {
        $this->assertFalse(planoExiste(999999999));
    }
}
