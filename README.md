# Wasm PHP: QuickJS

Run JavaScript in plain PHP with a standalone adapter for the pinned QuickJS WebAssembly binary. No Node.js runtime required.

## Requirements

- 64-bit PHP 8.4 or newer.
- [Wasm PHP](https://github.com/wasm-php/wasm-php) installed with Composer.

## Getting Started

```sh
composer require wasm-php/quickjs
```

```php
<?php
require __DIR__.'/vendor/autoload.php';

$js = QuickJS\QuickJS::create();
try {
    echo $js->eval('6 * 7'), PHP_EOL; // 42
} finally {
    $js->close();
}
```

`create()` uses the in-memory interpreter by default. For ahead-of-time compilation, pass a runtime with a private cache directory outside the web root:

```php
$js = QuickJS\QuickJS::create(
    new Wasm\Runtime(cache_dir: '/path/to/private-cache'),
);
```

## Usage

Results are JSON-compatible; `undefined` is not supported as a result. JavaScript errors throw `QuickJS\QuickJSException`.

```php
$js = QuickJS\QuickJS::create();
try {
    $js->set('input', 21);
    echo $js->get('input'), PHP_EOL;          // 21
    echo $js->eval('input * 2'), PHP_EOL;     // 42

    $js->register_function('double', static fn(int $n): int => $n * 2);
    echo $js->eval('double(21)'), PHP_EOL;    // 42

    echo $js->eval_await('Promise.resolve(42)'), PHP_EOL; // 42
} finally {
    $js->close();
}
```

### Limits and callbacks

```php
$js = QuickJS\QuickJS::create(
    max_bytes: 1048576,
    max_result_bytes: 1048576,
    fuel: 1_000_000,
);
$js->set_memory_limit(8 * 1024 * 1024);
$js->set_max_stack_size(256 * 1024);
$js->set_interrupt_budget(1000);
```

- `max_bytes` and `max_result_bytes` accept 1-16,777,216 bytes.
- `fuel` limits execution per invocation.
- `set_memory_limit()` accepts 1-32 MiB; `set_max_stack_size()` accepts 16 KiB-1 MiB.
- Host callbacks must not reenter evaluation. Expose only trusted, bounded callbacks.
- Resource limits reduce risk but are not an OS sandbox.

### Modules and promises

- `register_module(string $name, string $source)`: register a module source by name.
- `set_module_loader(Closure $loader, ?Closure $normalizer = null)`: resolve modules on demand.
- `eval_module(string $source, int $max_jobs = 100, string $filename = 'eval.js')`: evaluate an ES module.
- `has_pending_jobs()` and `run_pending_jobs(int $max_jobs = 100)`: drive pending jobs manually.
- `eval_await(string $source, int $max_jobs = 100)`: evaluate and drain promise jobs.

Registered modules and loaders must not reentrantly evaluate JavaScript.

### Resource inspection

- `linear_memory_bytes()`: current WebAssembly linear memory size.
- `memory_usage_report()`: native QuickJS heap report.
- `is_closed()` and `is_failed()`: lifecycle state.
- `close()`: release the QuickJS runtime and context.

## Testing

```sh
composer install
composer test
```

For AOT testing:

```sh
php tests/smoke.php /path/to/private-cache
```

## License

GPL-3.0-or-later. See [License and third-party notices](docs/LEGAL.md) and [LICENSE](LICENSE).
