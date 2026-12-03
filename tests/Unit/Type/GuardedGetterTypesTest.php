<?php
/**
 * GuardedGetterTypesTest for PressGang static analysis.
 */

namespace PressGang\PHPStan\Tests\Unit\Type;

use PHPStan\Testing\TypeInferenceTestCase;
/** Verifies meta() typing when the framework's trait guards self-reads. */
class GuardedGetterTypesTest extends TypeInferenceTestCase {
	/** {@inheritDoc} */
	public static function getAdditionalConfigFiles(): array {
		return array( __DIR__ . '/../../phpstan-guarded.neon' );
	}

	/**
	 * Collects type assertions from the fixture.
	 *
	 * @return array<string, mixed>
	 */
	public function data_types(): array {
		return self::gatherAssertTypes( __DIR__ . '/../../fixtures/guarded-types.php' );
	}

	/**
	 * Test types.
	 *
	 * @param string $assertType Test input.
	 * @param string $file Test input.
	 * @param mixed  ...$args Test input.
	 * @return void
	 * @dataProvider data_types
	 */
	public function test_types( string $assertType, string $file, mixed ...$args ): void {
		$this->assertFileAsserts( $assertType, $file, ...$args );
	}
}
