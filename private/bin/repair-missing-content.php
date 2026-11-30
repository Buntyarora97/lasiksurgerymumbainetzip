<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/app/core/bootstrap.php';

$pdo = Database::connection();
if (!$pdo instanceof PDO) {
    fwrite(STDERR, "Database connection is unavailable; check the private database configuration.\n");
    exit(1);
}

$seedPath = dirname(__DIR__) . '/database/seed.sql';
$seedSql = file_get_contents($seedPath);
if ($seedSql === false) {
    fwrite(STDERR, "Could not read the bundled seed data.\n");
    exit(1);
}

$splitStatements = static function (string $source): array {
    $statements = [];
    $buffer = '';
    $quote = null;
    $line = 1;
    $startLine = 1;
    $length = strlen($source);
    for ($i = 0; $i < $length; $i++) {
        $char = $source[$i];
        $next = $source[$i + 1] ?? '';
        $third = $source[$i + 2] ?? '';
        if ($quote !== null) {
            $buffer .= $char;
            if ($char === '\\' && $quote !== '`' && $next !== '') {
                $buffer .= $next;
                if ($next === "\n") $line++;
                $i++;
            } elseif ($char === $quote) {
                if ($next === $quote) {
                    $buffer .= $next;
                    $i++;
                } else {
                    $quote = null;
                }
            }
            if ($char === "\n") $line++;
            continue;
        }
        if (($char === '-' && $next === '-' && ($third === '' || ctype_space($third))) || $char === '#') {
            while ($i < $length && $source[$i] !== "\n") $i++;
            if ($i < $length) { $buffer .= "\n"; $line++; }
            continue;
        }
        if ($char === '/' && $next === '*') {
            $i += 2;
            while ($i < $length && !($source[$i] === '*' && ($source[$i + 1] ?? '') === '/')) {
                if ($source[$i] === "\n") $line++;
                $i++;
            }
            $i++;
            continue;
        }
        if ($char === "'" || $char === '"' || $char === '`') {
            if (trim($buffer) === '') $startLine = $line;
            $quote = $char;
            $buffer .= $char;
            continue;
        }
        if ($char === ';') {
            $statement = trim($buffer);
            if ($statement !== '') $statements[] = ['line' => $startLine, 'sql' => $statement];
            $buffer = '';
            $startLine = $line;
            continue;
        }
        if (trim($buffer) === '' && !ctype_space($char)) $startLine = $line;
        $buffer .= $char;
        if ($char === "\n") $line++;
    }
    if (trim($buffer) !== '') $statements[] = ['line' => $startLine, 'sql' => trim($buffer)];
    return $statements;
};

$faqQuestion = static function (string $sql): ?string {
    if (!preg_match('/\bVALUES\s*\(/i', $sql, $match, PREG_OFFSET_CAPTURE)) return null;
    $position = $match[0][1] + strlen($match[0][0]);
    if (($sql[$position] ?? '') !== "'") return null;
    $position++;
    $question = '';
    $length = strlen($sql);
    while ($position < $length) {
        $char = $sql[$position];
        $next = $sql[$position + 1] ?? '';
        if ($char === '\\' && $next !== '') {
            $question .= match ($next) {
                '0' => "\0", 'b' => "\x08", 'n' => "\n", 'r' => "\r",
                't' => "\t", 'Z' => "\x1a", default => $next,
            };
            $position += 2;
            continue;
        }
        if ($char === "'" && $next === "'") {
            $question .= "'";
            $position += 2;
            continue;
        }
        if ($char === "'") return $question;
        $question .= $char;
        $position++;
    }
    return null;
};

$statements = [];
foreach ($splitStatements($seedSql) as $statement) {
    if (!preg_match('/^INSERT\s+INTO\b/i', $statement['sql'])) continue;
    $sql = preg_replace('/^INSERT\s+INTO\b/i', 'INSERT IGNORE INTO', $statement['sql'], 1);
    $sql = preg_replace('/\s+ON DUPLICATE KEY UPDATE\b.*$/is', '', (string)$sql, 1);
    $statements[] = ['line' => $statement['line'], 'sql' => trim((string)$sql) . ';'];
}

if (!$statements) {
    fwrite(STDERR, "No seed INSERT statements were found.\n");
    exit(1);
}

try {
    $pdo->beginTransaction();
    $inserted = 0;
    $faqExists = $pdo->prepare('SELECT 1 FROM faqs WHERE question = :question LIMIT 1');
    foreach ($statements as $statement) {
        try {
            if (preg_match('/^INSERT\s+IGNORE\s+INTO\s+faqs\b/i', $statement['sql'])) {
                $question = $faqQuestion($statement['sql']);
                if ($question === null) throw new RuntimeException('Could not read the FAQ question for duplicate protection.');
                $faqExists->execute(['question' => $question]);
                if ($faqExists->fetchColumn() !== false) continue;
            }
            $inserted += (int)$pdo->exec($statement['sql']);
        } catch (Throwable $e) {
            throw new RuntimeException('Repair stopped at seed line ' . $statement['line'] . ': ' . $e->getMessage(), 0, $e);
        }
    }
    $pdo->commit();
    fwrite(STDOUT, 'Checked ' . count($statements) . ' seed statements; inserted ' . $inserted . " missing row(s). Existing records were left unchanged.\n");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
