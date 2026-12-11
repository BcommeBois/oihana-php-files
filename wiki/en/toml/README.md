# TOML — `oihana\files\toml`

The **`oihana\files\toml`** module **loads a TOML file** and **merges** it with a default configuration — [`resolveTomlConfig`](#resolvetomlconfig) — and **edits a document as text**, without decoding it: [`escapeTomlString`](#escapetomlstring), [`setTomlValue`](#settomlvalue), [`removeTomlValue`](#removetomlvalue) and [`tomlValueEnd`](#tomlvalueend).

> 💡 Relies on the [`devium/toml`](https://github.com/vanodevium/toml) dependency (TOML 1.0 compliant). See [Dependencies](../getting-started/dependencies.md#deviumtoml).

## Why TOML?

[TOML](https://toml.io) (Tom's Obvious Minimal Language) is a configuration format that is:

- **human-readable** (more than JSON, comparable to YAML but without indentation pitfalls);
- **typed** (string, int, float, bool, datetime, array, table);
- **strict spec** (1.0 stable) — no ambiguity across implementations;
- **widely adopted** by Rust (`Cargo.toml`), Python (`pyproject.toml`), and many modern tools.

Example TOML file:

```toml
debug = false
timezone = "UTC"

[database]
host = "localhost"
port = 3306
username = "root"

[[servers]]
name = "primary"
host = "10.0.0.1"

[[servers]]
name = "replica"
host = "10.0.0.2"
```

After decoding by `devium/toml`, it becomes a standard PHP associative array.

---

## `resolveTomlConfig`

```php
resolveTomlConfig(
    ?string   $filePath ,
    ?array    $defaultConfig = []   ,
    ?string   $defaultPath   = null ,
    ?callable $init          = null
) : array
```

Full pipeline: **path resolution → assertion → decoding → merge → post-processing**.

### Parameters

| Parameter        | Type        | Effect                                                                                                                                    |
|------------------|-------------|-------------------------------------------------------------------------------------------------------------------------------------------|
| `$filePath`      | `?string`   | TOML path. **If `null` or empty → only the default config is used.**                                                                      |
| `$defaultConfig` | `?array`    | Default values, merged underneath the decoded config (lower priority).                                                                    |
| `$defaultPath`   | `?string`   | Base directory to look a relative `$filePath` up in. If `null`, a relative `$filePath` is resolved against the current working directory. |
| `$init`          | `?callable` | Post-processing applied to the final config. Signature: `fn(array): array`.                                                               |

### Path resolution logic

1. **Extension append**: if `$filePath` does not end with `.toml`, the suffix is added automatically (`FileExtension::TOML`).
2. **Relative resolution**: if `$filePath` is not absolute **and** a `$defaultPath` is provided, join `joinPaths($defaultPath, $filePath)` and test `is_file`. If the file exists there, that path is used (`$defaultPath` is validated by `assertDirectory`).
3. **`assertFile`**: verifies the final path exists and is readable. A still-relative path is resolved against the current working directory by PHP's filesystem functions.

### Merge logic

- **Deep merge** via [`deepMerge`](../getting-started/dependencies.md#oihanaphp-core) — sub-arrays are merged recursively (TOML scalar values overwrite defaults at the same path, but sub-arrays are merged).
- **Precedence**: TOML > default. The file value replaces the default value at the same path.

### `$init` callback logic

If provided, called last with the final config. Must return an `array` — typically used to:
- validate that required keys are present;
- transform some paths (resolve `${VAR}`, expand `~`, etc.);
- enrich with computed data (hostname, version, etc.).

### Exceptions

| Exception               | Case                                               |
|-------------------------|----------------------------------------------------|
| `FileException`         | Resolved path invalid or file missing.             |
| `DirectoryException`    | `$defaultPath` provided but not a valid directory. |
| `Devium\Toml\TomlError` | Malformed TOML content.                            |

> ⚠ The three exceptions are **distinct** — catch them separately to differentiate error kinds.

---

## Complete example

`config/default.toml` (committed to VCS):

```toml
debug = false
timezone = "UTC"

[database]
host = "localhost"
port = 3306
```

`config/local.toml` (not committed):

```toml
debug = true

[database]
host = "db.production.internal"
```

```php
use function oihana\files\toml\resolveTomlConfig;

$defaultConfig = [
    'app' => [
        'name'    => 'MyApp' ,
        'version' => '1.0.0' ,
    ] ,
    'database' => [
        'port'    => 3306 ,
        'timeout' => 30 ,
    ] ,
] ;

$config = resolveTomlConfig(
    'config/local' ,                 // .toml appended automatically
    $defaultConfig ,
    __DIR__ ,                        // base to resolve 'config/local'
    fn( array $cfg ) => $cfg + [     // post-processing: add a computed field
        'hostname' => gethostname() ,
    ] ,
) ;
```

Result (deep merge):

```php
[
    'app' => [
        'name'    => 'MyApp' ,
        'version' => '1.0.0' ,
    ] ,
    'database' => [
        'host'    => 'db.production.internal' ,  // TOML override
        'port'    => 3306 ,                       // kept from default
        'timeout' => 30 ,                         // kept from default
    ] ,
    'debug'    => true ,
    'timezone' => 'UTC' ,
    'hostname' => 'web-01' ,                      // added by $init
]
```

---

## Use case: per-environment config

```php
$env = getenv('APP_ENV') ?: 'dev' ;

$config = resolveTomlConfig(
    "config/env/{$env}" ,           // config/env/dev.toml or prod.toml
    $defaults ,
    __DIR__ ,
) ;
```

## Use case: optional config file

```php
// If the user did not create local.toml, keep the defaults
$config = resolveTomlConfig(
    $userConfigPath ?? null ,        // null → defaults only
    $defaults ,
) ;
```

## Use case: init with validation

```php
$config = resolveTomlConfig(
    'config/app' ,
    $defaults ,
    __DIR__ ,
    function( array $cfg ) {
        // Required keys validation
        foreach ( [ 'database.host' , 'database.port' ] as $required ) {
            $path = explode( '.' , $required ) ;
            $val  = $cfg ;
            foreach ( $path as $key ) {
                if ( !isset( $val[ $key ] ) ) {
                    throw new \RuntimeException( "Missing required config: $required" ) ;
                }
                $val = $val[ $key ] ;
            }
        }
        return $cfg ;
    } ,
) ;
```

---

## `escapeTomlString`

```php
escapeTomlString( string $value ) : string
```

Escapes a value so it can be written inside a TOML **basic string** (`"…"`). The result does **not** include the surrounding quotes.

- `\` and `"` are escaped;
- the control characters that have a shorthand become `\b`, `\t`, `\n`, `\f`, `\r`;
- the other control characters and DEL become `\uXXXX`.

Without it, a password holding a quote or a backslash produces a file the parser rejects, and the whole configuration becomes unreadable.

```php
use function oihana\files\toml\escapeTomlString;

echo escapeTomlString( 'pa"ss\word' ) ; // pa\"ss\\word
echo escapeTomlString( "two\nlines" ) ; // two\nlines
echo escapeTomlString( "\x01" ) ;       // \u0001
```

---

## `setTomlValue`

```php
setTomlValue( string $content , ?string $section , string $key , string $value ) : string
```

Writes a string value into a TOML document, **inside one table only**, leaving the rest of the text alone.

| Parameter  | Type      | Effect                                                                                                                      |
|------------|-----------|-----------------------------------------------------------------------------------------------------------------------------|
| `$content` | `string`  | The TOML document.                                                                                                          |
| `$section` | `?string` | The table (`database`, `app.database`), compared without regard to case. `null` for the root table, above the first header. |
| `$key`     | `string`  | The key.                                                                                                                    |
| `$value`   | `string`  | The raw value, written as a basic string and escaped by [`escapeTomlString`](#escapetomlstring).                            |

### Why "one table only"

The same key often recurs across tables: `host` or `pass` under `[database]`, `[smtp]` and `[mysql]`. A replacement that does not stop at the target table overwrites unrelated credentials.

### What is kept

The document is edited **as text**, not decoded and written back: the alignment before `=`, the trailing comment and the rest of the file stay as they are. Line endings follow the document's (CRLF when it has one, LF otherwise).

### When the key or the table is missing

- **The key is missing**: it is added at the end of its table, before the blank lines that close it.
- **The table is missing**: it is added at the end of the document.

> ⚠ Only keys written as a single-line string (`"…"` or `'…'`) are recognised. A key holding a number, a boolean, an array or a multi-line string is not replaced: a new line is added for it instead.

```php
use function oihana\files\toml\setTomlValue;

$toml = <<<TOML
[database]
host = "localhost" # local

[smtp]
host = "mail"
TOML;

echo setTomlValue( $toml , 'database' , 'host' , 'db.example.com' ) ;
// [database]
// host = "db.example.com" # local
//
// [smtp]
// host = "mail"
```

---

## `removeTomlValue`

```php
removeTomlValue( string $content , ?string $section , string $key ) : string
```

Removes a key from a TOML document, **inside one table only**, leaving the rest of the text alone.

| Parameter  | Type      | Effect                                                                                                                  |
|------------|-----------|-------------------------------------------------------------------------------------------------------------------------|
| `$content` | `string`  | The TOML document.                                                                                                      |
| `$section` | `?string` | The table (`server`, `app.server`), compared without regard to case. `null` for the root table, above the first header. |
| `$key`     | `string`  | The key, written as in the document (a bare key).                                                                       |

### The whole value goes

Whatever its type and however many lines it spans: a string, a number, a boolean, an inline table, an array written over several lines, a multi-line string (`"""` or `'''`). The end of the value is found by [`tomlValueEnd`](#tomlvalueend): brackets, braces and `#` inside a string do not end it, and a line of another key's value that reads as a header (`[client]` inside a multi-line string) does not change the table.

### What is kept

The rest of the document, as text, and its line endings. A comment on the lines **above** the key stays: what it describes cannot be told from the text. A key that is not there leaves the document as it is.

```php
use function oihana\files\toml\removeTomlValue;

$toml = <<<TOML
[server]
domain = "example.com"
aliases = [
    "example.org" ,
    "www.example.org" ,
]
php = "8.5"
TOML;

echo removeTomlValue( $toml , 'server' , 'aliases' ) ;
// [server]
// domain = "example.com"
// php = "8.5"
```

---

## `tomlValueEnd`

```php
tomlValueEnd( array $lines , int $index , int $offset ) : int
```

The index of the line where a value ends, the value beginning at `$lines[$index]`, at `$offset` (just after the `=`). Brackets and braces are counted outside strings; a `#` outside a string ends the line; a multi-line string runs until it is closed; a single-line string left open is closed at the end of its line. A value that never closes ends with the document.

[`removeTomlValue`](#removetomlvalue) uses it to remove a whole value, and to step over the values it does not remove.

```php
use function oihana\files\toml\tomlValueEnd;

$lines = [ 'list = [' , '    "a" ,' , ']' , 'next = 1' ] ;

echo tomlValueEnd( $lines , 0 , 6 ) ; // 2
```

---

## Comparison: TOML vs alternatives

| Format     | Readability | Typing | Standard | When to use here                                                                                             |
|------------|-------------|--------|----------|--------------------------------------------------------------------------------------------------------------|
| **TOML**   | ⭐⭐⭐      | ⭐⭐⭐ | ⭐⭐⭐   | Human config, deeply nested, multi-environment                                                               |
| **PHP**    | ⭐⭐        | ⭐⭐⭐ | n/a      | 100% PHP config, computed expressions → [`requireAndMergeArrays`](../files/reading.md#requireandmergearrays) |
| **JSON**   | ⭐          | ⭐⭐   | ⭐⭐⭐   | Not human-friendly (no comments)                                                                             |
| **YAML**   | ⭐⭐        | ⭐⭐   | ⭐⭐     | Readable but ambiguous (indentation)                                                                         |
| **`.env`** | ⭐⭐⭐      | ⭐     | ⭐⭐     | Flat env variables, no structure                                                                             |

For `oihana/*`, the default choice is:
- **TOML** for configs versioned in the repo (end user / deployment).
- **PHP via `requireAndMergeArrays`** for framework-internal configs (DI containers, computed mappings).

## See also

- [Reading](../files/reading.md#requireandmergearrays) — `requireAndMergeArrays` for the same pattern in pure PHP.
- [Path](../path/README.md) — `isAbsolutePath` and `joinPaths` used internally for path resolution.
- [Assertions](../files/assertions.md) — `assertFile`, `assertDirectory`.
- [Dependencies](../getting-started/dependencies.md#deviumtoml) — `devium/toml`, `deepMerge`.
- [Exceptions](../exceptions.md) — `FileException`, `DirectoryException`.
- [English TOC](../README.md).
