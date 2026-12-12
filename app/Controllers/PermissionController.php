<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Permission;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\DashboardCache;

class PermissionController extends Controller
{
    private $permissionModel;

    public function __construct()
    {
        $this->permissionModel = new Permission();
    }

    public function pageIndex()
    {
        $permissions = $this->permissionModel->getAllWithUserCount();
        $statistics  = $this->permissionModel->getStatistics();

        $permissionsJson = json_encode(
            array_map(static fn (array $permission): array => [
                'id'          => (int) $permission['id'],
                'name'        => $permission['name'],
                'description' => $permission['description'] ?? '',
                'users'       => (int) ($permission['total_users'] ?? 0),
                'status'      => (int) $permission['status'],
            ], $permissions),
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
        );

        $this->render(
            'permissions/index',
            compact('permissionsJson', 'statistics'),
            ['tabulator', 'export', 'tom-select'],
            ['permissions/modal-permission', 'permissions/index-permissions'],
            ['permissions/permissions']
        );
    }

    public function detail($id = null)
    {
        $permission = $this->getPermissionOrRedirect((int) $id);

        $users           = $permission['users'] ?? [];
        $usersWithoutPerm = $this->permissionModel->getUsersWithoutPermission((int) $permission['id']);
        $isInactive      = ((int) $permission['status']) === 0;
        $permissionId    = (int) $permission['id'];

        $usersJson = json_encode(
            array_map(static fn (array $user): array => [
                'id'        => (int) $user['id'],
                'name'      => trim($user['name'] . ' ' . $user['first_surname'] . ' ' . ($user['second_surname'] ?? '')),
                'shortName' => trim($user['name'] . ' ' . $user['first_surname']),
                'email'     => $user['email'],
                'role'      => $user['role_name'] ?? '',
            ], $users),
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
        );

        $this->render(
            'permissions/detail',
            compact('permission', 'users', 'usersJson', 'usersWithoutPerm', 'isInactive', 'permissionId'),
            ['tabulator', 'export', 'tom-select'],
            ['permissions/modal-permission', 'permissions/detail-permission'],
            ['permissions/permissions']
        );
    }

    public function create()
    {
        $this->csrfCheck();

        $data = [
            'name'        => trim($_POST['name']        ?? ''),
            'description' => trim($_POST['description'] ?? '') ?: null,
        ];

        $data = $this->permissionModel->trimInput($data);

        if (empty($data['name'])) {
            $this->jsonResponse(['success' => false, 'message' => 'Permission name is required.']);
        }

        if ($this->permissionModel->create($data)) {
            $newPermId = $this->permissionModel->getLastInsertId();
            AuditLogger::log(
                'permissions',
                'create',
                "Permission created: {$data['name']}",
                ['permission_id' => $newPermId, 'name' => $data['name']]
            );
            regenerateCSRFToken();
            $_SESSION['message'] = 'Permission created successfully.';
            $_SESSION['icon']    = 'success';
            $this->jsonResponse([
                'success'    => true,
                'message'    => 'Permission created successfully.',
                'permission' => [
                    'id'          => $newPermId,
                    'name'        => $data['name'],
                    'status'      => 1,
                    'total_users' => 0,
                ],
            ]);
        }

        $this->jsonResponse(['success' => false, 'message' => $this->permissionModel->getLastError()]);
    }

    public function update()
    {
        $this->csrfCheck();

        $id = (int) ($_POST['id'] ?? 0);

        if (!$id) {
            $this->jsonResponse(['success' => false, 'message' => 'Invalid permission ID.']);
        }

        $current = $this->permissionModel->getById($id);
        if (!$current) {
            $this->jsonResponse(['success' => false, 'message' => 'Permission not found.']);
        }

        $data = [
            'name'        => trim($_POST['name']        ?? '') ?: $current['name'],
            'description' => trim($_POST['description'] ?? '') ?: $current['description'],
        ];

        $data = $this->permissionModel->trimInput($data);

        if (empty($data['name'])) {
            $this->jsonResponse(['success' => false, 'message' => 'Permission name is required.']);
        }

        // El nombre es la clave que consultan los middleware perm:NAME.
        if ($data['name'] !== $current['name'] && !Auth::isAdmin()) {
            $this->jsonResponse(['success' => false, 'message' => 'Only administrators can rename a permission.']);
        }

        if ($this->permissionModel->update($id, $data)) {
            AuditLogger::log(
                'permissions',
                'update',
                "Permission updated: {$data['name']}",
                ['permission_id' => $id, 'name' => $data['name']]
            );
            regenerateCSRFToken();
            $_SESSION['message'] = 'Permission updated successfully.';
            $_SESSION['icon']    = 'success';
            $this->jsonResponse([
                'success'    => true,
                'message'    => 'Permission updated successfully.',
                'permission' => [
                    'id'          => $id,
                    'name'        => $data['name'],
                    'status'      => $current['status'],
                    'total_users' => $this->permissionModel->countUsers($id),
                ],
            ]);
        }

        $this->jsonResponse(['success' => false, 'message' => $this->permissionModel->getLastError()]);
    }

    public function toggleStatus()
    {
        $this->csrfCheck();

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id) {
            $this->jsonResponse(['success' => false, 'message' => 'Invalid data.']);
        }

        // Activar/desactivar cambia los permisos efectivos de usuarios y roles: solo un administrador.
        if (!Auth::isAdmin()) {
            $this->jsonResponse(['success' => false, 'message' => 'Only administrators can activate or deactivate a permission.']);
        }

        $permission = $this->permissionModel->getById($id);
        if (!$permission) {
            $this->jsonResponse(['success' => false, 'message' => 'Permission not found.']);
        }

