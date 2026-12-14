<?php

namespace BoomStickTest;

use BoomStick\Lib\Request;
use BoomStick\Lib\Test\Kase;

final class RequestTest extends Kase
{
	public function testIssetDoesNotThrow()
	{
		$previous = $_REQUEST;
		$_REQUEST = array('alpha' => '1');
		try {
			$request = new Request();
			$this->assertTrue(isset($request->alpha));
			$this->assertFalse(isset($request->missing));
		}
		finally {
			$_REQUEST = $previous;
		}
	}

	public function testGetPostReturnsDecodedJson()
	{
		$port = random_int(20000, 45000);
		$script = sys_get_temp_dir().'/boomstick-request-'.bin2hex(random_bytes(4)).'.php';
		$init = var_export(BSROOT.'/init/cli.init.php', true);
		file_put_contents($script, "<?php\nrequire {$init};\n\$request = new BoomStick\\Lib\\Request();\necho json_encode(\$request->getPOST());\n");

		$process = proc_open(
			array(PHP_BINARY, '-S', '127.0.0.1:'.$port, $script),
			array(
				0 => array('pipe', 'r'),
				1 => array('pipe', 'w'),
				2 => array('pipe', 'w'),
			),
			$pipes,
			BSROOT
		);
		$this->assertTrue(is_resource($process));
		try {
			$ready = false;
			$deadline = microtime(true) + 5;
			while(microtime(true) < $deadline) {
				$connection = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);
				if(is_resource($connection)) {
					fclose($connection);
					$ready = true;
					break;
				}
				usleep(50000);
			}
			$this->assertTrue($ready);

			$context = stream_context_create(array(
				'http' => array(
					'method' => 'POST',
					'header' => "Content-Type: application/json\r\n",
					'content' => '{"name":"Ada"}',
					'ignore_errors' => true,
				),
			));
			$body = file_get_contents('http://127.0.0.1:'.$port.'/', false, $context);
			$decoded = json_decode((string)$body);
			$this->assertTrue(is_object($decoded));
			$this->assertValueEquals('Ada', $decoded->name);
		}
		finally {
			proc_terminate($process);
			foreach($pipes as $pipe) {
				if(is_resource($pipe)) {
					fclose($pipe);
				}
			}
			proc_close($process);
			if(is_file($script)) {
				unlink($script);
			}
		}
	}
}
