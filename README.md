# LaraPack

`innoboxrr/larapack-generator` genera y mantiene la arquitectura de APIs Laravel
—y su interfaz en Vue o React— a partir de un archivo declarativo,
`laraimport.json`.

No es un andamiador que arranca un proyecto y desaparece. Es la **autoridad
arquitectónica** del ecosistema innoboxrr: define cómo se estructura un paquete
o una aplicación, lo genera siempre igual y comprueba que siga siendo así.

¿Vas a cambiar el generador? Cómo está hecho, en [ARCHITECTURE](ARCHITECTURE.md); cómo se prueba y se publica, en [CONTRIBUTING](CONTRIBUTING.md).

## Por dónde empezar

Este documento es largo porque es la referencia. Según a qué vengas:

| Quieres… | Lee |
|---|---|
| Entender qué es y si te sirve | [Por qué existe](#por-qué-existe) |
| Crear un paquete nuevo | [Instalación](#instalación) y [Un paquete desde cero](#un-paquete-desde-cero) |
| Añadir un modelo o un endpoint a un paquete que ya usa LaraPack | [Ampliar un paquete que ya usa LaraPack](#ampliar-un-paquete-que-ya-usa-larapack) y [El contrato](#el-contrato-laraimportjson) |
| Saber dónde escribir tu código | [Dónde va tu código](#dónde-va-tu-código) |
| Trabajar con un agente de IA sin que la arquitectura se degrade | [Trabajar con agentes de IA](#trabajar-con-agentes-de-ia) |
| Arreglar un proyecto que ya existe y se desvió, viene de una versión vieja o nunca tuvo contrato | [Realinear un proyecto existente](#realinear-un-proyecto-existente) |
| Comprobar que el proyecto cumple, y que lo siga haciendo | [Verificar la arquitectura](#verificar-la-arquitectura) |
| Subir de versión de LaraPack | [Guía de actualización](#guía-de-actualización) |
| Buscar un comando | [Referencia de comandos](#referencia-de-comandos) |
| Cambiar el generador | [ARCHITECTURE](ARCHITECTURE.md) y [CONTRIBUTING](CONTRIBUTING.md) |

## Índice

1. [Por qué existe](#por-qué-existe)
2. [Requisitos](#requisitos)
3. [Instalación](#instalación)
4. [Cómo se desarrolla con LaraPack](#cómo-se-desarrolla-con-larapack)
   - [El reparto del trabajo](#el-reparto-del-trabajo) · [Un paquete desde cero](#un-paquete-desde-cero) · [Ampliar un paquete que ya usa LaraPack](#ampliar-un-paquete-que-ya-usa-larapack) · [Publicar una versión](#publicar-una-versión) · [Convenciones](#convenciones)
5. [Trabajar con agentes de IA](#trabajar-con-agentes-de-ia)
   - [Lo esencial, en diez líneas](#lo-esencial-en-diez-líneas) · [Preparar el proyecto](#preparar-el-proyecto) · [La guardia](#la-guardia-que-el-agente-no-pierda-la-guía) · [El ciclo que sigue el agente](#el-ciclo-que-sigue-el-agente) · [Cómo pedirle las cosas](#cómo-pedirle-las-cosas) · [Qué revisa una persona](#qué-revisa-una-persona) · [Lo que no se delega](#lo-que-no-se-delega)
6. [El contrato: laraimport.json](#el-contrato-laraimportjson)
   - [Lo mínimo](#lo-mínimo) · [Las claves ajenas](#las-claves-ajenas-restrict-por-omisión) · [`table_prefix`](#table_prefix-varios-paquetes-en-una-sola-base-de-datos) · [Las claves que más se usan](#las-claves-que-más-se-usan) · [Un modelo completo](#un-modelo-completo) · [Metas y payload](#metas-y-payload) · [Endpoints que no son CRUD](#endpoints-que-no-son-crud-endpoints-y-controllers) · [El usuario que inicia sesión](#el-usuario-que-inicia-sesión)
7. [Qué se genera y dónde va tu código](#qué-se-genera-y-dónde-va-tu-código)
   - [Dónde va tu código](#dónde-va-tu-código) · [Lo que prueban los tests generados](#lo-que-prueban-los-tests-generados) · [Qué no se toca](#qué-no-se-toca)
8. [Regenerar sin destruir](#regenerar-sin-destruir)
9. [Realinear un proyecto existente](#realinear-un-proyecto-existente)
10. [Verificar la arquitectura](#verificar-la-arquitectura)
11. [La interfaz: Vue y React](#la-interfaz-vue-y-react)
12. [Montar un paquete en una aplicación](#montar-un-paquete-en-una-aplicación)
13. [La línea base y la publicación](#la-línea-base-y-la-publicación)
14. [Guía de actualización](#guía-de-actualización)
15. [Referencia de comandos](#referencia-de-comandos)
16. [Código generado (Laravel 13)](#código-generado-laravel-13)
17. [Apoya nuestro trabajo](#apoya-nuestro-trabajo)

---

## Por qué existe

El problema de construir muchos modelos —a mano o con una IA— no es escribir
código rápido. Es la **deriva**: cada modelo sale un poco distinto del anterior,
y a los treinta modelos la aplicación ya no tiene una arquitectura, tiene
treinta.

LaraPack invierte esa dinámica. Se escribe un JSON pequeño y verificable, y las
~58 piezas de cada modelo —migración, modelo, filtros, controlador, requests,
política, recurso, eventos, exportación, rutas, tests, y la interfaz en Vue o
React— salen idénticas siempre. Encima de eso hay tres comprobaciones con código
de salida:

| Comando | Qué comprueba |
|---|---|
| `larapack:validate` | Que el `laraimport.json` es válido y coherente, antes de generar nada. |
| `larapack:verify` | Que lo generado sigue diciendo lo mismo que el contrato. |
| `larapack:audit` | Que el paquete cumple la línea base del ecosistema: versiones, tests y publicación. |

La regla que se desprende de todo esto guía el resto del documento:

> **La arquitectura se declara, no se escribe.** Lo que sí se escribe a mano es
> la lógica de negocio, y sólo en los huecos que el generador deja para eso.

---

## Requisitos

| Requisito | Versión |
| --------- | ------- |
| PHP | ^8.3 |
| Laravel | ^13.0 |
| Symfony Console | ^7.4 \|\| ^8.0 |
| PHPUnit (dev) | ^12.0 \|\| ^13.0 |
| Orchestra Testbench (dev) | ^11.0 |

- La lógica principal vive en `src/` en un paquete y en `app/` en una aplicación
  Laravel.
- Lo generado no depende de `App\Models\User`: las políticas reciben el usuario
  de la aplicación sea cual sea su clase. Lo que sí espera de la aplicación está
  en [Montar un paquete en una aplicación](#montar-un-paquete-en-una-aplicación).
- La exportación usa el disco de `export_disk` en la configuración del paquete
  (en una aplicación, `config/larapack.php`); por defecto `local`, que tiene
  cualquier aplicación.
- Si el usuario de la aplicación define `isAdmin()`, las políticas dejan pasar al
  administrador; si no lo define, deciden sus métodos. Sin sistema de roles, un
  mínimo:

```php
public function isAdmin(): bool
{
    return $this->id === 1;
}
```

---

## Instalación

```
composer require innoboxrr/larapack-generator
```

Los comandos viven en el espacio `larapack:` y se ejecutan de dos formas:

```
php artisan larapack:full-model Post            # dentro de una aplicación Laravel
php vendor/bin/builder larapack:full-model Post # binario, también fuera de Laravel
```

El binario mantiene los nombres antiguos (`make:*`, `json:importer`) como alias.
En Artisan no se registran porque `make:model`, `make:policy`, `make:factory` y
`make:observer` son comandos del propio Laravel.

Casi todos aceptan `--root=<ruta>` para decir sobre qué proyecto se trabaja; no
lo tienen `larapack:new` (recibe el directorio como argumento),
`larapack:schema` ni `larapack:audit` (recibe la ruta como argumento). Sin esa
opción la raíz sale del directorio de trabajo: subiendo desde él, el primer
directorio con un `laraimport.json`, un `.larapack/manifest.json` o un
`composer.json` que requiere `innoboxrr/larapack-generator`; si no hay ninguno,
el de siempre, subiendo desde el paquete hasta un `vendor/autoload.php`. Si lo
que queda es el propio generador sin manifiesto —el `builder` de un clon, o un
`vendor/bin/builder` que lleva a uno por un repositorio `path` con enlace
simbólico, ejecutados fuera de un proyecto—, el comando falla y lo dice, con o
sin `--root`: antes `verify` medía el generador y salía en verde (9.3.1). Los
generadores aceptan además `--force` y
`--dry-run`. `--format=json` lo aceptan todos salvo `larapack:schema` (que ya
emite JSON), `larapack:skill`, `larapack:guard` (que es un hook) y
`larapack:remove-full-model`.

---

## Cómo se desarrolla con LaraPack

### El reparto del trabajo

| Qué | Quién lo decide o lo escribe | Dónde |
|---|---|---|
| La forma del dominio: modelos, columnas, relaciones, qué acciones tiene cada tabla | Una persona, o una IA con revisión de una persona | `laraimport.json` |
| La estructura: las ~58 piezas de cada modelo | El generador | Todo lo generado |
| La lógica de negocio, la autorización, la visibilidad | Una persona o una IA | Los [huecos](#dónde-va-tu-código) |
| Que todo siga cuadrando | Las herramientas y la CI | `validate`, `verify`, `audit`, tests |
| Qué se publica y cuándo | Una persona | `VERSION` y `CHANGELOG.md` |

El `laraimport.json` es la decisión de arquitectura. Por eso es lo primero que se
revisa en un cambio: si el JSON está bien, lo generado está bien por
construcción.

### Un paquete desde cero

```
# 1. Crear el paquete. Deja composer.json con la línea base, proveedores,
#    configuración, phpunit.xml.dist, los workflows, VERSION y la guía para agentes.
#    `vendor/bin/builder` sale de un proyecto que ya tenga LaraPack instalado (una
#    aplicación, otro paquete) o de un clon de este repositorio con composer install.
php vendor/bin/builder larapack:new acme/catalogo packages/catalogo
cd packages/catalogo
composer install          # LaraPack queda en require-dev del paquete nuevo

# 2. Declarar el dominio. Primero se lee el esquema; no se adivina.
php vendor/bin/builder larapack:schema
#    ... escribir laraimport.json ...

# 3. Validar. Si falla, se corrige el JSON, nunca el código.
php vendor/bin/builder larapack:validate --vue

# 4. Mirar qué se va a tocar y generar.
php vendor/bin/builder larapack:import --vue --dry-run
php vendor/bin/builder larapack:import --vue

# 5. Escribir la lógica de negocio en los huecos (ver «Dónde va tu código»).

# 6. Comprobar.
php vendor/bin/builder larapack:verify
vendor/bin/phpunit
php vendor/bin/builder larapack:audit
```

`larapack:new` no sobrescribe nada y no trabaja sobre un directorio que ya tenga
`composer.json`. `--dry-run` dice exactamente lo que crearía.

### Ampliar un paquete que ya usa LaraPack

Añadir un modelo, una columna, una relación o una regla es el flujo normal, no
una excepción:

1. Edita `laraimport.json`.
2. `larapack:validate`.
3. `larapack:import --dry-run` para ver qué cambia.
4. `larapack:import --force`. Regenera lo que no has editado y **conserva lo que
   sí**, avisándote.
5. Revisa lo que el paso anterior dijo que conservó: esos archivos no recibieron
   el cambio y hay que llevarlo a mano.
6. `larapack:verify` y los tests.

Dos avisos:

- **Una tabla que ya existe no se altera regenerando su migración de creación.**
  Al reimportar, las columnas que cambian en el JSON van a una migración de
  alteración nueva, `<fecha>_alter_<tabla>_table.php`, y basta con `php artisan
  migrate` (ver [Regenerar sin destruir](#regenerar-sin-destruir)).
- **Si falta un endpoint o una pieza, falta en el JSON o en el generador**, no en
  el archivo generado. Escribirlo a mano es exactamente la deriva que
  `larapack:verify` señala.

### Tablas que no se administran desde un formulario

Una bitácora sólo se agrega, un catálogo sólo se lee, una concesión se otorga y
se revoca pero no se edita. No se generan todas las acciones para borrar después
lo que sobra: se declara con `routes`, `immutable` y `secret` (ver
[el contrato](#tablas-que-no-se-administran-desde-un-formulario-1)). Lo borrado
a mano queda marcado como editado para siempre, y el contrato deja de describir
el código.

### Publicar una versión

Los paquetes del ecosistema se publican desde el archivo `VERSION`:

1. Sube `VERSION` (semver) y describe el cambio en `CHANGELOG.md`, explicando el
   porqué y lo que tiene que hacer quien actualice.
2. Empuja a `main` o `master`.
3. `tests.yml` corre la suite y `larapack:audit`. Si pasa, `release.yml` crea el
   tag a partir de `VERSION`. Un push con un test roto no publica nada, y un tag
   que ya existe no se vuelve a crear.

Detalles en [La línea base y la publicación](#la-línea-base-y-la-publicación).

### Convenciones

- **`.larapack/manifest.json` se versiona.** Sin él el generador no distingue tu
  código del suyo y se vuelve conservador con todo.
- **Commits pequeños, uno por cambio conceptual**, con un mensaje que explique el
  porqué. Un cambio del JSON y su regeneración van juntos; la lógica de negocio
  que se escribe después, en otro.
- **Los módulos Vue y React comparten `models/<entidad>/index.js`.** Editarlo en
  uno solo los separa.
- **Ningún archivo generado lleva clases de un framework CSS** (`uk-*`, `fa-*`,
  Tailwind). El aspecto sale del tema.

---

## Trabajar con agentes de IA

LaraPack está pensado para trabajar con un agente —Claude Code, Codex u otro—
sin que la arquitectura se degrade. El reparto es simple: **el agente escribe el
contrato y la lógica de negocio; el generador escribe la estructura; las
herramientas comprueban el trabajo de los dos; una persona decide el dominio y
revisa.**

### Lo esencial, en diez líneas

1. `larapack:skill` deja en el proyecto las instrucciones que lee el agente
   (el skill y el bloque de `AGENTS.md`); con `--hooks`, además, la guardia.
2. El agente **no escribe** controladores, requests ni migraciones: escribe
   `laraimport.json` y la lógica en los huecos ([dónde va tu código](#dónde-va-tu-código)).
3. Cada comando da `--format=json` y un código de salida: el agente itera
   solo con `larapack:validate`, `larapack:import` y `larapack:verify`.
4. El ciclo de siempre está [abajo](#el-ciclo-que-sigue-el-agente).
5. Si el proyecto ya existe y se desvió, el agente **no lo arregla a mano**:
   lo realinea. Su entrada es `larapack:realign status`, y su guía,
   [docs/realign/README.md](docs/realign/README.md#inicio-rápido-para-un-agente).
6. El agente **nunca decide ni aprueba** por el dueño del proyecto: ni
   `#[HandRolled]`, ni `larapack:hand-rolled approve`, ni
   `larapack:realign decide` o `accept-untested`
   ([por qué no puede](docs/realign/exceptions.md#por-qué-un-agente-no-puede-aprobar)).
7. Cuando algo es del dueño, el agente se lo prepara en un documento
   (`larapack:realign brief`) y sigue con lo demás
   ([docs/realign/owner.md](docs/realign/owner.md)).
8. Una tarea está terminada con `larapack:validate` y `larapack:verify` en
   verde y la suite pasando; un realineamiento, con `larapack:realign done`
   en 0.
9. La guardia y la rama protegida hacen que saltarse lo anterior se vea
   ([la guardia](#la-guardia-que-el-agente-no-pierda-la-guía),
   [verificar](#verificar-la-arquitectura)).
10. Una persona revisa el diff del contrato, la autorización y cada excepción
    ([qué revisa una persona](#qué-revisa-una-persona)).

### Por qué funciona

Un agente que escribe Laravel a mano produce código plausible y distinto cada
vez. Con LaraPack el agente no escribe controladores, requests ni migraciones:
escribe un JSON que `larapack:validate` acepta o rechaza con un mensaje concreto,
genera, y comprueba su propio trabajo con `larapack:verify`. Los tres comandos
devuelven `--format=json` y un código de salida distinto de cero cuando algo
falla, así que el agente puede iterar solo, sin preguntar y sin raspar texto.
Con `--format=json` la salida es un único documento JSON y nada más, también
cuando algo falla: `ok` dice si salió bien y, si el comando ni siquiera pudo
ejecutarse (un argumento que falta, una raíz que no existe), `error` dice por
qué.

### Preparar el proyecto

Las instrucciones para el agente viven en `skill/SKILL.md`, dentro de LaraPack, y
se instalan en el proyecto:

```
php vendor/bin/builder larapack:skill                  # skill + bloque en AGENTS.md
php vendor/bin/builder larapack:skill --hooks          # además, la guardia: Claude Code y el hook de git
php vendor/bin/builder larapack:skill --agents=all     # y la de Cursor, Codex, Gemini CLI, Copilot y Windsurf
php vendor/bin/builder larapack:guard --doctor         # qué capas tiene el proyecto y cuáles faltan
php vendor/bin/builder larapack:skill --no-agents      # sólo la skill
php vendor/bin/builder larapack:skill --print          # por salida estándar
```

- **Claude Code** carga la skill de `.claude/skills/larapack/SKILL.md` sola
  cuando la tarea toca modelos, endpoints, formularios o vistas.
- **Codex y otros agentes** leen `AGENTS.md`. `larapack:skill` escribe en él un
  bloque corto con la regla y la ruta de la skill, entre
  `<!-- LARAPACK:BEGIN -->` y `<!-- LARAPACK:END -->`. Lo crea si no existe, lo
  añade al final si no tiene marcadores y, si los tiene, sólo reescribe lo de
  dentro: las reglas propias del proyecto van fuera. No necesita `--force`.
- **Si el agente sólo lee `AGENTS.md` y quieres ahí la skill entera**,
  `--path=AGENTS.md` la instala en ese archivo y entonces no añade el bloque, que
  la repetiría. El archivo pasa a ser del paquete: las reglas del proyecto van
  en otro.
- **Tras actualizar LaraPack**, reinstala la skill con `--force`: las
  instrucciones viajan con la versión del generador. Sin `--force` no se pisa un
  destino que se haya ampliado con reglas del proyecto.

Un paquete creado con `larapack:new` ya trae el bloque y los hooks. Un paquete
dentro de `vendor/` no lo lee nadie; de ahí la copia.

### La guardia: que el agente no pierda la guía

Una regla escrita se cumple mientras el agente la recuerda, y a mitad de una
sesión larga deja de recordarla. `larapack:skill --hooks` la convierte en hooks
de Claude Code, fusionados en `.claude/settings.json` sin duplicar ni tocar los
demás:

- **Tras cada `Write` o `Edit`** → `larapack:guard`. Si el archivo es un
  controlador, una request, una ruta, una política, una migración o algo
  generado que no es un hueco, le pasa las comprobaciones de `larapack:verify`.
  Si hay **errores en ese archivo** sale con 2, y Claude Code le devuelve al
  modelo el motivo y la regla con el archivo todavía delante. A un controlador
  escrito a mano le recuerda el patrón aunque no falle. Los avisos no bloquean.
- **Al terminar el turno** → `larapack:guard --stop`. Verifica el proyecto y
  retiene sólo por los errores de lo que tocó la sesión —lo que pasó por la
  guardia y lo que git ve sin confirmar—; lo demás lo dice sin bloquear, para
  que una consola no quede retenida por lo que otra dejó a medias.
- **Antes de cada `Write`, `Edit` o `Bash`** → `larapack:guard --pre`. Impide
  que el agente apruebe una excepción `#[HandRolled]`: editar
  `.larapack/hand-rolled.lock` (con cualquier forma de la ruta), escribirlo desde
  Bash (`>`, `tee`, `cp`, `mv`, `sed -i`, `dd`, `php -r`…) o correr
  `larapack:hand-rolled approve` o `revoke` (también por alias, abreviatura
  —`:h` incluida—, con la palabra partida por comillas o por una continuación
  de línea, o dentro de `bash -c`). Impide también saltarse el hook de git:
  `git commit --no-verify` (o `-n`, también en un grupo como `-anm`), `git push`
  o `git merge --no-verify`, y cambiar `core.hooksPath` (`git config`,
  `git -c`). Lee la orden como la shell, sin ejecutarla, y la shell sólo arranca
  PHP si la entrada contiene `approve`, `revoke`, `hand-rolled`, `no-veri`,
  `commit` o `hooksPath`, también sin comillas ni barras. Un hook PreToolUse
  escrito por la 9.2 se pone al día al reinstalar con `--hooks`. No es
  infranqueable: la barrera real es la revisión del dueño en la rama protegida.

La guardia nunca se bloquea a sí misma: una entrada vacía o rota, un archivo de
`vendor/` o fuera de un proyecto salen con 0, y mientras no exista `vendor/` el
hook no hace nada. Lo que cita del proyecto —rutas, mensajes, también el de una
excepción si la guardia falla— sale en una línea, con los caracteres de control y
de formato como `\u{XXXX}`: un nombre de archivo no puede añadir líneas a lo que
lee el modelo. El registro de la sesión va a `<tmp>/larapack-guard-<uid>`,
privado del usuario; si no es del usuario, otros pueden escribirlo o es un
enlace, o PHP no tiene `ext-posix` fuera de Windows, la guardia sigue sin
registro y el hook de fin de turno se apoya en git. `larapack:skill` no escribe
`.claude/settings.json`, `AGENTS.md` ni el skill a través de un enlace simbólico
que saque del proyecto. El comando usa `$CLAUDE_PROJECT_DIR`, que necesita un shell
que expanda variables (en Windows, Git Bash).

**Actívala con `verify` limpio.** En un proyecto con errores previos, cada
edición de esos archivos retendría al agente por algo que no causó. Primero
`larapack:verify` en verde, después `--hooks`.

### Otros agentes, y el hook de git que no depende de ninguno

Los hooks de Claude Code sólo los ejecuta Claude Code. Para que la guardia no
dependa de con qué agente se trabaja, va por capas, y cada una llama al mismo
`larapack:guard`:

1. **El hook de git**, para todos. `larapack:skill --hooks` escribe
   `.githooks/pre-commit` y `.githooks/pre-push` (versionados) y pone
   `git config core.hooksPath .githooks`. Git los ejecuta sea quien sea quien
   comitea, con su shell (en Windows, la de Git for Windows), y corren
   `larapack:guard --git=pre-commit|pre-push` sobre **lo que se va a comitear o a
   empujar**: de esos archivos, lo que es arquitectura, con las comprobaciones de
   `verify`. Frenan un controlador con lógica, lo generado que se desvía y una
   excepción `#[HandRolled]` sin aprobar (lo que `verify --strict` rechazaría). Si
   no hay nada que mirar ni siquiera corre el Verifier. Un archivo vigilado
   preparado a medias (`git add -p`) no se da por bueno: la guardia lee el
   disco y no podría comprobar lo que se comitea. Un cambio en
   `.larapack/hand-rolled.lock` lo tiene que confirmar una persona escribiendo
   «apruebo» en su terminal; un agente no tiene terminal en la que hacerlo, y el
   commit no entra. El `pre-push` mira los commits que todavía no tiene ningún
   remoto: frena lo que se comiteó saltándose el hook.
2. **Los hooks de cada agente**, donde el agente los tiene de verdad.
   `larapack:skill --agents=cursor,codex,gemini,copilot,windsurf` (o `all`)
   escribe sus hooks y sus reglas, fusionando sin pisar lo del proyecto. La
   misma decisión en el idioma de cada uno (`larapack:guard --agent=…`): antes
   de la herramienta impide aprobar una excepción y saltarse el hook de git
   (`--no-verify`, `-n`, `core.hooksPath`); después de editar devuelve el motivo
   por el canal que llega al modelo; al terminar el turno, donde se puede, lo
   hace seguir.
3. **La CI y la rama protegida** (`larapack:ci`), lo único que no depende de la
   máquina de nadie. Es la barrera: lo demás llega antes, pero se puede quitar.

| Agente | Hook en vivo | Reglas que lee | Qué lo frena |
|---|---|---|---|
| Claude Code | `.claude/settings.json`: PreToolUse, PostToolUse, Stop | `.claude/skills/larapack/SKILL.md`, `AGENTS.md` | hook en vivo + git + CI |
| Cursor | `.cursor/hooks.json`: preToolUse (niega), postToolUse (`additional_context`), stop (`followup_message`) | `.cursor/rules/larapack.mdc` | hook en vivo + git + CI |
| Codex CLI | `.codex/hooks.json`: PreToolUse, PostToolUse (también los parches de `apply_patch`), Stop | `AGENTS.md` | hook en vivo + git + CI |
| Gemini CLI | `.gemini/settings.json`: BeforeTool, AfterTool, AfterAgent | `GEMINI.md` | hook en vivo + git + CI |
| GitHub Copilot (CLI y agente en la nube) | `.github/hooks/larapack.json`: preToolUse (`permissionDecision`), postToolUse (`additionalContext`), agentStop (`decision: block`) | `.github/copilot-instructions.md` | hook en vivo + git + CI |
| Windsurf | `.windsurf/hooks.json`: pre_write_code y pre_run_command (bloquean), post_write_code (sólo avisa a la persona) | `.windsurf/rules/larapack.md` | antes de escribir y de cada orden + git + CI; lo que ya escribió, sólo git y CI |
| Aider | no tiene | `AGENTS.md` si se lo pasas | git **sólo con `git-commit-verify: true`** en `.aider.conf.yml` (por defecto comitea con `--no-verify`) + CI |
| Cualquier otro | — | `AGENTS.md` | git + CI |

`larapack:guard --doctor` dice, para el proyecto, qué capas están y cuáles
faltan, con la orden de cada una; con `--format=json`, lo mismo para un script.
Sale con 1 si falta una de las dos que no dependen del agente: el hook de git
activo o un workflow que corra `verify --strict`. La protección de la rama no
se ve desde el disco: lo dice, y `larapack:ci` imprime la orden.

Lo que no cierra, dicho claro:

- **`core.hooksPath` es de cada clon.** Los scripts viajan con el repositorio;
  activarlos no. Un clon nuevo corre `git config core.hooksPath .githooks` (o
  `larapack:skill --hooks`), y `--doctor` lo detecta si falta. Si el proyecto ya
  usa otro `core.hooksPath` (husky) o tiene hooks propios en `.git/hooks`, no se
  cambia nada: se dice qué línea añadir para encadenar.
- **La guardia no protege su propia instalación.** Un agente puede reescribir
  `.githooks/pre-commit` (un `exit 0` basta), `.claude/settings.json` o
  `.git/config`, o sacar los commits desde otro clon sin hooks; la guardia lee
  órdenes de shell, y una ruta armada con una variable o un script propio no
  se ve. `--doctor` detecta un hook que ya no llama a LaraPack, y con
  `larapack:ci --owner` los hooks versionados (`/.githooks/`) son del dueño en
  CODEOWNERS: el cambio se ve en el PR. Nada local lo impide.
- **El `pre-push` sólo comprueba la rama que tienes en el árbol.** Empujar
  otra rama sale con un aviso; lo que llega a la rama protegida lo frena la CI.
- **Un hook de git se salta con `--no-verify`.** Los hooks de los agentes que
  los tienen lo impiden, y el `pre-push` frena lo que se comiteó así, pero un
  agente sin hooks o una persona pueden hacerlo. Por eso la CI.
- **La confirmación del candado es un control, no una prueba de identidad.** Un
  agente con una terminal interactiva podría escribir «apruebo». La barrera es
  la revisión del dueño (CODEOWNERS) en la rama protegida.
- **Los hooks de los otros agentes son POSIX sh**, como los de Claude Code. En
  Windows funcionan si el agente los ejecuta con Git Bash; con PowerShell o cmd,
  no (Copilot no tiene escrita su variante `powershell`). El hook de git sí
  funciona en Windows: lo ejecuta la shell de Git for Windows.
- **Hay que aceptarlos en el agente.** Codex sólo carga los hooks de un proyecto
  de confianza y pide revisarlos en `/hooks`; Gemini CLI avisa antes de ejecutar
  un hook de proyecto nuevo o cambiado. `--doctor` ve que están escritos, no que
  el agente los haya aceptado.
- **Cursor y Windsurf se implementaron por la documentación de terceros.** Las
  de Codex (sus esquemas), Gemini CLI y Copilot se leyeron de sus repositorios
  oficiales; las páginas de Cursor y de Windsurf no fueron accesibles al
  escribir esto, y sus adaptadores siguen los campos que documentan paquetes y
  guías que integran esos hooks. Las pruebas simulan la entrada de cada agente
  y ejecutan el comando escrito con bash; no corren los agentes de verdad.
- **Cursor ejecuta también los hooks de `.claude/settings.json`**, con su
  entrada. La guardia la reconoce (antes, el de antes de la herramienta no veía
  la orden y dejaba pasar todo) y, si el proyecto tiene además los de Cursor,
  calla para no repetir.

### El ciclo que sigue el agente

```
0. larapack:new vendor/paquete         sólo si el paquete aún no existe
1. larapack:schema                     descubre el contrato, no lo adivina
2. escribe o edita laraimport.json
3. larapack:validate --format=json     falla → corrige el JSON, no el código
4. larapack:import --dry-run           mira qué va a tocar
5. larapack:import [--vue] [--react]   genera
6. rellena los huecos                  aquí sí escribe código
7. larapack:verify --format=json       falla → algo se salió del contrato
8. vendor/bin/phpunit                  el comportamiento
```

La skill le explica además el mapa de lo que se genera, **dónde va la lógica de
negocio**, qué no debe tocar y los errores frecuentes.

Ese es el ciclo de un proyecto que cumple. En uno que **ya existe y se
desvió** el agente no empieza por ahí: empieza por `larapack:realign status` y
sigue el ciclo del realineamiento, que le da cada paso con sus instrucciones y
le dice qué es del dueño ([Realinear un proyecto existente](#realinear-un-proyecto-existente)).

### Varias consolas a la vez

Diez o veinte agentes sobre el mismo proyecto, cada uno en su rama o en su
worktree, que luego se integran. Lo generado sale del contrato, así que dos
ramas no fusionan lo generado: fusionan **el contrato** y vuelven a generar.

- **Cada consola**, antes de empujar: su rama, el ciclo de arriba entero
  (`import --force` después de cada cambio del `laraimport.json`: si no, es el
  error `contract-outdated`), `verify --strict` y las pruebas. No resuelve a
  mano un conflicto en `laraimport.json` ni en `.larapack/manifest.json`, y
  declara un endpoint antes que escribirlo a mano: lo declarado se fusiona por
  nombre.
- **Quien integra**, de una rama en una:

  ```
  git merge --no-ff --no-commit <rama>     # con conflictos o sin ellos
  php artisan larapack:reconcile           # --dry-run dice lo que haría
  php artisan larapack:verify --strict
  git add -A && git commit
  ```

  `larapack:reconcile` fusiona el laraimport por nombres (modelos, columnas,
  endpoints), recompone el manifiesto de las dos ramas, retira la migración
  repetida que trae la rama que entra y vuelve a importar. Lo que no es suyo
  decidir —el mismo endpoint declarado distinto en dos ramas, dos consolas en
  el mismo hueco— lo deja nombrado y sale con error.
- **La CI** (`larapack:ci`) corre `verify --strict` sobre la fusión del pull
  request, `larapack:reconcile --check` y, si el proyecto usa Pint,
  `pint --test`.

La guía completa —qué se midió, qué hace cada paso, qué grados de libertad
quedan entre consolas y qué no se puede garantizar desde el paquete— está en
[docs/swarm.md](docs/swarm.md).

### Cómo pedirle las cosas

Pide **dominio y comportamiento**, no archivos:

| En lugar de | Pide |
|---|---|
| «Crea el controlador y la migración de proveedores» | «Añade proveedores: nombre, email único y teléfono opcional. Un producto pertenece a un proveedor. Genera la API y el módulo Vue.» |
| «Quita las rutas de editar y borrar de la bitácora» | «La bitácora de cambios de precio sólo se agrega y se consulta; nadie la modifica.» (espera `immutable` y `routes`) |
| «Oculta el token en el Resource» | «El token de las credenciales se guarda pero nunca sale por la API.» (espera `secret`) |
| «Arregla el formulario de productos» | «Al crear un producto, el stock inicial no puede ser negativo.» (espera una regla en el JSON) |

Y di qué cuenta como terminado. Una definición razonable:

- `laraimport.json` actualizado y `larapack:validate` en verde.
- Generado con `larapack:import`, sin tocar archivos generados fuera de los
  huecos.
- La lógica en `Operations`, la política, `ManagedFilter::canView`, las reglas o
  los listeners, según corresponda.
- `larapack:verify` y la suite en verde; `larapack:audit` si es un paquete.
- Si se va a publicar, `VERSION` y `CHANGELOG.md` actualizados.

### Qué revisa una persona

En este orden, porque cada paso invalida los siguientes si falla:

1. **El diff de `laraimport.json`.** Es la decisión de arquitectura: tipos,
   claves foráneas, qué acciones tiene cada tabla, qué es `secret` o `immutable`.
2. **La autorización y la visibilidad.** La política nace cerrada (sólo pasa el
   administrador) y `ManagedFilter::canView` decide qué ve cada usuario en el
   índice. Es donde un error se convierte en una fuga de datos.
3. **La lógica de negocio en los huecos.** El modelo es una fachada: un método
   en `Operations` que orquesta, y el trabajo real en la clase que le toque.
4. **Que `larapack:verify` sólo marque como editados los huecos.** Un
   controlador, un archivo de rutas o un `$fillable` editados son deriva.
5. **Cada `#[HandRolled]` nuevo.** Es una excepción al patrón del controlador y
   sólo la aprueba el dueño del proyecto.
6. **Los tests del comportamiento**, no sólo los generados.

Señales de que el agente se salió del flujo: editó el controlador o el archivo
de rutas, escribió un controlador a mano para un endpoint que podía declarar,
añadió `#[HandRolled]` para que `verify` pasara, cambió `$fillable` o `casts()`
a mano, borró acciones en vez de declararlas, escribió clases de Tailwind o de
UIkit en una vista, hizo que un formulario navegue al guardar, o expuso un campo
sensible «sólo para depurar».

### Lo que no se delega

Decidir el dominio, dar permisos en las políticas, manejar credenciales y
secretos, publicar una versión y migrar una base de producción. El agente puede
proponerlo; lo confirma una persona.

---

## El contrato: laraimport.json

El `laraimport.json` no es un archivo de configuración: es el contrato del que
sale toda la arquitectura. Está descrito en un JSON Schema (draft 2020-12) en
`schema/laraimport.schema.json`, declarado también en `extra.larapack.schema`
del `composer.json` para que una herramienta externa lo encuentre sin conocer la
estructura del paquete.

```
php vendor/bin/builder larapack:validate                 # valida ./laraimport.json y el de cada paquete local
php vendor/bin/builder larapack:validate ruta.json       # valida el que le digas, y sólo ése
php vendor/bin/builder larapack:validate --package=billing   # sólo un paquete local (o `app`, el núcleo); repetible
php vendor/bin/builder larapack:validate --no-packages   # sólo el de la raíz
php vendor/bin/builder larapack:validate --format=json   # para la CI o un agente
php vendor/bin/builder larapack:validate --vue --react   # también lo que necesitan las vistas
php vendor/bin/builder larapack:schema                   # imprime el esquema
```

`larapack:validate` sale con código distinto de cero si el archivo no es válido,
así que sirve de puerta antes de generar. Sin ruta, en la raíz de un proyecto
con paquetes locales valida también el `laraimport.json` de cada uno, como
`larapack:verify` lee sus manifiestos: cada hallazgo dice su `package` y su
`file`, y el resumen (`summary` en JSON) va por paquete. Un paquete sin
contrato no es un fallo —sale como `contract: false`—, ni una raíz sin
contrato que sólo agrupa paquetes; un paquete nombrado en `--package` sin
contrato, sí. Comprueba dos cosas:

**Forma**, contra el esquema: tipos de columna y componentes de formulario son
enums cerrados; `form: true` obliga a declarar `form_component`; `foreignId`
obliga a declarar `constraint`.

**Coherencia**, mirando el documento entero: modelos o columnas repetidos, ciclos
de claves foráneas (con una llave nullable se avisa y la llave va en una
migración aparte; sin ninguna, no se podría insertar la primera fila), claves foráneas a
sí mismo no anulables, reglas sobre campos que no son columnas, relaciones que no
resuelven contra ningún modelo, `UpdateRequest` sin la regla del identificador
del que dependen `authorize()` y `handle()`, `only` junto a `except`, un modelo
`immutable` que pide una escritura, un `secret` que pide salir en la tabla o en
la exportación, y endpoints que chocan con una acción CRUD, entre sí o con un
modelo.

Los avisos no bloquean. Los errores sí: generar con ellos produce código que no
arranca. El importador ejecuta esta misma validación antes de escribir nada, así
que un archivo incompleto no deja el proyecto a medio generar.

### Lo mínimo

Sólo `models[].name`, `props[].name` y `props[].type` son obligatorios. Todo lo
demás tiene un valor por defecto que el esquema declara, así que el archivo sólo
dice lo que se decide de verdad. `models` puede ir vacía —`"models": []`—: un
paquete que sólo integra (una pasarela, un PAC) no declara ninguno; `validate`
lo acepta, `import` no genera nada y `verify` no avisa (9.3.1):

```json
{
    "models": [
        {
            "name": "Category",
            "props": [
                { "name": "name", "type": "string" }
            ]
        }
    ]
}
```

### Las claves ajenas: `restrict` por omisión

`->constrained()` sale con `ON UPDATE RESTRICT ON DELETE RESTRICT`, que es lo
mismo que hace Laravel y lo que hace la base. **Borrar la fila padre falla** en
vez de llevarse en silencio lo que cuelga de ella.

Para pedir otra cosa, dos claves por propiedad con los cuatro valores de SQL
—`cascade`, `restrict`, `set null`, `no action`—:

```json
{
    "models": [
        {
            "name": "Category",
            "props": [
                { "name": "name", "type": "string" }
            ]
        },
        {
            "name": "Product",
            "props": [
                { "name": "name", "type": "string" },
                { "name": "category_id", "type": "foreignId", "constraint": "categories" },
                { "name": "replaces_id", "type": "foreignId", "constraint": "products",
                  "nullable": true, "on_delete": "set null" }
            ]
        }
    ]
}
```

```php
// category_id: lo que sale solo. Borrar la categoría FALLA.
$table->foreignId('category_id')->constrained('categories')
      ->onUpdate('restrict')->onDelete('restrict');

// replaces_id: lo que se pidió. El producto se queda sin sustituto,
// no desaparece.
$table->foreignId('replaces_id')->nullable()->constrained('products')
      ->onUpdate('restrict')->onDelete('set null');
```

**Los pivotes son la excepción y van en `cascade`**, que ahí sí es lo correcto:
una fila pivote no significa nada sin sus dos lados.

::: warning Por qué el valor por omisión no es `cascade`
Además de llevarse la historia, una columna con acción referencial **no admite
un `CHECK`** (MySQL 3823) **ni puede sostener una columna generada `STORED`**
(MySQL 1215). Con cascada por omisión, media integridad del esquema es
inexpresable, y eso no se descubre hasta que el `migrate` falla.
:::

`set null` exige que la columna sea `nullable`. Si no lo es, se dice al validar
—con el nombre de la columna delante— en vez de dejar que MySQL responda un
`1215` que no explica cuál de las claves es.

### `table_prefix`: varios paquetes en una sola base de datos

Por omisión la tabla sale del nombre del modelo: `Student` da `students`. En una
aplicación suelta eso está bien. En un ecosistema donde varios paquetes comparten
**una sola base**, no: `students`, `groups`, `subjects`, `programs` o `terms` son
los primeros nombres que se le ocurren a cualquiera, y el segundo paquete que los
quiera choca con el primero.

La salida conocida es prefijar el nombre de la **clase** —`AcademicsStudent`—,
que resuelve la colisión a costa de tartamudear en cada `use`, cada relación y
cada prueba. El prefijo es infraestructura de persistencia; no tiene por qué
subir al nombre de dominio:

```json
{
    "table_prefix": "academics_",
    "models": [
        { "name": "Student", "props": [ { "name": "code", "type": "string" } ] }
    ]
}
```

```php
class Student extends Model
{
    protected $table = 'academics_students';
}
```

| Lleva prefijo | No lo lleva |
|---|---|
| `Schema::create` y el resto de la migración | Una clave ajena hacia fuera: `users`, `parties`, la tabla de otro paquete |
| El `$table` del modelo y el de su `Meta` | El nombre de la clase, del controlador, de la ruta y del módulo de interfaz |
| El `->constrained()` de una clave ajena hacia una tabla **de este mismo archivo** | La variable de Blade y la clave del array en la exportación a Excel |
| El nombre del **archivo** de migración: `create_academics_students_table` | |
| La tabla de metas y las tablas pivote de este archivo | |

**El `constraint` se sigue escribiendo sin prefijo**, igual que el nombre del
modelo al que apunta. El generador decide: si la tabla es de este archivo, la
prefija; si apunta fuera, la deja. Eso es lo que permite mezclar las dos cosas
sin pensar:

```json
{
    "table_prefix": "academics_",
    "models": [
        {
            "name": "Student",
            "props": [
                { "name": "code", "type": "string" }
            ]
        },
        {
            "name": "Enrollment",
            "props": [
                { "name": "scope_id", "type": "foreignId", "constraint": "scopes" },
                { "name": "student_id", "type": "foreignId", "constraint": "students" }
            ]
        }
    ]
}
```

`scopes` es del anfitrión y `students` es de este archivo, así que la migración
de `Enrollment` sale con una de cada:

```php
$table->foreignId('scope_id')->constrained('scopes');
$table->foreignId('student_id')->constrained('academics_students');
```

> **La barra baja final es opcional.** `"academics"` y `"academics_"` dan lo
> mismo, para que nadie acabe con `academicsstudents` sin entender por qué.

> **Sin la clave, la generación es idéntica a como era.** El prefijo vacío no
> toca ni un byte, y por eso esto no rompe ningún proyecto que ya exista.

Dos efectos que conviene saber: los nombres de las restricciones que genera
Laravel —`<tabla>_<columna>_foreign`— quedan también separados entre paquetes, lo
que quita otra colisión silenciosa; y como MySQL limita el identificador a 64
caracteres, un prefijo muy largo sobre una tabla y una columna muy largas puede
pasarse. Si ocurre, el fallo sale en `migrate` y se arregla nombrando la
restricción a mano en una alteración.

### Las claves que más se usan

| Clave | Para qué |
|---|---|
| `table_prefix` | Prefijo de **todas** las tablas del archivo. Ver arriba. Sin la clave, nada cambia. |
| `props[].on_delete` / `on_update` | Acción referencial de un `foreignId`. Por omisión `restrict` en un modelo y `cascade` en un pivote. |
| `props[].type` | Tipo de columna de la migración. Enum cerrado. |
| `props[].constraint` | Tabla a la que apunta un `foreignId`. Obligatoria si el tipo lo es. |
| `props[].nullable` | La columna admite `null`. |
| `props[].cast` | Va al `casts()` del modelo. |
| `props[].fillable` / `creatable` / `updatable` | Arrays del modelo. Por defecto `true`. |
| `props[].exports_cols` | Columna de la exportación a Excel. |
| `props[].form` + `form_component` | Pinta un input en `CreateForm` y `EditForm`. `form: true` obliga a declarar el componente. |
| `props[].form_submit` | El campo viaja en el envío. Un `user_id` con `form: false` y `form_submit: true` se convierte en prop del componente. |
| `props[].datatable` | Columna de la tabla y candidata al orden por defecto. |
| `props[].enum` | Opciones de un `SelectInputComponent`. Valores y etiquetas son texto libre: se escapan para cada sitio donde acaban (PHP, JS, atributo, plantilla Vue). |
| `props[].default` | `->default()` de la migración, de modelo o de pivote. Un booleano va `true`/`false` y un número del JSON, tal cual; una cadena, entre comillas salvo que tenga forma de número decimal sin ceros a la izquierda ni exponente (`"5"`, `"-1.5"`, `"10.00"`, que sale `10.00`): `"01"`, `"08"`, `"007"` o `"1e3"` se quedan como texto. |
| `props[].secret` | Nunca sale por la API: va a `$hidden`, fuera de la exportación y de la tabla. |
| `metas` | Campos flexibles en la tabla `<modelo>_metas`, con la relación `metas()`, la copia en `payload` y el guardado al crear y actualizar. Ver [Metas y payload](#metas-y-payload). |
| `load_relations` | Métodos del trait `Relations` y la lista `$loadable_relations`. |
| `load_counts` | La lista `$loadable_counts`. |
| `editable_metas` | Metas que el formulario puede escribir. Los grupos anidados llegan aplanados: `seo.title` es `seo_title`. |
| `protected_metas` | Metas que sólo escribe tu código con `setMeta()`; el formulario no las toca. |
| `display` | La columna que nombra a un registro en la ficha, las migas y la pestaña. Sin la clave: `name`, luego `title`, luego la primera columna de texto, y si no hay, `id`. |
| `requests[]` | Reglas de `CreateRequest` y `UpdateRequest`. |
| `pivots[]` | Migraciones de tablas pivote, sin modelo. |
| `routes` | Qué acciones genera el modelo: `only` o `except`. Sin la clave, todas. |
| `immutable` | La fila no cambia una vez creada. |
| `authenticatable` | El modelo es el usuario que inicia sesión. Ver [El usuario que inicia sesión](#el-usuario-que-inicia-sesión). |
| `props[].length`, `precision`/`scale`, `use_current` | Longitud de un `string`/`char`, dígitos de un `decimal` y `->useCurrent()` de una fecha (9.4.0). Sin ellas, lo de Laravel. |
| `indexes[]` | Índices del modelo, simples o compuestos: `{"columns": [...], "unique": true, "name": "…"}` (9.4.0). En una tabla que existe sólo se añaden los que faltan. |
| `table` | La tabla del modelo tal cual, sin `table_prefix`: para adoptar una que ya tiene nombre (9.4.0). |
| `endpoints[].route_name` | Conserva el nombre de una ruta que ya llama el front (9.4.0). Ver [docs/realign/infer.md](docs/realign/infer.md). |
| `endpoints[].wheres` | La restricción de cada parámetro de la `uri`, como en `->where()`: `{ "uuid": "[0-9a-f-]{36}" }` (9.4.1). |
| `controllers[].route_file` | El nombre del archivo de rutas y segmento de la URI, si no es el del controlador en snake: `service-contract` (9.4.2). |
| `endpoints[].also` | Otros verbos de la misma ruta, para conservar un `Route::match()` (9.4.1). `method` sigue siendo el principal. |

### Un modelo completo

Con formulario, tabla, relaciones y validación:

```json
{
    "models": [
        {
            "name": "Post",
            "metas": true,
            "props": [
                {
                    "name": "title",
                    "type": "string",
                    "form": true,
                    "form_component": "TextInputComponent",
                    "form_submit": true,
                    "datatable": true
                },
                {
                    "name": "status",
                    "type": "string",
                    "cast": "string",
                    "form": true,
                    "form_component": "SelectInputComponent",
                    "form_submit": true,
                    "datatable": true,
                    "enum": {
                        "draft": "Borrador",
                        "published": "Publicado"
                    }
                },
                {
                    "name": "category_id",
                    "type": "foreignId",
                    "constraint": "categories",
                    "form_submit": true
                },
                {
                    "name": "user_id",
                    "type": "foreignId",
                    "constraint": "users",
                    "exports_cols": false,
                    "form_submit": true
                }
            ],
            "load_relations": [
                { "type": "belongsTo", "related": "Category", "name": "category" },
                { "type": "belongsTo", "related": "User", "name": "user", "namespace": "App\\Models" }
            ],
            "load_counts": [],
            "editable_metas": ["seo_title", "seo_og_image"],
            "protected_metas": ["views"],
            "requests": [
                {
                    "name": "Create",
                    "rules": {
                        "title": "required|string|max:255",
                        "status": ["required", "in:draft,published"],
                        "category_id": "required|exists:categories,id",
                        "user_id": "required|exists:users,id"
                    }
                },
                {
                    "name": "Update",
                    "rules": {
                        "post_id": "required|numeric",
                        "title": "nullable|string|max:255",
                        "status": ["nullable", "in:draft,published"],
                        "category_id": "nullable|exists:categories,id"
                    }
                }
            ]
        },
        {
            "name": "Category",
            "props": [
                { "name": "name", "type": "string", "form": true, "form_component": "TextInputComponent", "form_submit": true, "datatable": true }
            ]
        },
        {
            "name": "Tag",
            "props": [
                { "name": "name", "type": "string", "form": true, "form_component": "TextInputComponent", "form_submit": true, "datatable": true }
            ]
        }
    ],
    "pivots": [
        {
            "name": "post_tag",
            "props": [
                { "name": "post_id", "type": "foreignId", "constraint": "posts" },
                { "name": "tag_id", "type": "foreignId", "constraint": "tags" }
            ]
        }
    ]
}
```

Tres cosas que se resuelven solas y no hay que arreglar a mano:

- **El orden de los modelos no importa.** `Post` depende de `Category` por su
  clave foránea, así que la migración de `categories` se genera primero aunque el
  modelo esté declarado después.
- **El namespace de las relaciones.** `Category` se declara en este mismo
  archivo, así que vive en el paquete y el `use` generado apunta ahí. `User` no
  está, así que resuelve contra `App\Models`. Sólo se escribe `namespace` si no es
  ninguna de las dos cosas.
- **Las reglas admiten array**, que es la forma recomendada de Laravel para todo
  lo que lleve `|` dentro, como un `regex:`.

`assignments` y `filters` siguen aceptándose por compatibilidad, pero están
marcadas como obsoletas en el esquema: el generador no las lee.

### Metas y payload

Hay datos que no merecen una columna: el SEO de un post, preferencias,
contadores, las respuestas de un formulario que cambia con el tiempo. Con
`metas: true` el modelo los guarda como filas `key`/`value` en su tabla
`<modelo>_metas`, y guarda una copia de todos en la columna JSON `payload`, que
se lee sin consultas.

| Si el dato… | Va en |
|---|---|
| se filtra, se ordena, es una clave foránea o necesita un índice | una columna (`props`) |
| es opcional, cambia de forma o son muchos | una meta |
| se lee junto con el registro, en la API o en una vista | `payload`, que se arma solo |

**Qué se genera con `metas: true`:**

- la tabla `<modelo>_metas` —`key`, `value`, la clave foránea y un índice único
  por clave y registro— y el modelo `<Model>Meta`;
- la relación `metas()`, en `Traits/Relations`;
- `createModel()` y `updateModel()` llaman a `updateModelMetas($request)`, en
  `Traits/Storage`;
- `buildPayload()` y `updatePayload()`, en `Traits/Operations`;
- la columna `payload` (`longText`, cast `array`). No se asigna desde la
  petición ni se exporta, aunque la declares: es una copia que rehace el
  sistema.

**Qué escribe el formulario.** Sólo las claves de `editable_metas` que no estén
en `protected_metas`. Los grupos anidados se aplanan con guion bajo
(`RequestFormater` de `innoboxrr/support`), así que un formulario puede mandar:

```php
[
    'title' => 'Hola',
    'seo' => [
        'title' => 'Hola, mundo',
        'og' => ['image' => 'portada.png'],
    ],
    'views' => 999, // protegida: se ignora
]
```

y, con `"editable_metas": ["seo_title", "seo_og_image"]`, quedan las metas
`seo_title` y `seo_og_image`. Además:

- un valor vacío (`null`, `''`, `[]`) **borra** la meta, y una clave que no llega
  **no se toca**: para no cambiar una meta, no la mandes;
- una lista (`['a', 'b']`) se guarda entera, como JSON;
- después de guardar se rehace `payload`;
- **los formularios generados traen un campo de texto por cada meta editable**
  que no sea protegida: no es obligatorio —vacío, la meta se borra—, viaja con el
  nombre aplanado (`seo_title`) y, al editar, se rellena desde `payload`. Para un
  campo de otro tipo, cambia el componente en `CreateForm` y `EditForm`.

**Qué escribe tu código.** Las metas protegidas —contadores, fechas de un
proceso, lo que calcula el sistema— se escriben con `setMeta()` o `setMetas()`,
que no pasan por la lista blanca. No refrescan `payload`: llama a
`updatePayload()` al terminar.

```php
$post->setMeta('views', $post->meta('views', 0) + 1)->updatePayload();
```

**Leer.** `$post->getPayload('seo_title')` lee la copia, sin consultas.
`$post->meta('seo_title')` va a la tabla en cada llamada y devuelve el valor tal
como se guardó: una lista vuelve como texto JSON. En un listado, lee `payload`.

**La forma de `payload` la decides tú.** Por defecto `buildPayload()` devuelve
cada meta con su clave. Cámbialo en `Traits/Operations` para leer una estructura:

```php
public function buildPayload(): array
{
    $metas = $this->metas()->pluck('value', 'key');

    return [
        'seo' => [
            'title' => $metas['seo_title'] ?? null,
            'image' => $metas['seo_og_image'] ?? null,
        ],
        'views' => (int) ($metas['views'] ?? 0),
    ];
}
```

y después `$post->getPayload('seo.title')`.

**Mantenimiento**, con los comandos de `innoboxrr/traits`:

- `php artisan metas:regpayload "Acme\Blog\Models\Post"` rehace `payload` de
  todos los registros, o de uno con `--modelId=`. Úsalo después de cambiar
  `buildPayload()`.
- `php artisan meta:cleanup` quita claves duplicadas y añade el índice único en
  tablas de metas creadas sin él. Sólo MySQL.

### Tablas que no se administran desde un formulario

LaraPack genera doce acciones por modelo: `policies`, `policy`, `index`, `show`,
`create`, `update`, `delete`, `restore`, `forceDelete`, `export`, `bulkUpdate` y
`bulkDelete`. Es la forma correcta para algo que una persona administra desde una
pantalla, y la equivocada para buena parte de un sistema real. Tres claves lo
declaran; si no están, el modelo las tiene todas:

```json
{
    "models": [
        {
            "name": "AuditEvent",
            "immutable": true,
            "routes": { "only": ["policies", "index", "show", "export"] },
            "props": [
                { "name": "action", "type": "string", "datatable": true },
                { "name": "payload", "type": "longText", "cast": "json" }
            ]
        },
        {
            "name": "ApiKey",
            "routes": { "except": ["update", "restore", "forceDelete"] },
            "props": [
                { "name": "label", "type": "string", "form": true, "form_component": "TextInputComponent", "form_submit": true, "datatable": true },
                { "name": "token_hash", "type": "string", "secret": true }
            ]
        }
    ]
}
```

- **`routes`** — `only` o `except`, nunca las dos. Quitar una acción quita todo lo
  que cuelga de ella: su ruta, su request, su método del controlador, su evento,
  su habilidad en la política, su test y, en la interfaz, su formulario, su vista,
  su drawer y su función del contrato. Sin `delete`, `restore` ni `forceDelete`,
  el modelo tampoco usa `SoftDeletes`.
- **Las masivas** son la individual aplicada a varios registros: `bulkUpdate`
  valida con las reglas de `UpdateRequest` —sólo los campos que llegan— y
  `bulkDelete` borra como `delete`. Cada registro pasa por la política de la
  individual, todo va en una transacción y un id que no existe no deja nada a
  medias. Quitar `update` o `delete` quita también su masiva; pedirla con `only`
  sin la individual es un error de `larapack:validate`.
- **`immutable`** — una vez creada, la fila no se modifica ni se borra. Quita
  `update`, `delete`, `restore` y `forceDelete`, y el modelo lanza una excepción
  si algo lo intenta por otro camino que no sea HTTP. También quita las masivas.
  **Crear sigue permitido**:
  una fila inmutable nace. Si tampoco debe crearse por la API, se quita con
  `routes`.
- **`secret`** — la columna va a `$hidden` y nunca sale en la exportación ni en la
  tabla. Se puede escribir, pero no leer.

Las vistas del módulo de interfaz cuelgan del índice, y el índice necesita
`policies` porque la tabla las consulta para decidir qué acciones ofrece. Sin
alguna de las dos se generan igualmente el contrato y el store, y
`larapack:import --vue` lo avisa.

`larapack:full-model` acepta las mismas primitivas para un modelo suelto:

```
php artisan larapack:full-model AuditEvent --only=policies,index,show --immutable
```

### Endpoints que no son CRUD: `endpoints` y `controllers`

Publicar un curso, importar una lista, el escritorio de un módulo, un webhook:
**lo que no es una de las doce acciones también se declara**. Escribirlo a mano
es justo donde un controlador empieza a validar, autorizar y consultar.

```json
{
    "models": [
        {
            "name": "Course",
            "props": [
                { "name": "title", "type": "string" }
            ],
            "endpoints": [
                { "name": "publish", "method": "post" },
                { "name": "archive", "method": "post", "ability": "update" },
                { "name": "importRoster", "method": "post", "target": "collection" },
                { "name": "certificate", "method": "get", "uri": "{course_id}/certificate",
                  "public": true, "middleware": ["throttle:30,1"] }
            ]
        }
    ],
    "controllers": [
        { "name": "Desk", "endpoints": [
            { "name": "overview", "method": "get", "ability": "viewDesk" }
        ] }
    ]
}
```

| Clave | Por omisión | Qué decide |
|---|---|---|
| `name` | — | camelCase. El método del controlador, `<Name>Request`, la ruta (`importRoster` → `import.roster`) y la operación `<name>Model` del modelo. No puede ser una acción CRUD: ésas se declaran con `routes`. |
| `method` | — | `get`, `post`, `put`, `patch` o `delete`. |
| `uri` | `name` en kebab | Relativa al prefijo del modelo. `importRoster` → `import-roster`; una sigla es una palabra: `importCSV` → `import-csv`. Un parámetro no se repite ni pasa de 32 caracteres: Laravel no compilaría la ruta. |
| `target` | `record` | `record` actúa sobre un registro: la request lo busca por `<modelo>_id`, en el cuerpo o en la `uri`. `collection` actúa sobre el modelo. |
| `ability` | `name` | La habilidad de la política. Una CRUD (`update`, `view`…) reutiliza su método. |
| `public` | `false` | Sin sesión: sale de `auth:sanctum` sólo ese método. La política se sigue preguntando, con `?User`. Acompáñalo de un `throttle:`. |
| `middleware` | `[]` | Middleware de la ruta además del grupo `api`. |

Cada endpoint genera:

- **El método del controlador**, que sólo hace `return $request->handle();`, y su
  ruta con nombre, detrás de las CRUD.
- **`Http/Requests/<Modelo>/<Name>Request.php`**: `authorize()` pregunta a la
  política (un endpoint público, con `$this->user('sanctum')`, que también ve un
  token Bearer), `rules()` es un hueco y `handle()` delega en
  `$modelo-><name>Model($this)`.
- **El método de la política**, que nace en `false`. Con un invitado Laravel no
  llama a `before()`; con sesión sí, así que un administrador entra como en las
  CRUD.
- **`<name>Model($request)` en el trait `Operations`**, que lanza hasta que se
  escriba. Sólo cuando se crea el trait: uno existente no se toca, y `verify`
  dice el nombre exacto del método que falta.
- **`tests/Feature/Endpoints/<Modelo>/<Name>Test.php`.**

**`controllers`** es para lo que no tiene modelo: un escritorio, un asistente,
el canje de un token. Genera el controlador, sus rutas en
`routes/api/models/<nombre>.php`, sus requests y sus tests; ni política ni
operación. Su `ability` es una habilidad de Gate que define la aplicación o el
paquete; sin ella, `authorize()` nace en `false`. Si basta la sesión, se
declara `"authorize": "authenticated"` (sin `ability` ni `public`): `authorize()`
nace en `true` y lo que quede por decidir va en la request. `handle()` nace como
`abort(501)` y su lógica va en una clase de soporte. No puede llamarse como un
modelo, ni como uno ya generado por otro laraimport.

**Con `--vue` o `--react`, también su interfaz:**

- **Una función por endpoint en el contrato** (`models/<modelo>/index.js`, el
  mismo en Vue y en React): `publishModel(data, { confirm })` llama a la ruta
  por nombre con el verbo declarado. `data.id` es el registro; otro parámetro de
  la URI sale de `data` por su nombre; lo demás va en el cuerpo, o en la query
  si es `get`. Si no es `get`, pregunta antes, como borrar; `{ confirm: false }`
  la llama sin diálogo.
- **Los que escriben salen como acción**, habilitada por la política: los de
  `collection`, como botón en la barra de la tabla (`crudActions()`); los de
  `record`, en el menú de cada fila (el Resource los añade a `actions`) y en el
  de la ficha (`recordActions()`, que pinta `ModelCard`). `PoliciesRequest`
  responde por cada endpoint con la habilidad que pregunta (`archive` →
  `update`).
- **Un `controllers[]` sólo tiene su contrato**,
  `src/controllers/<nombre>/index.js` con `<name>Endpoint(data)`: sin modelo ni
  política no hay pantalla que pintar.

No salen como acción un `get` (devuelve datos que alguien tiene que pintar) ni
un endpoint con parámetros en la URI además del registro (la pantalla no tiene
de dónde sacarlos; `import` lo avisa). Ninguno trae formulario: el esquema no
declara campos de endpoint, así que uno que necesita datos se llama desde una
pantalla propia con `publishModel({ id, ...datos })`.

Sin las dos claves se genera exactamente lo mismo que antes. Lo que no se genera
todavía: sus reglas declaradas. El diseño completo está en
`docs/specs/SPEC-02-acciones-declaradas.md`.

---

### El usuario que inicia sesión

`"authenticatable": true` genera el modelo con el que se inicia sesión, con la
misma arquitectura que cualquier otro: API, políticas, tests y su módulo en el
administrador. Lo que cambia respecto a un modelo normal:

- hereda de `Illuminate\Foundation\Auth\User` y usa `Notifiable` y
  `HasApiTokens`, así que la aplicación necesita `laravel/sanctum`;
- `password` y `remember_token` van a `$hidden`, y quedan fuera de la tabla y de
  la exportación;
- si están declarados, `email_verified_at` se castea a `datetime` y `password` a
  `hashed`: se guarda cifrada sin que el controlador lo haga;
- `isAdmin()` compara el correo con `config('auth.admins')`, que es lo que
  consulta el `before()` de cada política. La aplicación define esa lista en
  `config/auth.php`. La comparación es exacta, letra por letra (9.4.0): escribe
  cada correo como está guardado en la tabla;
- `email` lleva un índice único aunque no declares `indexes` (9.4.0). En una
  tabla que ya lo tiene —la `users` de Laravel— la migración no añade nada.

`larapack:validate` falla si no declara `email` y `password`: sin ellos nadie
puede iniciar sesión. Y avisa si `email_verified_at` o `remember_token` quedan
escribibles desde la API (`creatable` y `updatable` valen `true` por omisión).

**Lo que no decide el generador.** Quien pase la política de `update` escribe
todas las columnas `updatable` del usuario, y todas lo son salvo que digas lo
contrario. Antes de abrir esa política a alguien que no administra —«cada uno
edita su perfil»—, declara `"creatable": false, "updatable": false` en las
columnas que dan privilegios (`is_admin`, `role`, `email_verified_at`), y
decide qué pasa con `email` y `password`: la request generada no pide la
contraseña actual ni vuelve a verificar un correo nuevo. Mientras `isAdmin()`
decida por el correo, quien pueda cambiar el suyo por uno de `auth.admins` que
todavía no tenga cuenta, administra: no pongas en esa lista un correo sin
usuario, o cambia `isAdmin()` por tu sistema de roles.

```json
{
    "models": [
        {
            "name": "User",
            "authenticatable": true,
            "routes": { "except": ["create"] },
            "props": [
                { "name": "name", "type": "string", "datatable": true },
                { "name": "email", "type": "string", "datatable": true },
                { "name": "email_verified_at", "type": "timestamp", "nullable": true, "fillable": false },
                { "name": "password", "type": "string", "updatable": false }
            ]
        }
    ]
}
```

## Qué se genera y dónde va tu código

Un modelo produce unos 58 archivos. Los marcados como hueco son los sitios donde
se escribe a mano:

```
src/Models/<Model>.php                             fillable, casts, whitelists
src/Models/<Model>Meta.php                         sólo si metas: true
src/Models/Traits/Relations/<Model>Relations.php   ← hueco; metas() si metas: true
src/Models/Traits/Operations/<Model>Operations.php ← hueco; buildPayload() si metas: true
src/Models/Traits/Storage/<Model>Storage.php       ← hueco
src/Models/Traits/Mutators/<Model>Mutators.php     ← hueco
src/Models/Traits/Assignments/<Model>Assignment.php
src/Models/Filters/<Model>/ManagedFilter.php       ← hueco (visibilidad)
src/Models/Filters/<Model>/{Id,Creation,Updated,EagerLoading}Filter.php

src/Http/Controllers/<Model>Controller.php         delega en las requests
src/Http/Requests/<Model>/*.php                    rules() y ganchos de validación ← hueco
src/Http/Resources/Models/<Model>Resource.php      ← hueco (forma de la respuesta)
src/Http/Events/<Model>/Events/*.php
src/Http/Events/<Model>/Listeners/*/*.php          ← hueco (efectos secundarios)

src/Policies/<Model>Policy.php                     ← hueco (autorización)
src/Observers/<Model>Observer.php                  ← hueco
src/Exports/<Plural>Exports.php
src/Notifications/<Model>/ExportNotification.php

routes/api/models/<snake>.php                      order_line.php, no order-line.php
database/migrations/*_create_<plural>_table.php
database/migrations/*_create_<model>_metas_table.php sólo si metas: true
database/factories/<Model>Factory.php              ← hueco (datos de prueba)
tests/Feature/Models/<Model>EndpointsTest.php      ← hueco

resources/<ui>/src/models/<kebab>/index.js         contrato del modelo, igual en Vue y React
resources/<ui>/src/models/<kebab>/store/index.js   Pinia (Vue) / Zustand (React)
resources/<ui>/src/models/<kebab>/routes/index.js
resources/<ui>/src/models/<kebab>/forms/*          Create, Edit, Filter
resources/<ui>/src/models/<kebab>/views/*          Admin, Create, Edit, Show
resources/<ui>/src/models/<kebab>/widgets/*        DataTable, ModelCard, ModelProfile
```

Los proveedores no los genera el importador. En un paquete creado con
`larapack:new` ya están; en uno que no, una vez: `larapack:providers` y
`larapack:config`. `larapack:providers` los declara en `extra.laravel.providers`
del `composer.json`, así que la aplicación que instala el paquete lo arranca
sola: migraciones, vistas, configuración, rutas y eventos.

### Dónde va tu código

Si una lógica no cabe en ninguno de estos sitios, falta algo en el
`laraimport.json`; no hay que salirse.

| Hueco | Qué va ahí |
|---|---|
| `Traits/Operations/` | La lógica de negocio del modelo. Es el sitio por defecto. Con metas, también la forma de `payload` en `buildPayload()`; con endpoints, su `<name>Model($request)`. |
| `Traits/Relations/` | Relaciones que el JSON no declara (through, morph, condicionales). |
| `Traits/Storage/` | Subida y borrado de archivos del modelo. |
| `Traits/Mutators/` | Accessors y mutators. |
| `Filters/<Model>/ManagedFilter::canView` | **Quién puede ver qué.** Sin esto el índice lo devuelve todo. El IndexRequest fuerza `managed`, así que acota a todos, administrador incluido: cubre ese caso aquí. |
| `Policies/<Model>Policy` | Autorización por acción y por endpoint. Nace cerrada: sólo pasa el administrador, y ni él borra para siempre hasta que se saque `forceDelete` de `$exceptAbilities`. |
| `Requests/*/rules()` | Reglas que no vengan del JSON. Nada fuera del array. |
| `Requests/*/` `messages()`, `attributes()`, `prepareForValidation()`, `passedValidation()` | Los ganchos de validación que la plantilla deja vacíos: mensajes y nombres de los campos, normalizar el payload antes de validarlo, ajustarlo después. En `IndexRequest`, `prepareForValidation()` no: fuerza `managed`. En un endpoint de `endpoints`/`controllers`, `prepareForValidation()` y `rules()`. |
| Endpoint sin modelo: `authorize()` y `handle()` | Nacen cerrado y con `abort(501)`: quién entra y qué hace (si es más que unas líneas, una clase de `Support/` a la que se llama). En un endpoint de modelo no: preguntan a la política y delegan en la operación. |
| `Providers/AuthServiceProvider::defineGates()` | Gates y habilidades sueltas, que no son de una política. |
| `Resources/<Model>Resource` | La forma exacta de la respuesta y su array `actions`. Los accessors que el cliente puede pedir con `appends[]` se listan en `$appendable`; lo demás se ignora. |
| `Events/*/Listeners/` | Efectos secundarios: notificaciones, colas, integraciones. `$event->data` es la petición sin las columnas `$hidden` del modelo (un `secret`, la contraseña) ni su `_confirmation`: un secreto no viaja a una cola (9.4.0). |
| `Observers/` | Ciclo de vida del modelo. |
| `Factories/` | Datos de prueba realistas. Las generadas ya insertan. |
| `tests/Feature/` | El comportamiento. Los generados pasan recién generados; si uno falla, algo se rompió. |

**El modelo es una fachada, no un almacén de lógica.** Un método público en
`Operations` que orquesta, y el trabajo real en la clase que le corresponda.

### Lo que prueban los tests generados

`<Model>EndpointsTest` abre la autorización (`Gate::before(fn () => true)` en
su `setUp()` o en el `TestCase` del paquete) para probar que cada acción
responde. Lo que la cierra se prueba aparte, en tres tests que no dependen de lo
que decida la política y que no hay que tocar cuando se escribe:

| Test | Qué caza |
|---|---|
| `test_<modelo>_cada_accion_requiere_sesion` | Una acción que responde sin sesión: cada una tiene que dar 401. |
| `test_<modelo>_cada_accion_pregunta_a_la_politica` | Un `authorize()` que no pregunta. Con sesión y la autorización negando, cada acción da 403, y `policies`/`policy` responden todo `false`. |
| `test_<modelo>_index_pasa_por_su_managed_filter` | Un listado sin acotar: `IndexRequest` que no fuerza `managed`, o un `ManagedFilter` que SearchSurge no encuentra. |

Para negar no basta `Gate::before(fn () => false)`: decide el primer `before()`
que responde, y ya hay uno que abre. El test cambia la puerta por una nueva
(`Gate::swap(...)`) cuyo único `before()` niega, así que la política ni se
consulta. Para el listado envuelve el `FilterRegistry` de SearchSurge y cambia
el `ManagedFilter` del modelo por uno que primero deja ver todo y después nada;
la petición manda `managed=false`. Qué deja ver tu `canView()` es un hueco: se
prueba en un test tuyo, con los usuarios de tu dominio.

Recorren sólo las acciones declaradas (`routes`, `immutable`). Cada endpoint de
`endpoints` y `controllers` trae lo mismo en su test: 401 sin sesión (o 403 si
es público, porque nace cerrado) y 403 con sesión y la autorización negando.
Ningún test generado sale `incomplete`.

Un endpoint de `controllers[]` que deja entrar a cualquiera con sesión —o cuya
`authorize()` decide sin Gate y deja a `rules()` el 422 y a la request el 404
de lo ajeno— se declara con `"authorize": "authenticated"`: su `authorize()`
nace en `true` y su test comprueba que con la autorización negando **no**
responde 403. Sin declararlo, ese 403 fallaría con razón. En un endpoint de
modelo no hace falta: «cualquiera con sesión» es su método de la política
devolviendo `true`, y el test, que no consulta la política, sigue pasando.

`<Model>EndpointsTest` se crea una vez y no se regenera: en un modelo que ya
existía, `verify` avisa con `endpoint-tests-outdated`. Guarda lo que le
añadiste, bórralo y vuelve a importar.

### Lo que el código generado cierra, y lo que deja al dueño

Lo que sale cerrado sin que nadie escriba nada, y que
`tests/EndToEnd/GeneratedSecurityAuditTest.php` ataca contra una aplicación que
arranca:

- **Cada acción pide sesión y pregunta a la política**, que nace en `false`;
  las masivas, registro a registro. Un endpoint público sigue preguntando.
- **Sólo se escribe lo declarado**: `$creatable` al crear, `$updatable` al
  editar, las metas de `editable_metas`. `id`, las fechas, `payload` y una
  columna con `"updatable": false` no cambian por mucho que lleguen.
- **Un `secret` no sale**: ni en la API, ni en la tabla, ni en la exportación,
  ni en la carga de los eventos.
- **`show` sólo carga las relaciones de `$loadable_relations`**, y sólo si
  llegan como lista: `load_relations[otra.relacion]=…` responde 422 (9.4.0).
- **El listado pagina siempre**: `paginate=0` deja de ser «todo» y pasa a ser
  `search-surge.pagination.max_per_page`, 1000 por omisión (9.4.0). El orden
  sólo admite las columnas de cada filtro.
- **La exportación no escribe fórmulas** y su archivo va a `exports/<uuid>.xlsx`
  en el disco de `export_disk`, con un enlace firmado que caduca en un día.

Lo que un generador no puede decidir, y sigue siendo del dueño:

- **Quién puede qué**: la política y `ManagedFilter::canView()`. Abrir `index`
  sin escribir `canView()` lista todas las filas. `show` no pasa por
  `canView()`: lo decide `view`.
- **Qué se valida**: `rules()` sólo trae lo de `requests[]`. Sin reglas, una
  columna `creatable` acepta lo que llegue, también una clave ajena
  (`user_id`) que apunte al registro de otro: valida o quítala de `creatable`.
- **Qué relaciones se pueden pedir**: lo que declares en `load_relations` lo
  carga cualquiera que pueda ver el registro, sin preguntar a la política del
  modelo relacionado. `payload` trae todas las metas, también las de
  `protected_metas`: protegidas quiere decir que el formulario no las escribe,
  no que no se lean.
- **Los archivos exportados**: nadie los borra. Una regla de ciclo de vida en
  S3 o una tarea programada sobre `exports/`. En un disco que no firma
  (`public`) el enlace no caduca y lo abre quien lo tenga.
- **Un `.csv`**: la exportación genera `.xlsx`, donde sólo es fórmula lo que
  empieza por `=`. Si la cambias a CSV, neutraliza también `+`, `-`, `@`,
  tabulador y retorno de carro.
- **El límite de peticiones**: sólo un endpoint `public` avisa si no declara
  `throttle`. El resto no trae ninguno propio: lleva el del grupo `api`, si la
  aplicación lo configuró (`throttleApi()`).

### Qué no se toca

- El controlador: delega en las requests y no tiene lógica. Tampoco el que se
  escribe a mano: `verify` lo comprueba con `controller-shape`.
- El archivo de rutas: si falta un endpoint, se declara en `endpoints` o en
  `controllers`.
- `$fillable`, `$creatable`, `$updatable`, `$export_cols`, `$loadable_relations`,
  `$loadable_counts`, `$editable_metas`, `$protected_metas` y `casts()`: salen del
  JSON.
- Los archivos con marcadores `//RULES//`, `//IMPORTS//` o `//EDIT//`, fuera de
  su marcador.
- `models/<kebab>/index.js` de un solo framework.

---

## Regenerar sin destruir

El generador anota lo que produce en `.larapack/manifest.json`: cada archivo, la
plantilla de la que salió y el hash de su contenido en ese momento. Con eso sabe
distinguir lo que escribió él de lo que escribiste tú.

```
php artisan larapack:model Post --dry-run    # dice qué haría, sin escribir
php artisan larapack:model Post --force      # regenera
php artisan larapack:model Post --format=json
```

`--force` **nunca sobrescribe un archivo cuyo hash haya cambiado**. Si lo
editaste, se conserva y se avisa. Un archivo que el manifiesto no conoce se
respeta igual: el generador no toca lo que no escribió él.

**Cambiar las columnas de una tabla que ya existe.** Una base migrada no vuelve a
correr la migración de creación, así que reescribirla no serviría de nada. Al
reimportar, LaraPack lee **todas** las migraciones del directorio que tocan la
tabla —la de creación, sus alteraciones y las que escribió una persona, se
llamen como se llamen— y escribe `<fecha>_alter_<tabla>_table.php` con lo que
se añade, se cambia (`->change()`) o se quita, y su `down()` para deshacerlo.
Sin cambios no se escribe nada, y con `--dry-run` sólo se dice. Las reglas
(9.3.1):

- **La migración de creación no se reescribe** si cualquier otra migración toca
  su tabla, ni con `--force`: una base nueva correría las dos y la columna saldría
  duplicada. El informe la da por omitida y dice por qué.
- **Se compara lo que significa la columna**, no cómo se escribió: `foreignId()`
  y `unsignedBigInteger()` más `foreign()` son la misma; `->default(5)` y
  `->default('5')`, también. Lo que el laraimport no sabe expresar —una
  longitud, un `comment()`— se conserva al cambiar la columna.
- **Lo que el laraimport no declara no lo pide cambiar.** Una llave de 7.x en
  cascada y un laraimport sin `on_delete` se dejan como están, y el informe
  sugiere declararlo. Si declara otra acción, la llave se quita y se vuelve a
  crear en la alteración.
- **Lo que escribió una persona no se deshace.** Una columna o una llave que puso
  una migración que LaraPack no generó no se cambia ni se quita; se avisa.
- **Lo que no se lee con seguridad no se adivina**: una columna en un bucle, la
  tabla en una variable, SQL crudo que cambia columnas. No se escribe nada sobre
  eso —nunca un `dropColumn` ni un `add` a ciegas— y el informe nombra el archivo.
- **Una llave hacia una tabla que se crea después** —o un ciclo, con alguna de sus
  llaves nullable— no va dentro de la creación: va en una migración aparte,
  `<fecha>_add_foreign_keys_to_<tabla>_table.php`, fechada después de las dos.

Sigue dejándose a mano una migración de creación editada, porque lo escrito
fuera del laraimport en ella no se puede leer con seguridad.

El manifiesto debe versionarse con el proyecto. Es un registro de hashes, y un
hash no se fusiona: un conflicto de git en él no se resuelve a mano, lo
recompone `larapack:reconcile` (ver [Varias consolas a la vez](#varias-consolas-a-la-vez)).

---

## Realinear un proyecto existente

Cuando lo que hay en disco ya no es lo que generaría el contrato —un proyecto
de una versión vieja de LaraPack, código editado fuera de los huecos,
controladores y modelos escritos a mano, o un proyecto sin contrato—,
`larapack:realign` lo lleva de vuelta **sin reconstruirlo**. Reparte el
trabajo en cuatro:

| Qué | Quién lo hace |
|---|---|
| Lo determinista (adoptar, regenerar lo que nadie editó, las correcciones conocidas) | La herramienta, con una orden. |
| Lo mecánico que no se automatiza con certeza (llevar la lógica de un controlador a su request, devolver código a sus huecos) | Una persona o un agente, con el playbook del paquete y una comprobación como criterio de terminado. |
| Lo que cambia el comportamiento o el alcance | El dueño del proyecto: se le presenta como decisión, con sus opciones. |
| Lo que no es de LaraPack (dominio, servicios, front propio, la historia de las migraciones) | Nadie: se declara fuera y no se toca. |

El recorrido, de principio a fin:

```
php artisan larapack:realign status                     # si llegas sin contexto: dónde se va y qué sigue
php artisan larapack:realign diagnose                   # regenera el contrato aparte y clasifica cada archivo
php artisan larapack:realign plan                       # pasos ordenados y reanudables
php artisan larapack:realign apply --deterministic      # lo determinista (con --dry-run primero)
php artisan larapack:realign next                       # el siguiente paso, con su playbook
php artisan larapack:realign check <id>                 # sólo esto lo da por hecho
php artisan larapack:realign brief                      # lo que espera al dueño, en un documento
php artisan larapack:realign done                       # el criterio de terminado: sale con 0, o dice qué falta
php artisan larapack:realign help <acción>              # cada acción: uso, lo que escribe, su guía
```

Lo que conviene saber antes de empezar:

- **Nada de lo que sólo lee escribe código**; lo que escribe tiene `--dry-run`,
  exige el árbol git limpio y nunca toca una migración ni un nombre de ruta.
- **El estado vive en el proyecto** (`.larapack/realign/`), así que cualquiera
  —persona o agente— lo retoma con `status`.
- **Se termina cuando `larapack:realign done` sale con 0**, no cuando
  `verify` está en verde.
- **Un agente no decide ni aprueba**: las decisiones y las excepciones son del
  dueño.

La guía está en [docs/realign/](docs/realign/README.md), una página por tema:

| Necesitas | Página |
|---|---|
| Empezar: diez líneas para una persona, diez para un agente, y el ciclo completo | [docs/realign/README.md](docs/realign/README.md) |
| Salir de un atasco: una decisión que no es tuya, sin pruebas, `untested`, `done` que no termina, el árbol sucio, un monorepo, sin contrato | [docs/realign/faq.md](docs/realign/faq.md) |
| Una palabra: ámbito, hueco, paso, decisión, excepción, adoptar | [docs/realign/glossary.md](docs/realign/glossary.md) |
| El recorrido según de dónde parte el proyecto | [docs/realign/profiles.md](docs/realign/profiles.md) |
| Leer el diagnóstico y el plan | [diagnose.md](docs/realign/diagnose.md), [plan.md](docs/realign/plan.md) |
| Lo automático y lo guiado | [adopt.md](docs/realign/adopt.md), [apply.md](docs/realign/apply.md), [guided.md](docs/realign/guided.md) |
| Las decisiones del dueño y las excepciones | [owner.md](docs/realign/owner.md), [exceptions.md](docs/realign/exceptions.md) |
| Un proyecto sin contrato | [infer.md](docs/realign/infer.md), [contract.md](docs/realign/contract.md) |
| Cuándo se termina, qué garantiza y qué puede romper | [verify.md](docs/realign/verify.md), [risks.md](docs/realign/risks.md) |

`larapack:skill` instala la guía para agentes
(`.claude/skills/larapack-realign/SKILL.md`).

---

## Verificar la arquitectura

```
php artisan larapack:verify
php artisan larapack:verify --strict          # los avisos cuentan como fallos
php artisan larapack:verify --format=json
php artisan larapack:verify --check=controller-shape --check=request-handle   # sólo esas
```

Contra el manifiesto:

| Comprobación | Nivel | Qué detecta |
| --- | --- | --- |
| `missing-file` | error | Algo que se generó y ya no está. |
| `customised` | info | Editado a mano; no se podrá regenerar sin perderlo. |
| `inconsistent-entity` | aviso | Una entidad sin un componente que tienen todas las que declararon su misma forma. Una migración de creación o una factory que el proyecto ya tenía donde el generador las habría escrito —la de `users` y la `UserFactory` de Laravel, que el generador no toca— cuentan como presentes. |
| `route-prefix` | error | El `API_ROUTE_PREFIX` del módulo JS —el de un modelo o el de un `controllers[]`— dejó de cuadrar con el `->as()` del RouteServiceProvider. |
| `route-not-declared` | error | Una ruta (con o sin nombre), un método del controlador, un request o una vista de una acción o un endpoint que el modelo no declara. Distingue lo escrito a mano de lo que generó LaraPack para algo que ya no está en el laraimport. |
| `endpoint-missing` | error | A un endpoint declarado le falta una pieza: su método, su ruta, su request, su habilidad, su operación o, con interfaz, su función en el contrato JS. El mensaje dice qué escribir. |
| `immutable-write` | error | Un camino de escritura en un modelo `immutable`, o su modelo sin la guarda que rechaza modificaciones. |
| `secret-exposed` | error | Una columna `secret` fuera de `$hidden`, en la exportación, en el Resource o en la tabla. |
| `endpoint-tests-outdated` | aviso | Un `<Modelo>EndpointsTest` sin alguna de las pruebas que cierran la autorización (`test_…_cada_accion_requiere_sesion`, `…_cada_accion_pregunta_a_la_politica` y, si hay listado, `…_index_pasa_por_su_managed_filter`): se generó antes de 9.1. Ese test no se regenera ni está en el manifiesto, así que no se reescribe: el mensaje dice cómo traerlas. |
| `contract-outdated` | error | Contra el `laraimport.json` de la raíz, con la huella que la importación anota en el manifiesto (`"contract"`, 9.4.0): lo generado de un modelo corresponde a otro contrato —su declaración, el prefijo de tablas o el modelo al que apunta una de sus claves ajenas cambió y no se volvió a importar, a mano o al fusionar dos ramas—; el laraimport declara un modelo del que no hay nada generado; o el manifiesto registra uno que el laraimport ya no declara. Escribir lo mismo de otra forma (el valor por omisión dicho a mano, las claves en otro orden) no cuenta. Un manifiesto anterior a 9.4.0 no trae huella y no se compara hasta el primer `import --force`. |
| `manifest-unreadable` | error | `.larapack/manifest.json` existe y no se puede leer: marcadores de conflicto de git o JSON roto. Antes se leía como vacío y la siguiente importación lo reescribía; ahora ningún comando lo toca, y `larapack:reconcile` lo recompone de las dos ramas. |
| `merge-conflict` | error | Un conflicto de git sin resolver (`<<<<<<<`) en el laraimport, en un archivo de estado de `.larapack/`, en algo generado o en el código del proyecto. |
| `migration-duplicate` | error | Dos migraciones que crean la misma tabla o añaden la misma columna sin que nada la quite entre medias, si al menos una la generó LaraPack: cada una corre sola y las dos juntas tumban `migrate`. Lo que no se lee con seguridad (un `if`, `Schema::hasColumn`, SQL crudo) no cuenta. |
| `route-duplicate` | error | Un archivo de rutas generado que registra dos veces el mismo verbo y la misma URI: Laravel se queda con la última. |
| `relation-missing` | aviso | Contra el mismo `laraimport.json`: una relación de `load_relations` que ni el modelo ni sus traits (`Models/Traits/*/<Modelo>*.php`) definen. El trait de relaciones se escribe una sola vez y es del proyecto, así que no la recibe al reimportar. El mensaje trae el método y el `use` exactos; `larapack:fix relation-missing` los añade al trait si es seguro. |
| `manifest-declaration` | error / aviso | Contra el `laraimport.json` de la raíz: lo que el manifiesto anota de la forma de un modelo —acciones, `immutable`, columnas `secret`, endpoints— no es lo que declara el contrato (error), o el contrato declara un modelo que el manifiesto no tiene (aviso). Las cuatro comprobaciones de arriba miran el código contra esa anotación: sin esto, borrarla del manifiesto las apagaba con el contrato intacto. `larapack:import` la vuelve a escribir. |
| `model-lists-outdated` | aviso (info si sólo sobra o difiere) | Contra el `laraimport.json` de la raíz, sin regenerar: a `$fillable`, `$hidden`, `$creatable`, `$updatable`, `$export_cols`, `$loadable_relations`, `$loadable_counts` o `casts()` del modelo le falta lo que el contrato declara —típico de un modelo editado a mano tras añadir una columna—. `larapack:import --force` lo completa sin tocar el resto del modelo. Lo que sobra o un cast con otro valor sale como info y no se cambia solo. |

Sobre todo el código, lo haya generado LaraPack o no, en la raíz y en los
paquetes locales (repositorios `path` y `packages/*`), y aunque no haya
manifiesto:

| Comprobación | Nivel | Qué detecta |
| --- | --- | --- |
| `controller-shape` | error | Una acción de controlador que hace algo más que `return $request->handle();`: recibe `Request` o `FormRequest` base, llama a `validate()`, pasa una expresión a `handle()`. También `__call`, un `callAction()` redefinido, un `__destruct()` con cuerpo, un constructor que hace algo más que asignar lo inyectado y registrar middleware, y un `middleware()` o un `getMiddleware()` con un closure. Cuenta igual la acción que el controlador **hereda** de un trait o de un padre del proyecto (estén donde estén), y la de una clase del proyecto de fuera de `Http/Controllers` que un `routes/*.php` pone como acción (`[Exportar::class, 'run']`, `Exportar::class`, `Route::resource()`): para el router es un controlador. |
| `request-handle` | error | La request de una acción no define `handle()`. Una de `vendor/` sólo se informa. |
| `controller-concern` | error / aviso | Un trait con lógica en `Http/Controllers`: error si lo usa un controlador, aviso si sólo lo usan requests (va en `Http/Requests/Concerns`). |
| `hand-rolled` | aviso / info | Una acción marcada `#[HandRolled('razón')]`: aviso sin candado; info si el dueño la aprobó en `.larapack/hand-rolled.lock`. Sin razón, error. |
| `hand-rolled-unapproved` | error | Con candado: una excepción que no está aprobada, o cuya razón o cuyo código (la huella) cambió desde que se aprobó. |
| `hand-rolled-stale` | aviso | Con candado: una aprobación de algo que ya no lleva `#[HandRolled]`. |
| `route-closure` | aviso | Un closure con cuerpo como acción de una ruta, o una acción que no se puede leer sin ejecutarla (una variable, `funcion(...)`, un objeto, un closure dentro de un array). Si es el fallback de la SPA de laravel-setup <= 7.2.0, el mensaje dice que `larapack:fix` lo corrige. |
| `index-managed` | aviso | Una request que usa el `Builder` de SearchSurge sin forzar `managed`: el listado se salta `ManagedFilter::canView()`. |
| `resource-appends` | aviso | Un `setAppends()` que recibe lo que manda el cliente sin una lista blanca. |

Las dos últimas encuentran lo que se generó antes de 9.0 y lo que alguien copie
de ello; lo que se genera ahora ya sale protegido. Y las dos se arreglan solas:

```
php artisan larapack:fix index-managed resource-appends --dry-run   # el diff de cada archivo
php artisan larapack:fix index-managed resource-appends             # escribe
php artisan larapack:fix index-managed --path=packages/school-library --format=json
php artisan larapack:fix index-managed resource-appends --package=school-library --dry-run
php artisan larapack:fix index-managed resource-appends --package=app --format=json
```

`larapack:fix` hace en cada archivo el mismo cambio, sacado de la plantilla
actual: en el IndexRequest, `$this->merge(['managed' => true])` al principio de
`prepareForValidation()` (si no existe lo crea, y si hereda uno del proyecto lo
llama); en el Resource, el bloque de `$appendable` en lugar del `setAppends()`
viejo, y la propiedad si falta. Lee tokens, no busca con expresiones regulares,
y lo que no tiene una forma reconocida no lo toca: lo devuelve como `skipped`
con la razón, y entonces sale con código distinto de cero. Nada se da por
arreglado hasta que el resultado parsea y `verify` ya no lo marca, así que
correrlo dos veces no cambia nada la segunda. Si el proyecto tiene Pint, lo pasa
por lo que escribió; lo que el manifiesto conocía sin editar se vuelve a anotar.
Con `--format=json`, un documento con `fixed`, `skipped` y `unchanged` por
comprobación.

**Sólo toca lo que viene del generador**: reescribe `prepareForValidation()` y
el bloque `setAppends()` cuando tienen la forma generada; si no, `skipped`. La
lógica propia que haya alrededor —otros métodos, sentencias propias en
`prepareForValidation()`, el resto de `toArray()`— no se pierde.

**El fallback de la SPA de laravel-setup <= 7.2.0** (`route-closure`). Las
aplicaciones creadas con laravel-setup hasta la 7.2.0 traen en `routes/web.php`
un `Route::fallback(function () { abort_if(...); return view('app'); })`, y
con `--strict` —la puerta de `larapack:ci`— nunca pasan. La 7.2.1 ya lo escribe
bien para las nuevas; las que existen se corrigen así:

```
php artisan larapack:fix route-closure --dry-run
php artisan larapack:fix route-closure
php artisan larapack:verify --strict
```

Crea `app/Http/Controllers/SpaController.php` y `app/Http/Requests/SpaRequest.php`
con el contenido de laravel-setup 7.2.1 (la decisión del 404 para `api/*` y JSON
pasa a `SpaRequest::handle()`; el comportamiento no cambia), cambia el fallback
por `Route::fallback(SpaController::class)` con su `use`, y la raíz
`Route::get('/', fn () => view('app'))->name('app')` por
`Route::view('/', 'app')->name('app')`. Lo demás del archivo —otras rutas,
comentarios, el orden— no se toca.

Reconoce **ese closure y nada más**, comparando token a token: sólo pueden
variar el espacio en blanco, las comillas y el orden de los dos operandos del
`||`. Un comentario dentro, un parámetro, otra vista, otro código de estado,
`static` o un `->name()` encadenado ya son lógica del proyecto (el fallback de
school-management, que recibe `HostLandings`, es uno). Y sólo en el
`routes/web.php` de la raíz: en un paquete, SpaController no sería suyo. Si
SpaController o SpaRequest ya existen y no son los de 7.2.1 (sin contar el
espacio en blanco), no se sobrescriben y no se toca nada: `skipped` con la
razón. Tampoco sin `App\` en el `autoload.psr-4` de la aplicación ni sin
`App\Http\Controllers\Controller`. Los tres archivos van juntos: si Pint deja
uno sin parsear, se devuelven los tres. **Cualquier otro closure de las rutas
se salta** con el mensaje de `verify`, porque llevarlo a un controlador es
decidir dónde va su lógica; por eso en un proyecto como expediente, con más
closures propios, el comando corrige el fallback y sale con código distinto de
cero. Las líneas de esos mensajes son las del archivo antes de corregirlo.

`--path` acota a un subdirectorio de la raíz y `--package` (repetible) a un
paquete local, por el nombre de su directorio en `packages/` o su nombre de
Composer, o a `app`: el núcleo, lo que no cuelga de ningún paquete. Las dos se
combinan, y un paquete que no existe falla con la lista de los que hay.

Además reporta dos cosas **sin arreglarlas**, que no cambian el código de
salida:

- **`admin_path_missing`** (en `index-managed`): los `ManagedFilter` cuyo
  `canView()` no tiene camino para el administrador. Con `managed` forzado,
  `canView()` acota a todos —el `before()` de la política no lo salta— y el
  administrador vería el listado vacío. Cuenta como camino un `return $query;`
  en una rama (el cuerpo de la plantilla también: no restringe a nadie) o una
  llamada reconocible de alcance completo (`unrestricted`, `isUnrestricted`,
  `viewAny`, `isAdmin`, `can('viewAny', ...)`), también dentro de los soportes
  del proyecto que `canView()` llama estáticamente. Un ternario
  `? ... : $query` no cuenta. Los IndexRequest cuyo filtro no se localiza salen
  en `managed_filter_unresolved`. **Es una heurística de lectura, no una
  prueba**: el reporte se revisa a mano.
- **`appendable_proposals`** (en `resource-appends`): por Resource, los
  accessors que el front pide con `appends` (`appends[]=x`, `appends: [...]`,
  `params.appends`...) en `resources/` y en el `resources/{react,js,vue}` de
  cada paquete, con `exists` según el modelo o sus traits declaren el accessor.
  Lo que no se puede asociar a un Resource sale «sin asociar» con su
  archivo:línea.

Un `$appendable` vacío deja de añadir lo que pida el cliente. Si la interfaz
pedía accessors con `appends[]`, decláralos en la lista de cada Resource.
`appendable_proposals` es el punto de partida, **no la lista**: son propuestas
sin confirmar, y una lista mal hecha deja de mostrar un dato en pantalla.
`larapack:fix` nunca las escribe.

**Qué no mira la guardia, a propósito.** Sólo las clases de `Http/Controllers`,
`Http/Requests` y `Http/Resources`. Un componente de Livewire, un recurso de
Filament o un controlador fuera de `Http/Controllers` no reciben un FormRequest
ni delegan en su `handle()`: exigirles esa forma sería un falso positivo en cada
archivo.

**El controlador sólo hace `return $request->handle();`, también el que se
escribe a mano.** Un endpoint que no es CRUD se
[declara](#endpoints-que-no-son-crud-endpoints-y-controllers); si de verdad
tiene que escribirse a mano, la autorización, la validación y el trabajo van en
su `FormRequest`. Lo que no puede ser así —un webhook que comprueba la firma
sobre el cuerpo en bruto, un canje OAuth con sus propios errores— lo marca el
dueño del proyecto:

```php
use Innoboxrr\LarapackGenerator\Attributes\HandRolled;

#[HandRolled('La firma se calcula sobre el cuerpo en bruto.')]
class StripeWebhookController { ... }
```

No es un arreglo que un agente aplique para pasar: es una excepción que aprueba
una persona, y sigue a la vista. **La aprobación es un archivo**,
`.larapack/hand-rolled.lock`, que el dueño mantiene con `larapack:hand-rolled`
y comitea:

```
php artisan larapack:hand-rolled list                           # cada excepción y su estado
php artisan larapack:hand-rolled approve --all                  # o una a una:
php artisan larapack:hand-rolled approve TokenController::store # basta el final del nombre
php artisan larapack:hand-rolled revoke 'App\Http\Controllers\Integrations\InboundWebhookController'
```

Guarda el objetivo (`Clase` o `Clase::metodo`, con el nombre completo), la
razón y la huella del código —sha256 de los tokens, sin espacios ni
comentarios: de un método, su firma (con el `&` si devuelve por referencia) y
su cuerpo; de una clase, todos sus métodos, su padre y sus traits—, ordenado y
estable. Cambiar la razón o el
código invalida la aprobación: a una clase aprobada no se le añade una acción
sin que el dueño la vuelva a aprobar, y ese diff del candado es el que revisa.
`approve` recalcula la huella; sin nada que aprobar, `approve --all` no crea un
candado vacío.

**`approve` y `revoke` los confirma una persona**, también en un proyecto sin la
guardia ni el hook de git: el comando enseña en la terminal lo que va a aprobar
o retirar —el objetivo, la razón, lo que cubre y el mensaje del hallazgo— y hay
que escribir `apruebo <n>` (`retiro <n>`). La pregunta va a `/dev/tty`, no a la
entrada estándar: una tubería no la contesta, y sin terminal no se cambia nada
(y sale con error). Una persona sin terminal aprueba en el **workflow de
aprobación** de GitHub Actions (`larapack:ci --approval`), que lanza a mano:
queda a nombre de su cuenta y con la corrida en el candado (`approved_by`,
`approved_run`), y el job de la puerta las anota en el diff del PR y comprueba
con GitHub que la corrida es la que dicen. Fuera de ese workflow, nombrarse con
`LARAPACK_APPROVER` y `--approver` no aprueba nada, y la guardia de los agentes
lo bloquea igual. Los pasos y lo que no garantiza, en
[docs/realign/exceptions.md](docs/realign/exceptions.md#aprobar-sin-terminal-el-workflow-de-aprobación).
En Windows vale la consola (PowerShell, cmd); desde Git Bash (mintty) no hay
forma fiable de saber si hay alguien delante, así que se corre desde PowerShell
o con `winpty`. Sin candado, `verify` la lista como aviso y con `--strict` falla,
como en 9.0. Con candado, lo aprobado se informa y `--strict` pasa; lo que no
está aprobado es error (`hand-rolled-unapproved`) y lo aprobado que ya no está
en el código, aviso (`hand-rolled-stale`). El candado es de la raíz sobre la que
corre `verify`: un paquete con su propia CI lleva el suyo. Que sólo lo toque el
dueño lo hacen CODEOWNERS y la rama protegida (`larapack:ci --owner`, en «La CI
y la publicación») y, para los agentes, la guardia.

`--check=<nombre>` se repite para correr varias; un nombre que no existe falla
en vez de dar un verde falso.

**Con paquetes locales** (los repositorios `path` del `composer.json` y
`packages/*`), `verify` en la raíz lee además el manifiesto de cada uno que lo
tenga (`packages/<p>/.larapack/manifest.json`) y le pasa las comprobaciones
del manifiesto, contra su propia raíz; las del código ya cubren todo el
proyecto. Cada hallazgo lleva `package` —el nombre de Composer del paquete, o
`null` si es del núcleo— y la ruta relativa a la raíz del proyecto. Un
repositorio `path` que apunta fuera de la raíz (`../contracts`) es una
dependencia: su manifiesto no se lee.

```
php artisan larapack:verify --package=school-library        # sólo ese (directorio, ruta o nombre de Composer)
php artisan larapack:verify --package=app                   # sólo el núcleo
php artisan larapack:verify --no-packages                   # sin los manifiestos de los paquetes, como antes de 9.3.1
php artisan larapack:verify --path=app/Http/Controllers/X.php   # sólo lo de ese archivo o directorio (9.4.0)
```

La salida de texto termina con una línea por paquete; la JSON trae `summary`,
una fila por raíz medida (`package`, `path`, `manifest`, `errors`, `warnings`,
`info`), y sus totales suman los del informe. Con `--root=packages/<p>` se mide
ese paquete solo, con las rutas relativas a él.

Devuelve un código distinto de cero si hay errores, así que sirve como puerta en
la CI. La salida en JSON está pensada para que un agente lea qué corregir:

```json
{
  "ok": false,
  "errors": 1,
  "warnings": 0,
  "findings": [
    {
      "level": "error",
      "check": "missing-file",
      "model": "Post",
      "file": "src/Policies/PostPolicy.php",
      "message": "Se generó pero ya no existe. Regenéralo con --force o retíralo del manifiesto.",
      "package": null
    }
  ],
  "summary": [
    { "package": null, "path": ".", "manifest": true, "errors": 1, "warnings": 0, "info": 0 }
  ]
}
```

No intenta adivinar si una clase «tiene demasiada lógica»: esa clase de
comprobación produce falsos positivos y acaba desactivándose. Sólo verifica lo
que es determinista: una acción de controlador tiene una forma exacta, y lee los
archivos sin cargarlos ni ejecutarlos.

---

## La interfaz: Vue y React

La UI vive **dentro del paquete**, junto al backend que consume, y se publica
como su propio paquete npm:

```
packages/<feature>/
  composer.json                 -> vendor/<feature>          (Laravel)
  resources/vue/
    package.json                -> vendor-<feature>          (npm)
    src/models/<entidad>/...
  resources/react/
    package.json                -> vendor-<feature>-react    (npm)
    src/models/<entidad>/...
```

```
php vendor/bin/builder larapack:import --vue
php vendor/bin/builder larapack:import --react
php vendor/bin/builder larapack:import --vue --react
```

Los dos módulos salen del mismo `laraimport.json` y tienen exactamente la misma
estructura. **`src/models/<entidad>/index.js` es el mismo archivo en los dos**:
funciones puras y llamadas HTTP —`API_ROUTE_PREFIX`, `crudActions()`,
`dataTableHead()`, `dataTableSort()` y las funciones CRUD—, sin nada de un
framework de UI.

| | Vue | React |
|---|---|---|
| Componentes | `<script setup>`, `.vue` | funciones, `.jsx` |
| Enlace de datos | `v-model` | `value` + `onChange(valor)` |
| Store | Pinia | Zustand, con la misma superficie |
| Router | vue-router 4 | React Router 7 |
| Formularios y piezas | `innoboxrr-form-elements` | `innoboxrr-react-form-elements` |
| Tabla | `innoboxrr-vue-datatable` | `innoboxrr-react-datatable` |

Los dos paquetes de formularios exportan los mismos 37 nombres, así que el
`form_component` del `laraimport` vale igual para los dos.


**Las relaciones que el contrato declara y el trait no tiene** (`relation-missing`):

```
php artisan larapack:fix relation-missing --dry-run
php artisan larapack:fix relation-missing
```

El trait de relaciones (`Models/Traits/Relations/<Modelo>Relations.php`) es un
hueco del proyecto: se escribe una vez y no se regenera. Esto le **añade** al
final el método que escribiría el generador —`public function <nombre>()` con
`return $this-><tipo>(<Relacionado>::class);`— y su `use` detrás del último
import, sin tocar nada más. Sólo si es seguro: el archivo tiene un único trait,
nadie define ya ese nombre (ni el modelo ni ninguno de sus traits) y el nombre
corto del modelo relacionado no está importado para otra clase; si no, `skipped`
con la razón, y el mensaje de `verify` trae el código para hacerlo a mano. Lee
el `laraimport.json` de la raíz de cada proyecto o paquete con manifiesto.

### Cómo se usa

Las vistas se usan como una aplicación de escritorio:

- **El índice deja la tabla montada.** El alta se abre en un drawer encima; al
  guardar, la tabla se recarga en su sitio con `refresh()`, sin perder página,
  orden ni filtros.
- **El detalle** enseña la forma del registro mientras llega y abre la edición en
  otro drawer sobre la ficha.
- **Las rutas conservan sus nombres**: un enlace a `AdminCreatePost` o
  `AdminEditPost` abre el drawer que toca.
- **Crear, guardar y borrar lo confirman con un aviso**; borrar y exportar
  preguntan con la confirmación del tema.
- **Las acciones de un registro son un menú desplegable**, y **Ctrl+K** abre la
  paleta de comandos del índice: crear, exportar y recargar.
- **La tabla** resuelve los permisos de cada fila antes de abrir su menú, pinta
  esqueletos mientras carga y explica un 403 en lugar de enseñar una tabla vacía.
- **Seleccionar filas** abre la barra de acciones masivas: borrar las
  seleccionadas —también las de otras páginas— y, por cada columna con `enum`,
  ponerles un valor («Estado: Publicado»). Las declara `bulkActions()` en el
  contrato, y la tabla llama a `callback(ids, filas, params)`.
- **Una columna de texto de una línea que el formulario edita se edita en su
  celda**: clic, Enter o salir guarda sólo ese campo con `updateField()`, y si la
  API lo rechaza la celda enseña el mensaje de la regla sin cerrarse. Las dos
  tablas lo pintan con `ClickToEditComponent`; el contrato sólo nombra el
  componente, y cada widget `DataTable` se lo da.
- **Exportar avisa** al pedirse, desde la barra o desde la paleta: el archivo
  llega después, por notificación.

Un formulario no navega al guardar: avisa (`updateData` en Vue, `onUpdateData` en
React), y la vista que abrió el drawer decide qué pasa.

### El aspecto

El módulo generado **no necesita ningún framework de CSS**. Todo sale de
`innoboxrr-form-core`, y `resources/<ui>/src/theme.js` lo importa una vez:

```js
import 'innoboxrr-form-core/styles'
```

Colores, formas y densidad son variables CSS:

```css
:root {
    --fe-primary: #7c3aed;
    --fe-radius: 10px;
    --fe-density: 0.875;          /* interfaz más compacta */
    --fe-table-max-height: 70vh;  /* cabecera de la tabla fija al bajar */
}
```

El modo oscuro responde a la preferencia del sistema y a un `data-theme="dark"`
en la raíz. `setTheme` queda para apuntar un token a las clases de otro sistema
visual, si la aplicación ya tiene el suyo.

Los iconos se piden **por nombre semántico** —`plus`, `edit`, `delete`, `show`,
`actions`— y el mapa decide de qué colección salen:

```js
setIcons({ plus: 'lucide:plus', delete: 'lucide:trash-2' })
```

Un `Resource` de Laravel emite también el nombre semántico: `'icon' => 'show'`,
no `'fa-eye'`.

### Los textos

Todo texto que se ve es **una clave en inglés** que se traduce al pintarse:
`t('Create :name', { name: t('Post') })` en el front, `__('Show')` en Laravel.
Así la pantalla habla un solo idioma, el que elige la aplicación.

- LaraPack escribe `resources/<ui>/src/locales/es.json` y `en.json`, y el
  módulo los exporta como `translations`. Al volver a generar suma las claves que
  falten y **nunca toca una traducción escrita**.
- Los textos propios de LaraPack llegan ya traducidos al español. El nombre del
  modelo y de sus campos no los puede saber: quedan con `""` en `es.json`, y
  mientras lo estén se ve la clave.
- Los títulos de ruta se traducen cuando el router los lee, así que da igual si
  el módulo se importa antes o después de `setLocale()`.
- En Laravel, `lang/es.json` del paquete trae las acciones de cada fila y el
  correo de exportación; la aplicación puede corregirlos en su propio
  `lang/es.json`.
- `npm run locale` (`innoboxrr-locale-generator`) recoge las claves de lo que
  escribas a mano.
- La clave es el valor que pide `t()` al ejecutarse, con los escapes de la
  cadena resueltos (`t('Dos\nlíneas')` es «Dos», salto, «líneas»). Un archivo de
  `src` que no está en UTF-8 no aporta claves y no estropea el JSON.

---

## Montar un paquete en una aplicación

### Backend

```
composer require acme/catalogo
php artisan migrate
```

Los proveedores se descubren solos. Lo que el paquete da por hecho de la
aplicación:

| Qué | Por qué |
|---|---|
| `laravel/sanctum` (`php artisan install:api`) | Las rutas usan `auth:sanctum`. Comprueba que quedó instalado con `composer show laravel/sanctum`: `install:api` usa el `composer` del PATH y, si falla, no lo dice. |
| `$middleware->statefulApi()` en `bootstrap/app.php` | El administrador llama a la API con la cookie de sesión. Sin esto, cada petición responde 401. |
| Usuario `Notifiable` | La exportación avisa al usuario por correo. |
| `isAdmin()` en el usuario, opcional | `before()` de cada política deja pasar al administrador. |
| `JsonResource::withoutWrapping()` en el `AppServiceProvider` | La tabla espera `data`, `meta` y `links` en la raíz; sin esto sale vacía. |
| `innoboxrr/routes-to-json` | El front resuelve cada URL por el nombre de la ruta. |
| El idioma de la petición (`App::setLocale`) | Las acciones de cada fila y el correo de exportación salen en ese idioma. El paquete trae `lang/es.json` y la aplicación puede corregirlo en el suyo. |

```php
// app/Providers/AppServiceProvider.php
use Illuminate\Http\Resources\Json\JsonResource;

public function boot(): void
{
    JsonResource::withoutWrapping();
}

// bootstrap/app.php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->statefulApi();
})
```

La exportación funciona recién instalado el paquete: trae `maatwebsite/excel`,
guarda el archivo en el disco `local` y avisa por correo con un enlace firmado.
Para avisar también en la base de datos, crea la tabla de notificaciones
(`php artisan make:notifications-table`) y añade `database` a
`notification_via` en la configuración del paquete.

El front no escribe URLs: las pide por nombre con `innoboxrr-route-resolver`,
que no es Ziggy. La cadena es:

```
php artisan route:json        (innoboxrr/routes-to-json)
  -> routes.json
  -> setRoutes(routes) al arrancar el front
  -> route('api.acme.catalogo.product.index')
```

Si se añade un endpoint, hay que volver a exportar `routes.json`.

### Frontend con Vue

El módulo se instala como cualquier paquete npm (publicado, o con
`"file:vendor/acme/catalogo/resources/vue"` mientras se desarrolla). Necesita
`vue`, `vue-router` 4 o 5 y `pinia` 3 o 4 en la aplicación, y el plugin de Vue en
Vite:

```
npm install vue vue-router pinia @vitejs/plugin-vue
```

vue-router 5 instala desde `innoboxrr-vue-datatable` 3.2.0, que es el piso del
módulo. Instalado desde una carpeta, conviene decirle
a Vite que use una sola copia de cada uno:

```js
// vite.config.js
resolve: { dedupe: ['vue', 'vue-router', 'pinia'] },
```

```js
// main.js
import { createApp } from 'vue'
import { createPinia } from 'pinia'
import { createRouter, createWebHistory } from 'vue-router'
import { setRoutes } from 'innoboxrr-route-resolver'
import { addTranslations, setLocale } from 'innoboxrr-i18n'

import 'acme-catalogo/src/theme.js'
import catalogo, { routes as catalogoRoutes, translations as catalogoTranslations } from 'acme-catalogo'

import routes from './routes.json'
import App from './App.vue'
import AdminLayout from './AdminLayout.vue'

setRoutes(routes)

// Los textos del módulo primero y los de la aplicación encima, para poder
// corregirlos. Sin esto la pantalla sale con las claves en inglés.
addTranslations(catalogoTranslations)
addTranslations(import.meta.glob('/resources/locales/*.json', { eager: true }))
setLocale(document.documentElement.lang)

const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/admin', component: AdminLayout, children: catalogoRoutes },
    ],
})

// Qué ruta pide sesión lo declara la ruta (`meta.auth`); decide la aplicación.
router.beforeEach((to) => (to.meta.auth && ! isLoggedIn() ? '/login' : true))

createApp(App).use(createPinia()).use(router).use(catalogo).mount('#app')
```

```vue
<!-- App.vue: los avisos y la confirmación se montan una sola vez -->
<template>
    <RouterView />
    <ToastRegionComponent />
    <ConfirmHostComponent />
</template>

<script setup>
    import { RouterView } from 'vue-router'
    import { ConfirmHostComponent, ToastRegionComponent } from 'innoboxrr-form-elements'
</script>
```

### Frontend con React

Necesita `react`, `react-dom`, `react-router-dom` 7 y `zustand`. React Router no
tiene rutas con nombre, así que el módulo registra las suyas con el mismo prefijo
con el que se montan:

```jsx
// main.jsx
import { createRoot } from 'react-dom/client'
import { createBrowserRouter, Outlet, RouterProvider } from 'react-router-dom'
import { setRoutes } from 'innoboxrr-route-resolver'
import { addTranslations, setLocale } from 'innoboxrr-i18n'
import { ConfirmHostComponent, ToastRegionComponent } from 'innoboxrr-react-form-elements'

import 'acme-catalogo-react/src/theme.js'
import { registerModuleRoutes, routes as catalogoRoutes, translations as catalogoTranslations } from 'acme-catalogo-react'

import routes from './routes.json'

setRoutes(routes)
registerModuleRoutes('/admin')

addTranslations(catalogoTranslations)
addTranslations(import.meta.glob('/resources/locales/*.json', { eager: true }))
setLocale(document.documentElement.lang)

function AdminLayout() {
    // Qué ruta pide sesión lo declara la ruta (`handle.auth`); decide la aplicación.
    return (
        <>
            <Outlet />
            <ToastRegionComponent />
            <ConfirmHostComponent />
        </>
    )
}

const router = createBrowserRouter([
    { path: '/admin', element: <AdminLayout />, children: catalogoRoutes },
])

createRoot(document.getElementById('app')).render(<RouterProvider router={router} />)
```

Desde una vista React se navega con `buildPath('AdminShowProduct', { id })` de
`innoboxrr-react-datatable`, nunca con una ruta escrita a mano.

---

### Generar dentro de la aplicación

LaraPack también genera en una aplicación Laravel, sin paquete de por medio:
cuando el `composer.json` es de tipo `project`, escribe en `app/` con el
namespace `App\`.

- La API queda en `routes/api/models/<modelo>.php`, con el nombre del modelo en
  snake_case: `OrderLine` va a `order_line.php`, con el prefijo
  `api/app/order_line` y los nombres `api.app.order_line.*`.
- `larapack:route-service-provider` crea `app/Providers/RouteServiceProvider.php`,
  que carga esos archivos, y `larapack:event-service-provider` crea
  `app/Providers/EventServiceProvider.php`, que conecta los listeners de
  `app/Http/Events`. **Registra los dos en `bootstrap/providers.php`**: Laravel
  no descubre proveedores en el `composer.json` de la aplicación, y sin el de
  eventos la exportación nunca avisa a quien la pidió.
- Las factories van a `Database\Factories` y los tests a `Tests\Feature\Models`,
  los namespaces que ya declara el `composer.json` de Laravel. Los tests extienden
  el `tests/TestCase.php` de la aplicación, así que no cuentan con él: inician
  sesión en Sanctum con la factory del modelo de `auth.providers.users.model` y
  abren la autorización en su propio `setUp()`.
- La exportación pide sus vistas sin namespace (`excel.<modelo>`, en
  `resources/views/excel`) y lee `larapack.notification_via`,
  `larapack.export_disk` y `larapack.excel_view`. Sin `config/larapack.php`
  funciona con los valores por defecto: correo y disco `local`. Para cambiarlos,
  `larapack:config` lo crea; nunca escribe en `config/app.php`, que es de
  Laravel.
- Una migración de creación que LaraPack no generó, como la de `users` que trae
  Laravel, no se compara con el laraimport: `larapack:import` la omite («no la
  generó LaraPack») y no escribe alteraciones contra ella. Si `users` necesita
  más columnas, escribe tú la migración.
- El módulo de la interfaz va a `resources/<ui>/src`, sin `package.json` ni
  `vite.config.js`: se compila con los de la aplicación, que tiene que declarar
  las dependencias del módulo.

`innoboxrr/laravel-setup` parte de aquí: genera el usuario de la aplicación base
con `authenticatable` y monta su administrador.

## La línea base y la publicación

### La línea base

`larapack:verify` mira un paquete contra su propio manifiesto. `larapack:audit`
lo mira contra las versiones que rigen a todos:

```
php vendor/bin/builder larapack:audit                    # el paquete actual
php vendor/bin/builder larapack:audit packages --all     # todos los de un directorio
php vendor/bin/builder larapack:audit --format=json --strict
```

Esas versiones viven en un solo archivo, `ecosystem.json`: PHP, `illuminate/*`,
`orchestra/testbench`, las dependencias internas de Composer y las de npm que el
módulo generado pide. El audit comprueba además que el paquete tenga tests de
verdad y los workflows de publicación, y que `composer.json` no fije su propia
`version`: Composer descarta cada tag que no coincide con ella, así que una
publicación nueva quedaría invisible.

Un paquete que no pasa el audit no debería publicarse; por eso lo ejecuta el
`tests.yml` del ecosistema.

**Formato y tipos.** `larapack:new` añade `laravel/pint` y `larastan/larastan` a
`require-dev`, con su `pint.json` (preset `laravel`) y `phpstan.neon.dist`
(nivel 5 sobre `src` y `database`), y un trabajo `quality` en `tests.yml` que
corre `vendor/bin/pint --test` y `vendor/bin/phpstan analyse`. Lo que genera
LaraPack sale formateado y pasa ese análisis, así que un fallo ahí es algo que se
escribió a mano: `vendor/bin/pint` lo formatea. LaraPack pasa el mismo control en
su propia CI.

**Con qué Pint se formatea lo generado.** Por orden: `LARAPACK_PINT` (una ruta, u
`off` para no formatear a propósito), la del proyecto
(`vendor/laravel/pint/builds/pint`) y la que trae el generador —desde 9.3.1
`laravel/pint` es dependencia de LaraPack, así que con `builder` usado desde fuera
y el proyecto sin `vendor/` también se formatea—. Siempre con el `pint.json` del
proyecto si lo tiene; sin él, el preset `laravel`. El informe dice cuál se usó: en
texto, una línea; con `--format=json`, `formatter: {source, pint, config,
message}` junto a `formatted`. Si no hay ninguna, `formatted` es `null` y
`formatter.source` es `none`, nunca un silencio. Pint formatea en un solo núcleo;
con `LARAPACK_PINT_JOBS=<n>` se reparte en hasta `n` procesos a la vez (por
defecto uno; el resultado es el mismo).

**La compilación del front** va sobre Vite 8, la de Laravel 13: el `package.json`
del módulo pide `vite ^8`, y `@vitejs/plugin-vue ^6` o `@vitejs/plugin-react ^6`.

### La CI y la publicación

Un paquete del ecosistema tiene dos workflows que llaman a los reutilizables de
`innoboxrr/.github`:

```yaml
# .github/workflows/tests.yml
on:
    push:
        branches: [main, master]
    pull_request:

jobs:
    tests:
        uses: innoboxrr/.github/.github/workflows/php-tests.yml@main
```

```yaml
# .github/workflows/release.yml
on:
    workflow_run:
        workflows: ['Tests']
        types: [completed]
        branches: [main, master]
    workflow_dispatch:

jobs:
    release:
        permissions:
            contents: write
        uses: innoboxrr/.github/.github/workflows/php-release.yml@main
```

`tests.yml` instala, comprueba la sintaxis, ejecuta `larapack:audit` y corre la
suite. `release.yml` sólo actúa si los tests pasaron: lee `VERSION` y crea ese
tag si no existe. `permissions: contents: write` va en el propio `release.yml`:
un repositorio cuyo permiso por defecto sea de sólo lectura, sin esa línea, no
arranca el workflow y no deja log.

`larapack:new` genera los dos, junto con `VERSION` en 0.1.0. Su `tests.yml`
trae además el job **«LaraPack verify»**, que corre
`larapack:verify --strict --format=json`.

**La puerta de la rama.** Un hook se quita, y un agente sin hooks no lo ve. Lo
que no depende de nadie es la rama protegida: exige el check «LaraPack verify»
y la revisión de los dueños de código. En un proyecto que ya existe:

```
php artisan larapack:ci --dry-run                         # qué escribiría
php artisan larapack:ci --owner=@organizacion/arquitectura
```

- Crea `.github/workflows/larapack.yml` con el job «LaraPack verify» (Artisan
  en una aplicación, el builder en un paquete; el PHP de `config.platform.php`
  o el mínimo con el que se instala `composer.lock`; las `ext-*` de
  `composer.json`; `pull_request` y `push` a la rama por defecto de `origin`;
  `permissions: contents: read` y `actions: read`). Su último paso comprueba
  que la rama exija el check (abajo); el anterior, `larapack:hand-rolled list
  --format=github`, anota en el diff del PR cada aprobación sin terminal del
  candado y comprueba con GitHub su corrida (si no cuadra, el check falla).
- Crea `.github/rulesets/larapack-verify.json`, el ruleset para importar en
  GitHub. El workflow y el ruleset van juntos: si uno de los dos difiere, no
  pisa ninguno sin `--force` ni escribe nada más. No edita otros workflows.
- `--runs-on` (repetible, o una lista JSON) pone el job en tus runners; sin él,
  `ubuntu-latest`, y si otros workflows corren en otro sitio te lo propone. En un
  monorepo donde `verify` tarda minutos, el runner alojado los cobra en cada PR,
  y un job que no arranca deja el check exigido sin llegar.
- Con `--owner` (repetible: `@usuario`, `@organización/equipo` o un correo)
  fusiona en el CODEOWNERS que GitHub ya lee `/.larapack/hand-rolled.lock`,
  `/.github/workflows/` (y, con su línea, el workflow y el de aprobación,
  aunque no exista), `/.githooks/` y las tres rutas de CODEOWNERS, sin
  duplicar ni tocar líneas ajenas. Sin `--owner` no inventa un dueño.
- Con `--approval` crea además `.github/workflows/larapack-approve.yml`, el
  workflow de aprobación sin terminal: lo lanza a mano una persona en Actions
  y aprueba las excepciones a nombre de su cuenta, en una rama nueva para
  revisar en un PR ([docs/realign/exceptions.md](docs/realign/exceptions.md#aprobar-sin-terminal-el-workflow-de-aprobación)).
- Imprime, paso a paso, lo que no puede hacer: proteger la rama. Nunca lo
  ejecuta —cambia quién puede fusionar, y eso lo decide el dueño—.

**Proteger la rama: lo hace el dueño, una vez.** Sin esto, el workflow corre,
sale en rojo y el PR se fusiona igual. Una de tres vías:

1. **En la web, importando el ruleset** (la recomendada):
   `https://github.com/{dueño}/{repo}/settings/rules` → *New ruleset* →
   *Import a ruleset* → `.github/rulesets/larapack-verify.json` → revisar →
   *Create*. El ruleset se aplica a `~DEFAULT_BRANCH` (sigue a la rama por
   defecto aunque se renombre) y exige:
   - el check «LaraPack verify» **fijado a GitHub Actions** (`integration_id`
     15368): un estado con ese nombre publicado con cualquier token con
     `statuses: write` no cuenta;
   - un PR con la revisión de los dueños de código, que se descarta si después
     se empuja otra cosa (`dismiss_stale_reviews_on_push`): no se aprueba el
     candado y luego se cambia;
   - que nadie borre ni reescriba la rama (`deletion`, `non_fast_forward`);
   - sin `bypass_actors`: en un ruleset, ni un administrador se lo salta.
2. **Con la CLI de GitHub**, el mismo archivo:
   ```
   gh api --method POST 'repos/{dueño}/{repo}/rulesets' --input '.github/rulesets/larapack-verify.json'
   ```
   Si ya lo importaste y cambió, `--method PUT 'repos/{dueño}/{repo}/rulesets/ID'`
   con el mismo `--input` (el ID lo da `--check`).
3. **Con la protección clásica de ramas**: `larapack:ci` imprime la orden
   `gh api --method PUT 'repos/{dueño}/{repo}/branches/{rama}/protection'` con
   los campos exactos. PUT sustituye la protección entera: si ya exige otros
   checks, se añaden a la orden. No fija de qué app llega el check: por eso el
   ruleset va primero.

**Lo que la puerta no cierra, dicho claro.**

- **El job corre el código del PR.** Instala las dependencias que dice el
  `composer.json` del PR y ejecuta su `vendor/bin/builder` (o su `artisan`):
  un PR que cambie de dónde sale `innoboxrr/larapack-generator`, que añada un
  script o un plugin de Composer, o que en una aplicación registre un comando
  llamado `larapack:verify`, decide lo que responde el check. `verify` no
  carga el código del proyecto, pero quien lo lanza sí es del PR. Desde un
  paquete no se cierra: si el riesgo importa, pon también `composer.json`,
  `composer.lock` y, en una aplicación, `artisan` y `bootstrap/` a nombre del
  dueño en CODEOWNERS, y revisa esos diffs como revisas el candado.
- **Las acciones van por etiqueta** (`actions/checkout@v5`,
  `shivammathur/setup-php@v2`), no por SHA: fíjalas si tu política lo pide.
- **El workflow de aprobación corre código de la rama con permiso de
  escritura** (`contents: write`, para empujar la rama del candado). Lánzalo
  sobre una rama cuyo diff hayas leído; lo que escribe se revisa igual en el
  PR del candado.
- **`verify` mira la forma, no la intención.** Un `authorize()` que devuelve
  `true`, una política abierta o un `handle()` que hace lo que no debe pasan:
  eso es lo que revisa una persona. Tampoco ve una ruta registrada fuera de
  `routes/*.php` (en un proveedor, con `app('router')`), un componente de
  Livewire o una página de Filament.
- **Con `--owner`, CODEOWNERS cubre** el candado, todos los workflows
  (`/.github/workflows/`: cualquiera puede declarar un job llamado como el
  check exigido), los hooks versionados (`/.githooks/`) y las tres rutas donde
  GitHub busca CODEOWNERS (usa la primera que existe, así que uno nuevo en
  `.github/` le quitaría el sitio al de la raíz). Si ya corriste `larapack:ci
  --owner` con una versión anterior, **vuelve a correrlo**: añade las líneas
  que faltan. La protección clásica (vía 3) pide ahora
  `dismiss_stale_reviews=true`; si la pusiste antes, repite la orden.

En un repositorio privado de una cuenta Free, GitHub no aplica ni rulesets ni
protección de ramas: hace falta Pro, Team o Enterprise. En GitHub Enterprise
Server el id de la app de Actions es otro: cambia o quita `integration_id`
antes de importar, o el check exigido no se cumple nunca.

**Comprobar que quedó: `larapack:ci --check`.** Sólo lee —ni el proyecto ni
GitHub— y dice una de cuatro cosas:

```
php artisan larapack:ci --check                    # o --format=json
php artisan larapack:ci --check --repo=acme/notes --branch=main
```

| Dice | Sale con |
|---|---|
| Exige «LaraPack verify» (con lo que quede abierto: un check sin fijar a Actions, alguien con bypass, nadie que revise el candado) | 0 |
| Protegida, pero no exige el check | 1 |
| Sin protección ni reglas | 1 |
| No se pudo saber (sin token, sin red, sin permiso) — **nunca** se da por protegida | 2 |

Pregunta con `GH_TOKEN` o `GITHUB_TOKEN` (y `GITHUB_API_URL`, `HTTPS_PROXY`) si
están en el entorno, y si no, con `gh` y su sesión. El repositorio sale de
`--repo`, del remoto `origin` o de `GITHUB_REPOSITORY`; la rama, de `--branch`
o de la rama por defecto que dice GitHub. Lee las reglas de los rulesets
(`GET repos/{o}/{r}/rules/branches/{rama}`, que basta con leer el repositorio:
también las de la organización) y la protección clásica
(`GET repos/{o}/{r}/branches/{rama}`). Lo que sólo ve un administrador —quién
tiene bypass, si la clásica exige la revisión de los dueños— lo dice como «sin
comprobar», no como hueco ni como cerrado. Los rulesets en modo *evaluate* no
aplican, y GitHub no los devuelve.

**El workflow lo comprueba en cada corrida.** El último paso de «LaraPack
verify» corre `larapack:ci --check --format=github` con el `GITHUB_TOKEN` del
job: mientras la rama no exija el check, deja un `::warning` en la corrida y en
el PR, y en el resumen del job los pasos con el ruleset entero. No falla el job
(`continue-on-error`): el check exigido es éste, y que su verde dependiera de la
protección sería circular. Los paquetes nuevos (`larapack:new`) traen el mismo
paso. Si tu `larapack.yml` es de 9.2 o anterior, `larapack:ci --force` lo
regenera con él (revisa el diff: es tuyo si lo editaste).

**`larapack:verify` no lo mira, a propósito.** `verify` es la puerta y corre sin
red: en la CI, en el hook y en local. Si dependiera de lo que responde GitHub,
un corte de red o un token sin permisos la pondrían en rojo, y `--strict` sobre
una rama todavía sin proteger fallaría siempre —también el PR que la protege—.
Lo que tiene que estar en GitHub lo dice `--check`, y lo repite cada corrida.

**La puerta sólo vale si nadie entra por fuera de ella.** El ruleset va sin
`bypass_actors`, y la orden clásica pide `enforce_admins=true`: si no, un push
directo a la rama con una cuenta de administrador —un orquestador que sube a
`master` el SHA ya verificado con la cuenta del dueño— se salta
`verify --strict` y la revisión del candado. El precio es que GitHub no deja
aprobar un PR propio: los PR del agente salen de una cuenta que no sea la del
único dueño de código. `--no-enforce-admins` pone el papel de administrador en
`bypass_actors` y deja `enforce_admins=false`, con aviso.

**Lo que esto no cierra.** El paso del workflow avisa, no bloquea: un dueño que
ignora el aviso tiene una puerta abierta. Y la guardia en vivo es de Claude
Code; con otros agentes, la puerta es la rama protegida.

`larapack:audit` avisa con `verify-job` si la CI de un paquete que genera con
LaraPack (su `.larapack/manifest.json` registra modelos o archivos del paquete,
o su `laraimport.json` declara algún modelo) no corre
`larapack:verify --strict`; uno en `packages/` de un repositorio cuya raíz ya
lo corre no avisa, y uno que sólo lo tiene en `require-dev` para auditar, o
con un manifiesto o un laraimport vacíos —su `verify --strict` daría
`empty-manifest`—, tampoco.

---

## Guía de actualización

### Dónde estás

Mira la versión instalada con `composer show innoboxrr/larapack-generator` y
busca tu fila. Las secciones se aplican **en orden**, desde la siguiente a tu
versión hasta la última.

| Estás en | Esfuerzo | Qué rompe | Secciones a seguir |
|---|---|---|---|
| 5.x | Alto | PHP y Laravel, nombres de comandos, sitio del módulo de interfaz, aspecto | [5.x → 6.0](#de-5x-a-60), [6.x → 7.0](#de-6x-a-70) y todas las siguientes |
| 6.x | Medio | El aspecto del módulo, los iconos, la publicación | [6.x → 7.0](#de-6x-a-70) y todas las siguientes |
| 7.0 | Bajo | Nada; `verify` gana comprobaciones | [7.0 → 7.1](#de-70-a-71) y siguientes |
| 7.1 | Bajo | `audit` rechaza `version` en `composer.json` | [7.1 → 7.2](#de-71-a-72) y siguientes |
| 7.2 | Medio | Rutas Vue con `meta.auth`; archivos a regenerar | [7.2 → 7.3](#de-72-a-73) y siguientes |
| 7.3 | Bajo | Nada | [7.3 → 7.4](#de-73-a-74) y siguiente |
| 7.4 | Medio | Datatables 3.0, avisos y confirmación en la aplicación | [7.4 → 7.5](#de-74-a-75) y siguientes |
| 7.5.0 | Bajo | Nada; tres dependencias npm | [7.5.0 → 7.5.1](#de-750-a-751) y siguiente |
| 7.5.1 | Medio | La aplicación carga las traducciones del módulo; algunas claves cambian | [7.5 → 7.6](#de-75-a-76) y siguiente |
| 7.6 | Medio si usas metas; bajo si no | Metas conectadas; traits y support 2.1 | [7.6 → 7.7](#de-76-a-77) y siguiente |
| 7.7.0 | Bajo | La exportación trae Excel y usa el disco `local` | [7.7.0 → 7.7.1](#de-770-a-771) y siguiente |
| 7.7.1 | Bajo | La ficha nombra al registro por su columna | [7.7 → 7.8](#de-77-a-78) y siguiente |
| 7.8 | Bajo | Nada; datatables 3.1 y Vite 8 en el módulo | [7.8 → 7.9](#de-78-a-79) y siguientes |
| 7.9 | Bajo | El proveedor de eventos se regenera | [7.9 → 7.10](#de-79-a-710) y siguiente |
| 7.10.0 | Nada en un paquete; bajo en una aplicación | En una aplicación, factories y tests a regenerar | [7.10.0 → 7.10.1](#de-7100-a-7101) y siguiente |
| 7.10.1 | Nada en un paquete; bajo en una aplicación | En una aplicación, la exportación y su notificación a regenerar | [7.10.1 → 7.10.2](#de-7101-a-7102) y siguiente |
| 7.10.2 | Bajo | Nada; el contrato del modelo deja de mandar el token CSRF por GET | [7.10.2 → 7.10.3](#de-7102-a-7103) y siguientes |
| 7.10.3 | Bajo | Las tablas nuevas restringen las claves ajenas | [7.10 → 8.0](#de-710-a-80) y siguiente |
| 8.0 | Medio, según cuántos controladores escribiste a mano | `verify` revisa todos los controladores; el Resource filtra `appends`; nombres de modelo | [8.0 → 9.0](#de-80-a-90) y siguiente |
| 9.0 | Bajo | Nada; la aprobación de `#[HandRolled]` y la puerta de la CI se activan a mano | [9.0 → 9.1](#de-90-a-91) |

Las notas completas de cada versión están en `CHANGELOG.md`.

### El procedimiento, sea cual sea la versión

1. **Trabaja en una rama, con el árbol limpio** y `.larapack/manifest.json`
   versionado.
2. **Toma la foto de partida** con la versión actual:
   `php vendor/bin/builder larapack:verify --format=json`. Los archivos marcados
   `customised` son los que la regeneración no va a tocar.
3. **Actualiza el generador** con la misma restricción que ya uses (añade `--dev`
   si lo tenías en `require-dev`):

   ```
   composer require innoboxrr/larapack-generator:"^9.0"
   ```

4. **Actualiza las instrucciones del agente**:
   `php vendor/bin/builder larapack:skill --force`.
5. **Valida el contrato**: `php vendor/bin/builder larapack:validate --vue --react`.
   Un esquema nuevo puede señalar algo que antes pasaba.
6. **Regenera**, primero en simulación:

   ```
   php vendor/bin/builder larapack:import --vue --react --dry-run
   php vendor/bin/builder larapack:import --vue --react --force
   ```

   Omite `--vue` o `--react` si el paquete no tiene ese módulo.
7. **Lleva a mano los cambios a lo editado.** Cada archivo que el paso anterior
   conservó por estar editado no recibió los arreglos de la versión; la sección de
   tu versión dice qué cambió en cada uno.
8. **Alinea las dependencias.** `larapack:audit` dice qué versiones de Composer no
   cumplen la línea base. En `resources/<ui>/package.json`, las dependencias
   `innoboxrr-*` tienen que coincidir con `internalNpm` de `ecosystem.json`; si ese
   archivo está marcado como editado, se cambian a mano.
9. **Comprueba**: `larapack:verify`, `vendor/bin/phpunit`, `larapack:audit`,
   `php artisan route:json` si cambió alguna ruta, la compilación del front y una
   pasada por la interfaz en el navegador.

### De 5.x a 6.0

La 6.0 pasa a Laravel 13 y PHP 8.3, cambia los nombres de los comandos y mueve el
módulo de interfaz al paquete. Nada de esto es compatible con la 5.x.

**Requisitos.** PHP `^8.3`, `illuminate/support ^13.0` y
`symfony/console ^7.4 || ^8.0`. Las dependencias internas tienen que ser las de la
línea base actual (`innoboxrr/traits` e `innoboxrr/search-surge`, ver
`ecosystem.json`).

**Comandos.** Cambia scripts, CI y documentación:

```
make:full-model   ->  larapack:full-model
json:importer     ->  larapack:import
remove:full-model ->  larapack:remove-full-model
```

El binario `builder` mantiene los nombres antiguos como alias; Artisan no.

**El contrato.** `laraimport.json` se valida contra un esquema antes de generar.
Ejecuta `larapack:validate` y corrige el JSON hasta que pase. `assignments` y
`filters` quedan obsoletas.

**La interfaz.** El módulo vive en `resources/<vue|react>/` del paquete y se
publica como su propio npm. Actualiza los imports de la aplicación al paquete
nuevo.

**El manifiesto.** Un proyecto generado con la 5.x no tiene
`.larapack/manifest.json`, así que el generador no sabe qué escribió él y no
sobrescribe nada que ya exista, ni con `--force`. Para adoptarlo:

1. Genera sobre una copia limpia: `larapack:import --root=../copia-limpia`.
2. Compara con `git diff --no-index` los archivos que no tocaste.
3. Borra en el proyecto los que no tengan cambios tuyos y vuelve a importar: así
   entran en el manifiesto.
4. Los que sí tengan cambios tuyos, pórtalos a mano sobre la versión nueva o
   déjalos como están, sabiendo que no recibirán arreglos.

**Arreglos que llegan al regenerar.** Formularios que había que enviar dos veces,
migraciones en un orden que hacía fallar `migrate`, reglas con cuantificadores
que borraban `messages()` y `handle()` de la request, y relaciones que apuntaban a
`App\Models` dentro de un paquete.

### De 6.x a 7.0

El módulo de interfaz deja de depender de UIkit, Tailwind y Font Awesome, que
nadie declaraba. **Un módulo de la 6.x no se actualiza cambiando el número**: su
aspecto venía de la aplicación.

**El aspecto.** Regenera el módulo. La aplicación importa una vez el tema de cada
módulo (`import 'acme-catalogo/src/theme.js'`) y deja de necesitar UIkit y Font
Awesome para él. Si la aplicación tenía su propio sistema visual, se conecta con
`setTheme`. Los mixins globales `inputClass` y `buttonClass` ya no se usan.

**Los iconos.** Se piden por nombre semántico. **Traduce los Resources escritos a
mano**: `'icon' => 'fa-eye'` pasa a `'icon' => 'show'`, `fa-edit` a `edit`,
`fa-trash` a `delete`, `fa-plus` a `plus`.

**Componentes globales.** `BreadcrumbsComponent` y `DropdownButtonComponent` ya
no hacen falta: el módulo genera su propio `Breadcrumbs` y su `ActionMenu`. Quita
su registro global si sólo existía para los módulos generados.

**La línea base.** Ejecuta `larapack:audit` y corrige lo que diga: versiones de
PHP, `illuminate/*`, testbench y dependencias internas.

**La publicación.** `bump-patch.yml` publicaba en cada push sin correr tests.
Sustitúyelo por `tests.yml` y `release.yml` (ver
[La CI y la publicación](#la-ci-y-la-publicación)) y crea un archivo `VERSION`
con la versión actual. Para ver los archivos exactos, crea un paquete de
referencia fuera del tuyo con `larapack:new vendor/x /tmp/referencia` y cópialos
de ahí: `--dry-run` construye en un directorio temporal y lo borra al terminar.

### De 7.0 a 7.1

No hay que cambiar nada: un `laraimport.json` que no declara las claves nuevas
genera exactamente lo mismo.

`routes`, `immutable` y `secret` son nuevas. Si en algún modelo **borraste a mano
acciones que sobraban**, `larapack:verify` ahora lo señala como
`route-not-declared` y falla la CI. Declara la forma real en el JSON y regenera
con `--force`:

```json
{ "name": "AuditEvent", "immutable": true, "routes": { "only": ["policies", "index", "show"] } }
```

`immutable-write` y `secret-exposed` también son errores nuevos.

### De 7.1 a 7.2

`larapack:audit` trata como error un `composer.json` que fija su propia
`version`, porque Composer descarta cada tag que no coincide con ella. **Borra la
línea `"version"` del `composer.json`** de tus paquetes y publica desde `VERSION`.

### De 7.2 a 7.3

La 7.3 corrige lo que impedía que un paquete generado arrancara y funcionara
instalado en una aplicación.

**Regenera con `--force`** y, si los editaste, aplica a mano:

| Archivo | Qué cambió |
|---|---|
| `AppServiceProvider` | Carga migraciones, vistas y configuración (venían comentadas). |
| Políticas | Tipan `Authenticatable` en lugar de `App\Models\User`, consultan `isAdmin()` sólo si existe y apagan `forceDelete` en `$exceptAbilities`. |
| `Traits/Storage` | `forceDeleteModel()` ya no hace `abort(403)`. |
| Factories | Dan valor a todos los tipos de columna y usan la factory del modelo relacionado. |
| `tests/TestCase.php` | Registra el paquete, migra, autentica con Sanctum y abre la autorización. En un paquete se genera además `tests/User.php`. |
| Tests de endpoints | Llaman a las rutas por nombre. |

**Rutas del módulo Vue.** Declaran `meta: { auth: true }` y ya no importan
`@router/middleware`. **Si la aplicación protegía las rutas leyendo
`meta.middleware`, pasa a leer `meta.auth`**; en React, `handle.auth`.

**En la aplicación.** Asegura `laravel/sanctum` y
`JsonResource::withoutWrapping()`.

### De 7.3 a 7.4

Nada se rompe.

- Para empezar un paquete, `larapack:new` en lugar de copiar otro.
- Si ejecutaste `larapack:providers` más de una vez, revisa
  `extra.laravel.providers` del `composer.json` y quita los proveedores
  duplicados.
- Si el proyecto tiene `phpunit.xml.dist` y también un `phpunit.xml` generado,
  borra el segundo: tapaba al primero.

### De 7.4 a 7.5

Los módulos generados pasan a usarse como una aplicación de escritorio. Es la
actualización con más cambios en el front desde la 7.0.

**Dependencias npm** de `resources/<ui>/package.json`:

| Paquete | Versión |
|---|---|
| `innoboxrr-form-core` | `^2.6.0` |
| `innoboxrr-form-elements` (Vue) | `^6.4.0` |
| `innoboxrr-react-form-elements` (React) | `^3.4.0` |
| `innoboxrr-vue-datatable` (Vue) | `^3.0.0` |
| `innoboxrr-react-datatable` (React) | `^3.0.0` |

**En la aplicación, una vez:** monta `ToastRegionComponent` y
`ConfirmHostComponent` (ver [Montar un paquete](#frontend-con-vue)). Sin ellos los
avisos no se ven y la confirmación cae en `window.confirm`.

**Regenera con `--force`** y, si los editaste, aplica a mano:

| Archivo | Qué cambió |
|---|---|
| `views/AdminView` | Deja la tabla montada, abre el alta en un drawer y recarga con `refresh()` en lugar de remontar la tabla con una `key`. Añade la paleta de comandos. |
| `views/CreateView`, `views/EditView` | Ya no navegan ni pintan migas: avisan con `updateData` (Vue) u `onUpdateData` (React). **Un formulario editado que navegue al guardar deja el drawer abierto sobre otra página.** |
| `views/ShowView` | Esqueleto mientras llega el registro y edición en drawer. |
| `widgets/DataTable` | Expone `refresh()` (Vue, `defineExpose`) o acepta `ref` (React). |
| `widgets/ModelCard`, `widgets/ModelProfile` | Clases del tema en lugar de Tailwind; borrar avisa y no trata una cancelación como error. |
| `src/components/ActionMenu` | Menú desplegable sobre `MenuComponent`; los elementos admiten `icon`. |
| `models/<kebab>/index.js` | Borrar, borrar para siempre y exportar preguntan con `confirmAction` en lugar de SweetAlert. Cancelar sigue rechazando con `RequestCancelledError`. |

**Si tu código usa los datatables directamente**, la 3.0 no es compatible con la
2.x:

- Ya no existen `NavDropdownComponent`, `IconRouteComponent`,
  `IconLinkComponent`, `DisabledLinkComponent` ni `PaginationComponent` (Vue), ni
  `ActionListComponent` y `DatatableIcon` (React).
- `DataTableComponent` recibe la instancia de TanStack Table.
- Los textos por defecto están en español y se cambian con el prop `labels`.
- Un fallo ya no se reintenta en silencio: se ve y se reintenta a mano.
- Las pruebas en jsdom que abran un menú tienen que simular `@floating-ui/dom`.

Los README de `innoboxrr-vue-datatable` y `innoboxrr-react-datatable` tienen su
propia sección «De 2.x a 3.0».

**Comprueba en el navegador**: crear desde la tabla, editar desde el detalle,
borrar con confirmación, un borrado que falla y la paleta con Ctrl+K.

### De 7.5.0 a 7.5.1

No hay que regenerar. Sube tres dependencias en `resources/<ui>/package.json`:

| Paquete | Versión |
|---|---|
| `innoboxrr-form-core` | `^2.7.0` |
| `innoboxrr-form-elements` (Vue) | `^6.5.0` |
| `innoboxrr-react-form-elements` (React) | `^3.5.0` |

Con ellas los formularios dejan de necesitar Tailwind en la aplicación: las
etiquetas, el grupo repetible, la zona de archivos, las casillas del código y el
avatar salen del tema. Si tu aplicación sobrescribía esos campos con clases de
Tailwind, revisa que sigan viéndose como esperas en claro y en oscuro.

### De 7.5 a 7.6

Lo generado pasa a hablar un solo idioma: el de la aplicación. Todo texto
visible es una clave en inglés, y LaraPack escribe su traducción al español.

**Dependencias npm** de `resources/<ui>/package.json`:

| Paquete | Versión |
|---|---|
| `innoboxrr-i18n` | `^1.2.0` |
| `innoboxrr-locale-generator` (devDependencies) | `^2.0.0` |

El script `locale` pasa de `npx locale-gen` a `locale-gen`.

**En la aplicación, una vez:** carga las traducciones del módulo antes que las
tuyas y elige idioma (ver [Montar un paquete](#frontend-con-vue)):

```js
addTranslations(translations)   // import { translations } from 'tu-modulo'
addTranslations(import.meta.glob('/resources/locales/*.json', { eager: true }))
setLocale(document.documentElement.lang)
```

**Regenera con `--force`.** Los archivos del módulo que ya existían solo se
reescriben con `--force`, y los que editaste se conservan: en esos, aplica el
cambio a mano.

| Archivo | Qué cambió |
|---|---|
| `src/i18n.js` | Nuevo. Exporta `translations` y los textos de la tabla (`tableLabels()`). |
| `src/locales/en.json`, `es.json` | Nuevos. LaraPack les suma las claves que falten cada vez que genera y nunca toca una traducción escrita. |
| `index.js` del módulo | Exporta `translations`. |
| `models/<kebab>/routes/index.js` | `title` es un getter que traduce al leerse. Antes era español fijo con el nombre de la clase («Editar Products»). |
| `views/AdminView`, `views/ShowView` | Migas, paleta, drawer y título de pestaña traducidos. |
| `widgets/DataTable` | Pasa `labels` a la tabla. |
| `src/components/Breadcrumbs`, `ActionMenu` | Su etiqueta accesible se traduce. |
| `Http/Resources/Models/<Modelo>Resource.php` | Las acciones de cada fila usan `__()`. |
| `Notifications/<Modelo>/ExportNotification.php` | Asunto y cuerpo con `__()`; antes el asunto iba en inglés y el cuerpo en español. |
| `Http/Events/<Modelo>/Events/*` | Toman el idioma de la petición. Antes valían `'en'` y llamaban a `App::setLocale`, así que cada alta, edición o borrado pasaba a inglés el resto de la petición. |

**Claves que cambian.** Si tu aplicación ya traducía las anteriores, muévelas:

| Antes | Ahora |
|---|---|
| `Create Posts` | `Create :name`, con `name` = `t('Post')` |
| `Post created` | `Record created` |
| `Post deleted` | `Record deleted` |

**En el paquete Laravel:** el proveedor generado carga `lang/` con
`loadJsonTranslationsFrom`. Si tu `AppServiceProvider` es anterior, añade:

```php
$this->loadJsonTranslationsFrom(__DIR__ . '/../../lang');
```

**Traduce lo tuyo.** El nombre del modelo y de sus campos no los puede saber
LaraPack: quedan en `src/locales/es.json` con `""`, y mientras lo estén la
pantalla enseña la clave en inglés.

**Comprueba en el navegador** con la aplicación en español y en inglés: el
índice, la tabla con un error, la paleta con Ctrl+K, crear, editar y borrar.

### De 7.6 a 7.7

Lo que se genera con `metas: true` pasa a funcionar: guarda las metas del
formulario y mantiene `payload`. Un modelo sin metas sale igual que antes.

**Composer**, en el `composer.json` del paquete:

| Paquete | Versión |
|---|---|
| `innoboxrr/traits` | `^2.1` |
| `innoboxrr/support` | `^2.1` (nuevo: aplana los grupos anidados del formulario) |

**npm**, opcional porque llega por `^`: `innoboxrr-form-core` `^2.8.0`,
`innoboxrr-form-elements` `^6.6.0` e `innoboxrr-react-form-elements` `^3.6.0`. El
teléfono con selector de país pasa a seguir el tema.

**En el laraimport:**

- Declara `protected_metas` con las metas que sólo escribe tu código.
- Ya no hace falta declarar `payload`: se añade solo. Si lo declarabas
  `creatable` o `updatable`, `larapack:validate` avisa y se ignora.

**Regenera y aplica a mano lo de los traits.** `Relations`, `Storage` y
`Operations` sólo se crean si no existen, así que ni `--force` los reescribe. En
un modelo con metas:

| Archivo | Qué cambió |
|---|---|
| `Traits/Relations/<Model>Relations.php` | La relación `metas()`. Sin ella `meta()` y `setMeta()` fallan. |
| `Traits/Storage/<Model>Storage.php` | `createModel()` y `updateModel()` llaman a `updateModelMetas()`, que aplana con `RequestFormater` y rehace `payload`. |
| `Traits/Operations/<Model>Operations.php` | `buildPayload()` y `updatePayload()`, que guarda sin disparar eventos. |
| `Models/<Model>.php` | `$protected_metas` sale del contrato; `payload` fuera de `$fillable`, `$creatable`, `$updatable` y `$export_cols`. |
| `database/factories/<Model>Factory.php` | Ya no inventa `payload`. |

Los tres primeros, con el contenido exacto, están en
[Metas y payload](#metas-y-payload).

**Si ya usabas metas a mano**, `innoboxrr/traits` 2.1 cambia dos cosas:

- `update_metas()` ignora las claves de `$protected_metas`, aunque estén en
  `$editable_metas`. Si un formulario escribía una de ellas, deja de hacerlo.
- Un arreglo vacío borra la meta; antes se guardaba como `"[]"`.

**Las migraciones nuevas de metas** ya no llevan `softDeletes()`: el trait borra
de verdad. Las tablas que ya existen no cambian.

**Comprueba**: crea un registro mandando un grupo anidado, edítalo vaciando una
meta, y mira `payload` en la respuesta.

### De 7.7.0 a 7.7.1

Lo que encontró un piloto en una aplicación Laravel 13 nueva. No cambia el
contrato.

**Si el administrador sale sin estilos**, añade `src/theme.js` a `sideEffects` en
`resources/<ui>/package.json`:

```json
"sideEffects": ["*.css", "*.vue", "src/theme.js"]
```

(en React, `["*.css", "src/theme.js"]`). Sin él, Vite descarta el import del tema
y con él la hoja de estilos.

**Si tienes migraciones duplicadas** (`create_<tabla>_table` dos veces con horas
distintas), borra la más nueva y su entrada en `.larapack/manifest.json`. Volver a
importar ya no las duplica, y `import --dry-run` ya no escribe nada.

**Exportación**, en el `composer.json` del paquete y en su configuración:

- `maatwebsite/excel` pasa de `require-dev`/`suggest` a `require`;
- `export_disk` por defecto `local`, y `notification_via` por defecto `['mail']`.

Regenera con `--force` `ExportRequest` y `ExportNotification` si no los editaste:
avisan con un mensaje claro si falla y enlazan a una descarga firmada.

**En la aplicación**: `$middleware->statefulApi()` en `bootstrap/app.php`, y
`vue-router@4` con `pinia@3` (ver [Montar un paquete](#frontend-con-vue)).

### De 7.7 a 7.8

La ficha, las migas y el título de la pestaña nombran al registro por su columna.
Antes leían siempre `.name`, y un modelo con `title` salía con el nombre del
modelo.

**En el laraimport, opcional:** `"display": "sku"` si la columna que lo nombra no
es `name`, `title` ni la primera columna de texto. Una columna que no existe o una
`secret` es un error de `larapack:validate`.

**Regenera con `--force`** `views/ShowView` y `widgets/ModelCard`. Si los editaste,
cambia a mano `.name` por la columna en esos dos archivos: tres sitios en total.
Un modelo con `name` sale igual que antes.

### De 7.8 a 7.9

Acciones masivas, edición en la celda, exportar desde la paleta, campos para las
metas, migraciones de alteración, Pint y Larastan, y Vite 8. No cambia el
contrato: sin `routes`, un modelo gana `bulkUpdate` y `bulkDelete` solo.

**Regenera con `--force`**, primero en simulación. Cambian el controlador, las
rutas, `PoliciesRequest`, el test de endpoints y, en la interfaz, `index.js`,
`widgets/DataTable`, `views/AdminView`, `forms/CreateForm` y `forms/EditForm`.
Aparecen `BulkUpdateRequest` y `BulkDeleteRequest`. Un modelo con `routes.only`
sólo las tiene si las añades a la lista.

**Si editaste alguno**, lo mínimo a mano:

- `PoliciesRequest`: `'bulkUpdate' => 'update'` y `'bulkDelete' => 'delete'` en
  `$policyMethodMapping`;
- `widgets/DataTable`: pasa `selectable` a la tabla, y un modelo con
  `dataTableComponents: () => ({ ClickToEdit: ClickToEditComponent })` (en React,
  un envoltorio que pase `save` como `onSave`);
- `index.js`: `bulkActions()`, `bulkUpdateModels`, `updateField` y
  `bulkDeleteModels` salen de un paquete recién generado tal cual.

**Dependencias** en `resources/<ui>/package.json`: `innoboxrr-vue-datatable` o
`innoboxrr-react-datatable` `^3.1.0`, `innoboxrr-form-elements` `^6.7.0` o
`innoboxrr-react-form-elements` `^3.7.0`, `vite` `^8.0.0` y, en React,
`@vitejs/plugin-react` `^6.0.0`.

**Migraciones.** Desde ahora, cambiar columnas y reimportar escribe una
alteración. Si antes regeneraste con `--force` la migración de creación de una
tabla ya migrada, esa diferencia nunca llegó a tu base y LaraPack ya no la ve:
escribe esa alteración a mano una vez.

**Formato y tipos, opcional en un paquete existente:** `composer require --dev
laravel/pint larastan/larastan`, copia `pint.json`, `phpstan.neon.dist` y el
trabajo `quality` de `tests.yml` de un paquete recién creado, y formatea una vez
con `vendor/bin/pint` en su propio commit.

**El teléfono de Vue valida por país**, como el de React: un número de 10 dígitos
que no es válido para su país deja de pasar, y uno español de 9 empieza a pasar.
Lo que emite no cambia.

### De 7.9 a 7.10

No cambia el contrato: `authenticatable` es nuevo y opcional.

**Regenera el proveedor de eventos** con `larapack:event-service-provider
--force`, primero con `--dry-run`. El anterior leía la caché al arrancar: en una
aplicación con `CACHE_STORE=database`, lo que trae Laravel 13, `php artisan
migrate` fallaba antes de crear la tabla de la caché. Y como la clave era la
misma en todos los paquetes, uno recibía los listeners de otro. Si lo editaste,
quita el `Cache::remember('events_and_listeners', ...)` y recorre
`discoverEvents()` directamente.

### De 7.10.0 a 7.10.1

No cambia el contrato. En un paquete no hay nada que hacer: lo generado es lo
mismo.

**En una aplicación generada con 7.10.0** las factories estaban en
`App\Database\Factories` y los tests en `App\Tests`, que la aplicación no carga,
y los tests llamaban a URIs que no existen y sin sesión. Regenera o corrige a
mano:

- **Factories y modelos.** `larapack:import --dry-run` y después
  `larapack:import --force`. Los que editaste se conservan: cambia
  `App\Database\Factories` por `Database\Factories` en la factory y en el `use`
  del modelo.
- **Tests.** No se pisan nunca, tampoco con `--force`. Si no los tocaste, borra
  `tests/Feature/Models/<Modelo>EndpointsTest.php` y vuelve a importar. Si los
  editaste, cambia `App\Tests` por `Tests`, llama a las rutas con
  `route('api.app.<modelo>.<acción>')` e inicia sesión antes de cada llamada, como
  hace el test nuevo.
- **`tests/TestCase.php`.** Si lo creó LaraPack 7.10.0, porque la aplicación no
  tenía uno, extiende `Orchestra\Testbench\TestCase`: bórralo y vuelve a importar.
- **Registra el `EventServiceProvider`** en `bootstrap/providers.php` si no lo
  tenías (`larapack:event-service-provider` lo crea): sin él la exportación no
  avisa.

### De 7.10.1 a 7.10.2

No cambia el contrato. En un paquete no hay nada que hacer: lo generado es lo
mismo.

**En una aplicación generada con 7.10.0 o 7.10.1** cada exportación fallaba al
renderizar ("No hint path defined for [app]"), y su notificación leía
`app.notification_via` y `app.export_disk`, dentro de la configuración de
Laravel. Regenera o corrige a mano:

- **Exportación y notificación.** `larapack:import --dry-run` y después
  `larapack:import --force`: se regeneran `app/Exports/<Plural>Exports.php` y
  `app/Notifications/<Modelo>/ExportNotification.php`. Los que editaste se
  conservan: cambia `config('app.excel_view', 'app::excel.')` por
  `config('larapack.excel_view', 'excel.')`, y `app.notification_via` y
  `app.export_disk` por `larapack.notification_via` y `larapack.export_disk`.
- **Configuración.** Si añadiste `excel_view`, `notification_via` o
  `export_disk` a `config/app.php`, llévalos a `config/larapack.php`
  (`larapack:config` lo crea) y quítalos de `config/app.php`.
- **La migración de `users`.** Nada: `larapack:import` ya no la da por editada a
  mano ni pide una alteración contra ella.

### De 7.10.2 a 7.10.3

No cambia el contrato ni lo que se genera en PHP.

- **La salida de `--format=json`.** Es un único documento, también cuando algo
  falla (`"ok": false` y `"error"`). Si tu CI o tu agente recortaba el progreso
  de `larapack:import` antes de decodificar, ya no hace falta. Los avisos del
  laraimport van en `findings`.
- **El token CSRF en GET.** El contrato del modelo
  (`models/<entidad>/index.js`) ya no manda `_token` en `getPolicies`,
  `getPolicy`, `indexModel` ni `showModel`. Si no lo editaste,
  `larapack:import --vue --force` (o `--react`) lo regenera; si lo editaste,
  quita `_token: csrfToken(),` de esas cuatro llamadas. Las escrituras lo siguen
  mandando. Sube también `innoboxrr-vue-datatable` o `innoboxrr-react-datatable`
  a 3.1.1, que hace lo mismo con las peticiones de la tabla.

### De 7.10 a 8.0

Las claves ajenas salen con `restrict` en vez de `cascade` (los pivotes siguen en
`cascade`), y `table_prefix` es nuevo y opcional. **Las tablas que ya existen no
se tocan**: el generador reutiliza su migración de creación y, desde 9.3.1, una
clave ajena en `cascade` que el laraimport no declara se conserva (antes dejaba
una alteración vacía con un comentario). Si tu
proyecto dependía de la cascada en tablas nuevas, decláralo con
`"on_delete": "cascade"`. Ver [Las claves ajenas](#las-claves-ajenas-restrict-por-omisión).

### De 8.0 a 9.0

**Cambia lo que `verify` deja pasar.** Antes sólo miraba el manifiesto; ahora
revisa todos los controladores del proyecto y de sus paquetes locales, y un
proyecto que pasaba puede fallar. El contrato no rompe: `endpoints` y
`controllers` son nuevos y opcionales. En el orden de abajo, en una aplicación
como school-management:

1. **Actualiza y mira dónde estás, sin la guardia todavía:**

   ```
   composer require innoboxrr/larapack-generator:"^9.0" --dev
   php artisan larapack:skill --force
   php artisan larapack:verify --format=json
   ```

   En school-management falla con `controller-shape` en cuatro controladores
   escritos a mano —`InstalledModulesController`, `TokenController` de
   OneRoster, `RegistrationController` de LTI e `InboundWebhookController`— y
   avisa con `controller-concern` de los traits de `Http/Controllers/Concerns`
   (`AuthorizesInScope` en catorce paquetes y otros cinco). Para mirar sólo eso:
   `--check=controller-shape --check=request-handle --check=controller-concern`.

2. **Cada controlador escrito a mano, a su sitio.** Por orden de preferencia:

   - **Declararlo.** Si actúa sobre un modelo, va en sus `endpoints`; si no, en
     `controllers[]`. `larapack:import` genera el controlador, la ruta, la
     request, la habilidad y el test; la lógica pasa a `handle()` o a la
     operación del modelo, y se borran el controlador y la ruta escritos a mano.
     La ruta generada vive en `routes/api/models/` con su nombre: actualiza el
     front que llamaba a la vieja y vuelve a exportar `routes.json`.

     ```json
     "controllers": [
         { "name": "Platform", "endpoints": [ { "name": "installedModules", "method": "get" } ] }
     ]
     ```

   - **Dejarlo a mano con un `FormRequest`.** El controlador queda en
     `return $request->handle();`; `authorize()` autoriza, `rules()` valida y
     `handle()` hace el trabajo o lo delega. Si el protocolo dicta la forma del
     error —OAuth2 en un canje de tokens, LTI, la firma de un webhook—,
     sobrescribe `failedValidation()` o `failedAuthorization()` en la request;
     la firma sobre el cuerpo en bruto se comprueba ahí con `$this->getContent()`.
     La skill trae el ejemplo de `InstalledModulesController` antes y después.
   - **`#[HandRolled('razón')]`, sólo si el dueño del proyecto lo aprueba.** No
     es un arreglo: `verify` lo sigue listando como aviso y con `--strict`
     falla.

3. **Los traits de `Http/Controllers/Concerns` que sólo usan requests** se
   mueven a `Http/Requests/Concerns` (cambia su namespace y el `use` de cada
   request). Uno que use un controlador es error: su lógica va a la request.

4. **Regenera lo que no editaste**, primero en simulación:
   `larapack:import --dry-run` y `larapack:import --force`. Así recibes el
   IndexRequest que fuerza `managed`, el Resource con `$appendable` y la
   exportación que no escribe fórmulas.

5. **Lleva la seguridad a lo editado.** `verify` avisa con `index-managed` y
   `resource-appends`, y `larapack:fix` lo arregla en todos los archivos a la
   vez (en school-management, 524 IndexRequests y 691 Resources):

   ```
   php artisan larapack:fix index-managed resource-appends --dry-run
   php artisan larapack:fix index-managed resource-appends
   php artisan larapack:verify --check=index-managed --check=resource-appends
   ```

   Lo que salte (`skipped`, con su razón) se hace a mano, así:

   ```php
   // IndexRequest: el listado siempre pasa por ManagedFilter::canView().
   protected function prepareForValidation(): void
   {
       $this->merge(['managed' => true]);
   }
   ```

   En el Resource, añade `protected array $appendable = [];` con los accessors
   que pida la interfaz, y sólo pasa a `setAppends()` la intersección con esa
   lista, sumada a `getAppends()`. Revisa que cada `canView()` cubra al
   administrador: al forzar `managed`, también le acota.

6. **Los nombres de modelo** que no sean un identificador
   (`^[A-Za-z][A-Za-z0-9_]*`) ya no se aceptan en la línea de órdenes. Si un
   script llamaba a `larapack:model` con guiones o rutas, cámbialo.

7. **Activa la guardia con `verify` limpio:**

   ```
   php artisan larapack:verify --format=json    # ok: true
   php artisan larapack:skill --hooks
   ```

   Antes de eso, cada edición de uno de los archivos con errores retendría al
   agente por algo que no causó. Versiona `.claude/settings.json` y el bloque
   de `AGENTS.md` para que lo tengan todas las sesiones.

En el módulo Vue, `pinia` 4 ya vale; `vue-router` sigue en 4. Los pisos de los
paquetes `innoboxrr-*` suben (`internalNpm` de `ecosystem.json`): alinéalos en
`resources/<ui>/package.json` si está editado.

### De 9.0 a 9.1

Nada cambia hasta que lo actives: sin `.larapack/hand-rolled.lock`, `verify`
trata `#[HandRolled]` como en 9.0. Lo hace **el dueño del proyecto**, una vez:

```
composer require innoboxrr/larapack-generator:"^9.1" --dev
php artisan larapack:skill --force --hooks        # añade el hook PreToolUse
php artisan larapack:hand-rolled list
php artisan larapack:hand-rolled approve --all    # las del código, con la huella de cada una
cat .larapack/hand-rolled.lock                     # revisa objetivos y razones
php artisan larapack:verify --strict --format=json
php artisan larapack:ci --owner=@<dueño-o-equipo> # --runs-on=… si tu CI usa runners propios
```

Comitea el candado, `.github/` y `.claude/settings.json`, deja que el workflow
corra una vez y protege la rama con la orden que imprime `larapack:ci`. Si
alguien empuja directo a la rama como administrador, la puerta no lo ve: pasa
por PR o deja `enforce_admins=true`. El candado de la raíz cubre también
`packages/*`; sólo un paquete que corre `verify --strict` en su propio
repositorio lleva el suyo (`--root=<paquete>`). Si esa CI corre
`larapack:audit --strict`, añade antes el job (`larapack:ci`) o el aviso
`verify-job` la pondrá en rojo.

En school-management esto aplica **cuando el proyecto ya esté en 9.0** (hoy
pide `^8.0` y no tiene ningún `#[HandRolled]`); el CHANGELOG de 9.1.0 trae sus
pasos, con los nombres de clase completos, los runners propios y el push
directo a `master`.

---

## Referencia de comandos

```
larapack:new                     Crea un paquete nuevo listo para generar, probar y publicar.
larapack:import                  Genera varios modelos desde un laraimport.
larapack:validate                Valida un laraimport sin generar nada.
larapack:schema                  Emite el esquema del laraimport.
larapack:verify                  Busca desviaciones respecto al manifiesto y en los controladores.
larapack:fix                     Corrige index-managed y resource-appends, el fallback de la SPA de laravel-setup <= 7.2.0
                                 y las relaciones del laraimport que faltan en el trait (relation-missing).
larapack:reconcile               Tras un git merge: fusiona el laraimport por nombres, recompone el manifiesto de las
                                 dos ramas, retira las migraciones repetidas y vuelve a importar. --check sólo comprueba.
larapack:audit                   Comprueba la línea base del ecosistema.
larapack:skill                   Instala las instrucciones para un agente; con --hooks, la guardia.
larapack:guard                   Hook para agentes: comprueba el archivo recién editado.
larapack:hand-rolled             Lista, aprueba o retira las excepciones #[HandRolled] y las del realineamiento (el dueño).
larapack:ci                      Crea el workflow «LaraPack verify», el ruleset para la rama y, con --owner, CODEOWNERS;
                                 con --check, dice si la rama exige el check.
larapack:realign                 Realinea con el contrato un proyecto que se desvió: diagnose, plan, status, next, show, check,
                                 decide, defer, undefer, escalate, accept-untested, done, brief, playbook y las operaciones
                                 adopt, apply, infer, except. help <acción> explica cada una. Guía: docs/realign/README.md.

larapack:full-model              Crea un entorno completo de modelo.
larapack:remove-full-model       Elimina todas las entidades de un modelo.
larapack:model-view              Crea el módulo Vue del modelo.
larapack:react-view              Crea el módulo React del modelo.

larapack:app-service-provider    Crea un proveedor de servicio de aplicación.
larapack:auth-service-provider   Crea un proveedor de servicio de autenticación.
larapack:config                  Crea un archivo de configuración.
larapack:controller              Crea un nuevo controlador.
larapack:event-service-provider  Crea un proveedor de servicio de eventos.
larapack:events                  Crea eventos y listeners para el modelo.
larapack:excel                   Crea una clase de Excel.
larapack:export                  Crea una clase de exportación.
larapack:export-notification     Crea una clase de notificación de exportación.
larapack:factory                 Crea una nueva fábrica.
larapack:filters                 Crea una clase de filtros.
larapack:migration               Crea una nueva migración.
larapack:model                   Crea un nuevo modelo.
larapack:model-traits            Crea traits para el modelo.
larapack:observer                Crea un observer.
larapack:pivot-migration         Crea la migración de una tabla pivote.
larapack:policy                  Crea una nueva política.
larapack:providers               Crea todos los proveedores de servicio.
larapack:requests                Crea una clase de requests.
larapack:resource                Crea una nueva clase de recurso.
larapack:route                   Crea una nueva ruta.
larapack:route-service-provider  Crea un proveedor de servicio de rutas.
larapack:test                    Crea una nueva clase de test.
```

Opciones comunes: `--root=<ruta>` en todos salvo `new`, `schema` y `audit`;
`--force` y `--dry-run` en los generadores; `--format=json` en todos salvo
`schema`, `skill`, `guard`, `ci` y `remove-full-model`. Con `--format=json` la salida es un
único documento JSON, también cuando algo falla. La referencia completa de cada
comando, con sus argumentos y opciones, está en
<https://innoboxrr.github.io/docs/larapack/comandos>.

---

## Código generado (Laravel 13)

- **Modelos**: los casts se declaran con el método `casts(): array`, y el
  observer, la política y la factoría se enlazan con los atributos
  `#[ObservedBy]`, `#[UsePolicy]` y `#[UseFactory]` en lugar de descubrirse por
  reflexión.
- **Controladores**: implementan `Illuminate\Routing\Controllers\HasMiddleware`
  con un método estático `middleware()`, en vez de `$this->middleware()` en el
  constructor. El controlador base ya no extiende `Illuminate\Routing\Controller`.
- **Rutas**: usan callables `[FooController::class, 'accion']`, así que el
  `RouteServiceProvider` ya no declara un namespace de controladores.
- **Proveedores**: extienden `Illuminate\Support\ServiceProvider` directamente.
  El `EventServiceProvider` sólo descubre eventos y listeners.
- **Migraciones, requests, políticas y recursos**: firmas con tipos de retorno
  (`up(): void`, `rules(): array`, `toArray(Request $request): array`…).
- **`phpunit.xml`**: esquema de PHPUnit 12/13 con `cacheDirectory` y las variables
  de entorno de Laravel 13 (`CACHE_STORE`, `APP_MAINTENANCE_DRIVER`).

---

## Apoya nuestro trabajo

Desarrollamos estos paquetes para la comunidad de Laravel con el objetivo de
hacer la vida de los desarrolladores más fácil. Si te sientes agradecido por
nuestro trabajo y te gustaría apoyarnos, considera inscribirte en uno de nuestros
cursos de pago.

Te recomendamos especialmente el curso
[Desarrollo de Paquetes en Laravel](https://profe.mx/app/course/2/domina-la-creacion-de-paquetes-en-laravel).

Gracias por tu apoyo.
