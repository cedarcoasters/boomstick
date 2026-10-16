<?php

namespace BoomStickTest;

use BoomStick\Lib\Data\Db\ConnectMySQL;
use BoomStick\Lib\Data\Db\ConnectSQLite;
use BoomStick\Lib\Data\Db\Table;
use BoomStick\Lib\Test\Kase;

final class DataTableTest extends Kase
{
	public function testValidateIdentifier()
	{
		$this->assertValueEquals('good_name', Table::validateIdentifier('good_name'));

		foreach(['bad-name', '1abc', str_repeat('a', 65)] as $bad) {
			$caught = false;
			try {
				Table::validateIdentifier($bad);
			}
			catch(\InvalidArgumentException $e) {
				$caught = true;
			}
			$this->assertTrue($caught);
		}
	}

	public function testMySQLDesc()
	{
		$conn = $this->mysql();
		$table = 'kase_table_desc';
		$conn->pdo->exec('DROP TABLE IF EXISTS `'.$table.'`');
		$conn->pdo->exec(
			'CREATE TABLE `'.$table.'` ('
			.'id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,'
			.'touched TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,'
			.'note VARCHAR(20) NOT NULL COMMENT \'{"type":"textarea"}\','
			.'plain VARCHAR(20) NOT NULL COMMENT \'hello\','
			.'qty INT NOT NULL DEFAULT 0'
			.')'
		);
		try {
			$desc = $conn->initTable()->desc($table);
			$this->assertTrue($desc['id']->hidden === true);
			$this->assertTrue($desc['id']->immutable === false);
			$this->assertTrue($desc['touched']->immutable === true);
			$this->assertTrue($desc['touched']->hidden === false);
			$this->assertValueEquals('textarea', $desc['note']->type);
			$this->assertValueEquals('text', $desc['plain']->type);
			$this->assertValueEquals('Note', $desc['note']->label);

			$only = $conn->initTable()->desc($table, ['note']);
			$this->assertTrue(array_keys($only) === ['note']);
		}
		finally {
			$conn->pdo->exec('DROP TABLE IF EXISTS `'.$table.'`');
		}
	}

	public function testSQLiteDesc()
	{
		$path = sys_get_temp_dir().'/boomstick-kase-'.bin2hex(random_bytes(4)).'.sqlite';
		$setup = new \PDO('sqlite:'.$path);
		$setup->exec('CREATE TABLE kase_table_sql (id integer PRIMARY KEY, name text, qty integer DEFAULT 3)');
		try {
			$conn = new ConnectSQLite($path);
			$desc = $conn->initTable()->desc('kase_table_sql');
			$this->assertTrue($desc['id']->hidden === true);
			$this->assertTrue($desc['id']->immutable === false);
			$this->assertTrue($desc['name']->hidden === false);
			$this->assertTrue($desc['name']->immutable === false);
			$this->assertTrue($desc['qty']->default !== null);

			$only = $conn->initTable()->desc('kase_table_sql', ['name']);
			$this->assertTrue(array_keys($only) === ['name']);

			$caught = false;
			try {
				$conn->initTable()->desc('bad-name');
			}
			catch(\InvalidArgumentException $e) {
				$caught = true;
			}
			$this->assertTrue($caught);
		}
		finally {
			unset($setup);
			if(is_file($path)) {
				unlink($path);
			}
		}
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
