<?php
declare(strict_types=1);

namespace App\Router;

/**
 * Abstracción orientada a objetos de una petición HTTP
 */
class Request
{
    private string $method;
    private string $path;
    private array $postParams;
    private array $queryParams;
    private array $server;
    private ?string $rawBody;
    private array $cookies;
    private ?array $parsedJson = null;

    /**
     * @param string $method Método HTTP (GET, POST, etc.)
     * @param string $path Ruta URL solicitada (ej: '/productos')
     * @param array $postParams Parámetros recibidos por POST
     * @param array $queryParams Parámetros recibidos por GET
     * @param array $server Variables $_SERVER
     * @param string|null $rawBody Cuerpo en bruto de la petición (php://input)
     * @param array $cookies Cookies recibidas
     */
    public function __construct(
        string $method = 'GET',
        string $path = '/',
        array $postParams = [],
        array $queryParams = [],
        array $server = [],
        ?string $rawBody = null,
        array $cookies = []
    ) {
        $this->method = strtoupper($method);
        $this->path = '/' . ltrim($path, '/');
        $this->postParams = $postParams;
        $this->queryParams = $queryParams;
        $this->server = $server;
        $this->rawBody = $rawBody;
        $this->cookies = $cookies;
    }

    /**
     * Construye una instancia a partir de las superglobales de PHP.
     */
    public static function fromGlobals(): self
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        // Soporte para spoofing de método (_method)
        if ($method === 'POST' && isset($_POST['_method'])) {
            $override = strtoupper((string)$_POST['_method']);
            if (in_array($override, ['PUT', 'DELETE', 'PATCH'], true)) {
                $method = $override;
            }
        }

        // Resolución de ruta
        if (!empty($_GET['url'])) {
            $path = '/' . ltrim((string)$_GET['url'], '/');
        } else {
            $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
            $parsedPath = parse_url($requestUri, PHP_URL_PATH);
            $path = is_string($parsedPath) ? $parsedPath : '/';

            // Ajustar subcarpetas si se ejecuta sin VirtualHost (en servidores Apache/IIS)
            if (php_sapi_name() !== 'cli-server') {
                $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
                $scriptDir = str_replace('\\', '/', dirname($scriptName));
                if ($scriptDir !== '/' && $scriptDir !== '.' && str_starts_with($path, $scriptDir)) {
                    $path = substr($path, strlen($scriptDir));
                }
            }
            $path = '/' . ltrim($path, '/');
        }

        $rawBody = file_get_contents('php://input');

        return new self(
            method: $method,
            path: $path === '' ? '/' : $path,
            postParams: $_POST,
            queryParams: $_GET,
            server: $_SERVER,
            rawBody: $rawBody !== false ? $rawBody : null,
            cookies: $_COOKIE
        );
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * Obtiene un parámetro de la consulta GET.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $this->queryParams[$key] ?? $default;
    }

    /**
     * Obtiene un parámetro del cuerpo POST (o JSON si aplica).
     */
    public function post(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->postParams)) {
            return $this->postParams[$key];
        }

        $json = $this->json();
        if (array_key_exists($key, $json)) {
            return $json[$key];
        }

        return $default;
    }

    /**
     * Obtiene un valor buscando en POST, JSON o GET.
     */
    public function input(string $key, mixed $default = null): mixed
    {
        $postVal = $this->post($key);
        if ($postVal !== null) {
            return $postVal;
        }

        return $this->get($key, $default);
    }

    /**
     * Retorna todos los parámetros combinados (POST + GET + JSON).
     */
    public function all(): array
    {
        return array_merge($this->queryParams, $this->postParams, $this->json());
    }

    /**
     * Parsea el cuerpo en bruto como un arreglo asociativo JSON.
     *
     * @return array<string, mixed>
     */
    public function json(): array
    {
        if ($this->parsedJson !== null) {
            return $this->parsedJson;
        }

        if (empty($this->rawBody)) {
            $this->parsedJson = [];
            return $this->parsedJson;
        }

        $decoded = json_decode($this->rawBody, true);
        $this->parsedJson = is_array($decoded) ? $decoded : [];

        return $this->parsedJson;
    }

    /**
     * Obtiene una cabecera de la petición por nombre (case-insensitive).
     */
    public function getHeader(string $name, ?string $default = null): ?string
    {
        $normalized = str_replace('-', '_', strtoupper($name));

        if (isset($this->server['HTTP_' . $normalized])) {
            return (string)$this->server['HTTP_' . $normalized];
        }

        if (isset($this->server[$normalized])) {
            return (string)$this->server[$normalized];
        }

        // Búsqueda insensible a mayúsculas en headers si existen
        foreach ($this->server as $key => $val) {
            if (str_starts_with($key, 'HTTP_')) {
                $clean = substr($key, 5);
                if ($clean === $normalized) {
                    return (string)$val;
                }
            }
        }

        return $default;
    }

    /**
     * Retorna todas las cabeceras HTTP recibidas.
     *
     * @return array<string, string>
     */
    public function getHeaders(): array
    {
        $headers = [];
        foreach ($this->server as $key => $val) {
            if (str_starts_with($key, 'HTTP_')) {
                $headerName = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
                $headers[$headerName] = (string)$val;
            } elseif (in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true)) {
                $headerName = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', $key))));
                $headers[$headerName] = (string)$val;
            }
        }
        return $headers;
    }

    /**
     * Determina si la petición espera una respuesta JSON o envía un Content-Type JSON.
     */
    public function isJson(): bool
    {
        $contentType = $this->getHeader('Content-Type') ?? '';
        $accept = $this->getHeader('Accept') ?? '';

        return str_contains($contentType, 'application/json') || str_contains($accept, 'application/json');
    }
}
