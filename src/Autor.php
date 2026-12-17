<?php
namespace App;

// sesion, login y token csrf
class Autor
{
    public function __construct(private RepositorioCaso $repo)
    {
    }

    public function entrar(string $usuario, string $clave): bool
    {
        $cuenta = $this->repo->cuentaPorUsuario(trim($usuario));
        if (!$cuenta || !password_verify($clave, $cuenta['clave_hash'])) {
            return false;
        }
        // id nuevo para que no sirva una sesion anterior al login
        session_regenerate_id(true);
        $_SESSION = ['cuenta_id' => (int) $cuenta['id'], 'nombre' => $cuenta['nombre']];
        return true;
    }

    public function salir(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public function id(): ?int
    {
        return $_SESSION['cuenta_id'] ?? null;
    }

    public static function token(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function tokenValido(mixed $enviado): bool
    {
        return is_string($enviado) && hash_equals(self::token(), $enviado);
    }
}
