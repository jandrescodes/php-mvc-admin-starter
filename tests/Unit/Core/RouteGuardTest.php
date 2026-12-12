<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use Tests\TestCase;

class RouteGuardTest extends TestCase
{
    /**
     * Rutas sin 'auth' a propósito, como "MÉTODO path".
     * - login / forgot-password: solo para invitados ('guest').
     * - reset-password / accept-invitation: se autorizan con el token del enlace del correo,
     *   y quien los abre normalmente no tiene sesión.
     * - logout: cerrar una sesión inexistente es un no-op, no debe fallar con redirect a login.
     */
    private const PUBLIC_ROUTES = [
        'GET /login',
        'POST /login',
        'GET /forgot-password',
        'POST /forgot-password',
        'GET /reset-password',
        'POST /reset-password',
        'GET /accept-invitation',
        'POST /accept-invitation',
        'POST /logout',
    ];

    /** Rutas públicas que además deben llevar 'guest' (flujo exclusivo de quien no inició sesión). */
    private const GUEST_ONLY_ROUTES = [
        'GET /login',
        'POST /login',
        'GET /forgot-password',
        'POST /forgot-password',
    ];

    /**
     * Rutas bajo módulos con permiso que solo exigen sesión, por acción sobre uno mismo:
     * - /users/change-password: cambia la contraseña del usuario autenticado.
     * - /profile: edita el perfil propio.
     */
    private const AUTH_ONLY_IN_PERMISSION_MODULES = [
        'POST /users/change-password',
        'GET /profile',
        'POST /profile',
    ];

    /** Prefijos cuyo acceso se decide por permiso. */
    private const PERMISSION_PREFIXES = ['/users', '/roles', '/permissions', '/audit-log'];

    /** @return list<array{method: string, path: string, controller: string, middleware: list<string>}> */
    private function routes(): array
    {
        return require dirname(__DIR__, 3) . '/routes/web.php';
    }

    private function key(array $route): string
    {
        return $route['method'] . ' ' . $route['path'];
    }

    private function inPermissionModule(string $path): bool
    {
        foreach (self::PERMISSION_PREFIXES as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return true;
            }
        }

        return false;
    }

    private function hasPerm(array $middleware): bool
    {
        foreach ($middleware as $m) {
            if (str_starts_with($m, 'perm:') && strlen($m) > 5) {
                return true;
            }
        }

        return false;
    }

    public function test_routes_loaded_fileIsNotEmpty(): void
    {
        $this->assertNotEmpty($this->routes());
    }

    public function test_routes_outsidePublicAllowlist_requireAuth(): void
    {
        $unprotected = [];
        foreach ($this->routes() as $route) {
            if (in_array($this->key($route), self::PUBLIC_ROUTES, true)) {
                continue;
            }
            if (!in_array('auth', $route['middleware'] ?? [], true)) {
                $unprotected[] = $this->key($route);
            }
        }

        $this->assertSame([], $unprotected, 'Rutas sin middleware auth fuera de la allowlist pública');
    }

    public function test_routes_permissionModules_requirePermUnlessAllowlisted(): void
    {
        $missing = [];
        foreach ($this->routes() as $route) {
            if (!$this->inPermissionModule($route['path'])) {
                continue;
            }
            if (in_array($this->key($route), self::AUTH_ONLY_IN_PERMISSION_MODULES, true)) {
                continue;
            }
            if (!$this->hasPerm($route['middleware'] ?? [])) {
                $missing[] = $this->key($route);
            }
        }

        $this->assertSame([], $missing, 'Rutas de módulos con permiso sin perm:*');
    }

    public function test_routes_authOnlyAllowlist_entriesExistAndHaveNoPerm(): void
    {
        $byKey = [];
        foreach ($this->routes() as $route) {
            $byKey[$this->key($route)] = $route;
        }

        foreach (self::AUTH_ONLY_IN_PERMISSION_MODULES as $key) {
            $this->assertArrayHasKey($key, $byKey, "La excepción '$key' ya no existe en routes/web.php");
            $this->assertSame(['auth'], $byKey[$key]['middleware'], "'$key' debe llevar solo auth");
        }
    }

    public function test_routes_publicAllowlist_entriesExist(): void
    {
        $keys = array_map(fn (array $r) => $this->key($r), $this->routes());

        foreach (self::PUBLIC_ROUTES as $key) {
            $this->assertContains($key, $keys, "La ruta pública '$key' ya no existe en routes/web.php");
        }
    }

    public function test_routes_guestOnlyFlows_carryGuestMiddleware(): void
    {
        $byKey = [];
        foreach ($this->routes() as $route) {
            $byKey[$this->key($route)] = $route;
        }

        foreach (self::GUEST_ONLY_ROUTES as $key) {
            $this->assertArrayHasKey($key, $byKey);
            $this->assertContains('guest', $byKey[$key]['middleware'], "'$key' debe llevar guest");
        }
    }

    public function test_routes_authenticatedRoutes_neverCarryGuest(): void
    {
        foreach ($this->routes() as $route) {
            if (in_array('auth', $route['middleware'] ?? [], true)) {
                $this->assertNotContains('guest', $route['middleware'], $this->key($route) . ' mezcla auth y guest');
            }
        }
    }
}
