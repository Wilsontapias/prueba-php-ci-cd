# Guía práctica de CI/CD para este proyecto PHP

Esta guía prepara el repositorio para ejecutar pruebas automáticamente con
GitHub Actions. Está pensada para empezar desde el estado actual del proyecto,
que todavía no tiene Composer ni pruebas automatizadas.

## ¿Debo crear una rama `dev`?

Sí, para practicar te recomiendo crearla y dejar `main` como la rama estable:

- `main`: código probado y listo para una versión estable.
- `dev`: integración de cambios que todavía se están probando.
- `feature/...`: ramas temporales para cada cambio; se integran mediante Pull
  Request a `dev`.

Cuando `dev` esté probado, crea un Pull Request de `dev` hacia `main`. Evita
hacer cambios directamente en `main`.

## 1. Preparar el equipo

Instala y verifica:

- Git.
- PHP 8.3 o posterior compatible con PHPUnit 11.
- Composer.

En PowerShell, comprueba que estén disponibles:

```powershell
git --version
php --version
composer --version
```

Si un comando no se reconoce, instala esa herramienta y vuelve a abrir la
terminal.

## 2. Crear y publicar `dev`

Desde la carpeta del proyecto, que actualmente está en `main`, ejecuta:

```powershell
git switch -c dev
git push -u origin dev
```

El archivo `prueba.php` ya existe localmente, pero en el estado actual Git lo
muestra como no rastreado. Revísalo y súbelo a `dev` para que GitHub Actions
pueda probarlo:

```powershell
git status
git add prueba.php
git commit -m "Add initial PHP example"
git push
```

No uses `git add .` sin revisar primero `git status`: así evitas publicar por
accidente archivos locales o secretos.

## 3. Añadir Composer y PHPUnit

Composer administra dependencias de PHP; PHPUnit ejecuta las pruebas.
Ejecuta estos comandos desde la raíz del proyecto:

```powershell
composer init --name="wilsontapias/prueba-php-ci-cd" --type=project --require=php:^8.3 --no-interaction
composer require --dev phpunit/phpunit:^11.0
composer config scripts.test "phpunit"
New-Item -ItemType Directory -Force tests
```

Los comandos generan `composer.json` y `composer.lock`. Incluye ambos en Git:
el primero describe las dependencias y el segundo fija las versiones instaladas
para que el equipo y CI usen las mismas.

## 4. Escribir una primera función y prueba

Edita `prueba.php` y añade una función pequeña que pueda probarse:

```php
<?php

function sumar(int $a, int $b): int
{
    return $a + $b;
}
```

Crea `tests/PruebaTest.php` con este contenido:

```php
<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../prueba.php';

final class PruebaTest extends TestCase
{
    public function testSumaDosNumeros(): void
    {
        self::assertSame(5, sumar(2, 3));
    }
}
```

Ejecuta la prueba localmente:

```powershell
composer install
composer test
```

Debes ver que PHPUnit ejecutó una prueba y terminó sin errores. También puedes
comprobar la sintaxis de PHP con:

```powershell
php -l prueba.php
php -l tests/PruebaTest.php
```

## 5. Añadir integración continua en GitHub Actions

Crea el archivo `.github/workflows/ci.yml` con este contenido:

```yaml
name: CI

on:
  push:
    branches: [dev, main]
  pull_request:
    branches: [dev, main]

permissions:
  contents: read

jobs:
  tests:
    name: Tests PHP 8.3
    runs-on: ubuntu-latest

    steps:
      - name: Descargar el repositorio
        uses: actions/checkout@v4

      - name: Preparar PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
          coverage: none

      - name: Validar Composer
        run: composer validate --strict

      - name: Instalar dependencias
        run: composer install --prefer-dist --no-progress --no-interaction

      - name: Ejecutar pruebas
        run: composer test
```

Este flujo se ejecuta al subir cambios a `dev` o `main` y al abrir o actualizar
un Pull Request dirigido a cualquiera de esas ramas. GitHub descarga el código,
prepara PHP, instala las dependencias y ejecuta PHPUnit.

## 6. Subir los cambios y ver el resultado

Trabaja en una rama de funcionalidad creada desde `dev`:

```powershell
git switch dev
git pull
git switch -c feature/primera-prueba
```

Después de crear los archivos de Composer, la prueba y el flujo de CI, revisa
lo que vas a publicar:

```powershell
git status
git add prueba.php composer.json composer.lock tests .github/workflows/ci.yml
git commit -m "Add PHP test and continuous integration"
git push -u origin feature/primera-prueba
```

En GitHub:

1. Abre un Pull Request desde `feature/primera-prueba` hacia `dev`.
2. Espera a que el chequeo `CI / Tests PHP 8.3` termine correctamente.
3. Si falla, abre la ejecución desde la pestaña **Actions**, revisa el paso en
   rojo, corrige el código y vuelve a subir los cambios a la misma rama.
4. Cuando pase CI, integra el Pull Request en `dev`.
5. Cuando `dev` tenga los cambios que quieres publicar y sus pruebas pasen,
   abre un Pull Request de `dev` hacia `main`.

## 7. Proteger `main`

En GitHub, abre **Settings → Branches** o **Settings → Rules → Rulesets**
(la ubicación puede variar) y configura una regla para `main`:

- Exigir que los cambios entren mediante Pull Request.
- Exigir que pase el chequeo `CI / Tests PHP 8.3`.
- Evitar que se omitan las comprobaciones requeridas.

De esta forma `main` no recibe cambios sin revisión y pruebas verdes. Si
configuras CI antes de que GitHub muestre el chequeo en la lista, ejecuta primero
un Pull Request y vuelve a la configuración cuando aparezca.

## 8. ¿Qué significa CD y cuándo desplegar?

- **CI (Integración Continua):** comprueba automáticamente que los cambios
  instalan y pasan sus pruebas.
- **Entrega Continua (Continuous Delivery):** prepara una versión para publicar,
  pero una persona decide cuándo desplegarla.
- **Despliegue Continuo (Continuous Deployment):** publica automáticamente
  cada cambio que supera las comprobaciones.

La configuración anterior implementa CI; todavía no publica el sitio. Para
añadir CD hay que conocer el destino de despliegue (por ejemplo, un servidor
propio o un proveedor de hosting) y sus instrucciones. No guardes contraseñas ni
claves en el repositorio: usa **Settings → Secrets and variables → Actions** y
configura el despliegue para ejecutarse solo desde `main` una vez que decidas
el proveedor.

## Errores comunes

- **`composer` o `php` no se reconoce:** instala la herramienta y verifica que
  esté en el `PATH`; abre una terminal nueva.
- **CI no encuentra PHPUnit:** comprueba que `composer.json` y
  `composer.lock` estén incluidos y que el paso de instalación terminó bien.
- **La prueba no se detecta:** asegúrate de que el archivo esté en `tests/` y
  termine en `Test.php`.
- **El flujo no aparece en GitHub:** confirma que `ci.yml` esté en
  `.github/workflows/` y se haya enviado a GitHub.
- **Falla una prueba:** ejecuta `composer test` localmente, corrige el error y
  vuelve a subir la rama; no integres un Pull Request con CI fallida.
