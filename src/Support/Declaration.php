<?php

namespace Innoboxrr\LarapackGenerator\Support;

use Innoboxrr\LarapackGenerator\Exceptions\MakerException;
use Innoboxrr\LarapackGenerator\Support\Import\Actions;
use Innoboxrr\LarapackGenerator\Support\Import\Endpoints;

/**
 * Lo que cada modelo declara sobre su propia forma, mientras se genera.
 *
 * Las herramientas reciben sólo el nombre del modelo, así que necesitan un
 * sitio del que leer qué acciones tiene, si es inmutable y qué columnas no
 * salen nunca. Lo rellenan el importador, desde el laraimport, y
 * `larapack:full-model`, desde sus opciones.
 *
 * Un modelo del que no se ha declarado nada tiene todas las acciones, no es
 * inmutable y no tiene secretos: es exactamente lo que se generaba antes.
 */
final class Declaration
{
    /**
     * Las condiciones de los stubs que no son una acción.
     *
     * `table_prefix` es la única que no mira al modelo sino al archivo entero:
     * dice si el laraimport declaró prefijo de tablas. Vive aquí porque es
     * donde los stubs preguntan, y porque esta lista es la que comprueba que
     * ningún stub use una condición que no existe.
     */
    public const FLAGS = ['immutable', 'secret', 'metas', 'authenticatable', 'table_prefix', 'declared_table', 'endpoint_writes', 'record_actions'];

    /**
     * @var array<string, array{actions: array<int, string>, immutable: bool, secret: array<int, string>, metas: bool, display: string, authenticatable: bool, endpoints: array<int, array<string, mixed>>, controller: bool, route_file: string|null}>
     */
    private static array $models = [];

    /**
     * @param  array<int, string>  $actions
     * @param  array<int, string>  $secret
     * @param  string  $display  La columna que nombra a un registro en pantalla.
     * @param  bool  $authenticatable  El modelo es un usuario que inicia sesión.
     * @param  array<int, array<string, mixed>>  $endpoints  Ya normalizados por Endpoints.
     * @param  bool  $controller  Es un `controllers[]`: endpoints sin modelo.
     * @param  string|null  $routeFile  Su `route_file`; null, el nombre en snake.
     */
    public static function set(string $model, array $actions, bool $immutable = false, array $secret = [], bool $metas = false, string $display = 'name', bool $authenticatable = false, array $endpoints = [], bool $controller = false, ?string $routeFile = null): void
    {
        self::$models[$model] = [
            'actions' => array_values(array_intersect(Actions::ALL, $actions)),
            'immutable' => $immutable,
            'secret' => array_values($secret),
            'metas' => $metas,
            'display' => $display,
            'authenticatable' => $authenticatable,
            'endpoints' => array_values($endpoints),
            'controller' => $controller,
            'route_file' => $routeFile,
        ];
    }

    /**
     * Desde un `controllers[]` ya normalizado: sin acciones CRUD, sin tabla y
     * sin nada de lo que cuelga de un modelo. Sólo sus endpoints.
     *
     * @param  array<string, mixed>  $controller
     */
    public static function fromController(array $controller): void
    {
        self::set($controller['name'], [], endpoints: $controller['endpoints'], controller: true, routeFile: $controller['route_file'] ?? null);
    }

    /**
     * `larapack:full-model --metas` sin laraimport: el resto de la forma se
     * queda como estuviera declarada.
     */
    public static function enableMetas(string $model): void
    {
        $declaration = self::of($model);
        $declaration['metas'] = true;

        self::$models[$model] = $declaration;
    }

    /**
     * `larapack:full-model` sin laraimport: los endpoints que ya guardaba el
     * manifiesto, sobre la forma que dieron las opciones del comando.
     *
     * @param  array<int, array<string, mixed>>  $endpoints  Tal como los anotó el importador.
     */
    public static function withEndpoints(string $model, array $endpoints): void
    {
        $declaration = self::of($model);
        $declaration['endpoints'] = array_values($endpoints);

        self::$models[$model] = $declaration;
    }

    /**
     * Desde un modelo del laraimport ya normalizado.
     *
     * @param  array<string, mixed>  $model
     */
    public static function fromModel(array $model): void
    {
        $secret = [];

        foreach ($model['props'] ?? [] as $prop) {
            if (! empty($prop['secret'])) {
                $secret[] = $prop['name'];
            }
        }

        self::set(
            $model['name'],
            $model['actions'] ?? Actions::resolve($model),
            ! empty($model['immutable']),
            $secret,
            ! empty($model['metas']),
            $model['display'] ?? 'name',
            ! empty($model['authenticatable']),
            $model['endpoints'] ?? []
        );
    }

