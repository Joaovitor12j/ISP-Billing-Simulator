<?php

declare(strict_types=1);

namespace Tests\Cliente;

use PDO;
use PHPUnit\Framework\TestCase;

use function App\Cliente\criarCliente;
use function App\Cliente\cpfJaCadastrado;
use function App\Database\getConnection;
use function App\Plano\criarPlano;

final class CpfJaCadastradoTest extends TestCase
{
    private PDO $conexao;
    private int $planoId;
    private int $clienteId;
    private string $cpf;

    protected function setUp(): void
    {
        $this->conexao = getConnection();

        $this->planoId = criarPlano('Plano Teste Cpf Duplicado', 100, 100.00, 10);
        $this->cpf = (string) random_int(10000000000, 99999999999);
        $this->clienteId = criarCliente('Cliente Teste Cpf Duplicado', $this->cpf, 'Endereço Teste', $this->planoId);
    }

    protected function tearDown(): void
    {
        $this->conexao->prepare('DELETE FROM clientes WHERE id = :id')->execute(['id' => $this->clienteId]);
        $this->conexao->prepare('DELETE FROM planos WHERE id = :id')->execute(['id' => $this->planoId]);
    }

    public function test_deve_retornar_true_quando_cpf_ja_cadastrado(): void
    {
        $this->assertTrue(cpfJaCadastrado($this->cpf));
    }

    public function test_deve_retornar_false_quando_cpf_nao_cadastrado(): void
    {
        $this->assertFalse(cpfJaCadastrado((string) random_int(10000000000, 99999999999)));
    }

    public function test_deve_ignorar_o_proprio_cliente_ao_verificar_cpf_duplicado(): void
    {
        $this->assertFalse(cpfJaCadastrado($this->cpf, $this->clienteId));
    }
}
