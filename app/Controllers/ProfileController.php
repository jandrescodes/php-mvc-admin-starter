<?php

/**
 * Profile Controller
 *
 * Manages the authenticated user's own profile.
 *
 * @package ProyectoBase
 * @subpackage App\Controllers
 * @author jandrescodes
 * @version 1.0
 */

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ImageService;

class ProfileController extends Controller
{
    protected $model;
    private ImageService $imageService;

    public function __construct()
    {
        $this->model        = new User();
        $this->imageService = new ImageService(dirname(__DIR__, 2) . '/public/uploads/users/');
    }

    /**
     * Processes the profile-update form (phone, address, image).
     *
     * @return array  Result with keys: success, message, icon
     */
    public function updateProfile()
    {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') {
            return ['success' => false, 'message' => 'Access not allowed.', 'icon' => 'warning'];
        }

        if (!Auth::check()) {
            return ['success' => false, 'message' => 'Session not started.', 'icon' => 'error'];
        }

        $id          = Auth::id();
        $currentUser = $this->model->getById($id);

        if (!$currentUser) {
            return ['success' => false, 'message' => 'User not found.', 'icon' => 'error'];
        }

        $oldImage = $currentUser['image'];

        $data = [
            'phone'   => !empty($_POST['phone']) ? trim($_POST['phone']) : null,
            'address' => !empty($_POST['address']) ? trim($_POST['address']) : null,
            'image'   => $oldImage,
        ];

        $errors = $this->model->validateProfileData($data);
        if (!empty($errors)) {
            return ['success' => false, 'message' => implode(' ', $errors), 'icon' => 'warning'];
        }

        $newImagePath = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $newImagePath = $this->imageService->processImage($_FILES['image']);
            if (!$newImagePath) {
                return ['success' => false, 'message' => 'Error processing image. Check format (JPG, PNG, WEBP) and that it does not exceed 5 MB.', 'icon' => 'error'];
            }
            $data['image'] = $newImagePath;
        }

        $updated = $this->model->updateProfile($id, $data);

        // El avatar anterior solo se borra con la BD ya actualizada; si falla, se descarta el recién subido.
        if ($newImagePath) {
            $this->imageService->deleteImage($updated ? $oldImage : $newImagePath);
        }

        if ($updated) {
            if ($data['image'] !== $oldImage) {
                $_SESSION['user_image'] = $data['image'];
            }
            $avatarChanged = $data['image'] !== $oldImage;
            AuditLogger::log(
                'users',
                $avatarChanged ? 'avatar_changed' : 'profile_updated',
                $avatarChanged ? 'User changed their avatar' : 'User updated their profile',
                ['user_id' => $id, 'avatar_changed' => $avatarChanged]
            );
            return ['success' => true, 'message' => 'Profile updated successfully.', 'icon' => 'success'];
        }

        return ['success' => false, 'message' => 'Error updating profile: ' . ($this->model->getLastError() ?: 'Unknown error.'), 'icon' => 'error'];
    }
}
