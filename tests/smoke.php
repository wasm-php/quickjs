<?php
declare(strict_types=1);
require getenv('QUICKJS_TEST_AUTOLOAD')?:__DIR__.'/../vendor/autoload.php';
$js=QuickJS\QuickJS::create(new Wasm\Runtime($argv[1]??null));
try{
	if($js->eval('6*7')!==42){
		throw new RuntimeException('Arithmetic');
	}
	$js->set('input',21);
	if($js->eval('input*2')!==42){
		throw new RuntimeException('Global');
	}
	if($js->eval_await('Promise.resolve(42)')!==42){
		throw new RuntimeException('Promise');
	}
	$js->register_function('double',fn($x)=>$x*2);
	if($js->eval('double(21)')!==42){
		throw new RuntimeException('Callback');
	}
	echo"QuickJS smoke passed\n";
}finally{
	$js->close();
}
