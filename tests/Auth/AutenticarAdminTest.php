<?php

declare(strict_types=1);

namespace Tests\Auth;

use PDO;
use PHPUnit\Framework\TestCase;

use function App\Auth\autenticarAdmin;
use function App\Database\getConnection;

final class AutenticarAdminTest extends TestCase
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

    public function test_deve_retornar_true_quando_credenciais_corretas(): void
    {
        $this->assertTrue(autenticarAdmin($this->conexao, $this->usuario, $this->senha));
    }

    public function test_deve_retornar_false_quando_senha_incorreta(): void
    {
        $this->assertFalse(autenticarAdmin($this->conexao, $this->usuario, 'senha-errada'));
    }

    public function test_deve_retornar_false_quando_usuario_inexistente(): void
    {
        $this->assertFalse(autenticarAdmin($this->conexao, 'usuario_nao_existe_' . uniqid(), $this->senha));
    }
}
