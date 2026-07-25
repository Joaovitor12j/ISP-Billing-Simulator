<?php

declare(strict_types=1);

namespace Tests\Fatura;

use InvalidArgumentException;
use PDO;
use PHPUnit\Framework\TestCase;

use function App\Cliente\criarCliente;
use function App\Database\getConnection;
use function App\Fatura\exportarFaturaJson;
use function App\Plano\criarPlano;

final class ExportarFaturaJsonTest extends TestCase
{
    private PDO $conexao;
    private int $planoId;
    private int $clienteId;
    private int $faturaId;

    protected function setUp(): void
    {
        $this->conexao = getConnection();

        $this->planoId = criarPlano('Plano Teste Exportar Fatura', 100, 100.00, 10);
        $this->clienteId = criarCliente(
            'Cliente Teste Exportar Fatura',
            (string) random_int(10000000000, 99999999999),
            'Endereço Teste',
            $this->planoId
        );

        $stmt = $this->conexao->prepare(
            'INSERT INTO faturas (cliente_id, competencia, valor, data_vencimento, status) VALUES (:cliente_id, :competencia, :valor, :data_vencimento, :status)'
        );
        $stmt->execute([
            'cliente_id' => $this->clienteId,
            'competencia' => '2026-01',
            'valor' => 100.00,
            'data_vencimento' => '2026-01-10',
            'status' => 'paga',
        ]);
        $this->faturaId = (int) $this->conexao->lastInsertId();
    }

    protected function tearDown(): void
    {
        $this->conexao->prepare('DELETE FROM pagamentos WHERE fatura_id = :id')->execute(['id' => $this->faturaId]);
        $this->conexao->prepare('DELETE FROM faturas WHERE id = :id')->execute(['id' => $this->faturaId]);
        $this->conexao->prepare('DELETE FROM clientes WHERE id = :id')->execute(['id' => $this->clienteId]);
        $this->conexao->prepare('DELETE FROM planos WHERE id = :id')->execute(['id' => $this->planoId]);
    }

    public function test_deve_exportar_json_com_fatura_cliente_plano_e_pagamentos(): void
    {
        $this->conexao->prepare(
            'INSERT INTO pagamentos (fatura_id, valor_pago, data_pagamento, forma_pagamento) VALUES (:fatura_id, :valor_pago, :data_pagamento, :forma_pagamento)'
        )->execute([
            'fatura_id' => $this->faturaId,
            'valor_pago' => 100.00,
            'data_pagamento' => '2026-01-05',
            'forma_pagamento' => 'pix',
        ]);

        $json = exportarFaturaJson($this->conexao, $this->faturaId);
        $dados = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame($this->faturaId, $dados['fatura']['id']);
        $this->assertSame($this->clienteId, $dados['cliente']['id']);
        $this->assertSame($this->planoId, $dados['plano']['id']);
        $this->assertCount(1, $dados['pagamentos']);
        $this->assertSame('pix', $dados['pagamentos'][0]['forma_pagamento']);
    }

    public function test_deve_exportar_pagamentos_vazios_quando_fatura_sem_pagamentos(): void
    {
        $json = exportarFaturaJson($this->conexao, $this->faturaId);
        $dados = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame([], $dados['pagamentos']);
    }

    public function test_deve_lancar_excecao_quando_fatura_nao_existe(): void
    {
        $this->expectException(InvalidArgumentException::class);

        exportarFaturaJson($this->conexao, 999999999);
    }
}