    /**
     * Sin laraimport no se conocen las columnas: se nombra por `name`, como
     * siempre.
     *
     * @return array{actions: array<int, string>, immutable: bool, secret: array<int, string>, metas: bool, display: string, authenticatable: bool, endpoints: array<int, array<string, mixed>>, controller: bool, route_file: string|null}
     */
    public static function of(string $model): array
    {
        return self::$models[$model] ?? [
            'actions' => Actions::ALL,
            'immutable' => false,
            'secret' => [],
            'metas' => false,
            'display' => 'name',
            'authenticatable' => false,
            'endpoints' => [],
            'controller' => false,
            'route_file' => null,
        ];
    }

    public static function has(string $model, string $action): bool
    {
        return in_array($action, self::of($model)['actions'], true);
    }

    /**
     * Si una condición de stub se cumple para el modelo.
     *
     * Una condición desconocida es una errata en un stub, y se trata como
     * error y no como falso: un bloque que se cae en silencio es exactamente
     * el tipo de fallo que sólo aparece en producción.
     */
    public static function holds(string $model, string $condition): bool
    {
        $declaration = self::of($model);

        return match (true) {
            in_array($condition, Actions::ALL, true) => in_array($condition, $declaration['actions'], true),
            $condition === 'immutable' => $declaration['immutable'],
            $condition === 'secret' => $declaration['secret'] !== [],
            $condition === 'metas' => $declaration['metas'],
            $condition === 'authenticatable' => $declaration['authenticatable'],
            // No es del modelo sino del archivo entero, pero se resuelve aquí
            // porque es donde los stubs preguntan. Sin `table_prefix`, el bloque
            // desaparece y el modelo sale byte a byte como salía antes.
            $condition === 'table_prefix' => TablePrefix::get() !== '',
            // El modelo declara su tabla con `table` (9.4.0): el `$table` del
            // modelo lleva ésa, sin prefijo. Sin la clave, nada cambia.
            $condition === 'declared_table' => TablePrefix::explicit($model) !== null,
            // Las del módulo de interfaz. `endpoint_writes`: algún endpoint del
            // modelo cambia algo, y su función del contrato JS pregunta antes,
            // como borrar. `record_actions`: alguno sale en el menú de la ficha.
            $condition === 'endpoint_writes' => ! $declaration['controller']
                && array_filter($declaration['endpoints'], fn (array $endpoint): bool => $endpoint['method'] !== 'get') !== [],
            $condition === 'record_actions' => array_filter(
                $declaration['endpoints'],
                fn (array $endpoint): bool => ($endpoint['target'] ?? null) === 'record' && Endpoints::offersInterface($endpoint)
            ) !== [],
            default => throw new MakerException("Condición de stub desconocida: '{$condition}'."),
        };
    }

    /**
     * Si el modelo tiene la forma de siempre. Es lo que decide si hace falta
     * anotar algo en el manifiesto.
     */
    public static function isDefault(string $model): bool
    {
        $declaration = self::of($model);

        return Actions::isAll($declaration['actions'])
            && ! $declaration['immutable']
            && $declaration['secret'] === []
            && ! $declaration['authenticatable']
            && $declaration['endpoints'] === []
            && ! $declaration['controller'];
    }

    /**
     * Lo que hay que anotar en el manifiesto: sólo lo que se aparta de la forma
     * de siempre.
     *
     * Un modelo con todas las acciones no anota nada, así que el manifiesto de
     * un proyecto que no usa las claves nuevas sale idéntico al de antes, y
     * uno antiguo se sigue leyendo bien: la ausencia significa todas.
     *
     * @return array<string, mixed>
     */
    public static function toManifest(string $model): array
    {
        $declaration = self::of($model);
        $entry = [];

        if (! Actions::isAll($declaration['actions'])) {
            $entry['actions'] = $declaration['actions'];
        }

        if ($declaration['immutable']) {
            $entry['immutable'] = true;
        }

        if ($declaration['secret'] !== []) {
            $entry['secret'] = $declaration['secret'];
        }

        if ($declaration['authenticatable']) {
            $entry['authenticatable'] = true;
        }

        // verify no recibe el laraimport: sin esto no sabría qué endpoints
        // existen por declaración y cuáles escribió alguien a mano.
        if ($declaration['endpoints'] !== []) {
            $entry['endpoints'] = $declaration['endpoints'];
        }

        if ($declaration['controller']) {
            $entry['controller'] = true;
        }

        if ($declaration['route_file'] !== null) {
            $entry['route_file'] = $declaration['route_file'];
        }

        return $entry;
    }

    public static function reset(): void
    {
        self::$models = [];
    }
}
