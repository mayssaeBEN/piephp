<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/Core/autoload.php';

function check(bool $condition, string $label, array &$checks): void
{
    if (!$condition) {
        throw new RuntimeException($label);
    }

    $checks[] = ['check' => $label, 'passed' => true];
}

function browser(): CurlHandle
{
    $client = curl_init();
    if ($client === false) {
        throw new RuntimeException('Impossible de créer le client HTTP.');
    }

    curl_setopt_array($client, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_COOKIEFILE => '',
        CURLOPT_PROXY => '',
    ]);

    return $client;
}

function request(
    CurlHandle $client,
    string $baseUrl,
    string $method,
    string $path,
    array $fields = []
): array {
    curl_setopt($client, CURLOPT_POSTFIELDS, null);
    curl_setopt($client, CURLOPT_HTTPGET, true);
    curl_setopt($client, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($client, CURLOPT_URL, $baseUrl . $path);

    if ($method === 'POST') {
        curl_setopt($client, CURLOPT_POST, true);
        curl_setopt($client, CURLOPT_POSTFIELDS, http_build_query($fields));
    }

    $response = curl_exec($client);
    if ($response === false) {
        throw new RuntimeException('Requête HTTP impossible : ' . curl_error($client));
    }

    $headers = substr($response, 0, (int) curl_getinfo($client, CURLINFO_HEADER_SIZE));
    preg_match('/^Location:\s*(.+)$/mi', $headers, $location);

    return [
        'status' => (int) curl_getinfo($client, CURLINFO_RESPONSE_CODE),
        'headers' => $headers,
        'location' => isset($location[1]) ? trim($location[1]) : null,
        'body' => substr($response, strlen($headers)),
    ];
}

function csrf(array $response): string
{
    if (!preg_match('/name="csrf_token"\s+value="([^"]+)"/', $response['body'], $match)) {
        throw new RuntimeException('Jeton CSRF absent du formulaire.');
    }

    return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
}

function sessionId(CurlHandle $client): ?string
{
    foreach (curl_getinfo($client, CURLINFO_COOKIELIST) as $cookie) {
        $parts = explode("\t", $cookie);
        if (($parts[5] ?? '') === 'PHPSESSID') {
            return $parts[6] ?? null;
        }
    }

    return null;
}

$checks = [];
$users = null;
$pdo = null;
$failure = null;
$beforeCount = null;
$afterCount = null;
$cleanupAllowed = false;
$suffix = bin2hex(random_bytes(8));
$emailA = "qa-http-a-{$suffix}@example.test";
$newEmailA = "qa-http-updated-{$suffix}@example.test";
$emailB = "qa-http-b-{$suffix}@example.test";
$testEmails = [$emailA, $newEmailA, $emailB];
$passwordA = '  Synthetic\\A9!-' . bin2hex(random_bytes(8)) . '  ';
$passwordB = '  Synthetic\\B9!-' . bin2hex(random_bytes(8)) . '  ';

try {
    if (!extension_loaded('curl')) {
        throw new RuntimeException('Extension PHP curl nécessaire.');
    }

    $baseUrl = rtrim(getenv('PIEPHP_TEST_BASE_URL') ?: 'http://127.0.0.1:8080', '/');
    $url = parse_url($baseUrl);
    if (
        !is_array($url)
        || ($url['scheme'] ?? '') !== 'http'
        || !in_array($url['host'] ?? '', ['127.0.0.1', 'localhost'], true)
        || isset($url['user'])
        || isset($url['pass'])
        || isset($url['query'])
        || isset($url['fragment'])
    ) {
        throw new RuntimeException('Ces tests sont réservés à un serveur HTTP local.');
    }

    $host = getenv('PIEPHP_DB_HOST');
    $database = getenv('PIEPHP_DB_NAME');
    $username = getenv('PIEPHP_DB_USER');
    $databasePassword = getenv('PIEPHP_DB_PASSWORD');
    if (
        !in_array($host, ['127.0.0.1', 'localhost'], true)
        || !is_string($database)
        || $database === ''
        || !is_string($username)
        || $username === ''
        || $databasePassword === false
    ) {
        throw new RuntimeException('Configurer explicitement la BDD locale avant ce test.');
    }

    $pdo = new PDO(
        "mysql:host={$host};dbname={$database};charset=utf8mb4",
        $username,
        $databasePassword,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $users = new Model\UserModel($pdo);
    $beforeCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    foreach ($testEmails as $email) {
        if ($users->findByEmail($email) !== null) {
            throw new RuntimeException('Collision avec un email fictif ; test arrêté.');
        }
    }
    $cleanupAllowed = true;

    $rawFields = ['password' => $passwordA, 'email' => '  demo@example.test  '];
    $input = new Core\Request([], $rawFields);
    check($input->getPostRaw('password') === $passwordA, 'Request conserve exactement le mot de passe brut', $checks);
    check($input->getPostRaw() === $rawFields, 'Request conserve tous les POST originaux', $checks);
    check($input->getPostRaw('absent') === null, 'Champ POST brut absent retourne null', $checks);
    check($input->getPost('email') === 'demo@example.test', 'getPost reste compatible pour les données nettoyées', $checks);

    $guest = browser();
    $a = browser();
    $b = browser();
    $otherSessionA = browser();

    $response = request($guest, $baseUrl, 'GET', '/');
    check($response['status'] === 200, 'Accueil accessible', $checks);
    $response = request($guest, $baseUrl, 'GET', '/user/show');
    check($response['status'] === 302 && $response['location'] === '/user/login', 'Profil protégé sans session', $checks);
    $response = request($guest, $baseUrl, 'GET', '/user/edit');
    check($response['status'] === 302 && $response['location'] === '/user/login', 'Édition protégée sans session', $checks);
    $response = request($guest, $baseUrl, 'POST', '/user/delete', ['confirm_delete' => '1']);
    check($response['status'] === 302, 'Suppression protégée sans session', $checks);

    $response = request($a, $baseUrl, 'GET', '/user/register');
    check($response['status'] === 200, 'Formulaire inscription accessible', $checks);
    check(str_contains(strtolower($response['headers']), 'httponly'), 'Cookie de session HttpOnly', $checks);
    check(str_contains(strtolower($response['headers']), 'samesite=lax'), 'Cookie de session SameSite=Lax', $checks);
    $token = csrf($response);
    $sessionBeforeLogin = sessionId($a);

    $response = request($a, $baseUrl, 'POST', '/user/register', [
        'email' => $emailA,
        'password' => $passwordA,
    ]);
    check($response['status'] === 403 && $users->findByEmail($emailA) === null, 'Inscription refusée sans CSRF', $checks);
    $response = request($a, $baseUrl, 'POST', '/user/register', [
        'email' => 'invalide',
        'password' => $passwordA,
        'csrf_token' => $token,
    ]);
    check(str_contains($response['body'], 'Entre une adresse e-mail valide.'), 'Email invalide refusé à l’inscription', $checks);
    $response = request($a, $baseUrl, 'POST', '/user/register', [
        'email' => $emailA,
        'password' => 'abc',
        'csrf_token' => $token,
    ]);
    check(
        str_contains($response['body'], 'au moins 8 caractères')
            && $users->findByEmail($emailA) === null,
        'Mot de passe trop court refusé',
        $checks
    );
    $response = request($a, $baseUrl, 'POST', '/user/register', [
        'email' => $emailA,
        'password' => str_repeat('a', 73),
        'csrf_token' => $token,
    ]);
    check(
        str_contains($response['body'], '72 octets') && $users->findByEmail($emailA) === null,
        'Mot de passe dépassant la limite bcrypt refusé sans troncature',
        $checks
    );
    $response = request($a, $baseUrl, 'POST', '/user/register', [
        'email' => $emailA,
        'password' => "Synthetic9!\0invalide",
        'csrf_token' => $token,
    ]);
    check(
        $response['status'] !== 500
            && str_contains($response['body'], 'caractère nul')
            && $users->findByEmail($emailA) === null,
        'Caractère nul refusé sans erreur PHP ni création de compte',
        $checks
    );

    $response = request($a, $baseUrl, 'POST', '/user/register', [
        'email' => $emailA,
        'password' => $passwordA,
        'csrf_token' => $token,
    ]);
    check($response['status'] === 302 && $response['location'] === '/user/show', 'Inscription redirige vers le compte', $checks);
    $accountA = $users->findByEmail($emailA);
    check($accountA !== null, 'Compte inscrit présent dans MySQL', $checks);
    check(
        $accountA['password'] !== $passwordA && password_verify($passwordA, $accountA['password']),
        'Inscription stocke un hash vérifiable',
        $checks
    );
    check(
        $sessionBeforeLogin !== null && sessionId($a) !== $sessionBeforeLogin,
        'Identifiant de session renouvelé à l’inscription',
        $checks
    );

    $response = request($a, $baseUrl, 'GET', '/user/show');
    check($response['status'] === 200 && str_contains($response['body'], $emailA), 'Compte inscrit affiché', $checks);
    $profileToken = csrf($response);
    check($profileToken !== $token, 'Jeton CSRF renouvelé après authentification', $checks);

    $response = request($b, $baseUrl, 'GET', '/user/register');
    $tokenB = csrf($response);
    $response = request($b, $baseUrl, 'POST', '/user/register', [
        'email' => $emailB,
        'password' => $passwordB,
        'csrf_token' => $tokenB,
    ]);
    $accountB = $users->findByEmail($emailB);
    check($response['status'] === 302 && $accountB !== null, 'Deuxième compte fictif disponible pour les tests d’isolation', $checks);

    $response = request($guest, $baseUrl, 'GET', '/user/register');
    $response = request($guest, $baseUrl, 'POST', '/user/register', [
        'email' => $emailB,
        'password' => $passwordB,
        'csrf_token' => csrf($response),
    ]);
    check(str_contains($response['body'], 'possède déjà un compte'), 'Inscription avec email déjà utilisé refusée', $checks);

    $response = request($a, $baseUrl, 'GET', '/user/edit');
    check($response['status'] === 200 && str_contains($response['body'], $emailA), 'Édition préremplie depuis le compte', $checks);
    $editToken = csrf($response);
    $response = request($a, $baseUrl, 'POST', '/user/edit', ['email' => $newEmailA]);
    check($response['status'] === 403 && $users->read((int) $accountA['id'])['email'] === $emailA, 'Édition refusée sans CSRF', $checks);
    $response = request($a, $baseUrl, 'POST', '/user/edit', [
        'email' => '<script>alert(1)</script>',
        'csrf_token' => $editToken,
    ]);
    check($response['status'] === 422, 'Email invalide refusé à la modification', $checks);
    check(!str_contains($response['body'], '<script>'), 'Saisie invalide échappée dans le formulaire', $checks);
    $response = request($a, $baseUrl, 'POST', '/user/edit', [
        'email' => ['invalide'],
        'csrf_token' => $editToken,
    ]);
    check($response['status'] === 422, 'Email envoyé comme tableau refusé', $checks);
    $response = request($a, $baseUrl, 'POST', '/user/edit', [
        'email' => $emailB,
        'csrf_token' => $editToken,
    ]);
    check($response['status'] === 409, 'Email déjà utilisé refusé à la modification', $checks);
    check($users->read((int) $accountA['id'])['email'] === $emailA, 'Échec de modification conserve le compte initial', $checks);

    $response = request($a, $baseUrl, 'POST', '/user/edit', [
        'email' => '  ' . strtoupper($newEmailA) . '  ',
        'csrf_token' => $editToken,
        'id' => $accountB['id'],
        'user_id' => $accountB['id'],
    ]);
    check($response['status'] === 303 && $response['location'] === '/user/show', 'Modification réussie suivie d’une redirection GET', $checks);
    $changedA = $users->read((int) $accountA['id']);
    check($changedA['email'] === $newEmailA, 'Seul le compte de la session reçoit le nouvel email normalisé', $checks);
    check($users->read((int) $accountB['id'])['email'] === $emailB, 'Identifiant falsifié ne modifie pas le compte B', $checks);
    check($changedA['password'] === $accountA['password'], 'Modification email ne change pas le hash', $checks);
    $response = request($a, $baseUrl, 'GET', '/user/show');
    check($response['status'] === 200 && str_contains($response['body'], $newEmailA), 'Profil affiche le nouvel email', $checks);
    check(!str_contains($response['body'], $changedA['password']), 'Profil ne divulgue pas le hash', $checks);
    $profileToken = csrf($response);

    $response = request($a, $baseUrl, 'GET', '/user/logout');
    check($response['status'] === 405, 'Déconnexion par GET refusée', $checks);
    $response = request($a, $baseUrl, 'POST', '/user/logout');
    check($response['status'] === 403, 'Déconnexion sans CSRF refusée', $checks);
    $response = request($a, $baseUrl, 'GET', '/user/show');
    check($response['status'] === 200, 'Refus de déconnexion conserve la session', $checks);
    $response = request($a, $baseUrl, 'POST', '/user/logout', ['csrf_token' => $profileToken]);
    check($response['status'] === 302 && $response['location'] === '/user/login', 'Déconnexion valide redirige vers la connexion', $checks);
    $response = request($a, $baseUrl, 'GET', '/user/show');
    check($response['status'] === 302, 'Profil inaccessible après déconnexion', $checks);

    $response = request($a, $baseUrl, 'GET', '/user/login');
    $loginToken = csrf($response);
    $sessionBeforeLogin = sessionId($a);
    $response = request($a, $baseUrl, 'POST', '/user/login', [
        'email' => $newEmailA,
        'password' => $passwordA,
    ]);
    check($response['status'] === 403, 'Connexion sans CSRF refusée', $checks);
    $response = request($a, $baseUrl, 'POST', '/user/login', [
        'email' => $emailA,
        'password' => $passwordA,
        'csrf_token' => $loginToken,
    ]);
    check(str_contains($response['body'], 'mot de passe incorrect'), 'Ancien email inutilisable pour se reconnecter', $checks);
    $response = request($a, $baseUrl, 'POST', '/user/login', [
        'email' => $newEmailA,
        'password' => 'Mauvais-mot-de-passe9!',
        'csrf_token' => $loginToken,
    ]);
    check(str_contains($response['body'], 'mot de passe incorrect'), 'Mauvais mot de passe refusé', $checks);
    $response = request($a, $baseUrl, 'POST', '/user/login', [
        'email' => $newEmailA,
        'password' => trim($passwordA),
        'csrf_token' => $loginToken,
    ]);
    check(str_contains($response['body'], 'mot de passe incorrect'), 'Retirer les espaces du mot de passe change les identifiants', $checks);
    $response = request($a, $baseUrl, 'POST', '/user/login', [
        'email' => $newEmailA,
        'password' => stripslashes($passwordA),
        'csrf_token' => $loginToken,
    ]);
    check(str_contains($response['body'], 'mot de passe incorrect'), 'Retirer un antislash du mot de passe change les identifiants', $checks);
    $response = request($a, $baseUrl, 'POST', '/user/login', [
        'email' => $newEmailA,
        'password' => $passwordA,
        'csrf_token' => $loginToken,
    ]);
    check($response['status'] === 302 && $response['location'] === '/user/show', 'Connexion avec nouvel email réussie', $checks);
    check(
        $sessionBeforeLogin !== null && sessionId($a) !== $sessionBeforeLogin,
        'Identifiant de session renouvelé à la connexion',
        $checks
    );

    $response = request($otherSessionA, $baseUrl, 'GET', '/user/login');
    $response = request($otherSessionA, $baseUrl, 'POST', '/user/login', [
        'email' => $newEmailA,
        'password' => $passwordA,
        'csrf_token' => csrf($response),
    ]);
    check($response['status'] === 302, 'Autre session du compte A prête pour tester l’invalidation', $checks);

    $response = request($a, $baseUrl, 'GET', '/user/show');
    $deleteToken = csrf($response);
    $response = request($a, $baseUrl, 'GET', '/user/delete');
    check($response['status'] === 405, 'Suppression par GET refusée', $checks);
    $response = request($a, $baseUrl, 'POST', '/user/delete', ['confirm_delete' => '1']);
    check($response['status'] === 403, 'Suppression sans CSRF refusée', $checks);
    $response = request($a, $baseUrl, 'POST', '/user/delete', ['csrf_token' => $deleteToken]);
    check($response['status'] === 422, 'Suppression sans confirmation refusée', $checks);
    check($users->read((int) $accountA['id']) !== null, 'Suppressions refusées ne retirent pas le compte', $checks);
    $response = request($a, $baseUrl, 'POST', '/user/delete', [
        'csrf_token' => $deleteToken,
        'confirm_delete' => '1',
        'id' => $accountB['id'],
        'user_id' => $accountB['id'],
    ]);
    check($response['status'] === 303 && $response['location'] === '/user/login', 'Suppression valide redirige vers la connexion', $checks);
    check($users->read((int) $accountA['id']) === null, 'Compte A réellement supprimé', $checks);
    check($users->read((int) $accountB['id']) !== null, 'Identifiant falsifié ne supprime pas le compte B', $checks);
    $response = request($a, $baseUrl, 'GET', '/user/show');
    check($response['status'] === 302, 'Session fermée après suppression', $checks);
    $response = request($otherSessionA, $baseUrl, 'GET', '/user/show');
    check($response['status'] === 302, 'Autre session du compte supprimé invalidée à la consultation', $checks);

    $response = request($b, $baseUrl, 'GET', '/user/show');
    check($response['status'] === 200 && str_contains($response['body'], $emailB), 'Compte B reste utilisable', $checks);
    $response = request($b, $baseUrl, 'POST', '/user/delete', [
        'csrf_token' => csrf($response),
        'confirm_delete' => '1',
    ]);
    check($response['status'] === 303 && $users->read((int) $accountB['id']) === null, 'Compte B fictif supprimé par son propre formulaire', $checks);
} catch (Throwable $error) {
    $failure = $error->getMessage();
} finally {
    if ($users instanceof Model\UserModel && $cleanupAllowed) {
        try {
            foreach ($testEmails as $email) {
                $remaining = $users->findByEmail($email);
                if ($remaining !== null) {
                    $users->delete((int) $remaining['id']);
                }
            }

            $afterCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
            if ($beforeCount !== $afterCount) {
                $failure = ($failure === null ? '' : $failure . ' ') . 'Nombre de comptes différent après nettoyage.';
            }
        } catch (Throwable $cleanupError) {
            $failure = ($failure === null ? '' : $failure . ' ') . 'Nettoyage des comptes fictifs à vérifier.';
        }
    }
}

echo json_encode([
    'success' => $failure === null,
    'checksPassed' => count($checks),
    'beforeCount' => $beforeCount,
    'afterCount' => $afterCount,
    'failure' => $failure,
    'checks' => $checks,
    'pending' => [
        'Fonctionnement sous un sous-dossier et sur le Mac de Mayssae.',
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . PHP_EOL;

exit($failure === null ? 0 : 1);
