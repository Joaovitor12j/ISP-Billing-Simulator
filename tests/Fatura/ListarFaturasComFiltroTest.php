<?php

declare(strict_types=1);

namespace Tests\Fatura;

use PDO;
use PHPUnit\Framework\TestCase;

use function App\Cliente\criarCliente;
use function App\Database\getConnection;
use function App\Fatura\listarFaturasComFiltro;
use function App\Plano\criarPlano;

final class ListarFaturasComFiltroTest extends TestCase
{
    private PDO $conexao;
    private int $planoId;
    private int $clienteAId;
    private int $clienteBId;
    private array $faturaIds = [];

    protected function setUp(): void
    {
        $this->conexao = getConnection();

        $this->planoId = criarPlano('Plano Teste Filtro Fatura', 100, 100.00, 10);
        $this->clienteAId = criarCliente(
            'Cliente Filtro A',
            (string) random_int(10000000000, 99999999999),
            'Endereço Teste',
            $this->planoId
        );
        $this->clienteBId = criarCliente(
            'Cliente Filtro B',
            (string) random_int(10000000000, 99999999999),
            'Endereço Teste',
            $this->planoId
        );

        $this->faturaIds[] = $this->criarFatura($this->clienteAId, '2026-01', '2026-01-10', 'aberta');
        $this->faturaIds[] = $this->criarFatura($this->clienteAId, '2026-02', '2026-02-10', 'paga');
        $this->faturaIds[] = $this->criarFatura($this->clienteBId, '2026-01', '2026-01-15', 'aberta');
        $this->faturaIds[] = $this->criarFatura($this->clienteBId, '2026-03', '2026-03-10', 'parcial');
    }

    protected function tearDown(): void
    {
        $this->conexao->prepare('DELETE FROM faturas WHERE cliente_id IN (:a, :b)')
            ->execute(['a' => $this->clienteAId, 'b' => $this->clienteBId]);
        $this->conexao->prepare('DELETE FROM clientes WHERE id IN (:a, :b)')
            ->execute(['a' => $this->clienteAId, 'b' => $this->clienteBId]);
        $this->conexao->prepare('DELETE FROM planos WHERE id = :id')->execute(['id' => $this->planoId]);
    }

    private function criarFatura(int $clienteId, string $competencia, string $dataVencimento, string $status): int
    {
        $stmt = $this->conexao->prepare(
            'INSERT INTO faturas (cliente_id, competencia, valor, data_vencimento, status) VALUES (:cliente_id, :competencia, 100.00, :data_vencimento, :status)'
        );
        $stmt->execute([
            'cliente_id' => $clienteId,
            'competencia' => $competencia,
            'data_vencimento' => $dataVencimento,
            'status' => $status,
        ]);

        return (int) $this->conexao->lastInsertId();
    }

    private function idsDoResultado(array $faturas): array
    {
        return array_map(static fn (array $fatura): int => (int) $fatura['id'], $faturas);
    }

    public function test_deve_filtrar_por_intervalo_de_data_vencimento(): void
    {
        $resultado = listarFaturasComFiltro($this->conexao, '2026-01-01', '2026-01-31', null, null);

        $this->assertEqualsCanonicalizing(
            [$this->faturaIds[0], $this->faturaIds[2]],
            $this->idsDoResultado($resultado)
        );
    }

    public function test_deve_filtrar_por_cliente_id(): void
    {
        $resultado = listarFaturasComFiltro($this->conexao, null, null, $this->clienteAId, null);

        $this->assertEqualsCanonicalizing(
            [$this->faturaIds[0], $this->faturaIds[1]],
            $this->idsDoResultado($resultado)
        );
    }

    public function test_deve_filtrar_por_status(): void
    {
        $resultado = listarFaturasComFiltro($this->conexao, null, null, null, 'aberta');

        $this->assertEqualsCanonicalizing(
            [$this->faturaIds[0], $this->faturaIds[2]],
            $this->idsDoResultado($resultado)
        );
    }

    public function test_deve_combinar_multiplos_filtros_simultaneamente(): void
    {
        $resultado = listarFaturasComFiltro($this->conexao, null, null, $this->clienteBId, 'aberta');

        $this->assertSame([$this->faturaIds[2]], $this->idsDoResultado($resultado));
    }

    public function test_deve_retornar_todas_as_faturas_quando_nenhum_filtro_informado(): void
    {
        $resultado = listarFaturasComFiltro($this->conexao, null, null, null, null);

        $this->assertEqualsCanonicalizing($this->faturaIds, $this->idsDoResultado($resultado));
    }
}
