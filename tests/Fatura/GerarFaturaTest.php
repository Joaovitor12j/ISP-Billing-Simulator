<?php

declare(strict_types=1);

namespace Tests\Fatura;

use PDO;
use PHPUnit\Framework\TestCase;

use function App\Cliente\criarCliente;
use function App\Database\getConnection;
use function App\Fatura\gerarFatura;
use function App\Plano\criarPlano;

final class GerarFaturaTest extends TestCase
{
    private PDO $conexao;
    private int $planoId;
    private int $clienteId;

    protected function setUp(): void
    {
        $this->conexao = getConnection();

        $this->planoId = criarPlano('Plano Teste Gerar Fatura', 100, 100.00, 10);
        $this->clienteId = criarCliente(
            'Cliente Teste Gerar Fatura',
            (string) random_int(10000000000, 99999999999),
            'Endereço Teste',
            $this->planoId
        );
    }

    protected function tearDown(): void
    {
        $this->conexao->prepare('DELETE FROM faturas WHERE cliente_id = :id')->execute(['id' => $this->clienteId]);
        $this->conexao->prepare('DELETE FROM clientes WHERE id = :id')->execute(['id' => $this->clienteId]);
        $this->conexao->prepare('DELETE FROM planos WHERE id = :id')->execute(['id' => $this->planoId]);
    }

    private function definirDataCadastro(string $data): void
    {
        $this->conexao->prepare('UPDATE clientes SET created_at = :data WHERE id = :id')
            ->execute(['data' => $data, 'id' => $this->clienteId]);
    }

    private function buscarFatura(int $faturaId): array
    {
        $stmt = $this->conexao->prepare('SELECT * FROM faturas WHERE id = :id');
        $stmt->execute(['id' => $faturaId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function test_deve_calcular_valor_prorata_na_primeira_fatura_do_cliente(): void
    {
        $this->definirDataCadastro('2026-04-15 10:00:00');

        $faturaId = gerarFatura($this->conexao, $this->clienteId, '2026-04');

        $fatura = $this->buscarFatura($faturaId);

        $this->assertSame(53.33, (float) $fatura['valor']);
    }

    public function test_deve_cobrar_valor_cheio_quando_nao_e_a_primeira_fatura_do_cliente(): void
    {
        $this->definirDataCadastro('2026-01-15 10:00:00');

        $this->conexao->prepare(
            'INSERT INTO faturas (cliente_id, competencia, valor, data_vencimento, status) VALUES (:cliente_id, :competencia, :valor, :data_vencimento, :status)'
        )->execute([
            'cliente_id' => $this->clienteId,
            'competencia' => '2026-01',
            'valor' => 53.33,
            'data_vencimento' => '2026-01-10',
            'status' => 'paga',
        ]);

        $faturaId = gerarFatura($this->conexao, $this->clienteId, '2026-02');

        $fatura = $this->buscarFatura($faturaId);

        $this->assertSame(100.00, (float) $fatura['valor']);
    }

    public function test_deve_retornar_fatura_existente_sem_duplicar_quando_ja_existe_para_a_competencia(): void
    {
        $this->definirDataCadastro('2026-01-01 10:00:00');

        $primeiraChamadaId = gerarFatura($this->conexao, $this->clienteId, '2026-03');
        $segundaChamadaId = gerarFatura($this->conexao, $this->clienteId, '2026-03');

        $this->assertSame($primeiraChamadaId, $segundaChamadaId);

        $stmt = $this->conexao->prepare('SELECT COUNT(*) AS total FROM faturas WHERE cliente_id = :id AND competencia = :competencia');
        $stmt->execute(['id' => $this->clienteId, 'competencia' => '2026-03']);

        $this->assertSame(1, (int) $stmt->fetch()['total']);
    }

    public function test_deve_usar_menor_valor_entre_dia_vencimento_e_dias_do_mes_no_calculo_da_data_vencimento(): void
    {
        $this->conexao->prepare('UPDATE planos SET dia_vencimento = 31 WHERE id = :id')->execute(['id' => $this->planoId]);
        $this->definirDataCadastro('2026-01-01 10:00:00');

        $faturaId = gerarFatura($this->conexao, $this->clienteId, '2026-02');

        $fatura = $this->buscarFatura($faturaId);

        $this->assertSame('2026-02-28', $fatura['data_vencimento']);
    }
}
