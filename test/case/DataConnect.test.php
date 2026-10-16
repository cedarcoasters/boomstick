<?php

namespace BoomStickTest;

use BoomStick\Lib\Data\Db\Connect;
use BoomStick\Lib\Data\Db\ConnectMySQL;
use BoomStick\Lib\Data\Db\ConnectSQLite;
use BoomStick\Lib\Data\Db\Lyst;
use BoomStick\Lib\Data\Db\Row;
use BoomStick\Lib\Data\Db\TableMySQL;
use BoomStick\Lib\Data\Db\TableSQLite;
use BoomStick\Lib\Test\Kase;

final class DataConnectTest extends Kase
{
	public function testConnectIsAbstract()
	{
		$this->assertTrue((new \ReflectionClass(Connect::class))->isAbstract());
	}

	public function testMySQLFactories()
	{
		$conn = $this->mysql();
		$this->assertInstanceOf(TableMySQL::class, $conn->initTable());
		$this->assertInstanceOf(Lyst::class, $conn->initLyst());
		$this->assertInstanceOf(Row::class, $conn->initRow());
	}

	public function testSQLiteOpen()
	{
		$path = $this->sqliteFile();
		try {
			$conn = new ConnectSQLite($path);
			$this->assertValueEquals($path, $conn->getDatabasePath());
			$this->assertTrue($conn->databaseExists());
			$this->assertInstanceOf(TableSQLite::class, $conn->initTable());
			$this->assertFalse(method_exists(ConnectSQLite::class, 'forFinanceTag'));
		}
		finally {
			if(is_file($path)) {
				unlink($path);
			}
		}
	}

	public function testSQLiteMissingFileDoesNotCreateIt()
	{
		$path = sys_get_temp_dir().'/boomstick-kase-missing-'.bin2hex(random_bytes(4)).'.sqlite';
		$caught = false;
		try {
			new ConnectSQLite($path);
		}
		catch(\InvalidArgumentException $e) {
			$caught = true;
		}
		$this->assertTrue($caught);
		$this->assertFileDoesNotExist($path);
	}

	private function mysql()
	{
		$account = $this->account();
		return new ConnectMySQL(
			 'mysql:host=localhost;dbname='.$account['database'].';charset=utf8mb4'
			,$account['username']
			,$account['password']
		);
	}

	private function sqliteFile()
	{
		$path = sys_get_temp_dir().'/boomstick-kase-'.bin2hex(random_bytes(4)).'.sqlite';
		new \PDO('sqlite:'.$path);
		return $path;
	}

	private function account()
	{
		$text = file_get_contents(dirname(BSROOT).'/AGENTS.md');
		if(!preg_match('/Test MySQL Database:\s*(\S+)/', $text, $database)) {
			throw new \Exception('Test database name is missing from AGENTS.md');
		}
		if(!preg_match('/Test MySQL Username:\s*(\S+)/', $text, $username)) {
			throw new \Exception('Test database user is missing from AGENTS.md');
		}
		if(!preg_match('/Test MySQL Password:\s*(\S+)/', $text, $password)) {
			throw new \Exception('Test database password is missing from AGENTS.md');
		}
		return [
			 'database' => $database[1]
			,'username' => $username[1]
			,'password' => $password[1]
		];
	}
}
