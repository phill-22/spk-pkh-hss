<?php
require_once __DIR__ . '/Database.php';

class Notifikasi {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get unread notifications for a user
     */
    public function getUnread($userId) {
        return $this->db->query(
            "SELECT * FROM notifikasi WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC",
            [$userId]
        )->fetchAll();
    }

    /**
     * Get all notifications for a user
     */
    public function getAll($userId, $limit = 50) {
        return $this->db->query(
            "SELECT * FROM notifikasi WHERE user_id = ? ORDER BY created_at DESC LIMIT ?",
            [$userId, $limit]
        )->fetchAll();
    }

    /**
     * Mark a notification as read
     */
    public function markAsRead($id, $userId) {
        return $this->db->query(
            "UPDATE notifikasi SET is_read = 1 WHERE id = ? AND user_id = ?",
            [$id, $userId]
        );
    }

    /**
     * Mark all notifications as read for a user
     */
    public function markAllAsRead($userId) {
        return $this->db->query(
            "UPDATE notifikasi SET is_read = 1 WHERE user_id = ?",
            [$userId]
        );
    }

    /**
     * Send notification to specific users by role
     */
    public function sendToRoles($roles, $pesan, $link = null) {
        if (empty($roles)) return;
        
        $placeholders = implode(',', array_fill(0, count($roles), '?'));
        $users = $this->db->query(
            "SELECT id FROM users WHERE role IN ($placeholders)",
            $roles
        )->fetchAll();

        foreach ($users as $user) {
            $this->db->query(
                "INSERT INTO notifikasi (user_id, pesan, link) VALUES (?, ?, ?)",
                [$user['id'], $pesan, $link]
            );
        }
    }
    
    /**
     * Send notification to a specific user
     */
    public function sendToUser($userId, $pesan, $link = null) {
        $this->db->query(
            "INSERT INTO notifikasi (user_id, pesan, link) VALUES (?, ?, ?)",
            [$userId, $pesan, $link]
        );
    }
}
