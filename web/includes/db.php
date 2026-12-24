<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Ngoại lệ nghiệp vụ trả về từ MariaDB (SIGNAL, ràng buộc UNIQUE/FK/CHECK...).
 */
class DBException extends RuntimeException {}

function db_log_error(string $message, ?Throwable $e = null): void {
    if (!is_dir(LOG_DIR)) {
        @mkdir(LOG_DIR, 0750, true);
    }
    $line = sprintf(
        "[%s] %s%s\n",
        date('Y-m-d H:i:s'),
        $message,
        $e ? (' | ' . $e->getMessage()) : ''
    );
    @file_put_contents(LOG_DIR . '/app_error.log', $line, FILE_APPEND | LOCK_EX);
}

/**
 * Kết nối PDO tới MariaDB (singleton theo request).
 * Tự động gán @app_user và @app_ks để trigger nhật ký ghi đúng người & khách sạn.
 */
function get_db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            DB_HOST,
            DB_PORT,
            DB_NAME
        );
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            $appUser = $_SESSION['username'] ?? null;
            $appKs   = isset($_SESSION['active_hotel_id']) && (int)$_SESSION['active_hotel_id'] > 0
                ? (int)$_SESSION['active_hotel_id']
                : null;
            $stmt = $pdo->prepare('SET @app_user = ?, @app_ks = ?');
            $stmt->execute([$appUser, $appKs]);
        } catch (PDOException $e) {
            db_log_error('Lỗi kết nối CSDL', $e);
            throw new DBException('Không thể kết nối cơ sở dữ liệu. Vui lòng thử lại sau.', 0, $e);
        }
    }
    return $pdo;
}

function db_friendly_error(PDOException $e): string {
    $sqlState = (string)($e->errorInfo[0] ?? '');
    $code     = (int)($e->errorInfo[1] ?? 0);
    $msg      = (string)($e->errorInfo[2] ?? $e->getMessage());

    // Lỗi nghiệp vụ chủ động từ SIGNAL SQLSTATE '45000' -> hiển thị thông báo tiếng Việt sạch
    if ($sqlState === '45000' || $code === 1644) {
        return $msg;
    }

    // Ghi log lỗi SQL thô ra file (không để lộ ra trình duyệt)
    db_log_error("SQL Error [{$sqlState}/{$code}]", $e);

    return match ($code) {
        1062 => 'Dữ liệu bị trùng (đã tồn tại bản ghi tương tự).',
        1451 => 'Không thể xóa/sửa vì dữ liệu đang được sử dụng ở nơi khác.',
        1452 => 'Dữ liệu liên quan không tồn tại.',
        4025, 3819 => 'Dữ liệu không hợp lệ theo ràng buộc nghiệp vụ.',
        1213, 1205 => 'Hệ thống đang bận xử lý giao dịch khác. Vui lòng thử lại.',
        default => 'Đã xảy ra lỗi khi xử lý dữ liệu. Chi tiết đã được ghi vào nhật ký lỗi.',
    };
}

/**
 * Truy vấn SELECT có tham số hóa (chống SQL Injection).
 */
function db_query(string $sql, array $params = [], bool $one = false): mixed {
    try {
        $stmt = get_db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        $stmt->closeCursor();
        return $one ? ($rows[0] ?? null) : $rows;
    } catch (PDOException $e) {
        throw new DBException(db_friendly_error($e), 0, $e);
    }
}

/**
 * Thực thi INSERT / UPDATE / DELETE, trả về lastInsertId.
 */
function db_exec(string $sql, array $params = []): string {
    try {
        $pdo = get_db();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $stmt->closeCursor();
        return $pdo->lastInsertId();
    } catch (PDOException $e) {
        throw new DBException(db_friendly_error($e), 0, $e);
    }
}

/**
 * Gọi Stored Procedure: $sql dạng 'CALL sp_x(?, ?, @out)'.
 * Trả về [$rows, $outValue].
 */
function db_call_proc(string $sql, array $params = [], ?string $outVar = null): array {
    try {
        $pdo = get_db();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->columnCount() > 0 ? $stmt->fetchAll() : [];
        while ($stmt->nextRowset()) {
            // xả hết result set phụ của CALL
        }
        $stmt->closeCursor();

        $out = null;
        if ($outVar !== null) {
            $outStmt = $pdo->query("SELECT {$outVar} AS v");
            $row = $outStmt->fetch();
            $outStmt->closeCursor();
            $out = $row['v'] ?? null;
        }
        return [$rows, $out];
    } catch (PDOException $e) {
        throw new DBException(db_friendly_error($e), 0, $e);
    }
}
