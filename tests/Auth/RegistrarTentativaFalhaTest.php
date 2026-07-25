<?php

declare(strict_types=1);

namespace Tests\Auth;

use PDO;
use PHPUnit\Framework\TestCase;

use function App\Auth\autenticarAdmin;
use function App\Database\getConnection;

final class RegistrarTentativaFalhaTest extends TestCase
{
    private PDO $conexao;
    private string $usuario;
    private string $senha = 'senha-correta-123';

    protected function setUp(): void
    {
        $this->conexao = getConnection();
        $this->usuario = 'admin_teste_' . uniqid();

        $stmt = $this->conexao->prepare(
            'INSERT INTO admins (usuario, senha_hash) VALUES (:usuario, :senha_hash)'
        );
        $stmt->execute([
            'usuario' => $this->usuario,
            'senha_hash' => password_hash($this->senha, PASSWORD_BCRYPT),
        ]);
    }

    protected function tearDown(): void
    {
        $this->conexao->prepare('DELETE FROM admins WHERE usuario = :usuario')->execute(['usuario' => $this->usuario]);
    }

    public function test_deve_bloquear_conta_apos_5_tentativas_falhas(): void
    {
        for ($i = 0; $i < 5; $i++) {
            autenticarAdmin($this->conexao, $this->usuario, 'senha-errada');
        }

        $this->assertFalse(autenticarAdmin($this->conexao, $this->usuario, $this->senha));
    }

    public function test_deve_rejeitar_login_correto_quando_conta_bloqueada(): void
    {
        for ($i = 0; $i < 5; $i++) {
            autenticarAdmin($this->conexao, $this->usuario, 'senha-errada');
        }

        $this->assertFalse(autenticarAdmin($this->conexao, $this->usuario, $this->senha));
        $this->assertFalse(autenticarAdmin($this->conexao, $this->usuario, $this->senha));
    }

    public function test_deve_resetar_tentativas_apos_login_bem_sucedido(): void
    {
        for ($i = 0; $i < 4; $i++) {
            autenticarAdmin($this->conexao, $this->usuario, 'senha-errada');
        }

        $this->assertTrue(autenticarAdmin($this->conexao, $this->usuario, $this->senha));

        $stmt = $this->conexao->prepare('SELECT tentativas_falhas FROM admins WHERE usuario = :usuario');
        $stmt->execute(['usuario' => $this->usuario]);

        $this->assertSame(0, (int) $stmt->fetch()['tentativas_falhas']);
    }
}
