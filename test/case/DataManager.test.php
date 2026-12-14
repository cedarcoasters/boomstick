<?php

namespace BoomStickTest;

use BoomStick\Lib\Data\Db\Connect;
use BoomStick\Lib\Data\Db\ConnectMySQL;
use BoomStick\Lib\Data\Manager;
use BoomStick\Lib\Test\Kase;

class DataManagerZero extends Manager
{
	public $called;

	public function __construct(?Connect $conn=null)
	{
		parent::__construct($conn);
	}

	public function CONFIG_kase_mgr()
	{
		$this->called = func_num_args();
		return null;
	}
}

class DataManagerOne extends Manager
{
	public $got;

	public function __construct(?Connect $conn=null)
	{
		parent::__construct($conn);
	}

	public function CONFIG_kase_mgr($tabIndexStart)
	{
		$this->got = $tabIndexStart;
		return null;
	}
}

class DataManagerPlain extends Manager
{
	public function __construct(?Connect $conn=null)
	{
		parent::__construct($conn);
	}
}

class DataManagerNewProbe extends Manager
{
	public function __construct(?Connect $conn=null)
	{
	}
}

final class DataManagerTest extends Kase
{
	public function testNewReturnsTheSubclass()
	{
		$made = DataManagerNewProbe::new();
		$this->assertInstanceOf(DataManagerNewProbe::class, $made);
	}

	public function testInjectedConnectionDoesNotUseTheDefaultHost()
	{
		$conn = $this->mysql();
		$table = 'kase_mgr';
		$this->createTable($conn, $table);
		try {
			$manager = new DataManagerPlain($conn);
			$fields = $manager->kase_mgr->getFields();
			$this->assertTrue(isset($fields['id']));
			$this->assertTrue(isset($fields['name']));
			$this->assertTrue(isset($fields['qty']));

			$row = $manager->kase_mgr->row(['id', 'name']);
			$this->assertFalse(array_key_exists('qty', $row->fields()));

			$page = $manager->kase_mgr->lyst()->page(1, 10);
			$this->assertTrue(property_exists($page, 'table_data'));
			$this->assertTrue(property_exists($page, 'row_total'));
			$this->assertTrue(property_exists($page, 'labels_by_field'));

			$this->assertValueEquals('abc', $manager->quote('AbC'));

			$pivoted = Manager::pivotRowsByKey([['id' => 2, 'name' => 'A'], ['id' => 4, 'name' => 'B']]);
			$this->assertValueEquals('A', $pivoted[2]['name']);
			$select = Manager::pivotRowsForSelect([['id' => 2, 'name' => 'A']], 'name', 'id', true);
			$this->assertValueEquals('[2] A', $select[2]);

			$config = $manager->makeConfigFields();
			$onNew = $config->id->onNewFunc;
			$this->assertValueEquals('NEW', $onNew());
		}
		finally {
			$conn->pdo->exec('DROP TABLE IF EXISTS `'.$table.'`');
		}
	}

	public function testConfigArgumentRules()
	{
		$conn = $this->mysql();
		$table = 'kase_mgr';
		$this->createTable($conn, $table);
		try {
			$zero = new DataManagerZero($conn);
			$zero->kase_mgr->row();
			$this->assertValueEquals(0, $zero->called);

			$one = new DataManagerOne($conn);
			$one->kase_mgr->row([], 7);
			$this->assertValueEquals(7, $one->got);
		}
		finally {
			$conn->pdo->exec('DROP TABLE IF EXISTS `'.$table.'`');
		}
	}

	public function testEmptyEnvironmentDoesNotConnect()
	{
		$names = array('BS_DB_DSN', 'BS_DB_USER', 'BS_DB_PASSWORD');
		$saved = array();
		foreach($names as $name) {
			$saved[$name] = getenv($name);
		}
		try {
			foreach(array(false, '') as $empty) {
				foreach($names as $name) {
					if($empty === false) {
						putenv($name);
					}
					else {
						putenv($name.'=');
					}
				}
				$caught = false;
				$message = '';
				try {
					new DataManagerPlain();
				}
				catch(\LogicException $e) {
					$caught = true;
					$message = $e->getMessage();
				}
				$this->assertTrue($caught);
				$this->assertTrue(str_contains($message, 'mysql:') === false);
				$this->assertTrue(stripos($message, 'password') === false);
			}
		}
		finally {
			foreach($saved as $name => $value) {
				if($value === false) {
					putenv($name);
				}
				else {
					putenv($name.'='.$value);
				}
			}
		}
	}

	public function testGetFieldsAndLystRequireATable()
	{
		$manager = new DataManagerPlain($this->mysql());
		$fields = false;
		try {
			$manager->getFields();
		}
		catch(\LogicException $e) {
			$fields = true;
		}
		$this->assertTrue($fields);

		$lyst = false;
		try {
			$manager->lyst();
		}
		catch(\LogicException $e) {
			$lyst = true;
		}
		$this->assertTrue($lyst);
	}

	private function createTable($conn, $table)
	{
		$conn->pdo->exec('DROP TABLE IF EXISTS `'.$table.'`');
		$conn->pdo->exec(
			'CREATE TABLE `'.$table.'` ('
			.'id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,'
			.'name VARCHAR(40) NOT NULL,'
			.'qty INT NOT NULL DEFAULT 0'
			.')'
		);
	}

	private function mysql()
	{
		$text = file_get_contents(dirname(BSROOT).'/AGENTS.md');
		preg_match('/Test MySQL Database:\s*(\S+)/', $text, $database);
		preg_match('/Test MySQL Username:\s*(\S+)/', $text, $username);
		preg_match('/Test MySQL Password:\s*(\S+)/', $text, $password);
		return new ConnectMySQL(
			 'mysql:host=localhost;dbname='.$database[1].';charset=utf8mb4'
			,$username[1]
			,$password[1]
		);
	}
}
