<?php

declare(strict_types=1);

/*
 * Elevator.phar を焼く。
 *   php -d phar.readonly=0 build/make-phar.php
 * 出力: build/Elevator.phar（plugin.yml がルートに来るよう、リポジトリ直下をそのまま詰める）
 */

$root = dirname(__DIR__);
$output = $root . "/build/Elevator.phar";

if(!extension_loaded("phar")){
	fwrite(STDERR, "phar extension is not loaded\n");
	exit(1);
}
if((bool) ini_get("phar.readonly")){
	fwrite(STDERR, "phar.readonly=1 では書き込めません。 -d phar.readonly=0 を付けてください\n");
	exit(1);
}

@mkdir(dirname($output), 0777, true);
if(file_exists($output)){
	unlink($output);
}

$phar = new Phar($output);
$phar->setSignatureAlgorithm(Phar::SHA256);
$phar->setStub('<?php __HALT_COMPILER(); ?>');

$iterator = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);
$count = 0;
foreach($iterator as $file){
	/** @var SplFileInfo $file */
	if(!$file->isFile()){
		continue;
	}
	$relative = str_replace("\\", "/", substr($file->getPathname(), strlen($root) + 1));
	if(str_starts_with($relative, ".git/") || str_starts_with($relative, "build/")){
		continue;
	}
	if(str_starts_with(basename($relative), ".")){
		// .gitignore などのドットファイルは配布物に含めない
		continue;
	}
	$phar->addFile($file->getPathname(), $relative);
	$count++;
}

echo "built: " . $output . " (" . $count . " files, " . filesize($output) . " bytes)\n";
