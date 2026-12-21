<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Ngoại lệ nghiệp vụ trả về từ MariaDB (SIGNAL, ràng buộc UNIQUE/FK/CHECK...).
 */
class DBException extends RuntimeException {}

/**
 * Kết nối PDO tới MariaDB (singleton theo request).
 * Tự động gán biến phiên @app_user để các trigger nhật ký ghi nhận người thao tác.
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
            $stmt = $pdo->prepare('SET @app_user = ?');
            $stmt->execute([$appUser]);
        } catch (PDOException $e) {
            throw new DBException('Không thể kết nối MariaDB: ' . $e->getMessage(), 0, $e);
        }
    }
    return $pdo;
}

function db_friendly_error(PDOException $e): string {
    $code = (int)($e->errorInfo[1] ?? 0);
    $msg  = (string)($e->errorInfo[2] ?? $e->getMessage());
    $map = [
        1062 => 'Dữ liệu bị trùng (vi phạm ràng buộc UNIQUE): ',
        1451 => 'Không thể xóa/sửa vì dữ liệu đang được tham chiếu ở bảng khác.',
        1452 => 'Dữ liệu tham chiếu không tồn tại (vi phạm khóa ngoại).',
        4025 => 'Vi phạm ràng buộc CHECK: ',
        3819 => 'Vi phạm ràng buộc CHECK: ',
    ];
    if (isset($map[$code])) {
        $prefix = $map[$code];
        return str_ends_with($prefix, ': ') ? ($prefix . $msg) : $prefix;
    }
    return $msg;
}

/**
 * Truy vấn SELECT có tham số hóa (chống SQL Injection).
 * @return array<int, array<string, mixed>>|array<string, mixed>|null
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
 * @return array{0: array<int, array<string, mixed>>, 1: mixed}
 */
function db_call_proc(string $sql, array $params = [], ?string $outVar = null): array {
    try {
        $pdo = get_db();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->columnCount() > 0 ? $stmt->fetchAll() : [];
        while ($stmt->nextRowset()) {
            // xả hết result set phụ của CALL trước khi chạy câu lệnh tiếp theo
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