        $currentStatus = (int) $permission['status'];

        if ($currentStatus === 1 && $this->permissionModel->countUsers($id) > 0) {
            $this->jsonResponse(['success' => false, 'message' => 'Cannot deactivate this permission because it has assigned users.']);
        }

        $newStatus = $currentStatus === 1 ? 0 : 1;

        if ($this->permissionModel->updateStatus($id, $newStatus)) {
            $label = $newStatus == 1 ? 'activated' : 'deactivated';
            AuditLogger::log(
                'permissions',
                $newStatus == 1 ? 'activate' : 'deactivate',
                "Permission {$label}: ID {$id}",
                ['permission_id' => $id, 'new_status' => $newStatus]
            );
            regenerateCSRFToken();
            $_SESSION['message'] = "Permission $label successfully.";
            $_SESSION['icon']    = 'success';
            $this->jsonResponse([
                'success'    => true,
                'message'    => "Permission $label successfully.",
                'new_status' => $newStatus,
            ]);
        }

        $this->jsonResponse(['success' => false, 'message' => 'Error changing permission status: ' . $this->permissionModel->getLastError()]);
    }

    public function assignUser()
    {
        $this->csrfCheck();

        $userId       = filter_var($_POST['user_id']       ?? 0, FILTER_VALIDATE_INT);
        $permissionId = filter_var($_POST['permission_id'] ?? 0, FILTER_VALIDATE_INT);

        if (!$userId || !$permissionId) {
            $this->jsonResponse(['success' => false, 'message' => 'Invalid data.']);
        }

        if (!$this->canChangeUserPermission($userId, null)) {
            $this->jsonResponse(['success' => false, 'message' => 'Only administrators can change an administrator\'s permissions.']);
        }

        if (!$this->canChangeUserPermission($userId, $permissionId)) {
            $this->jsonResponse(['success' => false, 'message' => 'You cannot grant permissions you do not hold.']);
        }

        $ok = $this->permissionModel->assign($userId, $permissionId);
        if ($ok) {
            (new User())->updatePermissionsTimestamp($userId);
            DashboardCache::forget('perm_stats');
            DashboardCache::forget('top_permissions');
            AuditLogger::log(
                'permissions',
                'assign_user',
                "Permission assigned to user",
                ['permission_id' => $permissionId, 'target_user_id' => $userId]
            );
            regenerateCSRFToken();
            $_SESSION['message'] = 'User assigned successfully.';
            $_SESSION['icon']    = 'success';
        }

        $this->jsonResponse(['success' => (bool) $ok, 'message' => $ok ? 'User assigned successfully.' : 'Error assigning user.']);
    }

    public function revokeUser()
    {
        $this->csrfCheck();

        $userId       = filter_var($_POST['user_id']       ?? 0, FILTER_VALIDATE_INT);
        $permissionId = filter_var($_POST['permission_id'] ?? 0, FILTER_VALIDATE_INT);

        if (!$userId || !$permissionId) {
            $this->jsonResponse(['success' => false, 'message' => 'Invalid data.']);
        }

        if (!$this->canChangeUserPermission($userId, null)) {
            $this->jsonResponse(['success' => false, 'message' => 'Only administrators can change an administrator\'s permissions.']);
        }

        $ok = $this->permissionModel->revoke($userId, $permissionId);
        if ($ok) {
            (new User())->updatePermissionsTimestamp($userId);
            DashboardCache::forget('perm_stats');
            DashboardCache::forget('top_permissions');
            AuditLogger::log(
                'permissions',
                'revoke_user',
                "Permission revoked from user",
                ['permission_id' => $permissionId, 'target_user_id' => $userId]
            );
            regenerateCSRFToken();
            $_SESSION['message'] = 'Permission revoked successfully.';
            $_SESSION['icon']    = 'success';
        }

        $this->jsonResponse(['success' => (bool) $ok, 'message' => $ok ? 'Permission revoked successfully.' : 'Error revoking permission.']);
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Un no-admin no toca permisos de cuentas de rol de sistema ni concede
     * (cuando se indica $permissionId) permisos que no posee.
     */
    private function canChangeUserPermission(int $userId, ?int $permissionId): bool
    {
        if (Auth::isAdmin()) {
            return true;
        }

        $target = (new User())->getById($userId);
        if ($target && !empty($target['role_is_system'])) {
            return false;
        }

        return $permissionId === null || Auth::canGrantPermissionIds([$permissionId]);
    }

    private function getPermissionOrRedirect($id)
    {
        if ($id <= 0) {
            $_SESSION['message'] = 'Invalid permission ID.';
            $_SESSION['icon']    = 'error';
            $this->redirect(URL . 'permissions');
        }

        $permission = $this->permissionModel->getById($id);
        if (!$permission) {
            $_SESSION['message'] = 'Permission not found.';
            $_SESSION['icon']    = 'error';
            $this->redirect(URL . 'permissions');
        }

        $permission['total_users'] = $this->permissionModel->countUsers($id);
        $permission['users']       = $this->permissionModel->getUsersByPermission($id);

        return $permission;
    }

    public function checkName()
    {
        $name         = trim($_POST['name']          ?? '');
        $permissionId = filter_var($_POST['permission_id'] ?? '', FILTER_VALIDATE_INT) ?: null;

        if (!$name) {
            echo 'true';
            exit;
        }

        $exists = $this->permissionModel->nameExists($name, $permissionId);
        header('Content-Type: application/json');
        echo $exists ? json_encode('This permission name already exists.') : 'true';
        exit;
    }

}
