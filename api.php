<?php

declare(strict_types=1);
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Cache-control: no-cache, must-revalidate');
session_start();

function reply(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if (!in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true)) {
    reply(['error' => 'Method not allowed'], 405);
}
if ($method !== 'GET' && (!isset( $_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
    reply(['error' => 'Invalid session. Reload the page'], 403);
}
session_write_close();

try {
    $input = [];
    if ($method !== 'GET') {
        $input = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($input)) {
            throw new Exception('Invalid input');
        }
    }
    if ($method === 'POST' || $method === 'PUT') {
        $name = is_string($input['name'] ?? null) ? trim($input['name']) : '';
        $quantity = filter_var($input['quantity'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0],
        ]);
        $price = filter_var($input['price'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($name === '' || $quantity === false || $price === false || !is_finite($price) || $price < 0) {
            reply(['error' => 'Enter a product name, a nonnegative whole quantity and a nonnegative price.'], 422);
        }
        $roundedCents = round($price * 100);
        if ($roundedCents >= PHP_INT_MAX) {
            reply(['error' => 'Price is too large.'], 422);
        }
        $cents = (int) $roundedCents;
    }
    $path = __DIR__.'/storage/products.json';
    $lock = fopen(__DIR__.'/storage/products.lock','c');

    if (!$lock || !flock($lock, $method === 'GET' ? LOCK_SH : LOCK_EX)) throw new RuntimeException('Storage unavailable');

    try {
        $rows = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR) ?: [];
        if (!is_array($rows) || !array_is_list($rows)) throw new RuntimeException('Invalid storage');
        if ($method === 'POST') {
            $rows[] = [
                'id' => bin2hex(random_bytes(16)),
                'name' => $name,
                'quantity' => $quantity,
                'price_cents' => $cents,
                'submitted_at' => gmdate('Y-m-d\TH:i:s\Z'),
            ];
        } elseif ($method === 'PUT') {
            $found=false;
            foreach ($rows as &$row) { if ($row['id'] === ($input['id'] ?? null)) { $row['name']=$name; $row['quantity']=$quantity; $row['price_cents']=$cents; $found=true; break; } } unset($row);
            if (!$found) reply(['error'=>'Product not found.'],404);
        }
         if ($method !== 'GET') {
            $tmp = tempnam(dirname($path),'products-');
            if ($tmp === false) throw new RuntimeException('Storage unavailable');
            try { $json = json_encode($rows, JSON_THROW_ON_ERROR)."\n"; if (file_put_contents($tmp,$json)!==strlen($json) || !rename($tmp,$path)) throw new RuntimeException('Could not save'); } finally { if (is_file($tmp)) unlink($tmp); }

        }
        usort($rows,fn($a,$b)=>strcmp($b['submitted_at'],$a['submitted_at']));
        $total = 0;
        foreach ($rows as $index => $row) {
            $rowTotal = $row['quantity'] * $row['price_cents'];
            $rows[$index]['total_cents'] = $rowTotal;
            $total += $rowTotal;
        }

    } finally { flock($lock,LOCK_UN); fclose($lock); }
    reply(['products'=>$rows,'total_cents'=>$total]);
} catch (Exception $e) {
    reply(['error' => $e->getMessage()], 500);
}
?>
