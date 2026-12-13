<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
defined('ST_APP') || exit;
final class Accounts
{
    public static function current(): ?array
    {
        if (!isset($_SESSION['uid'])) {
            return null;
        }
        $user = db()->one('SELECT id, name, email, phone, company, role FROM st_users WHERE id=? AND active=1', [$_SESSION['uid']]);
        if (!$user || $user['role'] !== ($_SESSION['role'] ?? '')) {
            unset($_SESSION['uid'], $_SESSION['role']);
            return null;
        }
        return $user;
    }

    private static function profile(): array
    {
        return [Input::text('name', 'Full name', 100, 2), Input::phone('phone'), Input::text('company', 'Company', 120, 0)];
    }

    public static function register(bool $activation): void
    {
        Input::fields('name phone email company password confirmation');
        $data = self::profile();
        $email = Input::email();
        $hash = password_hash(Input::strongPassword(), PASSWORD_DEFAULT);
        try {
            // No role is accepted from the form. MySQL defaults new users to customer.
            db()->run('INSERT INTO st_users(name,phone,company,email,password_hash,active) VALUES (?,?,?,?,?,?)',
                [...$data, $email, $hash, $activation ? 0 : 1]);
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) == 1062) {
                throw new InputError('That email is already registered. Try logging in or contact the team.');
            }
            throw $e;
        }
    }

    public static function edit(int $id): void
    {
        Input::fields('name phone company');
        db()->run('UPDATE st_users SET name=?,phone=?,company=? WHERE id=?', [...self::profile(), $id]);
    }

    public static function login(): array
    {
        Input::fields('email password');
        $email = Input::email();
        $address = hash('sha256', $_SERVER['REMOTE_ADDR']);
        $account = hash('sha256', $email);
        db()->run('DELETE FROM st_login_attempts WHERE attempted_at < UTC_TIMESTAMP() - INTERVAL 15 MINUTE');
        $tries = db()->one('SELECT SUM(ip_hash=?) AS ip_count, SUM(account_hash=?) AS user_count
            FROM st_login_attempts WHERE ip_hash=? OR account_hash=?', [$address,$account,$address,$account]);
        if ($tries['ip_count'] >= 30 || $tries['user_count'] >= 6) {
            throw new InputError('Too many failed logins. Wait 15 minutes and try again.');
        }
        $user = db()->one('SELECT * FROM st_users WHERE email=?', [$email]);
        // Even an unknown address incurs the cost of a password check.
        $hash = $user['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $password = $_POST['password'] ?? '';
        if (strlen($password) > 72 || !password_verify($password, $hash) || !$user) {
            db()->run('INSERT INTO st_login_attempts(ip_hash,account_hash) VALUES (?,?)', [$address,$account]);
            throw new InputError('Email or password is incorrect.');
        }
        if (!$user['active']) {
            throw new InputError('Your account is awaiting staff activation. Contact us if you need help.');
        }
        db()->run('DELETE FROM st_login_attempts WHERE ip_hash=? AND account_hash=?', [$address,$account]);
        session_regenerate_id(true);
        $_SESSION = ['uid' => $user['id'], 'role' => $user['role'], 'csrf' => bin2hex(random_bytes(32)), 'last' => time()];
        return $user;
    }

    public static function activate(): void
    {
        Input::fields('customer');
        $id = $_POST['customer'] ?? '';
        guard(preg_match('/^[0-9]+$/D',$id) && strlen($id) <= 10);
        $result = db()->run("UPDATE st_users SET active=1 WHERE role='customer' AND active=0 AND id=?", [$id]);
        guard($result->rowCount() === 1, 'This account is no longer awaiting activation.', 409);
    }
}
