<?php
/**
 * ContextGettersRule for PressGang static analysis.
 */

namespace PressGang\PHPStan\Rules;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PressGang\PHPStan\Reflection\ContextManifestResolver;

/**
 * Checks dynamic manifest calls against inherited and trait methods.
 *
 * @implements Rule<InClassNode>
 */
final class ContextGettersRule implements Rule {
	/**
	 * Connects the source-reflection dependencies.
	 *
	 * @param ContextManifestResolver $resolver Shared contract resolver.
	 */
	public function __construct( private ContextManifestResolver $resolver ) {}

	/** {@inheritDoc} */
	public function getNodeType(): string {
		return InClassNode::class;
	}

	/** {@inheritDoc} */
	public function processNode( Node $node, Scope $scope ): array {
		$class_reflection = $node->getClassReflection();
		$manifest         = $this->resolver->resolve( $class_reflection );
		if ( null === $manifest ) {
			return array();
		}
		$errors = array();
		foreach ( $this->resolver->methods( $manifest ) as $method ) {
			if ( ! $class_reflection->hasNativeMethod( $method ) ) {
				$errors[] = RuleErrorBuilder::message( sprintf( 'Context manifest in %s calls missing method %s().', $class_reflection->getName(), $method ) )
					->identifier( 'pressgang.contextGetterMissing' )->build();
			}
		}
		// Reported on the declaring class only, so subclasses do not repeat it.
		foreach ( $class_reflection->getNativeReflection()->getMethods() as $method ) {
			if ( $method->getDeclaringClass()->getName() !== $class_reflection->getName() || ! $this->resolver->is_attributed( $method ) ) {
				continue;
			}
			if ( $method->isPrivate() || $method->getNumberOfRequiredParameters() > 0 ) {
				$errors[] = RuleErrorBuilder::message( sprintf( '%s::%s() is marked #[Context] so it must be public or protected and take no required parameters.', $class_reflection->getName(), $method->getName() ) )
					->identifier( 'pressgang.contextAttributeInvalid' )->line( (int) $method->getStartLine() )->build();
			}
			if ( $this->resolver->is_helper( $method ) ) {
				$errors[] = RuleErrorBuilder::message( sprintf( '%s::%s() is marked both #[Context] and as a context helper; it is published, so remove the helper marker or the #[Context].', $class_reflection->getName(), $method->getName() ) )
					->identifier( 'pressgang.contextAttributeConflict' )->line( (int) $method->getStartLine() )->build();
			}
		}
		return $errors;
	}
}
