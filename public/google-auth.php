<?php
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$dataDir = dirname(__DIR__) . '/data';
if (!is_dir($dataDir)) @mkdir($dataDir, 0750, true);
$usersFile = $dataDir . '/users.json';

$CLIENT_ID = getenv('TEDDY_GOOGLE_CLIENT_ID') ?: '411676536614-pesauqq4krj3icjb7te7s1s2d52080g2.apps.googleusercontent.com';

$in = json_decode(file_get_contents('php://input'), true) ?: [];
$action = $in['action'] ?? '';

function loadUsers($f) {
  if (!file_exists($f)) return [];
  return json_decode(file_get_contents($f), true) ?: [];
}
function saveUsers($f, $u) {
  file_put_contents($f, json_encode($u, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

if ($action === 'google') {
  $jwt = $in['credential'] ?? '';
  if (!$jwt) { http_response_code(400); exit(json_encode(['error' => 'Token ausente'])); }

  $verifyUrl = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($jwt);
  $resp = @file_get_contents($verifyUrl);
  $payload = $resp ? json_decode($resp, true) : null;

  if (!$payload || empty($payload['sub']) || ($payload['aud'] ?? '') !== $CLIENT_ID) {
    http_response_code(401);
    exit(json_encode(['error' => 'Falha ao validar conta Google']));
  }

  $sub = $payload['sub'];
  $users = loadUsers($usersFile);
  if (!isset($users[$sub])) {
    $users[$sub] = [
      'id' => $sub,
      'name' => $payload['given_name'] ?? $payload['name'] ?? 'Jogador',
      'picture' => $payload['picture'] ?? '',
      'dog' => 'teddy',
      'games' => 0,
      'wins' => 0,
      'best_worth' => 0,
      'created_at' => date('c'),
    ];
  }
  $token = bin2hex(random_bytes(24));
  $users[$sub]['session_hash'] = hash('sha256', $token);
  $users[$sub]['last_login'] = date('c');
  saveUsers($usersFile, $users);

  $pub = $users[$sub];
  unset($pub['session_hash']);
  echo json_encode(['ok' => true, 'token' => $token, 'user' => $pub]);
  exit;
}

if ($action === 'me') {
  $token = $_SERVER['HTTP_X_AUTH_TOKEN'] ?? '';
  if (!$token) exit(json_encode(['ok' => false]));
  $hash = hash('sha256', $token);
  foreach (loadUsers($usersFile) as $u) {
    if (!empty($u['session_hash']) && hash_equals($u['session_hash'], $hash)) {
      unset($u['session_hash']);
      exit(json_encode(['ok' => true, 'user' => $u]));
    }
  }
  exit(json_encode(['ok' => false]));
}

http_response_code(400);
echo json_encode(['error' => 'Ação inválida']);
