<?php

declare(strict_types=1);

namespace Tests\Relatorio;

use PDO;
use PHPUnit\Framework\TestCase;

use function App\Cliente\criarCliente;
use function App\Database\getConnection;
use function App\Plano\criarPlano;
use function App\Relatorio\receitaPorPlanoEMes;

final class ReceitaPorPlanoEMesTest extends TestCase
{
    private PDO $conexao;
    private int $planoAId;
    private int $planoBId;
    private int $clienteAId;
    private int $clienteBId;
    private int $clienteCId;

    protected function setUp(): void
    {
        $this->conexao = getConnection();

        $this->planoAId = criarPlano('Plano Receita A ' . uniqid(), 100, 100.00, 10);
        $this->planoBId = criarPlano('Plano Receita B ' . uniqid(), 200, 200.00, 10);

        $this->clienteAId = criarCliente('Cliente Receita A', (string) random_int(10000000000, 99999999999), 'Endereço', $this->planoAId);
        $this->clienteBId = criarCliente('Cliente Receita B', (string) random_int(10000000000, 99999999999), 'Endereço', $this->planoAId);
        $this->clienteCId = criarCliente('Cliente Receita C', (string) random_int(10000000000, 99999999999), 'Endereço', $this->planoBId);
    }

    protected function tearDown(): void
    {
        $this->conexao->prepare('DELETE FROM faturas WHERE cliente_id IN (:a, :b, :c)')
            ->execute(['a' => $this->clienteAId, 'b' => $this->clienteBId, 'c' => $this->clienteCId]);
        $this->conexao->prepare('DELETE FROM clientes WHERE id IN (:a, :b, :c)')
            ->execute(['a' => $this->clienteAId, 'b' => $this->clienteBId, 'c' => $this->clienteCId]);
        $this->conexao->prepare('DELETE FROM planos WHERE id IN (:a, :b)')
            ->execute(['a' => $this->planoAId, 'b' => $this->planoBId]);
    }

    private function criarFatura(int $clienteId, string $competencia, float $valor, string $status): void
    {
        $this->conexao->prepare(
            'INSERT INTO faturas (cliente_id, competencia, valor, data_vencimento, status) VALUES (:cliente_id, :competencia, :valor, :data_vencimento, :status)'
        )->execute([
            'cliente_id' => $clienteId,
            'competencia' => $competencia,
            'valor' => $valor,
            'data_vencimento' => $competencia . '-10',
            'status' => $status,
        ]);
    }

    public function test_deve_somar_receita_apenas_de_faturas_pagas_na_competencia(): void
    {
        $this->criarFatura($this->clienteAId, '2026-05', 100.00, 'paga');
        $this->criarFatura($this->clienteBId, '2026-05', 100.00, 'aberta');

        $resultado = receitaPorPlanoEMes($this->conexao, '2026-05');
        $linhaPlanoA = $this->buscarLinha($resultado, $this->planoAId);

        $this->assertSame(100.00, (float) $linhaPlanoA['receita_total']);
        $this->assertSame(1, (int) $linhaPlanoA['quantidade_clientes']);
    }

    public function test_deve_agrupar_receita_por_plano_e_contar_clientes_distintos(): void
    {
        $this->criarFatura($this->clienteAId, '2026-06', 100.00, 'paga');
        $this->criarFatura($this->clienteBId, '2026-06', 100.00, 'paga');
        $this->criarFatura($this->clienteCId, '2026-06', 200.00, 'paga');

        $resultado = receitaPorPlanoEMes($this->conexao, '2026-06');

        $linhaPlanoA = $this->buscarLinha($resultado, $this->planoAId);
        $linhaPlanoB = $this->buscarLinha($resultado, $this->planoBId);

        $this->assertSame(200.00, (float) $linhaPlanoA['receita_total']);
        $this->assertSame(2, (int) $linhaPlanoA['quantidade_clientes']);
        $this->assertSame(200.00, (float) $linhaPlanoB['receita_total']);
        $this->assertSame(1, (int) $linhaPlanoB['quantidade_clientes']);
    }

    public function test_deve_retornar_lista_vazia_quando_nenhuma_fatura_paga_na_competencia(): void
    {
        $this->criarFatura($this->clienteAId, '2026-07', 100.00, 'aberta');

        $resultado = receitaPorPlanoEMes($this->conexao, '2026-07');

        $this->assertSame([], $this->filtrarPlanosDoTeste($resultado));
    }

    private function buscarLinha(array $resultado, int $planoId): array
    {
        $stmt = $this->conexao->prepare('SELECT nome FROM planos WHERE id = :id');
        $stmt->execute(['id' => $planoId]);
        $nomePlano = $stmt->fetch()['nome'];

        foreach ($resultado as $linha) {
            if ($linha['plano_nome'] === $nomePlano) {
                return $linha;
            }
        }

        $this->fail("Nenhuma linha encontrada para o plano {$nomePlano}");
    }

    private function filtrarPlanosDoTeste(array $resultado): array
    {
        $stmt = $this->conexao->prepare('SELECT nome FROM planos WHERE id IN (:a, :b)');
        $stmt->execute(['a' => $this->planoAId, 'b' => $this->planoBId]);
        $nomes = array_column($stmt->fetchAll(), 'nome');

        return array_values(array_filter(
            $resultado,
            static fn (array $linha): bool => in_array($linha['plano_nome'], $nomes, true)
        ));
    }
}
