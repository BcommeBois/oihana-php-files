# Security

This page describes **what the library guarantees**, **what it does not guarantee**, and **user best practices**. This is the security contract of `oihana/php-files`.

## Quick overview by module

| Module | Security guarantees | What to watch on the caller side |
|---|---|---|
| [`openssl/`](openssl/README.md) | Chunked AES-256-GCM + KDF (Argon2id/PBKDF2) + one GCM tag per block binding the header, the index and the end of the stream; constant memory | Passphrase storage; manual rotation; KDF availability on the machine that reads |
| [`archive/tar/`](archive/README.md) | Path-traversal detection (`..`) in the pre-scan, **and refused by GNU tar itself** in the common case; opt-in decompression-bomb protection via `TarOption::MAX_EXTRACTED_SIZE` | Always pre-scan in `dryRun` and cap `maxExtractedSize` for untrusted archives |
| [`path/`](path/README.md) | `isBasePath` enables anti path-traversal | **Always** canonicalise user paths before comparison |
| [`files/`](files/README.md) | Typed assertions (`assertFile`, `assertDirectory`) | Regex patterns in `findFiles`/`shouldExcludeFile`: do not accept untrusted patterns (ReDoS) |
| [`files/requireAndMergeArrays`](files/reading.md#requireandmergearrays) | Path validation + `.php` extension + optional `$allowedBase` | Always provide `$allowedBase` when paths are not 100% trusted |
| [`toml/`](toml/README.md) | TOML: pure data format (no execution) | OK by construction |

## Threat model covered

This section describes the **threat model** the library was designed against, and the attacks it does **not** cover.

### ✅ Covered threats

| Threat | Module | Mechanism |
|---|---|---|
| **Path traversal** (`../../etc/passwd`) in user input | `path/`, `files/`, `archive/` | `canonicalizePath` + `isBasePath` recommended; `..` detection at tar extraction (in safe mode) |
| **Arbitrary file inclusion** (RCE via `require` on attacked path) | `requireAndMergeArrays` | Path validation + `.php` extension + `$allowedBase` |
| **Tampering on encrypted file** | `openssl/` | One GCM tag per block, explicit failure at `decrypt()` |
| **Truncation, reordering, dropping a block, splicing** two files — all performable **without the key** | `openssl/` | Each block's AAD binds the header, the block index and a final-block flag |
| **Passphrase brute-force** | `openssl/` | Expensive KDF (Argon2id/PBKDF2 600k) + per-file salt |
| **Rainbow tables** on common passphrases | `openssl/` | Random 16B salt per file |
| **Format identification** of an encrypted file | `openssl/` | Magic header `OPHE\x03` for V3; auto-detect of legacy V2 and V1; an unknown version is refused rather than run through the integrity-free V1 path |
| **Nonce reuse** (catastrophic for GCM) | `openssl/` | An 8-byte prefix drawn on every `encrypt()`, then a bounded block counter: no nonce repeats within a file, and `pack('N', …)` cannot wrap to zero without being refused |
| **Decompression bombs** (tar bomb) — opt-in | `archive/tar/` | `TarOption::MAX_EXTRACTED_SIZE`: pre-scan + abort before any write if exceeded |
| **OOM via oversized file** (direct reads) — opt-in | `files/` | `$maxBytes` on `getFileLines`, `requireAndMergeArrays`: size check before any read; `$maxInputBytes` on the `OpenSSLFileEncryption` constructor |
| **OOM, then silent OOM-kill, while encrypting** | `openssl/` | Since 1.5.0 V3 works **block by block** in both directions; reading legacy V1/V2, which cannot, **refuses with an explanation** when the file exceeds the memory budget |
| **SVG that carries code** (script, event, `javascript:` address, code hidden in an entity) or loads an outside resource | `images/` | [`getSvgThreats`](images/README.md#getsvgthreats) reads the file as a browser does and returns each reason to refuse it; the file is not changed |

### ❌ **Not** covered threats

| Threat | Why | Caller-side mitigation |
|---|---|---|
| **Forward secrecy** | No per-session ephemeral key — simple symmetric design | If critical, use an asymmetric protocol (libsodium, age) |
| **Key revocation** | Changing the passphrase does not rewrite past files | Manually re-encrypt sensitive files after rotation |
| **Compromised endpoint** (memory dump, malware on host) | Out of scope for a file-level library | OS hardening, external secrets management (Vault) |
| **Weak passphrase** | KDF slows brute-force, does not prevent it | Long passphrases (≥ 16 random chars) |
| **Side channels** (timing attacks on OpenSSL) | Depends on the underlying OpenSSL implementation | Up-to-date OpenSSL build, CPU with AES-NI |
| **File metadata** (name, timestamps, size) | GCM tag authenticates content, not name | Non-semantic naming, external signature |
| **Decompression bombs** by default | Without `TarOption::MAX_EXTRACTED_SIZE`, no cap — opt-in left to the caller | Always set `TarOption::MAX_EXTRACTED_SIZE` for untrusted archives (cf. [tips](tips.md#tar-decompression-bombs)) |
| **ReDoS** on user-supplied regex patterns | PHP `preg_match` has no timeout | Never accept regex from direct user input; validate patterns upstream |
| **Archive an antivirus calls clean without having opened it** | The library looks for no virus | Hold what [`isOpaqueArchive`](archive/README.md#isopaquearchive) and [`isLockedDocument`](files/mime.md#islockeddocument) tell, even when the antivirus says "clean" |
| **SVG that is only heavy to draw** (filters by the thousand, references in cascade) | `getSvgThreats` looks for code, not for the cost of the drawing | Limit the weight of the file; show it in an `<img>` |
| **Polyglot files** (valid as both PDF and image) | `mime_content_type` reads first bytes | Combine MIME detection + extension + business validation |

## User best practices

### 1. For file encryption

```php
// ✅ Good: passphrase from a trusted source, long, random
$passphrase = getenv('APP_ENCRYPTION_KEY') ;  // from a .env outside VCS or a vault
assert( strlen( $passphrase ) >= 32 ) ;

$crypto = new OpenSSLFileEncryption( $passphrase ) ;
$crypto->encrypt( $sensitive , $encrypted ) ;
deleteFile( $sensitive ) ; // wipe the plaintext

// ❌ Bad: hardcoded passphrase
$crypto = new OpenSSLFileEncryption( 'admin' ) ;  // short + dictionary
```

### 2. For paths coming from external input

```php
use function oihana\files\path\{ canonicalizePath , isBasePath } ;

$base = '/var/www/uploads' ;
$userPath = canonicalizePath( $_POST[ 'path' ] ) ;

// ✅ Good: refuse if outside the allowed directory
if ( !isBasePath( $base , $userPath ) ) {
    throw new \RuntimeException( "Path traversal blocked: $userPath" ) ;
}
```

### 3. For archives coming from user upload

```php
use function oihana\files\archive\tar\untar ;
use oihana\files\enums\TarOption;

// ✅ Good: dryRun pre-scan + size cap for decompression bombs + traversal detection
$preview = untar( $uploaded , $dest , [
    TarOption::DRY_RUN            => true ,
    TarOption::MAX_EXTRACTED_SIZE => 100 * 1024 * 1024 , // 100 MiB max uncompressed
] ) ;

if ( count( $preview ) > 10_000 ) {
    throw new \RuntimeException( "Archive too large (> 10k files)" ) ;
}

// Safe extraction: refuse to overwrite, re-cap the size
untar( $uploaded , $dest , [
    TarOption::OVERWRITE          => false ,
    TarOption::MAX_EXTRACTED_SIZE => 100 * 1024 * 1024 ,
] ) ;
```

### 4. For dynamic loading of PHP files

```php
use function oihana\files\{ requireAndMergeArrays , recursiveFilePaths } ;

$baseDir = __DIR__ . '/definitions' ;

// ✅ Good: $baseDir passed as allowed root
$definitions = requireAndMergeArrays(
    recursiveFilePaths( $baseDir , [ 'extensions' => [ 'php' ] ] ) ,
    true ,
    $baseDir ,  // ← defense in depth
) ;
```

### 5. ReDoS on user-supplied regex patterns

**Affected functions:** [`findFiles()`](files/discovery.md#findfiles), [`shouldExcludeFile()`](files/discovery.md#shouldexcludefile), [`copyFilteredFiles()`](files/copying.md#copyfilteredfiles).

**What is ReDoS?** Regular-Expression Denial of Service. PHP's `preg_match()` engine performs *backtracking* to find matches. A maliciously crafted regex such as `/^(a+)+$/` — or its real-world cousins `/^(\w+)+$/`, `/^(a|a)*$/`, `/(x+x+)+y/` — combined with a specific input string can trigger **catastrophic backtracking**, where the engine explores an exponential number of paths. The result: a single regex match consumes seconds or minutes of CPU per call.

**Why these functions are vulnerable:** they call `preg_match()` with the pattern provided by the caller. PHP has a `pcre.backtrack_limit` (default 1 000 000) that bails out eventually, but **the engine still burns CPU** until that limit is hit. A handful of malicious requests can saturate a worker pool.

**What the library does NOT do:**

- No pattern validation against ReDoS-prone constructs (no static analyser).
- No execution timeout (PHP regex engine does not support it natively).
- No sandboxing of regex evaluation.

**Caller contract:** these functions are designed for **trusted patterns** — configuration files, hard-coded internal code, allowed lists. They are NOT safe with patterns built from direct user input.

```php
// ❌ Bad: direct pattern from $_GET → ReDoS vector
findFiles( $dir , [ 'pattern' => $_GET[ 'pattern' ] ] ) ;

// ✅ Good: whitelist of fixed patterns
$allowed = [ '*.txt' , '*.log' , '*.json' ] ;
$pattern = in_array( $_GET[ 'pattern' ] , $allowed , true ) ? $_GET[ 'pattern' ] : '*' ;
findFiles( $dir , [ 'pattern' => $pattern ] ) ;

// ✅ Good: build the pattern in code from validated parts
$ext = preg_quote( $validatedExtension , '/' ) ;
findFiles( $dir , [ 'pattern' => "*.$ext" ] ) ;  // glob, not regex
```

**Defense-in-depth options if you must accept user patterns:**

- Lower `pcre.backtrack_limit` to ~100 000 in `php.ini` for the affected workers.
- Prefer **glob** (`fnmatch()`) over regex when expressive power is not needed — glob has no catastrophic backtracking.
- Run pattern-matching code in a separate process with a hard timeout (`pcntl_alarm`, subprocess, fastcgi worker isolation).
- Use a regex linter to reject known-bad patterns upstream.

### 6. For sensitive configs (credentials, tokens)

- Encrypt **at rest** via `OpenSSLFileEncryption` when the file must stay on disk.
- Load into memory at runtime via a `tmpfs` directory (`/dev/shm` on Linux) that never touches the disk.
- Wipe immediately after use (`deleteFile`).

## Security history

| Date | Version | Change |
|---|---|---|
| 2026-06 | 1.1.0 | `requireAndMergeArrays`: path/extension validation, `$allowedBase` parameter (mitigates RCE via attacked path inclusion) |
| 2026-06 | 1.1.0 | `OpenSSLFileEncryption`: V2 refactor — AES-256-GCM (AEAD), KDF (Argon2id/PBKDF2 600k), `random_bytes`, soft-break for V1 backward compatibility |
| 2026-06 | 1.1.0 | Documentation of the **ReDoS** surface on `findFiles` / `shouldExcludeFile` / `copyFilteredFiles` (trusted patterns only) |
| 2026-06 | 1.1.0 | `untar`: opt-in protection against **decompression bombs** via `TarOption::MAX_EXTRACTED_SIZE` |
| 2026-10 | 1.5.0 | `untar`: extraction through the system **GNU tar** where there is one — which refuses `..` entries on its own, where the pre-scan only covered `dryRun` / `overwrite: false` mode. Both engines' guards are written once, and a listing line that cannot be parsed raises instead of being skipped |
| 2026-06 | 1.1.0 | Opt-in **size caps** on reads: `$maxBytes` (`getFileLines`, `requireAndMergeArrays`) and `$maxInputBytes` (`OpenSSLFileEncryption`) |
| 2026-10 | 1.5.0 | `OpenSSLFileEncryption`: **chunked V3 format** — constant memory (100 MiB under `memory_limit=48M` → 30 MiB peak), **AAD binding the header, the block index and the final flag** (truncation, reordering, dropping, splicing: all four refused), block-size exponent bounded on read, atomic output via `.part` + `rename()` |
| 2026-10 | 1.5.0 | Reading legacy V1/V2 is **guarded by the memory budget**: an explicit refusal replaces the OOM-kill, which left neither exception nor trace |
| 2026-10 | 1.5.0 | An Argon2id file read without `ext-sodium` **names the missing extension** instead of reporting "incorrect passphrase or corrupted data" about an intact archive |

For technical details: see [CHANGELOG.md](../../CHANGELOG.md) `Security` section.

## How to report a vulnerability

If you identify a security vulnerability in `oihana/php-files`, **do not open a public issue**. Contact directly via email: [marc@ooop.fr](mailto:marc@ooop.fr) with:

- Problem description;
- Reproduction steps;
- Affected version;
- Suggested mitigation if you have one.

Response within 7 days, fix published as soon as possible with attribution in the CHANGELOG (if desired).

## See also

- [OpenSSL — crypto details](openssl/README.md)
- [Archive (tar)](archive/README.md) — extraction security section
- [Path](path/README.md) — `isBasePath` for anti path-traversal
- [requireAndMergeArrays](files/reading.md#requireandmergearrays) — PHP path validation
- [Tips and pitfalls](tips.md) — broader checklist including performance
- [English TOC](README.md)
