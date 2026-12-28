<?php

namespace App\Models\Traits;

use PDO;
use PDOException;
use ValueError;

/**
 * UserPasswordTrait
 *
 * Groups password-related operations: current password verification,
 * password reset token lifecycle, and remember-me token management.
 *
 * @package ProyectoBase
 * @subpackage App\Models\Traits
 */
trait UserPasswordTrait
{
    // -------------------------------------------------------------------------
    // Password verification
    // -------------------------------------------------------------------------

    /**
     * Verifies whether the given plain-text password matches the stored hash.
     *
     * @param int    $id
     * @param string $currentPassword
     * @return bool
     */
    public function verifyCurrentPassword($id, $currentPassword)
    {
        try {
            $stmt = $this->connection->prepare(
                "SELECT password FROM {$this->table} WHERE id = :id"
            );
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $hash = $stmt->fetchColumn();
            return password_verify($currentPassword, $hash);
        } catch (PDOException $e) {
            $this->failFromException($e);
            return false;
        }
    }

    /**
     * Regenera un hash con coste o algoritmo anteriores al actual, con la contraseña ya verificada.
     * Solo escribe si el hash guardado sigue siendo el verificado, para no deshacer un cambio de
     * contraseña concurrente. Como cambia el hash, cierra las demás sesiones y los dispositivos recordados.
     *
     * @param string|null $newHash Recibe el hash guardado
     * @return bool True solo si se guardó un hash nuevo
     */
    public function rehashPasswordIfNeeded(int $id, string $password, string $hash, ?string &$newHash = null): bool
    {
        $newHash = null;
        if (!password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            return false;
        }

        try {
            $rehashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $this->connection->prepare(
                "UPDATE {$this->table}
                 SET password = :password, remember_token = NULL, remember_token_expires = NULL
                 WHERE id = :id AND password = :verified"
            );
            $stmt->bindValue(':password', $rehashed, PDO::PARAM_STR);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':verified', $hash, PDO::PARAM_STR);
            $stmt->execute();
            if ($stmt->rowCount() !== 1) {
                return false;
            }
            $newHash = $rehashed;
            return true;
        } catch (ValueError | PDOException $e) {
            // bcrypt verifica pero no vuelve a hashear una contraseña con byte nulo; no debe impedir el acceso.
            $this->failFromException($e);
            return false;
        }
    }

    /**
     * Estado de la cuenta usado para invalidar sesiones abiertas.
     *
     * @return array{status: int|string, password: string}|null
     */
    public function getSessionState(int $id): ?array
    {
        try {
            $stmt = $this->connection->prepare(
                "SELECT status, password FROM {$this->table} WHERE id = :id"
            );
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            $this->failFromException($e);
            return null;
        }
    }

    // -------------------------------------------------------------------------
    // Password reset
    // -------------------------------------------------------------------------

    /**
     * Resets the user's password by ID.
     *
     * Token lifecycle is managed by PasswordReset model — this method only
     * updates the password column.
     *
     * @param int    $id
     * @param string $newPassword Plain-text password (will be hashed)
     * @return bool
     */
    public function resetPassword($id, $newPassword)
    {
        try {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $this->connection->prepare(
                "UPDATE {$this->table}
                 SET password = :password
                 WHERE id = :id"
            );
            $stmt->bindParam(':password', $hash, PDO::PARAM_STR);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $result = $stmt->execute();
            if ($result) {
                $this->clearRememberToken($id);
            }
            return $result;
        } catch (PDOException $e) {
            $this->failFromException($e);
            return false;
        }
    }

    // -------------------------------------------------------------------------
    // Remember-me token
    // -------------------------------------------------------------------------

    /**
     * Stores a hashed remember-me token and its expiry for a user.
     *
     * @param int    $userId
     * @param string $tokenHash
     * @param string $expires   DateTime string (Y-m-d H:i:s)
     * @param string|null $passwordHash Si se indica, solo guarda mientras la contraseña siga siendo esa
     * @return bool
     */
    public function setRememberToken(int $userId, string $tokenHash, string $expires, ?string $passwordHash = null): bool
    {
        try {
            $stmt = $this->connection->prepare(
                "UPDATE {$this->table}
                 SET remember_token = :token, remember_token_expires = :expires
                 WHERE id = :id" . ($passwordHash !== null ? ' AND password = :password' : '')
            );
            $stmt->bindParam(':token', $tokenHash, PDO::PARAM_STR);
            $stmt->bindParam(':expires', $expires, PDO::PARAM_STR);
            $stmt->bindParam(':id', $userId, PDO::PARAM_INT);
            if ($passwordHash !== null) {
                $stmt->bindValue(':password', $passwordHash, PDO::PARAM_STR);
            }
            $ok = $stmt->execute();
            return $passwordHash === null ? $ok : $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            $this->failFromException($e);
            return false;
        }
    }

    /**
     * Finds an active user by a valid (non-expired) remember-me token hash.
     *
     * @param string $tokenHash
     * @return array|false
     */
    public function findByRememberToken(string $tokenHash): array|false
    {
        try {
            $stmt = $this->connection->prepare("
                SELECT u.*, r.name AS role_name, r.is_system AS role_is_system
                FROM {$this->table} u
                LEFT JOIN roles r ON u.role_id = r.id
                WHERE u.remember_token = :token
                  AND u.remember_token_expires > NOW()
                  AND u.status = 1
                LIMIT 1
            ");
            $stmt->bindParam(':token', $tokenHash, PDO::PARAM_STR);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->failFromException($e);
            return false;
        }
    }

    /**
     * Clears the remember-me token for a user (on logout).
     *
     * @param int $userId
     * @return bool
     */
    public function clearRememberToken(int $userId): bool
    {
        try {
            $stmt = $this->connection->prepare(
                "UPDATE {$this->table}
                 SET remember_token = NULL, remember_token_expires = NULL
                 WHERE id = :id"
            );
            $stmt->bindParam(':id', $userId, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            $this->failFromException($e);
            return false;
        }
    }
}
