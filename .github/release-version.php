<?php
/**
 * Prints the version the repository would release, or fails saying why it cannot name one.
 *
 *     php .github/release-version.php [git-tag]
 */

/**
 * The version that the plugin header, CDFRETE_VERSION, the readme's Stable tag and, when given,
 * the git tag all agree on. Tags carry no "v" prefix.
 *
 * @throws RuntimeException When any of them is missing or differs.
 */
function cdfrete_release_version( $plugin_source, $readme_source, $tag = '' ) {
	$found = [
		'plugin header Version' => [ '/^\s*\*\s*Version:\s*(\S+)/m', $plugin_source ],
		'CDFRETE_VERSION'       => [ "/define\(\s*'CDFRETE_VERSION',\s*'([^']*)'/", $plugin_source ],
		'readme.txt Stable tag' => [ '/^Stable tag:\s*(\S+)/m', $readme_source ],
	];

	foreach ( $found as $name => list( $pattern, $source ) ) {
		$found[ $name ] = preg_match( $pattern, $source, $match ) ? $match[1] : '';
	}

	if ( '' !== $tag ) {
		$found['git tag'] = $tag;
	}

	$versions = array_unique( array_values( $found ) );

	if ( 1 !== count( $versions ) || '' === $versions[0] ) {
		$lines = [];
		foreach ( $found as $name => $version ) {
			$lines[] = $name . ' = "' . $version . '"';
		}
		throw new RuntimeException( 'Versions do not match: ' . implode( ', ', $lines ) );
	}

	return $versions[0];
}

if ( isset( $argv[0] ) && realpath( $argv[0] ) === __FILE__ ) {
	$root = dirname( __DIR__ );

	try {
		echo cdfrete_release_version(
			file_get_contents( $root . '/woo-central-do-frete.php' ),
			file_get_contents( $root . '/readme.txt' ),
			isset( $argv[1] ) ? $argv[1] : ''
		), PHP_EOL;
	} catch ( RuntimeException $e ) {
		fwrite( STDERR, '::error::' . $e->getMessage() . PHP_EOL );
		exit( 1 );
	}
}
