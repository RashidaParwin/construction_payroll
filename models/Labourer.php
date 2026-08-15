<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/User.php';

class Labourer {
    /**
     * Fetch all daily labourers
     */
    public static function getAll() {
        $db = Database::connect();
        return $db->query("SELECT l.*, p.project_name FROM labourers l LEFT JOIN projects p ON l.assigned_project_id = p.id ORDER BY l.id DESC")->fetchAll();
    }

    /**
     * Fetch labourer by ID
     */
    public static function getById($id) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT l.*, p.project_name, u.status as user_status, u.email as user_email FROM labourers l LEFT JOIN projects p ON l.assigned_project_id = p.id LEFT JOIN users u ON l.user_id = u.id WHERE l.id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Fetch labourer by User ID
     */
    public static function getByUserId($user_id) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT l.*, p.project_name FROM labourers l LEFT JOIN projects p ON l.assigned_project_id = p.id WHERE l.user_id = :user_id");
        $stmt->execute([':user_id' => $user_id]);
        return $stmt->fetch();
    }

    /**
     * Create daily labourer record
     */
    public static function create($data) {
        $db = Database::connect();
        $db->beginTransaction();
        try {
            $user_id = null;
            if (!empty($data['portal_access']) && $data['portal_access'] == 1 && !empty($data['password'])) {
                // Generate default login email for labourer if not provided
                $email = !empty($data['email']) ? $data['email'] : strtolower($data['labour_id']) . "@company.com";
                $user_id = User::create($data['name'], $email, $data['password'], 'Labourer', 'Active');
            }

            $stmt = $db->prepare("INSERT INTO labourers (user_id, labour_id, name, NIC, phone, job_type, daily_rate, assigned_project_id, status) VALUES (:user_id, :labour_id, :name, :NIC, :phone, :job_type, :daily_rate, :assigned_project_id, :status)");
            
            $stmt->execute([
                ':user_id' => $user_id,
                ':labour_id' => $data['labour_id'],
                ':name' => $data['name'],
                ':NIC' => $data['NIC'],
                ':phone' => $data['phone'],
                ':job_type' => $data['job_type'],
                ':daily_rate' => $data['daily_rate'],
                ':assigned_project_id' => !empty($data['assigned_project_id']) ? $data['assigned_project_id'] : null,
                ':status' => $data['status']
            ]);

            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Update daily labourer record and sync portal credentials
     */
    public static function update($id, $data) {
        $db = Database::connect();
        $db->beginTransaction();
        try {
            $labour = self::getById($id);
            $user_id = $labour['user_id'];

            if (!empty($data['portal_access']) && $data['portal_access'] == 1) {
                $email = !empty($data['email']) ? $data['email'] : (!empty($labour['user_email']) ? $labour['user_email'] : strtolower($labour['labour_id']) . "@company.com");
                if (empty($user_id)) {
                    $user_id = User::create($data['name'], $email, $data['password'] ?: 'labourer123', 'Labourer', 'Active');
                } else {
                    $user_status = ($data['status'] === 'Active') ? 'Active' : 'Inactive';
                    User::update($user_id, $data['name'], $email, 'Labourer', $user_status, $data['password'] ?: null);
                }
            } else {
                if (!empty($user_id)) {
                    // Deactivate instead of delete
                    $email = !empty($labour['user_email']) ? $labour['user_email'] : strtolower($labour['labour_id']) . "@company.com";
                    User::update($user_id, $data['name'], $email, 'Labourer', 'Inactive');
                }
            }

            $stmt = $db->prepare("UPDATE labourers SET user_id = :user_id, name = :name, NIC = :NIC, phone = :phone, job_type = :job_type, daily_rate = :daily_rate, assigned_project_id = :assigned_project_id, status = :status WHERE id = :id");
            
            $stmt->execute([
                ':user_id' => $user_id,
                ':name' => $data['name'],
                ':NIC' => $data['NIC'],
                ':phone' => $data['phone'],
                ':job_type' => $data['job_type'],
                ':daily_rate' => $data['daily_rate'],
                ':assigned_project_id' => !empty($data['assigned_project_id']) ? $data['assigned_project_id'] : null,
                ':status' => $data['status'],
                ':id' => $id
            ]);

            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Delete labourer and user account
     */
    public static function delete($id) {
        $db = Database::connect();
        $labour = self::getById($id);
        $db->beginTransaction();
        try {
            if (!empty($labour['user_id'])) {
                User::delete($labour['user_id']);
            }
            $stmt = $db->prepare("DELETE FROM labourers WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }
}
?>
