<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const VALID_ROLES = ['admin', 'dosen', 'mahasiswa'];

// Set default role agar modul langsung siap digunakan pada demo lokal
if (empty($_SESSION['user_role']) || !in_array($_SESSION['user_role'], VALID_ROLES, true)) {
    $_SESSION['user_role'] = 'admin';
    $_SESSION['user_name'] = 'Ilhams (Admin)';
}

/**
 * Ambil role pengguna aktif dari session.
 */
function getCurrentRole(): string
{
    return (string) ($_SESSION['user_role'] ?? 'mahasiswa');
}

/**
 * Ambil nama tampilan pengguna aktif sesuai role.
 */
function getCurrentUserLabel(): string
{
    return match (getCurrentRole()) {
        'admin' => 'Ilhams (Admin)',
        'dosen' => 'Dosen Pembina (Dosen)',
        default => 'Mahasiswa UNIM (Mahasiswa)',
    };
}

/**
 * Ubah role aktif di session (untuk simulasi RBAC admin / dosen / mahasiswa).
 */
function setCurrentRole(string $role): bool
{
    if (!in_array($role, VALID_ROLES, true)) {
        return false;
    }

    $_SESSION['user_role'] = $role;
    $_SESSION['user_name'] = getCurrentUserLabel();

    return true;
}

/**
 * Cek apakah role pengguna saat ini termasuk dalam daftar role yang diizinkan.
 *
 * @param list<string> $allowedRoles
 */
function punya_role(array $allowedRoles): bool
{
    return in_array(getCurrentRole(), $allowedRoles, true);
}
