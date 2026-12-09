<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../prueba.php';

final class PruebaTest extends TestCase {
    public function testSumaDosNumeros(): void {
        self::assertSame(5, sumar(2, 3));
    }
}