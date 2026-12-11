<?php

// Aide pour les tests de l'application web : lance un vrai serveur PHP local
// et lui envoie de vraies requêtes HTTP, comme le ferait un navigateur.

use App\Database\Database;

class Serveur
{
    private mixed $process;
    public string $sessions;

    // $env : variables d'environnement en plus, par exemple un mauvais port MySQL
    public function __construct(private int $port, array $env = [])
    {
        // Dossier de sessions à part, pour pouvoir regarder ce qu'il contient
        $this->sessions = sys_get_temp_dir() . '/helpdesk-sessions-' . $port;
        if (!is_dir($this->sessions)) {
            mkdir($this->sessions);
        }

        $null = ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'w'];
        $this->process = proc_open(
            [PHP_BINARY, '-d', 'session.save_path=' . $this->sessions, '-S', '127.0.0.1:' . $port, '-t', __DIR__ . '/../../public'],
            [1 => $null, 2 => $null],
            $pipes,
            null,
            $env + getenv()
        );
        register_shutdown_function($this->stop(...));

        // On attend que le serveur réponde, 5 secondes au maximum
        for ($i = 0; $i < 50; $i++) {
            if ($socket = @fsockopen('127.0.0.1', $port, $code, $message, 0.1)) {
                fclose($socket);
                return;
            }
            usleep(100_000);
        }

        throw new RuntimeException('Le serveur de test ne démarre pas sur le port ' . $port . '.');
    }

    public function url(string $path): string
    {
        return 'http://127.0.0.1:' . $this->port . '/' . $path;
    }

    private function stop(): void
    {
        proc_terminate($this->process);
        array_map('unlink', glob($this->sessions . '/sess_*'));
        @rmdir($this->sessions);
    }
}

// Réponse reçue du serveur
class Reponse
{
    public function __construct(
        public int $code,
        public string $location,
        public string $setCookie,
        public string $body
    ) {
    }
}

// Un navigateur a son propre cookie : en créer deux, c'est avoir deux visiteurs différents
class Navigateur
{
    public ?string $cookie = null;

    public function __construct(private Serveur $serveur)
    {
    }

    public function get(string $path): Reponse
    {
        return $this->send($path, []);
    }

    // Envoie un formulaire tel quel, sans ajouter le jeton CSRF
    public function postBrut(string $path, array $data): Reponse
    {
        return $this->send($path, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($data)]);
    }

    // Envoie un formulaire avec le jeton CSRF, comme un vrai utilisateur
    public function post(string $path, array $data): Reponse
    {
        return $this->postBrut($path, $data + ['csrf_token' => $this->jeton()]);
    }

    // Lit le jeton CSRF dans une page qui contient un formulaire
    public function jeton(): string
    {
        $page = $this->get('login.php');

        // Déjà connecté : la page de connexion renvoie vers la liste
        if ($page->code === 302) {
            $page = $this->get($page->location);
        }

        preg_match('/name="csrf_token" value="([0-9a-f]+)"/', $page->body, $found);

        return $found[1] ?? '';
    }

    public function connecter(string $email, string $password): Reponse
    {
        return $this->post('login.php', ['email' => $email, 'password' => $password]);
    }

    private function send(string $path, array $options): Reponse
    {
        $headers = '';
        $curl = curl_init($this->serveur->url($path));
        curl_setopt_array($curl, $options + [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_COOKIE         => $this->cookie === null ? '' : 'HELPDESK=' . $this->cookie,
            CURLOPT_HEADERFUNCTION => function ($curl, string $line) use (&$headers): int {
                $headers .= $line;
                return strlen($line);
            },
        ]);

        $body = (string) curl_exec($curl);
        $code = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        preg_match('/^Location: (.*?)\r?$/mi', $headers, $location);
        preg_match_all('/^Set-Cookie: (HELPDESK=.*?)\r?$/mi', $headers, $cookies);
        $setCookie = end($cookies[1]) ?: '';

        // Le serveur a donné un nouveau cookie, on le garde. Un cookie expiré est supprimé.
        if (preg_match('/^HELPDESK=([^;]+)/', $setCookie, $value)) {
            $this->cookie = $value[1] === 'deleted' ? null : $value[1];
        }

        return new Reponse($code, $location[1] ?? '', $setCookie, $body);
    }
}

// Comptes de test, effacés avec leurs tickets à la fin du script
const MOT_DE_PASSE = 'MotDePasseTest123!';

function effacerComptesDeTest(): void
{
    $pdo = Database::getConnection();
    $pdo->exec("DELETE FROM tickets WHERE user_id IN (SELECT id FROM users WHERE email LIKE 'test-web-%@example.com')");
    $pdo->exec("DELETE FROM users WHERE email LIKE 'test-web-%@example.com'");
}

/** @return int l'identifiant du compte test-web-<nom>@example.com */
function creerCompte(string $nom, string $role = 'user'): int
{
    $pdo = Database::getConnection();
    $statement = $pdo->prepare('
        INSERT INTO users (firstname, lastname, email, password, role, speciality)
        VALUES (:firstname, :lastname, :email, :password, :role, :speciality)
    ');
    $statement->execute([
        'firstname'  => ucfirst($nom),
        'lastname'   => 'Test',
        'email'      => 'test-web-' . $nom . '@example.com',
        'password'   => password_hash(MOT_DE_PASSE, PASSWORD_DEFAULT),
        'role'       => $role,
        'speciality' => $role === 'technician' ? 'Réseau' : null,
    ]);

    return (int) $pdo->lastInsertId();
}

// Remplit un titre et une description valides, sauf ce qui est précisé
function formulaireTicket(array $data = []): array
{
    return $data + ['title' => 'Ticket de test', 'description' => 'Une description assez longue.', 'priority' => 'normal'];
}

effacerComptesDeTest();
register_shutdown_function(effacerComptesDeTest(...));
